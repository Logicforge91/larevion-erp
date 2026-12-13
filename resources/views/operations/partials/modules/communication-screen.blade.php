@php
    $commAnnouncements = $commAnnouncements ?? collect();
    $commTemplates = $commTemplates ?? collect();
    $commMessages = $commMessages ?? collect();
    $commDeliveries = $commDeliveries ?? collect();
    $commInbox = $commInbox ?? collect();
    $commPreviews = $commPreviews ?? [];
@endphp

@if ($screen === 'announcements')
<section class="module-card operations-form-card" id="communication-announcements-form">
    <div class="module-card__heading"><div><h2>Compose announcement</h2><p>Drafts can be published when ready; publishing stamps the publish time.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.communication.announcements.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Title</span><input name="title" value="{{ old('title') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Audience</span><select name="audience">@foreach(\App\Models\Announcement::AUDIENCES as $audience)<option value="{{ $audience }}" @selected(old('audience', 'all') === $audience)>{{ ucfirst($audience) }} ({{ $commPreviews[$audience]['total'] ?? 0 }} recipients)</option>@endforeach</select></label>
            <label class="operations-field"><span>Status</span><select name="status"><option value="draft">Draft</option><option value="published" @selected(old('status') === 'published')>Publish now</option></select></label>
            <label class="operations-field operations-field--wide"><span>Body</span><textarea name="body" rows="4" maxlength="10000" required>{{ old('body') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Audience counts reflect active students, parents and staff.</span><button class="ui-button ui-button--primary" type="submit">Save announcement</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Announcements</h2><p>{{ $commAnnouncements->count() }} announcements on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Announcement</th><th>Audience</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($commAnnouncements as $announcement)
            <tr>
                <td><strong>{{ $announcement->title }}</strong><small>{{ $announcement->published_at ? 'Published '.$announcement->published_at->format('d M Y') : 'Not published' }}</small></td>
                <td>{{ ucfirst($announcement->audience) }} ({{ $commPreviews[$announcement->audience]['total'] ?? 0 }})</td>
                <td>{{ ucfirst($announcement->status) }}</td>
                <td>
                    @if ($announcement->status === \App\Models\Announcement::STATUS_DRAFT)
                        <form method="POST" action="{{ route('school-admin.communication.announcements.publish', ['announcement' => $announcement->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Publish</button></form>
                    @endif
                    @if ($announcement->status === \App\Models\Announcement::STATUS_PUBLISHED)
                        <form method="POST" action="{{ route('school-admin.communication.announcements.archive', ['announcement' => $announcement->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Archive</button></form>
                    @endif
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.communication.announcements.update', ['announcement' => $announcement->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Title<input name="title" value="{{ $announcement->title }}" maxlength="180" required></label>
                            <label>Audience<select name="audience">@foreach(\App\Models\Announcement::AUDIENCES as $audience)<option value="{{ $audience }}" @selected($announcement->audience === $audience)>{{ ucfirst($audience) }}</option>@endforeach</select></label>
                            <label>Body<textarea name="body" rows="4" maxlength="10000" required>{{ $announcement->body }}</textarea></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No announcements yet</strong><span>Compose the first announcement using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'inbox')
<section class="module-card operations-form-card" id="communication-inbox-form">
    <div class="module-card__heading"><div><h2>Inbox</h2><p>Messages delivered to your account.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Message</th><th>Channel</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($commInbox as $delivery)
            <tr>
                <td><strong>{{ $delivery->message?->subject ?? 'Message' }}</strong><small>{{ $delivery->sent_at?->format('d M Y H:i') ?: '—' }}</small></td>
                <td>{{ ucfirst(str_replace('_', ' ', $delivery->channel)) }}</td>
                <td>{{ ucfirst($delivery->status) }}</td>
                <td>
                    @if ($delivery->status === \App\Models\MessageDelivery::STATUS_SENT)
                        <form method="POST" action="{{ route('school-admin.communication.deliveries.read', ['delivery' => $delivery->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Mark read</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>Your inbox is empty</strong><span>Messages sent to you will appear here.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'compose')
<section class="module-card operations-form-card" id="communication-compose-form">
    <div class="module-card__heading"><div><h2>Compose message</h2><p>Save as draft, send now, or schedule for a future time.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.communication.messages.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Subject</span><input name="subject" value="{{ old('subject') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Template</span><select name="message_template_id"><option value="">No template</option>@foreach($commTemplates->where('is_active', true) as $template)<option value="{{ $template->id }}" @selected((string) old('message_template_id') === (string) $template->id)>{{ $template->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Channel</span><select name="channel">@foreach(\App\Models\CommunicationMessage::CHANNELS as $channel)<option value="{{ $channel }}" @selected(old('channel', 'in_app') === $channel)>{{ ucfirst(str_replace('_', ' ', $channel)) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Audience</span><select name="audience">@foreach(\App\Models\CommunicationMessage::AUDIENCES as $audience)<option value="{{ $audience }}" @selected(old('audience', 'all') === $audience)>{{ ucfirst($audience) }} ({{ $commPreviews[$audience]['total'] ?? 0 }} recipients)</option>@endforeach</select></label>
            <label class="operations-field"><span>Schedule at (if scheduling)</span><input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at') }}"></label>
            <label class="operations-field operations-field--wide"><span>Body</span><textarea name="body" rows="4" maxlength="10000" required>{{ old('body') }}</textarea></label>
        </div>
        <div class="operations-form-footer">
            <span>Email deliveries without an address are recorded as failed.</span>
            <span>
                <button class="ui-button ui-button--quiet" type="submit" name="intent" value="draft">Save draft</button>
                <button class="ui-button ui-button--outline" type="submit" name="intent" value="schedule">Schedule</button>
                <button class="ui-button ui-button--primary" type="submit" name="intent" value="send">Send now</button>
            </span>
        </div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Messages</h2><p>{{ $commMessages->count() }} messages on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Message</th><th>Recipients</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($commMessages as $message)
            <tr>
                <td><strong>{{ $message->subject }}</strong><small>{{ ucfirst(str_replace('_', ' ', $message->channel)) }} · {{ ucfirst($message->audience) }}{{ $message->template ? ' · '.$message->template->name : '' }}</small></td>
                <td>{{ $message->recipient_count }}</td>
                <td>{{ ucfirst($message->status) }}</td>
                <td>
                    @if (in_array($message->status, [\App\Models\CommunicationMessage::STATUS_DRAFT, \App\Models\CommunicationMessage::STATUS_SCHEDULED], true))
                        <form method="POST" action="{{ route('school-admin.communication.messages.send', ['message' => $message->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Send now</button></form>
                        <form method="POST" action="{{ route('school-admin.communication.messages.cancel', ['message' => $message->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button operations-row-button--danger" type="submit">Cancel</button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No messages yet</strong><span>Compose the first message using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'templates')
<section class="module-card operations-form-card" id="communication-templates-form">
    <div class="module-card__heading"><div><h2>Create template</h2><p>Template names must be unique within {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.communication.templates.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Channel</span><select name="channel">@foreach(\App\Models\MessageTemplate::CHANNELS as $channel)<option value="{{ $channel }}" @selected(old('channel', 'in_app') === $channel)>{{ ucfirst(str_replace('_', ' ', $channel)) }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Subject</span><input name="subject" value="{{ old('subject') }}" maxlength="180"></label>
            <label class="operations-field"><span>Active</span><select name="is_active"><option value="1">Active</option><option value="0">Inactive</option></select></label>
            <label class="operations-field operations-field--wide"><span>Body</span><textarea name="body" rows="4" maxlength="10000" required>{{ old('body') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Only active templates can be used when composing.</span><button class="ui-button ui-button--primary" type="submit">Create template</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Templates</h2><p>{{ $commTemplates->count() }} templates on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Template</th><th>Channel</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($commTemplates as $template)
            <tr>
                <td><strong>{{ $template->name }}</strong><small>{{ $template->subject ?: 'No subject' }}</small></td>
                <td>{{ ucfirst(str_replace('_', ' ', $template->channel)) }}</td>
                <td>{{ $template->is_active ? 'Active' : 'Inactive' }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.communication.templates.update', ['template' => $template->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $template->name }}" maxlength="120" required></label>
                            <label>Active<select name="is_active"><option value="1" @selected($template->is_active)>Active</option><option value="0" @selected(! $template->is_active)>Inactive</option></select></label>
                            <label>Body<textarea name="body" rows="4" maxlength="10000" required>{{ $template->body }}</textarea></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No templates yet</strong><span>Create the first template using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'scheduled-messages')
<section class="module-card operations-form-card" id="communication-scheduled-messages-form">
    <div class="module-card__heading"><div><h2>Scheduled messages</h2><p>Dispatch sends every due scheduled message immediately.</p></div></div>
    <form method="POST" action="{{ route('school-admin.communication.messages.dispatch-due') }}" class="operations-inline-form">@csrf<button class="ui-button ui-button--primary" type="submit">Dispatch due messages</button></form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Queue</h2><p>{{ $commMessages->where('status', \App\Models\CommunicationMessage::STATUS_SCHEDULED)->count() }} scheduled messages.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Message</th><th>Scheduled</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($commMessages->where('status', \App\Models\CommunicationMessage::STATUS_SCHEDULED) as $message)
            <tr>
                <td><strong>{{ $message->subject }}</strong><small>{{ ucfirst(str_replace('_', ' ', $message->channel)) }} · {{ ucfirst($message->audience) }}</small></td>
                <td>{{ $message->scheduled_at?->format('d M Y H:i') }}</td>
                <td>{{ ucfirst($message->status) }}</td>
                <td>
                    <form method="POST" action="{{ route('school-admin.communication.messages.send', ['message' => $message->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button" type="submit">Send now</button></form>
                    <form method="POST" action="{{ route('school-admin.communication.messages.cancel', ['message' => $message->id]) }}" class="operations-inline-form">@csrf<button class="operations-row-button operations-row-button--danger" type="submit">Cancel</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>Nothing scheduled</strong><span>Schedule a message from the Compose screen.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'delivery-history')
<section class="module-card operations-form-card" id="communication-delivery-history-form">
    <div class="module-card__heading"><div><h2>Delivery history</h2><p>Every delivery attempt recorded for sent messages.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Recipient</th><th>Message</th><th>Channel</th><th>Status</th></tr></thead><tbody>
        @forelse($commDeliveries as $delivery)
            <tr>
                <td><strong>{{ $delivery->recipient_label }}</strong><small>{{ ucfirst($delivery->recipient_type) }}</small></td>
                <td>{{ $delivery->message?->subject ?? 'Message' }}{{ $delivery->failure_reason ? ' · '.$delivery->failure_reason : '' }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $delivery->channel)) }}</td>
                <td>{{ ucfirst($delivery->status) }}</td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="operations-empty"><strong>No deliveries yet</strong><span>Sent messages will appear here with per-recipient status.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif
