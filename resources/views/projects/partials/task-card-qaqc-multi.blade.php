@php
    $itemData = $project->qaqcTaskItemData($taskKey);
    $mode = $itemData['mode'];
    $items = $itemData['items'];
    $average = $project->taskProgressValue($taskKey);
    $baseWeight = $project->divisionBase($division)[$taskKey];
    $activeWeight = $project->activeTasks($division)[$taskKey] ?? $baseWeight;
@endphp
<div class="col-md-4 {{ $visible ? '' : 'd-none' }}"
     data-div-task="{{ $taskKey }}"
     data-task-sort-card="{{ $taskKey }}"
     data-division="{{ $division }}"
     data-qaqc-multi-card="{{ $taskKey }}"
     data-can-edit="{{ $canEdit ? '1' : '0' }}">
    <div class="task-box d-block {{ !$canEdit ? 'disabled-box' : '' }}">
        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
            <div>
                <div class="fw-bold">{{ $taskInfo['name'] }}</div>
                <p class="small text-muted m-0">{{ $taskInfo['desc'] }}</p>
            </div>
            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                <span class="badge-weight-custom div-weight-badge" data-base-weight="{{ $baseWeight }}">+{{ rtrim(rtrim(number_format($activeWeight, 2), '0'), '.') }}%</span>
                @if($canEdit)
                    <button type="button" class="btn btn-sm btn-outline-secondary task-order-edit" data-task-order-edit title="Ubah urutan jobdesk" aria-label="Ubah urutan jobdesk" draggable="false">
                        <i class="bi bi-pencil-square"></i>
                    </button>
                @endif
            </div>
        </div>

        <label class="form-label-custom" for="{{ $taskKey }}_mode">Jenis Pengujian</label>
        <select class="form-select form-select-sm mb-2 qaqc-item-mode"
                id="{{ $taskKey }}_mode"
                name="qaqc_items[{{ $taskKey }}][mode]"
                {{ !$canEdit ? 'disabled' : '' }}>
            @foreach(\App\Models\Project::QAQC_ITEM_MODES as $modeKey => $modeLabel)
                <option value="{{ $modeKey }}" {{ $mode === $modeKey ? 'selected' : '' }}>{{ $modeLabel }}</option>
            @endforeach
        </select>

        <input type="hidden"
               class="progress-input"
               name="progress_{{ $taskKey }}"
               id="{{ $taskKey }}"
               data-weight="{{ round($activeWeight, 4) }}"
               data-division="{{ $division }}"
               value="{{ $average }}">

        <div class="small fw-semibold text-primary mb-2 qaqc-item-average {{ $mode === 'both' ? '' : 'd-none' }}">
            Rata-rata: <span>{{ number_format($average, 2, ',', '.') }}%</span>
        </div>

        <div class="dropdown mb-2 qaqc-audience-dropdown {{ $mode === 'both' ? '' : 'd-none' }}">
            <button class="btn btn-sm btn-outline-secondary w-100 dropdown-toggle qaqc-audience-select"
                    type="button"
                    data-bs-toggle="dropdown"
                    aria-expanded="false"
                    {{ !$canEdit ? 'disabled' : '' }}>
                {{ $mode === 'customer' ? 'By Customer' : 'Internal' }}
            </button>
            <ul class="dropdown-menu shadow border-0 w-100 qaqc-audience-options">
                @foreach(['internal' => 'Internal', 'customer' => 'By Customer'] as $audience => $audienceLabel)
                    <li>
                        <button class="dropdown-item qaqc-audience-option {{ ($mode === 'customer' ? 'customer' : 'internal') === $audience ? 'active' : '' }}"
                                type="button"
                                data-audience="{{ $audience }}">{{ $audienceLabel }}</button>
                    </li>
                @endforeach
            </ul>
        </div>

        @include('projects.partials.task-late', ['taskKey' => $taskKey])

        @foreach(['internal' => 'Internal', 'customer' => 'By Customer'] as $audience => $audienceLabel)
            @php $item = $items[$audience]; @endphp
            <div class="qaqc-item-pane {{ $mode === 'both' && (($mode === 'customer' ? 'customer' : 'internal') !== $audience) ? 'd-none' : '' }}"
                 data-audience="{{ $audience }}"
                 @if($mode !== 'both' && $mode !== $audience) hidden @endif>
                @if($mode === 'both')
                    <div class="small fw-semibold mb-2">{{ $audienceLabel }}</div>
                @endif
                <div class="progress-input-group mb-2">
                    <input type="number"
                           min="0"
                           max="100"
                           step="1"
                           inputmode="numeric"
                           class="form-control form-control-sm qaqc-item-progress"
                           name="qaqc_items[{{ $taskKey }}][items][{{ $audience }}][progress]"
                           value="{{ $item['progress'] }}"
                           {{ !$canEdit || ($mode !== 'both' && $mode !== $audience) ? 'disabled' : '' }}>
                    <span class="progress-input-suffix">%</span>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label-custom">Start Date</label>
                        <input type="date"
                               name="qaqc_items[{{ $taskKey }}][items][{{ $audience }}][start_date]"
                               class="form-control-custom form-control-sm"
                               value="{{ $item['start_date'] }}"
                               {{ !$canEdit || ($mode !== 'both' && $mode !== $audience) ? 'disabled' : '' }}>
                    </div>
                    <div class="col-6">
                        <label class="form-label-custom">Due Date</label>
                        <input type="date"
                               name="qaqc_items[{{ $taskKey }}][items][{{ $audience }}][due_date]"
                               class="form-control-custom form-control-sm"
                               value="{{ $item['due_date'] }}"
                               {{ !$canEdit || ($mode !== 'both' && $mode !== $audience) ? 'disabled' : '' }}>
                    </div>
                    <div class="col-6">
                        <label class="form-label-custom">Tanggal Update</label>
                        <input type="date"
                               name="qaqc_items[{{ $taskKey }}][items][{{ $audience }}][last_update]"
                               class="form-control-custom form-control-sm"
                               value="{{ $item['last_update'] }}"
                               {{ !$canEdit || ($mode !== 'both' && $mode !== $audience) ? 'disabled' : '' }}>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
