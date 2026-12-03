@php
    $itemData = $project->ppicTaskItemData($taskKey);
    $itemCount = $itemData['count'];
    $items = $itemData['items'];
    $renderCount = min(\App\Models\Project::PPIC_MULTI_ITEM_LIMIT, max($itemCount, count($items)));
    $average = $project->taskProgressValue($taskKey);
    $baseWeight = $project->divisionBase($division)[$taskKey];
    $activeWeight = $project->activeTasks($division)[$taskKey] ?? $baseWeight;
    $itemLabel = $taskKey === 'task_surat_jalan' ? 'Surat Jalan ke ' : 'PR ke ';
@endphp
<div class="col-md-4 {{ $visible ? '' : 'd-none' }}"
     data-div-task="{{ $taskKey }}"
     data-task-sort-card="{{ $taskKey }}"
     data-division="{{ $division }}"
     data-ppic-multi-card="{{ $taskKey }}"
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

        <input type="hidden"
               class="progress-input"
               id="{{ $taskKey }}"
               name="progress_{{ $taskKey }}"
               data-weight="{{ round($activeWeight, 4) }}"
               data-division="{{ $division }}"
               value="{{ $average }}">

        <div class="mb-2">
            <label class="form-label-custom" for="{{ $taskKey }}_item_count">Jumlah item</label>
            <input type="number"
                   min="1"
                   max="{{ \App\Models\Project::PPIC_MULTI_ITEM_LIMIT }}"
                   step="1"
                   class="form-control form-control-sm ppic-item-count"
                   id="{{ $taskKey }}_item_count"
                   name="ppic_items[{{ $taskKey }}][count]"
                   value="{{ $itemCount }}"
                   {{ !$canEdit ? 'disabled' : '' }}>
        </div>

        @if($itemCount > 1)
            <div class="small fw-semibold text-primary mb-2 ppic-item-average">
                Rata-rata: <span>{{ number_format($average, 2, ',', '.') }}%</span>
            </div>
        @else
            <div class="small fw-semibold text-primary mb-2 ppic-item-average d-none">
                Rata-rata: <span>{{ number_format($average, 2, ',', '.') }}%</span>
            </div>
        @endif

        <div class="dropdown mb-2 ppic-item-dropdown {{ $itemCount > 1 ? '' : 'd-none' }}">
            <button class="btn btn-sm btn-outline-secondary w-100 dropdown-toggle ppic-item-select"
                    type="button"
                    data-bs-toggle="dropdown"
                    aria-expanded="false"
                    {{ !$canEdit ? 'disabled' : '' }}>
                {{ $itemLabel }}1
            </button>
            <ul class="dropdown-menu shadow border-0 w-100 ppic-item-options">
                @for($index = 0; $index < $itemCount; $index++)
                    <li>
                        <button class="dropdown-item ppic-item-option {{ $index === 0 ? 'active' : '' }}"
                                type="button"
                                data-item-index="{{ $index }}">{{ $itemLabel }}{{ $index + 1 }}</button>
                    </li>
                @endfor
            </ul>
        </div>

        @include('projects.partials.task-late', ['taskKey' => $taskKey])

        <div class="ppic-item-list">
            @for($index = 0; $index < $renderCount; $index++)
                @php
                    $item = $items[$index] ?? ['progress' => 0, 'start_date' => null, 'due_date' => null, 'last_update' => null];
                @endphp
                <div class="ppic-item-pane {{ $index === 0 ? '' : 'd-none' }}"
                     data-item-index="{{ $index }}"
                     @if($index >= $itemCount) hidden @endif>
                    <div class="small fw-semibold mb-2">{{ $itemLabel }}{{ $index + 1 }}</div>
                    <div class="progress-input-group mb-2">
                        <input type="number"
                               min="0"
                               max="100"
                               step="1"
                               inputmode="numeric"
                               class="form-control form-control-sm ppic-item-progress"
                               name="ppic_items[{{ $taskKey }}][items][{{ $index }}][progress]"
                               value="{{ $item['progress'] }}"
                               {{ !$canEdit || $index >= $itemCount ? 'disabled' : '' }}>
                        <span class="progress-input-suffix">%</span>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label-custom">Start Date</label>
                            <input type="date"
                                   name="ppic_items[{{ $taskKey }}][items][{{ $index }}][start_date]"
                                   class="form-control-custom form-control-sm"
                                   value="{{ $item['start_date'] }}"
                                   {{ !$canEdit || $index >= $itemCount ? 'disabled' : '' }}>
                        </div>
                        <div class="col-6">
                            <label class="form-label-custom">Due Date</label>
                            <input type="date"
                                   name="ppic_items[{{ $taskKey }}][items][{{ $index }}][due_date]"
                                   class="form-control-custom form-control-sm"
                                   value="{{ $item['due_date'] }}"
                                   {{ !$canEdit || $index >= $itemCount ? 'disabled' : '' }}>
                        </div>
                        <div class="col-6">
                            <label class="form-label-custom">Tanggal Update</label>
                            <input type="date"
                                   name="ppic_items[{{ $taskKey }}][items][{{ $index }}][last_update]"
                                   class="form-control-custom form-control-sm"
                                   value="{{ $item['last_update'] }}"
                                   {{ !$canEdit || $index >= $itemCount ? 'disabled' : '' }}>
                        </div>
                    </div>
                </div>
            @endfor
        </div>

        @if($canEdit)
            <template class="ppic-item-template">
                <div class="ppic-item-pane d-none" data-item-index="__INDEX__" hidden>
                    <div class="small fw-semibold mb-2">{{ $itemLabel }}<span class="ppic-item-number"></span></div>
                    <div class="progress-input-group mb-2">
                        <input type="number" min="0" max="100" step="1" inputmode="numeric"
                               class="form-control form-control-sm ppic-item-progress"
                               name="ppic_items[{{ $taskKey }}][items][__INDEX__][progress]" value="0" disabled>
                        <span class="progress-input-suffix">%</span>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label-custom">Start Date</label>
                            <input type="date" name="ppic_items[{{ $taskKey }}][items][__INDEX__][start_date]"
                                   class="form-control-custom form-control-sm" disabled>
                        </div>
                        <div class="col-6">
                            <label class="form-label-custom">Due Date</label>
                            <input type="date" name="ppic_items[{{ $taskKey }}][items][__INDEX__][due_date]"
                                   class="form-control-custom form-control-sm" disabled>
                        </div>
                        <div class="col-6">
                            <label class="form-label-custom">Tanggal Update</label>
                            <input type="date" name="ppic_items[{{ $taskKey }}][items][__INDEX__][last_update]"
                                   class="form-control-custom form-control-sm" disabled>
                        </div>
                    </div>
                </div>
            </template>
        @endif
    </div>
</div>
