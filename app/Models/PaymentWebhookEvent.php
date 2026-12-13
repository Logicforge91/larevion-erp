<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class PaymentWebhookEvent extends Model
{
    use HasFactory;

    protected $fillable = ['school_id', 'payment_gateway_account_id', 'provider', 'event_id', 'event_type', 'signature', 'payload', 'status', 'attempts', 'error_message', 'received_at', 'processed_at'];

    protected function casts(): array
    {
        return ['payload' => 'array', 'attempts' => 'integer', 'received_at' => 'datetime', 'processed_at' => 'datetime'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function gatewayAccount(): BelongsTo
    {
        return $this->belongsTo(PaymentGatewayAccount::class, 'payment_gateway_account_id');
    }
}
