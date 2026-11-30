<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PDO;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DatabaseBackupController extends Controller
{
    private const FORMAT_HEADER = "-- VSM-SQL-BACKUP-V1";
    private const MAX_UPLOAD_KB = 102400;

    public function index(Request $request)
    {
        $this->authorizeAdmin($request);

        return view('database-backup.index');
    }

    public function export(Request $request): BinaryFileResponse
    {
        $this->authorizeAdmin($request);
        $connection = $this->mysqlConnection();
        $path = tempnam(storage_path('app'), 'vsm-backup-');

        if ($path === false) {
            throw new RuntimeException('Tidak dapat membuat file sementara untuk backup database.');
        }

        try {
            $this->writeExport($connection->getPdo(), $path);
            $filename = 'vsm-database-backup-' . now()->format('Ymd-His') . '.sql';

            return response()->download($path, $filename, [
                'Content-Type' => 'application/sql; charset=UTF-8',
            ])->deleteFileAfterSend(true);
        } catch (\Throwable $exception) {
            if (is_file($path)) {
                unlink($path);
            }

            throw $exception;
        }
    }

    public function import(Request $request)
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'backup_file' => ['required', 'file', 'max:' . self::MAX_UPLOAD_KB],
            'confirm_replace' => ['accepted'],
        ]);

        if (strtolower($validated['backup_file']->getClientOriginalExtension()) !== 'sql') {
            throw ValidationException::withMessages([
                'backup_file' => 'Pilih file dengan ekstensi .sql.',
            ]);
        }

        $payload = $this->verifiedPayload($validated['backup_file']->getRealPath());
        $restoreTables = $this->validateStatements($this->parseStatements($payload));
        $connection = $this->mysqlConnection();
        $currentTables = $this->tableNames($connection);

        $connection->statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            foreach ($currentTables as $table) {
                $connection->statement('DROP TABLE IF EXISTS ' . $this->quoteIdentifier($table));
            }

            foreach ($this->parseStatements($payload) as $statement) {
                if (preg_match('/^(CREATE TABLE|INSERT INTO)\b/i', ltrim($statement))) {
                    $connection->unprepared($statement);
                }
            }
        } finally {
            $connection->statement('SET FOREIGN_KEY_CHECKS=1');
        }

        return redirect()->route('database-backup.index')
            ->with('success', 'Database berhasil dipulihkan dari backup (' . count($restoreTables) . ' tabel).');
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless(strtolower((string) $request->user()->role) === 'admin', 403, 'Fitur backup database hanya untuk admin.');
    }

    private function mysqlConnection()
    {
        $connection = DB::connection();
        abort_unless(
            $connection->getDriverName() === 'mysql',
            501,
            'Fitur import/export SQL saat ini hanya mendukung database MySQL.'
        );

        return $connection;
    }

    private function writeExport(PDO $pdo, string $path): void
    {
        $handle = fopen($path, 'wb');
        if ($handle === false) {
            throw new RuntimeException('Tidak dapat membuka file sementara backup database.');
        }

        try {
            $tables = $this->tableNames(DB::connection());
            $this->writeTo($handle, "SET FOREIGN_KEY_CHECKS=0;\n");

            foreach ($tables as $table) {
                $quotedTable = $this->quoteIdentifier($table);
                $this->writeTo($handle, "DROP TABLE IF EXISTS {$quotedTable};\n");

                $createRows = $pdo->query("SHOW CREATE TABLE {$quotedTable}")->fetch(PDO::FETCH_NUM);
                if (!$createRows || !isset($createRows[1])) {
                    throw new RuntimeException("Tidak dapat membaca struktur tabel {$table}.");
                }
                $this->writeTo($handle, rtrim($createRows[1], ";\r\n") . ";\n");

                $columnRows = DB::select("SHOW COLUMNS FROM {$quotedTable}");
                $binaryColumns = [];
                foreach ($columnRows as $column) {
                    if (preg_match('/\b(binary|varbinary|tinyblob|blob|mediumblob|longblob)\b/i', (string) $column->Type)) {
                        $binaryColumns[$column->Field] = true;
                    }
                }

                $rows = $pdo->query("SELECT * FROM {$quotedTable}");
                while (($row = $rows->fetch(PDO::FETCH_ASSOC)) !== false) {
                    $columns = array_map(fn ($column) => $this->quoteIdentifier((string) $column), array_keys($row));
                    $values = [];
                    foreach ($row as $column => $value) {
                        $values[] = $this->sqlLiteral($pdo, $value, isset($binaryColumns[$column]));
                    }
                    $this->writeTo(
                        $handle,
                        'INSERT INTO ' . $quotedTable . ' (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $values) . ");\n"
                    );
                }
            }

            $this->writeTo($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            fclose($handle);
        }

        $payloadHash = hash_hmac_file('sha256', $path, $this->backupKey());
        if ($payloadHash === false) {
            throw new RuntimeException('Tidak dapat memverifikasi file backup yang dibuat.');
        }

        $signedPath = tempnam(storage_path('app'), 'vsm-signed-backup-');
        if ($signedPath === false) {
            throw new RuntimeException('Tidak dapat menyiapkan file backup untuk diunduh.');
        }

        $signed = fopen($signedPath, 'wb');
        $payload = fopen($path, 'rb');
        if ($signed === false || $payload === false) {
            if (is_resource($signed)) {
                fclose($signed);
            }
            if (is_resource($payload)) {
                fclose($payload);
            }
            @unlink($signedPath);
            throw new RuntimeException('Tidak dapat menyelesaikan file backup SQL.');
        }

        try {
            $this->writeTo($signed, self::FORMAT_HEADER . "\n-- HMAC-SHA256: {$payloadHash}\n");
            $copied = stream_copy_to_stream($payload, $signed);
            if ($copied === false || $copied !== filesize($path)) {
                throw new RuntimeException('File backup SQL tidak berhasil disalin secara lengkap.');
            }
        } catch (\Throwable $exception) {
            fclose($payload);
            fclose($signed);
            @unlink($signedPath);
            throw $exception;
        }
        fclose($payload);
        fclose($signed);
        unlink($path);

        if (!rename($signedPath, $path)) {
            @unlink($signedPath);
            throw new RuntimeException('Tidak dapat menyiapkan file backup untuk diunduh.');
        }
    }

    private function writeTo($handle, string $contents): void
    {
        $length = strlen($contents);
        $written = 0;

        while ($written < $length) {
            $result = fwrite($handle, substr($contents, $written));
            if ($result === false || $result === 0) {
                throw new RuntimeException('Penulisan file backup SQL tidak berhasil.');
            }
            $written += $result;
        }
    }

    private function tableNames($connection): array
    {
        $tables = [];
        foreach ($connection->select('SHOW FULL TABLES') as $row) {
            $values = array_values((array) $row);
            if (!isset($values[0], $values[1])) {
                continue;
            }
            if (strtoupper((string) $values[1]) !== 'BASE TABLE') {
                throw new RuntimeException('Backup SQL saat ini tidak mendukung database yang memiliki view.');
            }
            $tables[] = (string) $values[0];
        }

        return $tables;
    }

    private function sqlLiteral(PDO $pdo, mixed $value, bool $binary): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if ($binary) {
            return $value === '' ? "''" : '0x' . bin2hex((string) $value);
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        if (str_contains((string) $value, "\0")) {
            return '0x' . bin2hex((string) $value);
        }

        $quoted = $pdo->quote((string) $value);
        if ($quoted === false) {
            throw new RuntimeException('Tidak dapat mengubah nilai database ke format SQL.');
        }

        return $quoted;
    }

    private function verifiedPayload(string $path): string
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw ValidationException::withMessages([
                'backup_file' => 'File bukan backup SQL yang valid dari fitur Backup Database ini.',
            ]);
        }

        $header = fgets($handle);
        $signatureLine = fgets($handle);
        if (rtrim((string) $header, "\r\n") !== self::FORMAT_HEADER
            || !preg_match('/\A-- HMAC-SHA256: ([a-f0-9]{64})\r?\n\z/', (string) $signatureLine, $matches)) {
            fclose($handle);
            throw ValidationException::withMessages([
                'backup_file' => 'File bukan backup SQL yang valid dari fitur Backup Database ini.',
            ]);
        }

        $payload = stream_get_contents($handle);
        fclose($handle);
        if ($payload === false) {
            throw ValidationException::withMessages([
                'backup_file' => 'File backup SQL tidak dapat dibaca.',
            ]);
        }

        $expected = hash_hmac('sha256', $payload, $this->backupKey());
        if (!hash_equals($expected, $matches[1])) {
            throw ValidationException::withMessages([
                'backup_file' => 'Isi backup tidak cocok dengan tanda tangan. File mungkin berubah atau berasal dari instalasi lain.',
            ]);
        }

        return $payload;
    }

    private function backupKey(): string
    {
        return app('encrypter')->getKey();
    }

    private function parseStatements(string $sql): \Generator
    {
        $buffer = '';
        $quote = null;
        $length = strlen($sql);

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            $next = $sql[$i + 1] ?? '';

            if ($quote !== null) {
                $buffer .= $char;
                if ($char === '\\' && $quote !== '`' && $i + 1 < $length) {
                    $buffer .= $sql[++$i];
                } elseif ($char === $quote) {
                    if ($next === $quote) {
                        $buffer .= $sql[++$i];
                    } else {
                        $quote = null;
                    }
                }
                continue;
            }

            if ($char === "'" || $char === '"' || $char === '`') {
                $quote = $char;
                $buffer .= $char;
            } elseif ($char === ';') {
                if (trim($buffer) !== '') {
                    yield trim($buffer);
                }
                $buffer = '';
            } elseif ($char === '#' || ($char === '-' && $next === '-' && ctype_space($sql[$i + 2] ?? ' '))) {
                while ($i < $length && $sql[$i] !== "\n") {
                    $i++;
                }
                $buffer .= "\n";
            } elseif ($char === '/' && $next === '*') {
                $end = strpos($sql, '*/', $i + 2);
                if ($end === false) {
                    throw ValidationException::withMessages(['backup_file' => 'Komentar SQL pada backup tidak lengkap.']);
                }
                $buffer .= substr($sql, $i, $end + 2 - $i);
                $i = $end + 1;
            } else {
                $buffer .= $char;
            }
        }

        if ($quote !== null || trim($buffer) !== '') {
            throw ValidationException::withMessages([
                'backup_file' => 'Format SQL backup tidak lengkap atau rusak.',
            ]);
        }

        if (trim($buffer) !== '') {
            yield trim($buffer);
        }
    }

    private function validateStatements(iterable $statements): array
    {
        $createTables = [];
        $dropTables = [];
        foreach ($statements as $statement) {
            $sql = ltrim($statement);
            if (preg_match('/^SET FOREIGN_KEY_CHECKS\s*=\s*[01]$/i', $sql)) {
                continue;
            }
            if (preg_match('/^DROP TABLE IF EXISTS\s+`((?:``|[^`])+)`$/i', $sql, $matches)) {
                $dropTables[] = str_replace('``', '`', $matches[1]);
                continue;
            }
            if (preg_match('/^CREATE TABLE\s+`((?:``|[^`])+)`\s*\(/i', $sql, $matches)) {
                $createTables[] = str_replace('``', '`', $matches[1]);
                continue;
            }
            if (preg_match('/^INSERT INTO\s+`((?:``|[^`])+)`\s+\(/i', $sql, $matches)) {
                if (!in_array(str_replace('``', '`', $matches[1]), $createTables, true)) {
                    throw ValidationException::withMessages([
                        'backup_file' => 'Backup SQL berisi data untuk tabel yang tidak terdaftar.',
                    ]);
                }
                continue;
            }

            throw ValidationException::withMessages([
                'backup_file' => 'Backup SQL berisi perintah yang tidak didukung.',
            ]);
        }

        if ($createTables === [] || count($createTables) !== count(array_unique($createTables)) || $dropTables !== $createTables) {
            throw ValidationException::withMessages([
                'backup_file' => 'Struktur tabel pada backup SQL tidak lengkap.',
            ]);
        }

        return $createTables;
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }
}
