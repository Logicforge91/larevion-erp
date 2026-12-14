<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BookLoan;
use App\Models\BookReservation;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\SchoolAdmin\AuditService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LibraryService
{
    public const DEFAULT_LOAN_DAYS = 14;

    public const DEFAULT_RESERVATION_DAYS = 7;

    public const DEFAULT_FINE_PER_DAY = 5.0;

    public function __construct(private readonly AuditService $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createBook(School $school, array $data, ?User $actor = null): Book
    {
        $book = Book::create($data + ['school_id' => $school->getKey()]);
        $this->audit->record($school, 'library.book.created', Book::class, $book->getKey(), ['title' => $book->title]);

        return $book;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateBook(School $school, Book $book, array $data): Book
    {
        $book->update($data);
        $this->audit->record($school, 'library.book.updated', Book::class, $book->getKey());

        return $book->refresh();
    }

    public function deleteBook(School $school, Book $book): void
    {
        $active = BookLoan::query()
            ->where('school_id', $school->getKey())
            ->whereHas('copy', fn ($query) => $query->where('book_id', $book->getKey()))
            ->whereIn('status', BookLoan::ACTIVE_STATUSES)
            ->exists();
        abort_if($active, 422, 'This book has active loans and cannot be deleted.');

        $book->delete();
        $this->audit->record($school, 'library.book.deleted', Book::class, $book->getKey());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCopy(School $school, Book $book, array $data): BookCopy
    {
        abort_unless((int) $book->school_id === (int) $school->getKey(), 404);

        $copy = BookCopy::create($data + [
            'school_id' => $school->getKey(),
            'book_id' => $book->getKey(),
            'status' => BookCopy::STATUS_AVAILABLE,
        ]);
        $this->audit->record($school, 'library.copy.created', BookCopy::class, $copy->getKey(), ['accession_number' => $copy->accession_number]);

        return $copy;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateCopy(School $school, BookCopy $copy, array $data): BookCopy
    {
        abort_unless((int) $copy->school_id === (int) $school->getKey(), 404);

        if (isset($data['status'])) {
            abort_if($data['status'] === BookCopy::STATUS_ISSUED, 422, 'A copy can only become issued through a loan.');
            abort_if(
                $copy->status === BookCopy::STATUS_ISSUED && $data['status'] !== BookCopy::STATUS_ISSUED,
                422,
                'Return the copy before changing its status.'
            );
        }

        $copy->update($data);
        $this->audit->record($school, 'library.copy.updated', BookCopy::class, $copy->getKey());

        return $copy->refresh();
    }

    public function verifyCopy(School $school, BookCopy $copy, bool $present, ?User $actor = null): BookCopy
    {
        abort_unless((int) $copy->school_id === (int) $school->getKey(), 404);

        if (! $present && $copy->status === BookCopy::STATUS_ISSUED) {
            abort(422, 'An issued copy cannot be marked missing during stock verification.');
        }

        $copy->update([
            'status' => $present
                ? ($copy->status === BookCopy::STATUS_LOST ? BookCopy::STATUS_AVAILABLE : $copy->status)
                : BookCopy::STATUS_LOST,
        ]);
        $this->audit->record($school, $present ? 'library.copy.verified' : 'library.copy.missing', BookCopy::class, $copy->getKey());

        return $copy->refresh();
    }

    public function issueBook(School $school, BookCopy $copy, string $borrowerType, int $borrowerId, ?User $actor = null, ?Carbon $dueAt = null, ?string $notes = null): BookLoan
    {
        abort_unless((int) $copy->school_id === (int) $school->getKey(), 404);
        [$type, $id, $name] = $this->resolveBorrower($school, $borrowerType, $borrowerId);

        $loan = DB::transaction(function () use ($school, $copy, $type, $id, $name, $actor, $dueAt, $notes): BookLoan {
            $locked = BookCopy::query()->whereKey($copy->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === BookCopy::STATUS_AVAILABLE, 422, 'This copy is not available for issue.');

            $loan = BookLoan::create([
                'school_id' => $school->getKey(),
                'book_copy_id' => $locked->getKey(),
                'borrower_type' => $type,
                'borrower_id' => $id,
                'borrower_name' => $name,
                'issued_by' => $actor?->getKey(),
                'issued_at' => now(),
                'due_at' => $dueAt ?? now()->addDays(self::DEFAULT_LOAN_DAYS),
                'status' => BookLoan::STATUS_ISSUED,
                'notes' => $notes,
            ]);
            $locked->update(['status' => BookCopy::STATUS_ISSUED]);

            $reservation = BookReservation::query()
                ->where('school_id', $school->getKey())
                ->where('status', BookReservation::STATUS_WAITING)
                ->where('book_id', $locked->book_id)
                ->where('borrower_type', $type)
                ->where('borrower_id', $id)
                ->oldest('reserved_at')
                ->first();
            $reservation?->update([
                'status' => BookReservation::STATUS_FULFILLED,
                'fulfilled_copy_id' => $locked->getKey(),
                'fulfilled_loan_id' => $loan->getKey(),
            ]);

            return $loan;
        });

        $this->audit->record($school, 'library.loan.issued', BookLoan::class, $loan->getKey(), ['book_copy_id' => $copy->getKey(), 'borrower' => $name]);

        return $loan;
    }

    public function returnBook(School $school, BookLoan $loan, ?User $actor = null, string $copyStatus = BookCopy::STATUS_AVAILABLE, ?string $condition = null): BookLoan
    {
        abort_unless((int) $loan->school_id === (int) $school->getKey(), 404);
        abort_unless(in_array($copyStatus, [BookCopy::STATUS_AVAILABLE, BookCopy::STATUS_DAMAGED, BookCopy::STATUS_LOST], true), 422, 'Invalid return condition for the copy.');
        abort_if(! $loan->isActive(), 422, 'This loan has already been closed.');

        return DB::transaction(function () use ($school, $loan, $actor, $copyStatus, $condition): BookLoan {
            $locked = BookLoan::query()->whereKey($loan->getKey())->lockForUpdate()->firstOrFail();
            $copy = BookCopy::query()->whereKey($locked->book_copy_id)->lockForUpdate()->firstOrFail();

            $returnedAt = now();
            $fine = (float) $locked->fine_amount;
            if (! $locked->fine_waived && ! $locked->returned_at) {
                $fine = $this->calculateFine($school, $locked, $returnedAt);
            }

            $locked->update([
                'returned_at' => $returnedAt,
                'returned_by' => $actor?->getKey(),
                'status' => $copyStatus === BookCopy::STATUS_LOST ? BookLoan::STATUS_LOST : BookLoan::STATUS_RETURNED,
                'fine_amount' => $fine,
            ]);
            $copy->update([
                'status' => $copyStatus,
                'condition' => $condition ?? $copy->condition,
            ]);

            $this->audit->record($school, 'library.loan.returned', BookLoan::class, $locked->getKey(), ['fine_amount' => $fine, 'copy_status' => $copyStatus]);

            return $locked->refresh();
        });
    }

    public function renewLoan(School $school, BookLoan $loan, ?Carbon $dueAt = null): BookLoan
    {
        abort_unless((int) $loan->school_id === (int) $school->getKey(), 404);
        abort_if(! $loan->isActive(), 422, 'Only an active loan can be renewed.');

        $loan->update([
            'due_at' => $dueAt ?? now()->addDays(self::DEFAULT_LOAN_DAYS),
            'status' => BookLoan::STATUS_ISSUED,
        ]);
        $this->audit->record($school, 'library.loan.renewed', BookLoan::class, $loan->getKey());

        return $loan->refresh();
    }

    public function recordFinePayment(School $school, BookLoan $loan, float $amount): BookLoan
    {
        abort_unless((int) $loan->school_id === (int) $school->getKey(), 404);
        abort_if($loan->fine_waived, 422, 'The fine on this loan has been waived.');

        $outstanding = (float) $loan->getFineOutstandingAttribute();
        abort_if($amount <= 0, 422, 'The payment amount must be greater than zero.');
        abort_if($amount > $outstanding, 422, 'The payment exceeds the outstanding fine.');

        $loan->update(['fine_paid_amount' => (float) $loan->fine_paid_amount + $amount]);
        $this->audit->record($school, 'library.loan.fine_paid', BookLoan::class, $loan->getKey(), ['amount' => $amount]);

        return $loan->refresh();
    }

    public function waiveFine(School $school, BookLoan $loan): BookLoan
    {
        abort_unless((int) $loan->school_id === (int) $school->getKey(), 404);

        $loan->update(['fine_waived' => true]);
        $this->audit->record($school, 'library.loan.fine_waived', BookLoan::class, $loan->getKey());

        return $loan->refresh();
    }

    public function createReservation(School $school, Book $book, string $borrowerType, int $borrowerId, ?Carbon $expiresAt = null, ?string $notes = null): BookReservation
    {
        abort_unless((int) $book->school_id === (int) $school->getKey() && $book->is_active, 404);
        [$type, $id, $name] = $this->resolveBorrower($school, $borrowerType, $borrowerId);

        $duplicate = BookReservation::query()
            ->where('school_id', $school->getKey())
            ->where('book_id', $book->getKey())
            ->where('borrower_type', $type)
            ->where('borrower_id', $id)
            ->where('status', BookReservation::STATUS_WAITING)
            ->exists();
        abort_if($duplicate, 422, 'The borrower already has a waiting reservation for this book.');

        $reservation = BookReservation::create([
            'school_id' => $school->getKey(),
            'book_id' => $book->getKey(),
            'borrower_type' => $type,
            'borrower_id' => $id,
            'borrower_name' => $name,
            'reserved_at' => now(),
            'expires_at' => $expiresAt ?? now()->addDays(self::DEFAULT_RESERVATION_DAYS),
            'status' => BookReservation::STATUS_WAITING,
            'notes' => $notes,
        ]);
        $this->audit->record($school, 'library.reservation.created', BookReservation::class, $reservation->getKey(), ['borrower' => $name]);

        return $reservation;
    }

    public function fulfilReservation(School $school, BookReservation $reservation, BookCopy $copy, ?User $actor = null, ?Carbon $dueAt = null): BookLoan
    {
        abort_unless((int) $reservation->school_id === (int) $school->getKey(), 404);
        abort_unless((int) $copy->school_id === (int) $school->getKey() && (int) $copy->book_id === (int) $reservation->book_id, 422, 'The copy does not belong to the reserved book in this school.');
        abort_if($reservation->status !== BookReservation::STATUS_WAITING, 422, 'Only a waiting reservation can be fulfilled.');

        return $this->issueBook($school, $copy, $reservation->borrower_type, (int) $reservation->borrower_id, $actor, $dueAt);
    }

    public function cancelReservation(School $school, BookReservation $reservation): BookReservation
    {
        abort_unless((int) $reservation->school_id === (int) $school->getKey(), 404);
        abort_if($reservation->status !== BookReservation::STATUS_WAITING, 422, 'Only a waiting reservation can be cancelled.');

        $reservation->update(['status' => BookReservation::STATUS_CANCELLED]);
        $this->audit->record($school, 'library.reservation.cancelled', BookReservation::class, $reservation->getKey());

        return $reservation->refresh();
    }

    /**
     * Move issued loans past their due date to overdue. Returns the number updated.
     */
    public function sweepOverdue(School $school): int
    {
        return BookLoan::query()
            ->where('school_id', $school->getKey())
            ->where('status', BookLoan::STATUS_ISSUED)
            ->where('due_at', '<', now())
            ->update(['status' => BookLoan::STATUS_OVERDUE]);
    }

    public function finePerDay(School $school): float
    {
        $setting = $school->settings()
            ->where('key', 'library.fine_per_day')
            ->first()?->value;

        return is_numeric($setting) && (float) $setting >= 0 ? (float) $setting : self::DEFAULT_FINE_PER_DAY;
    }

    public function calculateFine(School $school, BookLoan $loan, ?Carbon $asOf = null): float
    {
        $asOf ??= now();
        $due = $loan->due_at?->copy()->startOfDay();
        if (! $due || $asOf->copy()->startOfDay()->lessThanOrEqualTo($due)) {
            return 0.0;
        }

        $days = (int) $due->diffInDays($asOf->copy()->startOfDay());

        return round($days * $this->finePerDay($school), 2);
    }

    /**
     * @return array{0: string, 1: int, 2: string}
     */
    public function resolveBorrower(School $school, string $borrowerType, int $borrowerId): array
    {
        if ($borrowerType === BookLoan::BORROWER_STUDENT) {
            $student = Student::query()->where('school_id', $school->getKey())->whereKey($borrowerId)->first();
            abort_unless($student, 422, 'The selected student does not belong to this school.');

            return [BookLoan::BORROWER_STUDENT, (int) $student->getKey(), $student->full_name];
        }

        abort_unless($borrowerType === BookLoan::BORROWER_USER, 422, 'Borrower type must be student or user.');

        $user = User::query()->where('school_id', $school->getKey())->whereKey($borrowerId)->first();
        abort_unless($user, 422, 'The selected user does not belong to this school.');

        return [BookLoan::BORROWER_USER, (int) $user->getKey(), $user->name];
    }

    /**
     * @return Collection<int, BookLoan>
     */
    public function activeLoans(School $school): Collection
    {
        $this->sweepOverdue($school);

        return BookLoan::query()
            ->where('school_id', $school->getKey())
            ->whereIn('status', BookLoan::ACTIVE_STATUSES)
            ->with(['copy.book'])
            ->orderBy('due_at')
            ->get();
    }

    /**
     * @throws ValidationException
     */
    public function validateBorrowerInput(string $borrowerType, int $borrowerId): void
    {
        if (! in_array($borrowerType, [BookLoan::BORROWER_STUDENT, BookLoan::BORROWER_USER], true) || $borrowerId <= 0) {
            throw ValidationException::withMessages(['borrower' => 'Select a student or staff borrower.']);
        }
    }
}
