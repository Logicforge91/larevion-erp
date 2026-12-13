<?php

namespace App\Providers;

use App\Events\AssignmentEvaluated;
use App\Events\AssignmentPublished;
use App\Events\AssignmentSubmitted;
use App\Jobs\SendAssignmentEvaluatedNotifications;
use App\Jobs\SendAssignmentPublishedNotifications;
use App\Jobs\SendAssignmentSubmittedNotification;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\TenantMembership;
use App\Models\TenantSetting;
use App\Models\TenantUsage;
use App\Notifications\StudentAbsenceNotification;
use App\Policies\StudentPolicy;
use App\Policies\TenantPolicy;
use App\Support\TenantContext;
use App\Support\TenantUserProvider;
use App\Support\WorkspaceRegistry;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
    }

    public function boot(): void
    {
        View::share('hasViteAssets', file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')));

        Auth::provider('tenant_eloquent', function (Application $app, array $config): TenantUserProvider {
            return new TenantUserProvider($app['hash'], $config['model'], $app->make(TenantContext::class));
        });

        RateLimiter::for('login', function (Request $request): Limit {
            $login = $request->input('login', $request->input('email', ''));
            $module = $request->route('module', $request->input('module', 'auto'));
            $login = is_string($login) ? Str::transliterate(Str::lower(trim($login))) : '';
            $module = is_string($module) ? $module : 'auto';
            $key = hash('sha256', implode('|', [$module, $login, $request->ip()]));

            return Limit::perMinute(5)->by($key);
        });

        RateLimiter::for('public-enquiries', function (Request $request): Limit {
            $slug = $request->route('slug', 'default');

            return Limit::perMinute(5)->by(hash('sha256', $request->ip().'|'.$slug));
        });

        Queue::createPayloadUsing(fn (string $connection, ?string $queue, array $payload): array => [
            'tenant_id' => app(TenantContext::class)->id(),
        ]);
        Queue::before(function (JobProcessing $event): void {
            $context = app(TenantContext::class);
            $tenantId = $event->job->payload()['tenant_id'] ?? null;
            $tenant = $tenantId ? Tenant::query()->findOrFail((int) $tenantId) : null;
            $context->push();
            if ($tenant) {
                $context->set($tenant);
            } else {
                $context->clear();
            }
        });
        $clearQueueTenantContext = function (): void {
            app(TenantContext::class)->restore();
        };
        Queue::after(function (JobProcessed $event) use ($clearQueueTenantContext): void {
            $clearQueueTenantContext();
        });
        Event::listen(JobExceptionOccurred::class, function (JobExceptionOccurred $event) use ($clearQueueTenantContext): void {
            $clearQueueTenantContext();
        });

        Event::listen(NotificationSent::class, function (NotificationSent $event): void {
            if ($event->notification instanceof StudentAbsenceNotification) {
                DB::table('attendance_notification_logs')->where('id', $event->notification->notificationLogId)->update(['status' => 'sent', 'sent_at' => now(), 'updated_at' => now()]);
            }
        });
        Event::listen(NotificationFailed::class, function (NotificationFailed $event): void {
            if ($event->notification instanceof StudentAbsenceNotification) {
                DB::table('attendance_notification_logs')->where('id', $event->notification->notificationLogId)->update([
                    'status' => 'failed',
                    'failure_reason' => $event->data['exception']->getMessage() ?? 'Delivery failed.',
                    'updated_at' => now(),
                ]);
            }
        });
        Event::listen(AssignmentPublished::class, function (AssignmentPublished $event): void {
            SendAssignmentPublishedNotifications::dispatch($event->assignment->getKey(), $event->assignment->tenant_id);
        });
        Event::listen(AssignmentSubmitted::class, function (AssignmentSubmitted $event): void {
            SendAssignmentSubmittedNotification::dispatch($event->submission->getKey(), $event->submission->tenant_id);
        });
        Event::listen(AssignmentEvaluated::class, function (AssignmentEvaluated $event): void {
            SendAssignmentEvaluatedNotifications::dispatch($event->evaluation->getKey(), $event->evaluation->tenant_id);
        });
        Gate::policy(Tenant::class, TenantPolicy::class);
        Gate::policy(Student::class, StudentPolicy::class);
        View::composer('layouts.edunexa', function ($view): void {
            if (isset($view->getData()['nav'])) {
                return;
            }
            $user = auth()->user();
            $workspace = WorkspaceRegistry::edunexaWorkspaceForRole($user->role);
            abort_unless($workspace, 403);
            $links = static fn (array $items): array => collect($items)
                ->filter(fn (array $item): bool => Route::has($item['route']))
                ->map(fn (array $item): array => [
                    ...$item,
                    'href' => route($item['route'], $item['params'] ?? [], false),
                    'isActive' => request()->routeIs($item['route']) && collect($item['params'] ?? [])->every(fn ($value, $key): bool => request()->route($key) === $value),
                ])->values()->all();
            $view->with([
                'user' => $user, 'workspace' => $workspace, 'workspaceKey' => $workspace['key'],
                'workspaces' => WorkspaceRegistry::edunexaWorkspaces(), 'initials' => str($user->name)->substr(0, 1)->upper(),
                'nav' => $links($workspace['nav']), 'quickActions' => $links($workspace['quick_actions']), 'attention' => [],
            ]);
        });
        foreach ([TenantMembership::class, TenantSetting::class, TenantFeature::class, TenantUsage::class] as $model) {
            $model::creating(function ($record): void {
                if (! $record->tenant_id && app(TenantContext::class)->id()) {
                    $record->tenant_id = app(TenantContext::class)->id();
                }
            });
        }
    }
}
