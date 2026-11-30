@extends('layouts.app')

@section('title', 'Backup Database - PT Mudalaya Energy Indonesia')
@section('page_title', 'BACKUP DATABASE')

@section('content')
    <div class="container-fluid px-0">
        <div class="custom-card p-4 mb-4 bg-white rounded-3 border">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                    <i class="bi bi-database-fill-down fs-4"></i>
                </div>
                <div>
                    <h4 class="fw-bold mb-1">Backup dan Pemulihan Database</h4>
                    <p class="text-muted mb-0">Unduh seluruh tabel dan data aplikasi sebagai file SQL, atau pulihkan dari file backup.</p>
                </div>
            </div>

            @if(session('success'))
                <div class="alert alert-success" role="alert">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger" role="alert">
                    <div class="fw-bold mb-1">Proses tidak dapat dilanjutkan:</div>
                    <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <div class="row g-4">
                <div class="col-lg-6">
                    <section class="h-100 border rounded-3 p-4">
                        <h5 class="fw-bold"><i class="bi bi-download text-success me-2"></i>Export Database</h5>
                        <p class="text-muted">Membuat file .sql berisi struktur dan seluruh data tabel pada database aplikasi.</p>
                        <a href="{{ route('database-backup.export') }}" class="btn btn-success fw-semibold">
                            <i class="bi bi-download me-1"></i>Unduh Backup SQL
                        </a>
                    </section>
                </div>

                <div class="col-lg-6">
                    <section class="h-100 border border-danger-subtle rounded-3 p-4">
                        <h5 class="fw-bold text-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Import / Pulihkan Database</h5>
                        <div class="alert alert-danger small">
                            <strong>Perhatian:</strong> pemulihan akan menghapus seluruh tabel dan data database saat ini, lalu menggantinya dengan isi backup. Tindakan ini tidak dapat dibatalkan.
                            Unduh backup terbaru terlebih dahulu sebelum melanjutkan.
                        </div>
                        <form action="{{ route('database-backup.import') }}" method="POST" enctype="multipart/form-data"
                              onsubmit="return confirm('Semua tabel dan data database saat ini akan diganti. Pastikan Anda sudah mengunduh backup terbaru. Lanjutkan pemulihan?');">
                            @csrf
                            <label for="backup_file" class="form-label fw-semibold">File backup SQL</label>
                            <input type="file" id="backup_file" name="backup_file" class="form-control mb-2" accept=".sql" required>
                            <div class="form-text mb-3">Hanya file .sql utuh yang dibuat oleh tombol Export pada instalasi ini (maksimal 100 MB).</div>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" value="1" id="confirm_replace" name="confirm_replace" required>
                                <label class="form-check-label" for="confirm_replace">
                                    Saya memahami bahwa semua data database saat ini akan diganti.
                                </label>
                            </div>
                            <button type="submit" class="btn btn-danger fw-semibold">
                                <i class="bi bi-arrow-counterclockwise me-1"></i>Pulihkan Database dari SQL
                            </button>
                        </form>
                    </section>
                </div>
            </div>
        </div>
    </div>
@endsection
