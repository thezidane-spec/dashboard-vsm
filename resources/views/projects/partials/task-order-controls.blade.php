<div class="task-order-controls d-none no-print" data-task-order-controls="{{ $division }}">
    <button type="button" class="btn btn-sm btn-warning fw-semibold" data-task-order-done="{{ $division }}">
        <i class="bi bi-check-lg me-1"></i> Selesai Atur Urutan
    </button>
    <span class="small text-muted ms-2">Seret ikon pada kartu. Tekan Simpan Progress untuk menyimpan.</span>
    <div class="d-none" data-task-order-fields="{{ $division }}">
        @foreach($taskKeys as $taskKey)
            <input type="hidden" name="task_grid_order[{{ $division }}][]" value="{{ $taskKey }}" disabled>
        @endforeach
    </div>
</div>
