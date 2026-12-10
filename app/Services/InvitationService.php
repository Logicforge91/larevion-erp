<?php

namespace App\Services;

use App\Events\SchoolActivated;
use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Notifications\UserInvitationNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class InvitationService
{
    public function roleForToken(string $token): ?string
    {
        return DB::table('user_invitations')
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->value('role');
    }

    public function invite(string $email, string $role, ?int $tenantId, ?int $invitedBy): string
    {
        $token = Str::random(64);
        DB::table('user_invitations')->insert(['tenant_id' => $tenantId, 'invited_by' => $invitedBy, 'email' => $email, 'role' => $role, 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addDays(7), 'created_at' => now(), 'updated_at' => now()]);
        Notification::route('mail', $email)->notify(new UserInvitationNotification($token));

        return $token;
    }

    public function accept(string $token, string $name, string $password): User
    {
        [$user, $activatedSchool] = DB::transaction(function () use ($token, $name, $password): array {
            $invitation = DB::table('user_invitations')->where('token_hash', hash('sha256', $token))->whereNull('accepted_at')->where('expires_at', '>', now())->lockForUpdate()->first();
            abort_unless($invitation, 422, 'This invitation is invalid or expired.');
            abort_if(User::withoutGlobalScope(TenantScope::class)->where('email', $invitation->email)->exists(), 422, 'An account already exists for this invitation.');
            $schoolId = $invitation->tenant_id ? DB::table('schools')->where('tenant_id', $invitation->tenant_id)->value('id') : null;
            $user = User::query()->create(['name' => $name, 'email' => $invitation->email, 'password' => Hash::make($password), 'role' => $invitation->role, 'school_id' => $schoolId, 'is_active' => true]);
            if ($invitation->tenant_id) {
                TenantMembership::query()->create(['tenant_id' => $invitation->tenant_id, 'user_id' => $user->id, 'role' => $invitation->role, 'status' => 'active']);
                $tenant = Tenant::query()->findOrFail($invitation->tenant_id);
                if ($tenant->status === 'pending_activation') {
                    $tenant->forceFill(['status' => 'active', 'suspension_reason' => null])->save();
                    School::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->update(['status' => 'active']);
                    DB::table('school_subscriptions')->where('tenant_id', $tenant->id)->update(['status' => 'active', 'starts_at' => now(), 'updated_at' => now()]);
                    app(SubscriptionService::class)->activatePendingForTenant($tenant);
                    $activatedSchool = School::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->first();
                } else {
                    $activatedSchool = null;
                }
            } else {
                $activatedSchool = null;
            }
            DB::table('user_invitations')->where('id', $invitation->id)->update(['accepted_at' => now(), 'updated_at' => now()]);
            $user->sendEmailVerificationNotification();

            return [$user, $activatedSchool];
        });

        if ($activatedSchool) {
            event(new SchoolActivated($activatedSchool));
        }

        return $user;
    }
}
