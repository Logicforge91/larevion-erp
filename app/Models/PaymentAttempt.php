<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class PaymentAttempt extends Model
{
    use HasFactory;

    protected $fillable = ['school_id', 'payment_id', 'payment_gateway_account_id', 'attempt_number', 'gateway_order_id', 'amount_minor', 'currency', 'status', 'request_payload', 'response_payload', 'failure_code', 'failure_message', 'started_at', 'completed_at'];

    protected function casts(): array
    {
        return ['amount_minor' => 'integer', 'request_payload' => 'array', 'response_payload' => 'array', 'started_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function gatewayAccount(): BelongsTo
    {
        return $this->belongsTo(PaymentGatewayAccount::class, 'payment_gateway_account_id');
    }
}
