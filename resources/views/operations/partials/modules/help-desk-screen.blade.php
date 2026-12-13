@php
    $hdTickets = $hdTickets ?? collect();
    $hdReplies = $hdReplies ?? collect();
    $hdAttachments = $hdAttachments ?? collect();
    $hdUsers = $hdUsers ?? collect();
    $hdCategories = ['general', 'admissions', 'fees', 'academics', 'transport', 'hostel', 'it', 'facilities', 'hr'];
@endphp

@if ($screen === 'create-ticket')
<section class="module-card operations-form-card" id="help-desk-create-ticket-form">
    <div class="module-card__heading"><div><h2>Create ticket</h2><p>Tickets are numbered per school and start as open.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.help-desk.tickets.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Subject</span><input name="subject" value="{{ old('subject') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Category</span><input name="category" value="{{ old('category', 'general') }}" maxlength="60" list="hd-categories"></label>
            <datalist id="hd-categories">@foreach($hdCategories as $category)<option value="{{ $category }}">@endforeach</datalist>
            <label class="operations-field"><span>Priority</span><select name="priority">@foreach(\App\Models\SupportTicket::PRIORITIES as $priority)<option value="{{ $priority }}" @selected(old('priority', 'normal') === $priority)>{{ ucfirst($priority) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Requester</span><select name="requester_id"><option value="">Me</option>@foreach($hdUsers as $user)<option value="{{ $user->id }}" @selected((string) old('requester_id') === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Assignee</span><select name="assignee_id"><option value="">Unassigned</option>@foreach($hdUsers as $user)<option value="{{ $user->id }}" @selected((string) old('assignee_id') === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
            <label class="operations-field operations-field--wide"><span>Description</span><textarea name="description" rows="4" maxlength="10000" required>{{ old('description') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>A ticket number is assigned automatically on creation.</span><button class="ui-button ui-button--primary" type="submit">Create ticket</button></div>
    </form>
</section>
@endif

@if ($screen === 'tickets')
<section class="module-card operations-list-card" id="help-desk-tickets-form">
    <div class="module-card__heading"><div><h2>Ticket list</h2><p>{{ $hdTickets->count() }} tickets on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Ticket</th><th>People</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($hdTickets as $ticket)
            <tr>
                <td><strong>{{ $ticket->ticket_number ?: 'Ticket #'.$ticket->id }}</strong><small>{{ $ticket->subject }} · {{ ucfirst($ticket->category) }}/{{ ucfirst($ticket->priority) }}</small></td>
                <td>Requester: {{ $ticket->requester?->name ?: '—' }}<small>Assignee: {{ $ticket->assignee?->name ?: 'Unassigned' }} · {{ $ticket->replies_count }} replies · {{ $ticket->attachments_count }} files</small></td>
                <td>{{ ucfirst(str_replace('_', ' ', $ticket->status) ) }}<small>{{ $ticket->last_reply_at?->format('d M Y H:i') ?: '' }}</small></td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.help-desk.tickets.update', ['ticket' => $ticket->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Subject<input name="subject" value="{{ $ticket->subject }}" maxlength="180" required></label>
                            <label>Category<input name="category" value="{{ $ticket->category }}" maxlength="60" list="hd-categories"></label>
                            <label>Priority<select name="priority">@foreach(\App\Models\SupportTicket::PRIORITIES as $priority)<option value="{{ $priority }}" @selected($ticket->priority === $priority)>{{ ucfirst($priority) }}</option>@endforeach</select></label>
                            <label>Assignee<select name="assignee_id"><option value="">Unassigned</option>@foreach($hdUsers as $user)<option value="{{ $user->id }}" @selected((string) $ticket->assignee_id === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
                            <label>Description<textarea name="description" rows="3" maxlength="10000" required>{{ $ticket->description }}</textarea></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                    <details class="operations-record-menu"><summary class="operations-row-button">Assign</summary>
                        <form method="POST" action="{{ route('school-admin.help-desk.tickets.assign', ['ticket' => $ticket->id]) }}" class="operations-record-edit">@csrf
                            <label>Assignee<select name="assignee_id"><option value="">Unassigned</option>@foreach($hdUsers as $user)<option value="{{ $user->id }}" @selected((string) $ticket->assignee_id === (string) $user->id)>{{ $user->name }}</option>@endforeach</select></label>
                            <button class="ui-button ui-button--primary" type="submit">Update assignee</button>
                        </form>
                    </details>
                    <details class="operations-record-menu"><summary class="operations-row-button">Status</summary>
                        <form method="POST" action="{{ route('school-admin.help-desk.tickets.status', ['ticket' => $ticket->id]) }}" class="operations-record-edit">@csrf
                            <label>Move to<select name="status">@foreach(\App\Models\SupportTicket::STATUSES as $status)<option value="{{ $status }}" @disabled($status === $ticket->status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
                            <label>Resolution notes<textarea name="resolution_notes" rows="2" maxlength="5000">{{ $ticket->resolution_notes }}</textarea></label>
                            <button class="ui-button ui-button--primary" type="submit">Update status</button>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('school-admin.help-desk.tickets.destroy', ['ticket' => $ticket->id]) }}" data-confirm-title="Delete this ticket?" data-confirm="This permanently removes {{ $ticket->ticket_number ?: 'this ticket' }} with its replies and attachments." data-confirm-action="Delete ticket" data-confirm-danger="true" class="operations-inline-form">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No tickets</strong><span>Create the first ticket from the Create ticket screen.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'replies')
<section class="module-card operations-list-card" id="help-desk-replies-form">
    <div class="module-card__heading"><div><h2>Conversations</h2><p>Reply on any open ticket; replying to a resolved ticket reopens it for follow-up.</p></div></div>
    @forelse($hdTickets->take(20) as $ticket)
        <article class="operations-record-block">
            <h3>{{ $ticket->ticket_number ?: 'Ticket #'.$ticket->id }} · {{ $ticket->subject }}</h3>
            <p>{{ $ticket->description }}</p>
            @foreach($ticket->replies->sortBy('created_at') as $reply)
                <div class="operations-reply"><strong>{{ $reply->author?->name }}</strong> <span>{{ $reply->created_at?->format('d M Y H:i') }}{{ $reply->is_internal ? ' · Internal note' : '' }}</span><p>{{ $reply->body }}</p></div>
            @endforeach
            @if($ticket->status !== 'closed')
                <form method="POST" action="{{ route('school-admin.help-desk.replies.store', ['ticket' => $ticket->id]) }}" class="operations-form">
                    @csrf
                    <div class="operations-field-grid">
                        <label class="operations-field operations-field--wide"><span>Reply</span><textarea name="body" rows="2" maxlength="10000" required></textarea></label>
                        <label class="operations-field"><span>Visibility</span><select name="is_internal"><option value="0">Visible to requester</option><option value="1">Internal note</option></select></label>
                    </div>
                    <div class="operations-form-footer"><span>{{ $ticket->replies_count }} replies so far.</span><button class="ui-button ui-button--primary" type="submit">Add reply</button></div>
                </form>
            @else
                <p>Ticket is closed. Reopen it from the Ticket list before replying.</p>
            @endif
        </article>
    @empty
        <div class="operations-empty"><strong>No tickets</strong><span>Create a ticket first; replies will appear here.</span></div>
    @endforelse
</section>
@endif

@if ($screen === 'attachments')
<section class="module-card operations-list-card" id="help-desk-attachments-form">
    <div class="module-card__heading"><div><h2>Attachments</h2><p>{{ $hdAttachments->count() }} files attached to tickets.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>File</th><th>Ticket</th><th>Uploaded</th><th>Attach to</th></tr></thead><tbody>
        @forelse($hdAttachments as $attachment)
            <tr>
                <td><strong>{{ $attachment->file_name }}</strong><small>{{ $attachment->mime_type ?: '—' }} · {{ $attachment->size ? number_format($attachment->size).' bytes' : '' }}</small></td>
                <td>{{ $attachment->ticket?->ticket_number ?: 'Ticket' }}<small>{{ $attachment->ticket?->subject }}</small></td>
                <td>{{ $attachment->created_at?->format('d M Y H:i') }}<small>{{ $attachment->uploader?->name ?: '—' }}</small></td>
                <td>
                    <form method="POST" enctype="multipart/form-data" action="{{ route('school-admin.help-desk.attachments.store', ['ticket' => $attachment->support_ticket_id]) }}" class="operations-inline-form">@csrf<input type="file" name="file" required><button class="operations-row-button" type="submit">Add file</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No attachments</strong><span>Attach files from any ticket below.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
    @foreach($hdTickets->where('status', '!=', 'closed')->take(20) as $ticket)
        <form method="POST" enctype="multipart/form-data" action="{{ route('school-admin.help-desk.attachments.store', ['ticket' => $ticket->id]) }}" class="operations-form">
            @csrf
            <div class="operations-field-grid">
                <label class="operations-field operations-field--wide"><span>File for {{ $ticket->ticket_number ?: 'Ticket #'.$ticket->id }} · {{ $ticket->subject }}</span><input type="file" name="file" required></label>
            </div>
            <div class="operations-form-footer"><span>Maximum 10 MB per file.</span><button class="ui-button ui-button--primary" type="submit">Attach file</button></div>
        </form>
    @endforeach
</section>
@endif

@if ($screen === 'resolution')
<section class="module-card operations-list-card" id="help-desk-resolution-form">
    <div class="module-card__heading"><div><h2>Resolution workflow</h2><p>Resolving requires notes; closed tickets can be reopened.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Ticket</th><th>Outcome</th><th>Status</th><th>Resolve</th></tr></thead><tbody>
        @forelse($hdTickets as $ticket)
            <tr>
                <td><strong>{{ $ticket->ticket_number ?: 'Ticket #'.$ticket->id }}</strong><small>{{ $ticket->subject }}</small></td>
                <td>{{ $ticket->resolution_notes ?: '—' }}<small>{{ $ticket->resolved_at?->format('d M Y H:i') ? 'Resolved '.$ticket->resolved_at->format('d M Y H:i') : ($ticket->closed_at?->format('d M Y H:i') ? 'Closed '.$ticket->closed_at->format('d M Y H:i') : '') }}</small></td>
                <td>{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Move</summary>
                        <form method="POST" action="{{ route('school-admin.help-desk.tickets.status', ['ticket' => $ticket->id]) }}" class="operations-record-edit">@csrf
                            <label>Move to<select name="status">@foreach(\App\Models\SupportTicket::STATUSES as $status)<option value="{{ $status }}" @disabled($status === $ticket->status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
                            <label>Resolution notes<textarea name="resolution_notes" rows="2" maxlength="5000">{{ $ticket->resolution_notes }}</textarea></label>
                            <button class="ui-button ui-button--primary" type="submit">Update status</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No tickets</strong><span>Resolution tracking starts once tickets exist.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif
