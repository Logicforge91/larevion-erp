<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Library;

use App\Domain\Library\Entities\Book;
use App\Domain\Library\Repositories\BookRepository;
use App\Domain\Library\ValueObjects\BookCategory;
use App\Domain\Library\ValueObjects\BookId;
use App\Domain\Library\ValueObjects\BookStatus;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentBookRepository extends EloquentRepository implements BookRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\Book::class);
    }

    public function findById(BookId $id): ?Book
    {
        $model = $this->modelClass::find($id->value);
        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(BookId $id): Book
    {
        $model = $this->modelClass::find($id->value);
        if (!$model) {
            throw new EntityNotFoundException(Book::class, $id->value);
        }
        return $this->toEntity($model);
    }

    public function findByAccessionNumber(string $tenantId, string $accessionNumber): ?Book
    {
        $model = $this->modelClass::where('tenant_id', $tenantId)
            ->where('accession_number', $accessionNumber)
            ->first();
        return $model ? $this->toEntity($model) : null;
    }

    public function findByISBN(string $tenantId, string $isbn): ?Book
    {
        $model = $this->modelClass::where('tenant_id', $tenantId)
            ->where('isbn', $isbn)
            ->first();
        return $model ? $this->toEntity($model) : null;
    }

    /**
     * @return Book[]
     */
    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->orderBy('title')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Book[]
     */
    public function findByStatus(string $tenantId, BookStatus $status): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', $status->value)
            ->orderBy('title')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Book[]
     */
    public function findByCategory(string $tenantId, BookCategory $category): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('category', $category->value)
            ->orderBy('title')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Book[]
     */
    public function search(string $tenantId, string $query): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where(function ($q) use ($query) {
                $q->where('title', 'LIKE', "%{$query}%")
                    ->orWhere('author', 'LIKE', "%{$query}%")
                    ->orWhere('isbn', 'LIKE', "%{$query}%")
                    ->orWhere('accession_number', 'LIKE', "%{$query}%");
            })
            ->orderBy('title')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Book[]
     */
    public function findAvailable(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', BookStatus::AVAILABLE)
            ->where('copies_available', '>', 0)
            ->orderBy('title')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var Book $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass();
        $model->id = $entity->id->value;
        $model->tenant_id = $entity->tenant_id;
        $model->accession_number = $entity->accession_number;
        $model->isbn = $entity->isbn;
        $model->title = $entity->title;
        $model->author = $entity->author;
        $model->publisher = $entity->publisher;
        $model->publication_year = $entity->publication_year;
        $model->edition = $entity->edition;
        $model->category = $entity->category->value;
        $model->subject = $entity->subject;
        $model->pages = $entity->pages;
        $model->language = $entity->language;
        $model->copies_total = $entity->copies_total;
        $model->copies_available = $entity->copies_available;
        $model->location = $entity->location;
        $model->shelf_number = $entity->shelf_number;
        $model->status = $entity->status->value;
        $model->price = $entity->price;
        $model->tags = $entity->tags;
        $model->description = $entity->description;
        return $model;
    }

    protected function toEntity(Model $model): Book
    {
        $book = new Book([
            'id' => new BookId($model->id),
            'tenant_id' => $model->tenant_id,
            'accession_number' => $model->accession_number,
            'isbn' => $model->isbn,
            'title' => $model->title,
            'author' => $model->author,
            'publisher' => $model->publisher,
            'publication_year' => $model->publication_year,
            'edition' => $model->edition,
            'category' => new BookCategory($model->category),
            'subject' => $model->subject,
            'pages' => $model->pages,
            'language' => $model->language,
            'copies_total' => $model->copies_total,
            'copies_available' => $model->copies_available,
            'location' => $model->location,
            'shelf_number' => $model->shelf_number,
            'status' => new BookStatus($model->status),
            'price' => $model->price,
            'tags' => $model->tags ?? [],
            'description' => $model->description,
        ]);
        $book->setRawAttributes($model->getAttributes(), true);
        return $book;
    }
}