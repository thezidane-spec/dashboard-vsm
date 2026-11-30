<?php

namespace Tests\Feature;

use App\Http\Controllers\DatabaseBackupController;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use ReflectionMethod;
use Tests\TestCase;

class DatabaseBackupTest extends TestCase
{
    public function test_sql_parser_keeps_semicolons_inside_quoted_values(): void
    {
        $statements = iterator_to_array($this->invokePrivate('parseStatements', "SET FOREIGN_KEY_CHECKS=0;\nINSERT INTO `projects` (`note`) VALUES ('Phase; 2');\n"));

        $this->assertSame([
            'SET FOREIGN_KEY_CHECKS=0',
            "INSERT INTO `projects` (`note`) VALUES ('Phase; 2')",
        ], $statements);
    }

    public function test_sql_backup_must_have_a_valid_app_signature(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'vsm-backup-test-');
        file_put_contents($path, "-- VSM-SQL-BACKUP-V1\n-- HMAC-SHA256: " . str_repeat('0', 64) . "\nSET FOREIGN_KEY_CHECKS=0;\n");

        try {
            $this->expectException(ValidationException::class);
            $this->invokePrivate('verifiedPayload', $path);
        } finally {
            unlink($path);
        }
    }

    public function test_sql_backup_with_valid_signature_is_accepted(): void
    {
        $payload = "SET FOREIGN_KEY_CHECKS=0;\n";
        $signature = hash_hmac('sha256', $payload, app('encrypter')->getKey());
        $path = tempnam(sys_get_temp_dir(), 'vsm-backup-test-');
        file_put_contents($path, "-- VSM-SQL-BACKUP-V1\n-- HMAC-SHA256: {$signature}\n{$payload}");

        try {
            $this->assertSame($payload, $this->invokePrivate('verifiedPayload', $path));
        } finally {
            unlink($path);
        }
    }

    public function test_only_table_backup_statements_are_accepted(): void
    {
        $this->expectException(ValidationException::class);
        $this->invokePrivate('validateStatements', ['DROP DATABASE `anything`']);
    }

    public function test_non_admin_cannot_open_backup_page(): void
    {
        $request = Request::create('/database-backup', 'GET');
        $request->setUserResolver(fn () => (object) ['role' => 'ppic']);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        (new DatabaseBackupController())->index($request);
    }

    private function invokePrivate(string $method, ...$arguments)
    {
        $controller = new DatabaseBackupController();
        $reflection = new ReflectionMethod($controller, $method);
        $reflection->setAccessible(true);

        return $reflection->invokeArgs($controller, $arguments);
    }
}
