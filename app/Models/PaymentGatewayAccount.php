<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class PaymentGatewayAccount extends Model
{
    use HasFactory;

    protected $fillable = ['school_id', 'branch_id', 'account_key', 'provider', 'display_name', 'mode', 'merchant_id', 'credentials', 'webhook_secret', 'settings', 'is_active'];

    protected $hidden = ['credentials', 'webhook_secret'];

    protected function casts(): array
    {
        return ['credentials' => 'encrypted:array', 'webhook_secret' => 'encrypted', 'settings' => 'array', 'is_active' => 'boolean'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(PaymentAttempt::class);
    }

    public function webhookEvents(): HasMany
    {
        return $this->hasMany(PaymentWebhookEvent::class);
    }
}
