<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class SalaryStructure extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUPERSEDED = 'superseded';

    protected $fillable = [
        'school_id', 'user_id', 'basic_salary', 'allowances', 'deductions',
        'effective_from', 'effective_to', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'basic_salary' => 'decimal:2',
            'allowances' => 'array',
            'deductions' => 'array',
            'effective_from' => 'date',
            'effective_to' => 'date',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return list<array{name: string, amount: float}>
     */
    public function allowanceLines(): array
    {
        return $this->normalizeLines($this->allowances);
    }

    /**
     * @return list<array{name: string, amount: float}>
     */
    public function deductionLines(): array
    {
        return $this->normalizeLines($this->deductions);
    }

    public function allowancesTotal(): float
    {
        return round(array_sum(array_column($this->allowanceLines(), 'amount')), 2);
    }

    public function deductionsTotal(): float
    {
        return round(array_sum(array_column($this->deductionLines(), 'amount')), 2);
    }

    public function grossSalary(): float
    {
        return round((float) $this->basic_salary + $this->allowancesTotal(), 2);
    }

    public function netSalary(): float
    {
        return round($this->grossSalary() - $this->deductionsTotal(), 2);
    }

    /**
     * @param  mixed  $lines
     * @return list<array{name: string, amount: float}>
     */
    private function normalizeLines(mixed $lines): array
    {
        if (! is_array($lines)) {
            return [];
        }

        $normalized = [];
        foreach ($lines as $line) {
            if (! is_array($line) || ! isset($line['name'], $line['amount']) || ! is_numeric($line['amount'])) {
                continue;
            }
            $normalized[] = ['name' => (string) $line['name'], 'amount' => round((float) $line['amount'], 2)];
        }

        return $normalized;
    }
}
