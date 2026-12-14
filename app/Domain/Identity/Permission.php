<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Domain\Shared\Kernel\Entity;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $name
 * @property string $guard_name
 * @property string|null $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Permission extends Entity
{
    protected $fillable = [
        'name',
        'guard_name',
        'description',
    ];

    public static function createFor(string $name, string $description = ''): self
    {
        return new static([
            'name' => $name,
            'guard_name' => 'web',
            'description' => $description,
        ]);
    }
}
