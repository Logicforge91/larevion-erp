@props([
    'columns' => [],
    'data' => [],
    'striped' => true,
    'hover' => true,
    'bordered' => true,
    'compact' => false,
    'sortable' => false,
    'sortColumn' => null,
    'sortDirection' => 'asc',
    'emptyMessage' => 'No data available',
    'emptyIcon' => 'inbox',
    'rowKey' => 'id',
    'actions' => null,
    'checkboxes' => false,
    'checkboxName' => 'selected',
    'selected' => [],
    'bulkActions' => [],
])

<?php
$classes = [
    'ui-table-wrap',
    'ex-table-wrap',
    $bordered ? '' : 'ex-table-no-border',
    $compact ? 'ex-table-compact' : '',
];

$attributes = $attributes->except(['class'])->merge(
    ['class' => implode(' ', array_filter($classes))]
);
?>

<div {{ $attributes }} data-cc-bulk-scope>
    @if(count($data) > 0)
        <table class="ui-table ex-table">
            <thead>
                <tr>
                    @if($checkboxes)
                        <th scope="col" class="ex-table-col-checkbox" style="width: 48px;">
                            <label class="ex-checkbox-label">
                                <input type="checkbox" class="ex-checkbox-input ex-checkbox-sm ex-table-select-all" aria-label="Select all rows">
                                <span class="ex-checkbox-box"><svg class="ex-checkbox-check" aria-hidden="true"><use href="#icon-check"/></svg></span>
                            </label>
                        </th>
                    @endif
                    @foreach($columns as $column)
                        <th scope="col" class="{{ $column['class'] ?? '' }}" @if($sortColumn === ($column['key'] ?? null)) aria-sort="{{ $sortDirection === 'desc' ? 'descending' : 'ascending' }}" @endif @if(!empty($column['width'])) style="width: {{ $column['width'] }}" @endif @if(!empty($column['nowrap'])) data-nowrap @endif>
                            @if($sortable && isset($column['sortable']) && $column['sortable'])
                                <a href="#" class="ex-table-sort" data-sort="{{ $column['key'] }}" data-direction="{{ $sortColumn === $column['key'] && $sortDirection === 'asc' ? 'desc' : 'asc' }}">
                                    {{ $column['label'] }}
                                    <svg class="icon icon-sm ex-table-sort-icon" aria-hidden="true">
                                        @if($sortColumn === $column['key'])
                                            <use href="#icon-{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}"/>
                                        @else
                                            <use href="#icon-sort"/>
                                        @endif
                                    </svg>
                                </a>
                            @else
                                {{ $column['label'] }}
                            @endif
                        </th>
                    @endforeach
                    @if($actions)
                        <th scope="col" class="ex-table-col-actions" style="width: 1px; white-space: nowrap;">{{ $actions['label'] ?? 'Actions' }}</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach($data as $row)
                    <tr class="{{ $row['class'] ?? '' }}" data-row-key="{{ $row[$rowKey] ?? $loop->index }}">
                        @if($checkboxes)
                            <td class="ex-table-col-checkbox">
                                <label class="ex-checkbox-label">
                                    <input type="checkbox" class="ex-checkbox-input ex-checkbox-sm ex-table-row-checkbox" name="{{ $checkboxName }}[]" value="{{ $row[$rowKey] }}" {{ in_array($row[$rowKey], (array)$selected) ? 'checked' : '' }} aria-label="Select row {{ $row[$rowKey] ?? $loop->iteration }}">
                                    <span class="ex-checkbox-box"><svg class="ex-checkbox-check" aria-hidden="true"><use href="#icon-check"/></svg></span>
                                </label>
                            </td>
                        @endif
                        @foreach($columns as $column)
                            <td class="{{ $column['class'] ?? '' }}" @if(!empty($column['nowrap'])) data-nowrap @endif>
                                @php
                                    $value = data_get($row, $column['key']);
                                    $display = $column['format'] ?? fn($v) => $v;
                                    $formatted = $display($value, $row);
                                @endphp
                                @if(!empty($column['badge']))
                                    <x-ui.badge :variant="$column['badge']['variant']($value, $row) ?? 'default'" :dot="$column['badge']['dot'] ?? false" :icon="$column['badge']['icon'] ?? null">{{ $formatted }}</x-ui.badge>
                                @elseif(!empty($column['icon']))
                                    <span class="ex-table-cell-icon"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $column['icon'] }}"/></svg></span>
                                    <span>{{ $formatted }}</span>
                                @else
                                    {{ $formatted }}
                                @endif
                            </td>
                        @endforeach
                        @if($actions)
                            <td class="ex-table-col-actions">
                                <div class="ex-table-actions">
                                    @foreach($actions['items'] as $action)
                                        @php
                                            $actionHref = $action['href']($row);
                                            $actionIcon = $action['icon'] ?? 'settings';
                                            $actionLabel = $action['label']($row) ?? $action['label'] ?? 'Action';
                                            $actionClass = $action['class'] ?? '';
                                            $actionConfirm = $action['confirm'] ?? null;
                                        @endphp
                                        <a href="{{ $actionHref }}" class="ex-icon-btn {{ $actionClass }}" aria-label="{{ $actionLabel }}" @if($actionConfirm) data-confirm="{{ $actionConfirm }}" @endif title="{{ $actionLabel }}">
                                            <svg class="icon" aria-hidden="true"><use href="#icon-{{ $actionIcon }}"/></svg>
                                        </a>
                                    @endforeach
                                </div>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if($checkboxes && !empty($bulkActions))
            <x-ui.bulk-bar :actions="$bulkActions" />
        @endif
    @else
        <x-ui.empty-state :icon="$emptyIcon" :title="$emptyMessage" />
    @endif
</div>
