@extends('layouts.edunexa')

@section('title', 'Import center')

@section('module-class', 'management-page import-center-page')

@section('content')
    @php
        $batchErrors = $selectedBatch?->validation_errors ?? [];
        $batchTask = $selectedBatch?->task;
        $batchMapping = $selectedBatch?->mapping ?? [];
        $batchHeaders = $selectedBatch?->headers ?? [];
        $batchRows = $selectedBatch?->rows ?? [];
    @endphp

    <div class="main-panel">
        <div class="management-content import-center" id="main-content" tabindex="-1">
            <x-ui.breadcrumb :items="['Workspace' => \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser(), 'Import center' => null]" />

            @if (session('status'))
                <div class="import-center-alert import-center-alert--success" role="status">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="import-center-alert import-center-alert--error" role="alert">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="import-center-alert import-center-alert--error" role="alert">{{ $errors->first() }}</div>
            @endif

            <x-ui.page-header
                id="import-center-title"
                title="Import center"
                description="Upload Excel or CSV data, preview the rows, map columns, validate errors, and queue a safe asynchronous import."
                help="Files are limited to 1,000 data rows per batch. Every batch is scoped to your current tenant and school workspace."
            >
                <x-slot name="actions">
                    <a class="ui-button ui-button--outline" href="{{ route('dashboard') }}"><svg class="ui-icon" aria-hidden="true"><use href="#icon-arrow-left"/></svg>Back to dashboard</a>
                </x-slot>
            </x-ui.page-header>

            <div class="import-center-grid">
                <section class="module-card import-center-card" aria-labelledby="new-import-title">
                    <div class="module-card__heading">
                        <div>
                            <span class="import-center-kicker">Step 1</span>
                            <h2 id="new-import-title">Upload a file</h2>
                            <p>Start with a CSV, TXT, or XLSX file. The first row is treated as the header row.</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('import-center.preview') }}" enctype="multipart/form-data" class="import-center-form" data-import-upload-form data-module-options='@json($moduleOptions)'>
                        @csrf
                        <div class="import-center-form-grid">
                            <label>
                                <span>Import target</span>
                                <select name="target" required data-import-target>
                                    <option value="">Choose a target</option>
                                    @foreach ($targets as $target => $label)
                                        <option value="{{ $target }}" @selected(old('target') === $target)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="import-center-destination" data-import-destination>
                                <span>Destination module</span>
                                <select name="module" data-import-module>
                                    <option value="">Choose a module</option>
                                    @foreach ($moduleOptions as $module => $moduleOption)
                                        <option value="{{ $module }}" @selected(old('module') === $module)>{{ $moduleOption['label'] }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="import-center-destination" data-import-destination>
                                <span>Destination screen</span>
                                <select name="screen" data-import-screen>
                                    <option value="">Choose a screen</option>
                                </select>
                            </label>
                        </div>

                        <div class="import-center-file" data-import-dropzone>
                            <svg class="ui-icon" aria-hidden="true"><use href="#icon-upload"/></svg>
                            <div>
                                <strong>Choose an Excel or CSV file</strong>
                                <span data-import-file-name>CSV, TXT, or XLSX · maximum 10 MB</span>
                            </div>
                            <label class="ui-button ui-button--outline">Browse file<input type="file" name="file" accept=".csv,.txt,.xlsx" required data-import-file></label>
                        </div>

                        <div class="import-center-form-footer">
                            <span>Rows are validated again inside the queue worker before they are written.</span>
                            <button class="ui-button ui-button--primary" type="submit" data-import-upload-submit><svg class="ui-icon" aria-hidden="true"><use href="#icon-arrow-right"/></svg>Preview rows</button>
                        </div>
                    </form>
                </section>

                <aside class="module-card import-center-card import-center-guide" aria-labelledby="import-guide-title">
                    <span class="import-center-kicker">How it works</span>
                    <h2 id="import-guide-title">A reviewable import flow</h2>
                    <ol>
                        <li><strong>Preview</strong><span>See headers and sample rows before anything is changed.</span></li>
                        <li><strong>Map</strong><span>Connect your file columns to the fields in the selected target.</span></li>
                        <li><strong>Validate</strong><span>Required fields, dates, IDs, emails, and statuses are checked.</span></li>
                        <li><strong>Queue</strong><span>Processing happens in the background with progress and row-level results.</span></li>
                    </ol>
                </aside>
            </div>

            @if ($selectedBatch)
                <section class="module-card import-center-card import-center-review" aria-labelledby="review-import-title" data-import-review @if ($batchTask && in_array($batchTask->status, ['queued', 'running'], true)) data-import-task-url="{{ route('api.v1.background-tasks.show', ['task' => $batchTask->getKey()]) }}" data-import-reload-url="{{ route('import-center.index', ['batch' => $selectedBatch->getKey()]) }}" @endif>
                    <div class="module-card__heading import-center-review-heading">
                        <div>
                            <span class="import-center-kicker">Step 2–4</span>
                            <h2 id="review-import-title">Review {{ $selectedBatch->original_name }}</h2>
                            <p>{{ $targets[$selectedBatch->target] ?? ucfirst(str_replace('_', ' ', $selectedBatch->target)) }} · {{ number_format($selectedBatch->total_rows) }} data rows · {{ number_format($selectedBatch->valid_rows) }} currently valid</p>
                        </div>
                        <span class="import-center-status import-center-status--{{ $selectedBatch->status }}">{{ ucfirst($selectedBatch->status) }}</span>
                    </div>

                    @if ($batchTask)
                        <div class="import-center-task" data-import-task-status>
                            <x-ui.progress
                                :value="(int) $batchTask->progress"
                                :label="'Background task: '.ucfirst($batchTask->status)"
                                :message="$batchTask->message ?: 'The queue worker will update progress here.'"
                            />
                        </div>
                        @if ($batchTask->status === 'completed' && is_array($batchTask->result))
                            <div class="import-center-result"><strong>{{ number_format((int) ($batchTask->result['created'] ?? 0)) }} rows imported</strong><span>{{ count($batchTask->result['errors'] ?? []) }} row errors retained for review.</span></div>
                        @elseif ($batchTask->status === 'failed')
                            <div class="import-center-alert import-center-alert--error">{{ $batchTask->error ?: 'The background import failed.' }}</div>
                        @endif
                    @endif

                    @if ($batchErrors !== [] && ! in_array($selectedBatch->status, ['draft', 'failed'], true))
                        <div class="import-center-validation" role="alert">
                            <div><strong>{{ count($batchErrors) }} row issue(s) retained</strong><span>These rows were skipped and remain available in the batch result for correction.</span></div>
                            <ul>@foreach (array_slice($batchErrors, 0, 12) as $error)<li>{{ $error['row'] ? 'Row '.$error['row'].': ' : '' }}{{ $error['message'] }}</li>@endforeach</ul>
                            @if (count($batchErrors) > 12)<small>Showing the first 12 issues.</small>@endif
                        </div>
                    @endif

                    @if ($selectedBatch->status === 'draft' || $selectedBatch->status === 'failed')
                        <form method="POST" action="{{ route('import-center.process', ['batch' => $selectedBatch->getKey()]) }}" class="import-center-mapping-form">
                            @csrf
                            <div class="import-center-section-heading">
                                <div><h3>Map file columns</h3><p>Required fields are marked. Select Ignore for optional source columns you do not have.</p></div>
                                <span>{{ count($batchHeaders) }} source columns</span>
                            </div>
                            <div class="import-center-mapping-table-wrap">
                                <table class="data-table import-center-mapping-table">
                                    <thead><tr><th>Target field</th><th>Source column</th><th>Sample</th></tr></thead>
                                    <tbody>
                                        @foreach ($columns as $field => $definition)
                                            <tr>
                                                <td><strong>{{ $definition['label'] }}</strong>@if ($definition['required']) <span class="import-center-required">Required</span>@endif<span>{{ $definition['help'] }}</span></td>
                                                <td><select name="mapping[{{ $field }}]" @required($definition['required'])><option value="__ignore__">Ignore</option>@foreach ($batchHeaders as $header)<option value="{{ $header }}" @selected(($batchMapping[$field] ?? ($field === $header ? $field : null)) === $header)>{{ $header }}</option>@endforeach</select></td>
                                                <td class="import-center-sample">@php $source = $batchMapping[$field] ?? ($field === ($batchHeaders[0] ?? null) ? $field : null); @endphp{{ $source && isset($batchRows[0]) ? ($batchRows[0][$source] ?? '—') : '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @if ($batchErrors !== [])
                                <div class="import-center-validation" role="alert">
                                    <div><strong>{{ count($batchErrors) }} validation issue(s) found</strong><span>Valid rows can still be queued; invalid rows will be skipped and included in the task result.</span></div>
                                    <ul>@foreach (array_slice($batchErrors, 0, 12) as $error)<li>{{ $error['row'] ? 'Row '.$error['row'].': ' : '' }}{{ $error['message'] }}</li>@endforeach</ul>
                                    @if (count($batchErrors) > 12)<small>Showing the first 12 issues.</small>@endif
                                </div>
                            @endif
                            <div class="import-center-form-footer">
                                <span>Rows that fail validation stay untouched.</span>
                                <div class="import-center-actions"><button class="ui-button ui-button--quiet" type="submit" formaction="{{ route('import-center.destroy', ['batch' => $selectedBatch->getKey()]) }}" formmethod="POST" name="_method" value="DELETE" onclick="return confirm('Discard this import draft?')">Discard</button><button class="ui-button ui-button--primary" type="submit" data-import-queue-submit>Queue import</button></div>
                            </div>
                        </form>
                    @endif

                    <div class="import-center-section-heading import-center-preview-heading"><div><h3>Row preview</h3><p>Showing up to 10 rows from the uploaded file.</p></div></div>
                    <div class="import-center-preview-table-wrap">
                        <table class="data-table import-center-preview-table">
                            <thead><tr><th>#</th>@foreach ($batchHeaders as $header)<th>{{ $header }}</th>@endforeach</tr></thead>
                            <tbody>@forelse (array_slice($batchRows, 0, 10) as $rowIndex => $row)<tr><td>{{ $rowIndex + 2 }}</td>@foreach ($batchHeaders as $header)<td>{{ $row[$header] ?? '—' }}</td>@endforeach</tr>@empty<tr><td colspan="{{ count($batchHeaders) + 1 }}">No data rows were found.</td></tr>@endforelse</tbody>
                        </table>
                    </div>
                </section>
            @endif

            <section class="module-card import-center-card" aria-labelledby="recent-imports-title">
                <div class="module-card__heading"><div><span class="import-center-kicker">History</span><h2 id="recent-imports-title">Recent imports</h2><p>Only batches created in your current tenant and user scope are shown.</p></div></div>
                <div class="import-center-history-wrap">
                    <table class="data-table import-center-history-table">
                        <thead><tr><th>File</th><th>Target</th><th>Status</th><th>Rows</th><th>Created</th><th></th></tr></thead>
                        <tbody>@forelse ($recentBatches as $recentBatch)<tr><td><strong>{{ $recentBatch->original_name }}</strong><span>{{ $recentBatch->module && $recentBatch->screen ? $recentBatch->module.' / '.$recentBatch->screen : 'School workspace' }}</span></td><td>{{ $targets[$recentBatch->target] ?? ucfirst(str_replace('_', ' ', $recentBatch->target)) }}</td><td><span class="import-center-status import-center-status--{{ $recentBatch->status }}">{{ ucfirst($recentBatch->status) }}</span></td><td>{{ number_format($recentBatch->total_rows) }}</td><td>{{ $recentBatch->created_at?->diffForHumans() }}</td><td><a class="import-center-link" href="{{ route('import-center.index', ['batch' => $recentBatch->getKey()]) }}">Open</a></td></tr>@empty<tr><td colspan="6">No imports yet. Upload your first file above.</td></tr>@endforelse</tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
@endsection

@push('vite')
    @if ($hasViteAssets)
        @vite(['resources/js/import-center.js'])
    @endif
@endpush
