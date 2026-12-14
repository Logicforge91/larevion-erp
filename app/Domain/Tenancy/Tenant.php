<?php

declare(strict_types=1);

namespace App\Domain\Tenancy;

use App\Domain\Shared\Kernel\AggregateRoot;
use App\Domain\Tenancy\Events\TenantActivated;
use App\Domain\Tenancy\Events\TenantCreated;
use App\Domain\Tenancy\Events\TenantSuspended;
use App\Domain\Tenancy\ValueObjects\DomainName;
use App\Domain\Tenancy\ValueObjects\TenantId;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property TenantId $id
 * @property string $name
 * @property DomainName $domain
 * @property string $status
 * @property array $settings
 * @property Carbon|null $trial_ends_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Tenant extends AggregateRoot
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUS_TRIAL = 'trial';

    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'name',
        'domain',
        'status',
        'settings',
        'trial_ends_at',
    ];

    protected $casts = [
        'settings' => 'array',
        'trial_ends_at' => 'datetime',
    ];

    public static function create(string $name, DomainName $domain): self
    {
        $tenant = new self([
            'id' => TenantId::generate()->value,
            'name' => $name,
            'domain' => $domain,
            'status' => self::STATUS_TRIAL,
            'settings' => [],
            'trial_ends_at' => now()->addDays(14),
        ]);

        $tenant->record(new TenantCreated($tenant->id->value, $name, $domain->value));

        return $tenant;
    }

    public function activate(): void
    {
        if ($this->status === self::STATUS_ACTIVE) {
            return;
        }

        $this->status = self::STATUS_ACTIVE;
        $this->record(new TenantActivated($this->id->value));
    }

    public function suspend(string $reason = ''): void
    {
        if ($this->status === self::STATUS_SUSPENDED) {
            return;
        }

        $this->status = self::STATUS_SUSPENDED;
        $this->settings['suspension_reason'] = $reason;
        $this->record(new TenantSuspended($this->id->value, $reason));
    }

    public function updateSettings(array $settings): void
    {
        $this->settings = array_merge($this->settings, $settings);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isTrial(): bool
    {
        return $this->status === self::STATUS_TRIAL;
    }

    public function hasExpiredTrial(): bool
    {
        return $this->trial_ends_at && $this->trial_ends_at->isPast();
    }

    public function domains(): HasMany
    {
        return $this->hasMany(TenantDomain::class, 'tenant_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(TenantMembership::class, 'tenant_id');
    }

    protected function serializeDate(\DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}
