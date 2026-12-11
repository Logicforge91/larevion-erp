<?php

namespace App\Services\SchoolAdmin;

use App\Models\School;
use Illuminate\Support\Facades\DB;

class SettingsService
{
    public const ALLOWED_KEYS = [
        'profile.name', 'profile.address', 'profile.phone', 'profile.email', 'branding.primary_color',
        'branding.secondary_color', 'branding.logo_path', 'general.timezone', 'general.language',
        'general.currency', 'academic.current_year_id', 'academic.curriculum', 'academic.grading',
        'academic.grading_system_id', 'academic.promotion', 'academic.working_days',
        'academic.school_start_time', 'academic.school_end_time',
        'notifications.email', 'notifications.sms', 'notifications.push', 'notifications.whatsapp',
        'security.mfa_required', 'security.session_timeout', 'payment.gateway', 'payment.environment',
    ];

    public function all(School $school): array
    {
        return $school->settings()->orderBy('key')->get()->mapWithKeys(fn ($setting): array => [
            $setting->key => $setting->is_sensitive ? ['configured' => filled($setting->value)] : $setting->value,
        ])->all();
    }

    public function update(School $school, array $settings): void
    {
        DB::transaction(function () use ($school, $settings): void {
            foreach ($settings as $setting) {
                abort_unless(in_array($setting['key'], self::ALLOWED_KEYS, true), 422, 'Unsupported setting key.');

                $school->settings()->updateOrCreate(
                    ['key' => $setting['key']],
                    ['value' => $setting['value'], 'is_sensitive' => (bool) ($setting['is_sensitive'] ?? false)],
                );
            }
        });
    }
}
