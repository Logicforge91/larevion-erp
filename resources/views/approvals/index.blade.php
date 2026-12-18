@extends('layouts.edunexa')

@section('title', 'Approval requests')
@section('module-class', 'management-page approvals-page')

@section('content')
<div class="main-panel">
    <div class="management-content" id="main-content" tabindex="-1">
        <x-ui.breadcrumb :items="['Dashboard' => \App\Support\WorkspaceRegistry::dashboardUrlForCurrentUser(), 'Approval requests' => null]" />
        <section class="management-heading">
            <div><p class="eyebrow">Operations</p><h1>Approval requests</h1><p>Review requests assigned to your current role and track the next action in each workflow.</p></div>
        </section>
        @include('super-admin.partials.feedback')
        <section class="module-card super-admin-listing">
            <div class="module-card__heading"><div><h2>Pending approvals</h2><p>{{ $requests->count() }} request(s) currently visible to you.</p></div><span class="listing-live-indicator"><span></span> Live queue</span></div>
            <div class="super-admin-table-wrap">
                <table class="data-table super-admin-table">
                    <thead><tr><th>Request</th><th>Workflow</th><th>Current stage</th><th>Requested by</th><th>Submitted</th><th>Action</th></tr></thead>
                    <tbody>
                    @forelse ($requests as $approvalRequest)
                        @php($canAct = app(\App\Services\ApprovalWorkflowService::class)->canAct(auth()->user(), $approvalRequest))
                        <tr>
                            <td><strong>{{ class_basename((string) $approvalRequest->subject_type) }} #{{ $approvalRequest->subject_id }}</strong><small>{{ ucfirst((string) data_get($approvalRequest->context, 'module', 'approval')) }}</small></td>
                            <td>{{ $approvalRequest->workflow?->name ?: '—' }}</td>
                            <td>{{ $approvalRequest->currentStage?->name ?: 'Completed' }}</td>
                            <td>{{ $approvalRequest->requester?->name ?: 'System' }}</td>
                            <td>{{ $approvalRequest->submitted_at?->diffForHumans() ?: '—' }}</td>
                            <td>
                                @if ($canAct)
                                    <div class="operations-row-actions operations-row-actions--stacked">
                                        <form method="POST" action="{{ route('approval-requests.action', ['approvalRequest' => $approvalRequest->id]) }}">@csrf<input type="hidden" name="action" value="approve"><button class="operations-row-button" type="submit">Approve</button></form>
                                        <form method="POST" action="{{ route('approval-requests.action', ['approvalRequest' => $approvalRequest->id]) }}">@csrf<input type="hidden" name="action" value="return"><input class="tenant-suspension-reason" type="text" name="comment" maxlength="4000" placeholder="Comment for return" required><button class="operations-row-button" type="submit">Return</button></form>
                                        <form method="POST" action="{{ route('approval-requests.action', ['approvalRequest' => $approvalRequest->id]) }}" data-confirm="Reject this approval request?">@csrf<input type="hidden" name="action" value="reject"><input class="tenant-suspension-reason" type="text" name="comment" maxlength="4000" placeholder="Reason for rejection" required><button class="operations-row-button operations-row-button--danger" type="submit">Reject</button></form>
                                    </div>
                                @else
                                    <span class="text-sm text-[var(--ui-muted)]">View only</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="listing-empty"><strong>No pending approvals</strong><span>New requests assigned to you will appear here.</span></div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
@endsection
