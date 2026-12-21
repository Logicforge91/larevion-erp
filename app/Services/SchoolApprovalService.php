<?php

namespace App\Services;

use App\Events\SchoolActivated;
use App\Events\SchoolApproved;
use App\Events\SchoolSuspended;
use App\Events\TenantProvisioned;
use App\Models\School;
use App\Models\SchoolDocument;
use App\Models\SchoolSubscription;
use App\Models\Scopes\TenantScope;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SchoolApprovalService
{
    public function __construct(private readonly TenantProvisioningService $provisioning, private readonly InvitationService $invitations) {}

    public function approve(int $schoolId, User $approver, ?string $notes = null): School
    {
        [$tenant, $school, $owner] = DB::transaction(function () use ($schoolId, $approver, $notes): array {
            $school = School::withoutGlobalScope(TenantScope::class)->lockForUpdate()->findOrFail($schoolId);
            $tenant = $this->provisioning->provisionApprovedSchool($school);
            $owner = $school->contacts()->withoutGlobalScope(TenantScope::class)->where('contact_type', 'owner')->where('is_primary', true)->firstOrFail();
            $school->approvals()->create(['reviewed_by' => $approver->id, 'status' => 'approved', 'notes' => $notes, 'reviewed_at' => now()]);

            return [$tenant, $school->refresh(), $owner];
        });

        event(new TenantProvisioned($tenant, $school));
        event(new SchoolApproved($school));
        $this->invitations->invite($owner->email, 'school_owner', $tenant->id, $approver->id);

        return $school->load([
            'tenant',
            'contacts' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
            'documents' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
            'branding' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
        ]);
    }

    public function reject(int $schoolId, User $reviewer, string $notes): School
    {
        return DB::transaction(function () use ($schoolId, $reviewer, $notes): School {
            $school = School::withoutGlobalScope(TenantScope::class)->lockForUpdate()->findOrFail($schoolId);
            abort_unless($school->status === 'pending', 409, 'Only pending applications can be rejected.');
            $school->update(['status' => 'rejected']);
            $school->approvals()->create(['reviewed_by' => $reviewer->id, 'status' => 'rejected', 'notes' => $notes, 'reviewed_at' => now()]);

            return $school->refresh();
        });
    }

    public function reviewDocument(School $school, SchoolDocument $document, User $reviewer, bool $verified, ?string $note = null): SchoolDocument
    {
        abort_unless((int) $document->school_id === (int) $school->id, 404);
        abort_unless($school->status === 'pending', 409, 'Documents can only be reviewed while the school application is pending.');

        return $document->forceFill([
            'status' => $verified ? 'verified' : 'rejected',
            'reviewed_by' => $reviewer->id,
            'review_note' => $note,
            'reviewed_at' => now(),
        ])->save() ? $document->refresh() : $document;
    }

    public function changeStatus(School $school, string $status): School
    {
        abort_unless(in_array($status, ['active', 'suspended'], true), 422);
        abort_unless($school->tenant_id, 409, 'The school has not been provisioned.');
        $tenant = $school->tenant;
        abort_unless($tenant && ! in_array($tenant->status, ['terminated', 'pending_activation'], true), 409, 'The tenant cannot be activated before the owner accepts the invitation.');
        $tenant->forceFill(['status' => $status, 'suspension_reason' => $status === 'suspended' ? 'platform' : null])->save();
        SchoolSubscription::query()->where('school_id', $school->id)->update(['status' => $status]);
        $school->forceFill(['status' => $status])->save();
        event($status === 'active' ? new SchoolActivated($school) : new SchoolSuspended($school));

        return $school->refresh();
    }
}
