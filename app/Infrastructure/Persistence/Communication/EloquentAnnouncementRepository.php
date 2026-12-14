<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Communication;

use App\Domain\Communication\Entities\Announcement;
use App\Domain\Communication\Repositories\AnnouncementRepository;
use App\Domain\Communication\ValueObjects\AnnouncementId;
use App\Domain\Communication\ValueObjects\AnnouncementStatus;
use App\Domain\Communication\ValueObjects\AudienceType;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentAnnouncementRepository extends EloquentRepository implements AnnouncementRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\Announcement::class);
    }

    public function findById(AnnouncementId $id): ?Announcement
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(AnnouncementId $id): Announcement
    {
        $model = $this->modelClass::find($id->value);
        if (! $model) {
            throw new EntityNotFoundException(Announcement::class, $id->value);
        }

        return $this->toEntity($model);
    }

    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('school_id', $tenantId)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    public function findPublished(string $tenantId): array
    {
        return $this->modelClass::where('school_id', $tenantId)
            ->where('status', AnnouncementStatus::PUBLISHED)
            ->orderByDesc('published_at')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    public function findByAudience(string $tenantId, AudienceType $audience): array
    {
        return $this->modelClass::where('school_id', $tenantId)
            ->where('audience', $audience->value)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var Announcement $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->school_id = $entity->tenant_id;
        $model->title = $entity->title;
        $model->body = $entity->body;
        $model->audience = $entity->audience->value;
        $model->status = $entity->status->value;
        $model->published_at = $entity->published_at;
        $model->created_by = $entity->created_by;

        return $model;
    }

    protected function toEntity(Model $model): Announcement
    {
        $announcement = new Announcement(
            id: new AnnouncementId((string) $model->id),
            tenant_id: (string) $model->school_id,
            title: $model->title,
            body: $model->body,
            audience: new AudienceType($model->audience ?? AudienceType::ALL),
            status: new AnnouncementStatus($model->status ?? AnnouncementStatus::DRAFT),
            published_at: $model->published_at?->toISOString(),
            created_by: $model->created_by !== null ? (string) $model->created_by : null,
        );
        $announcement->setRawAttributes($model->getAttributes(), true);

        return $announcement;
    }
}
