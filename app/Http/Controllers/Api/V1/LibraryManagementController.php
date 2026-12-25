<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\RespondsWithApi;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BookLoan;
use App\Models\BookReservation;
use App\Models\School;
use App\Services\LibraryService;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LibraryManagementController extends Controller
{
    use RespondsWithApi;

    public function __construct(private readonly LibraryService $library) {}

    public function dashboard(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->library->sweepOverdue($school);

        $copies = BookCopy::query()->where('school_id', $school->getKey());

        return response()->json(['data' => [
            'books' => Book::query()->where('school_id', $school->getKey())->where('is_active', true)->count(),
            'copies' => (clone $copies)->count(),
            'available_copies' => (clone $copies)->where('status', BookCopy::STATUS_AVAILABLE)->count(),
            'issued_copies' => (clone $copies)->where('status', BookCopy::STATUS_ISSUED)->count(),
            'active_loans' => BookLoan::query()->where('school_id', $school->getKey())->whereIn('status', BookLoan::ACTIVE_STATUSES)->count(),
            'overdue_loans' => BookLoan::query()->where('school_id', $school->getKey())->where('status', BookLoan::STATUS_OVERDUE)->count(),
            'waiting_reservations' => BookReservation::query()->where('school_id', $school->getKey())->where('status', BookReservation::STATUS_WAITING)->count(),
            'outstanding_fines' => (float) BookLoan::query()
                ->where('school_id', $school->getKey())
                ->where('fine_waived', false)
                ->selectRaw('COALESCE(SUM(CASE WHEN fine_amount > fine_paid_amount THEN fine_amount - fine_paid_amount ELSE 0 END), 0) AS outstanding_fines')
                ->value('outstanding_fines'),
            'fine_per_day' => $this->library->finePerDay($school),
        ]]);
    }

    public function books(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);

        $query = Book::query()
            ->where('school_id', $school->getKey())
            ->withCount([
                'copies',
                'availableCopies',
                'reservations as waiting_reservations_count' => fn ($q) => $q->where('status', BookReservation::STATUS_WAITING),
            ])
            ->orderBy('title');

        if ($request->filled('search')) {
            $term = '%'.$request->string('search')->toString().'%';
            $query->where(fn ($q) => $q->where('title', 'like', $term)
                ->orWhere('author', 'like', $term)
                ->orWhere('isbn', 'like', $term));
        }
        if ($request->filled('category')) {
            $query->where('category', $request->string('category')->toString());
        }
        if ($request->boolean('active_only')) {
            $query->where('is_active', true);
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeBook(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->bookRules());

        return response()->json(['data' => $this->library->createBook($school, $data, $request->user())], 201);
    }

    public function showBook(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $book = $this->bookForSchool($school, $id)->loadCount(['copies', 'availableCopies']);

        return response()->json(['data' => $book]);
    }

    public function updateBook(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->bookRules(updating: true));

        return response()->json(['data' => $this->library->updateBook($school, $this->bookForSchool($school, $id), $data)]);
    }

    public function destroyBook(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->library->deleteBook($school, $this->bookForSchool($school, $id));

        return response()->json(['message' => 'Book deleted.']);
    }

    public function copies(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $book = $this->bookForSchool($school, $id);

        return $this->paginatedQuery(
            $book->copies(),
            $request,
            ['exact' => ['status'], 'search' => ['accession_number'], 'sortable' => ['accession_number', 'created_at'], 'default_sort' => 'accession_number'],
            null,
            $this->lookupPerPage($request),
        );
    }

    public function storeCopy(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $book = $this->bookForSchool($school, $id);
        $data = $request->validate([
            'accession_number' => ['required', 'string', 'max:60', Rule::unique('book_copies', 'accession_number')->where('school_id', $school->getKey())],
            'barcode' => ['nullable', 'string', 'max:60', Rule::unique('book_copies', 'barcode')->where('school_id', $school->getKey())],
            'condition' => ['nullable', 'string', 'max:20'],
            'purchased_on' => ['nullable', 'date'],
            'price' => ['nullable', 'numeric', 'min:0'],
        ]);

        return response()->json(['data' => $this->library->createCopy($school, $book, $data)], 201);
    }

    public function updateCopy(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $copy = $this->copyForSchool($school, $id);
        $data = $request->validate([
            'accession_number' => ['sometimes', 'string', 'max:60', Rule::unique('book_copies', 'accession_number')->where('school_id', $school->getKey())->ignore($copy->getKey())],
            'barcode' => ['nullable', 'string', 'max:60', Rule::unique('book_copies', 'barcode')->where('school_id', $school->getKey())->ignore($copy->getKey())],
            'status' => ['sometimes', 'string', Rule::in(BookCopy::STATUSES)],
            'condition' => ['nullable', 'string', 'max:20'],
            'price' => ['nullable', 'numeric', 'min:0'],
        ]);

        return response()->json(['data' => $this->library->updateCopy($school, $copy, $data)]);
    }

    public function verifyCopy(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['present' => ['required', 'boolean']]);

        return response()->json(['data' => $this->library->verifyCopy($school, $this->copyForSchool($school, $id), (bool) $data['present'], $request->user())]);
    }

    public function loans(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->library->sweepOverdue($school);

        $query = BookLoan::query()
            ->where('school_id', $school->getKey())
            ->select(['id', 'school_id', 'book_copy_id', 'borrower_type', 'borrower_id', 'borrower_name', 'issued_at', 'due_at', 'returned_at', 'status', 'fine_amount', 'fine_paid_amount', 'fine_waived', 'created_at', 'updated_at'])
            ->with(['copy.book'])
            ->orderByDesc('issued_at');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('borrower_type') && $request->filled('borrower_id')) {
            $query->where('borrower_type', $request->string('borrower_type')->toString())
                ->where('borrower_id', $request->integer('borrower_id'));
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function issue(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'book_copy_id' => ['required', 'integer', Rule::exists('book_copies', 'id')->where('school_id', $school->getKey())],
            'borrower_type' => ['required', 'string', Rule::in([BookLoan::BORROWER_STUDENT, BookLoan::BORROWER_USER])],
            'borrower_id' => ['required', 'integer', 'min:1'],
            'due_at' => ['nullable', 'date', 'after:now'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $loan = $this->library->issueBook(
            $school,
            $this->copyForSchool($school, (int) $data['book_copy_id']),
            $data['borrower_type'],
            (int) $data['borrower_id'],
            $request->user(),
            isset($data['due_at']) ? Carbon::parse($data['due_at']) : null,
            $data['notes'] ?? null,
        );

        return response()->json(['data' => $loan->load('copy.book')], 201);
    }

    public function returnLoan(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'copy_status' => ['sometimes', 'string', Rule::in([BookCopy::STATUS_AVAILABLE, BookCopy::STATUS_DAMAGED, BookCopy::STATUS_LOST])],
            'condition' => ['nullable', 'string', 'max:20'],
        ]);

        $loan = $this->library->returnBook(
            $school,
            $this->loanForSchool($school, $id),
            $request->user(),
            $data['copy_status'] ?? BookCopy::STATUS_AVAILABLE,
            $data['condition'] ?? null,
        );

        return response()->json(['data' => $loan->load('copy.book')]);
    }

    public function renewLoan(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['due_at' => ['nullable', 'date']]);

        $loan = $this->library->renewLoan($school, $this->loanForSchool($school, $id), isset($data['due_at']) ? Carbon::parse($data['due_at']) : null);

        return response()->json(['data' => $loan->load('copy.book')]);
    }

    public function payFine(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['amount' => ['required', 'numeric', 'min:0.01']]);

        return response()->json(['data' => $this->library->recordFinePayment($school, $this->loanForSchool($school, $id), (float) $data['amount'])]);
    }

    public function waiveFine(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);

        return response()->json(['data' => $this->library->waiveFine($school, $this->loanForSchool($school, $id))]);
    }

    public function reservations(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->expireReservations($school);

        $query = BookReservation::query()
            ->where('school_id', $school->getKey())
            ->with('book')
            ->orderBy('reserved_at');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeReservation(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'book_id' => ['required', 'integer', Rule::exists('books', 'id')->where('school_id', $school->getKey())],
            'borrower_type' => ['required', 'string', Rule::in([BookLoan::BORROWER_STUDENT, BookLoan::BORROWER_USER])],
            'borrower_id' => ['required', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $reservation = $this->library->createReservation(
            $school,
            $this->bookForSchool($school, (int) $data['book_id']),
            $data['borrower_type'],
            (int) $data['borrower_id'],
            isset($data['expires_at']) ? Carbon::parse($data['expires_at']) : null,
            $data['notes'] ?? null,
        );

        return response()->json(['data' => $reservation->load('book')], 201);
    }

    public function fulfilReservation(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'book_copy_id' => ['required', 'integer', Rule::exists('book_copies', 'id')->where('school_id', $school->getKey())],
            'due_at' => ['nullable', 'date', 'after:now'],
        ]);

        $loan = $this->library->fulfilReservation(
            $school,
            $this->reservationForSchool($school, $id),
            $this->copyForSchool($school, (int) $data['book_copy_id']),
            $request->user(),
            isset($data['due_at']) ? Carbon::parse($data['due_at']) : null,
        );

        return response()->json(['data' => $loan->load('copy.book')], 201);
    }

    public function cancelReservation(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);

        return response()->json(['data' => $this->library->cancelReservation($school, $this->reservationForSchool($school, $id))]);
    }

    /**
     * @return array<string, mixed>
     */
    private function bookRules(bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return [
            'title' => [$required, 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
            'isbn' => ['nullable', 'string', 'max:20'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'edition' => ['nullable', 'string', 'max:60'],
            'published_year' => ['nullable', 'integer', 'min:1000', 'max:'.now()->year],
            'category' => ['nullable', 'string', 'max:120'],
            'shelf_location' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    private function expireReservations(School $school): void
    {
        BookReservation::query()
            ->where('school_id', $school->getKey())
            ->where('status', BookReservation::STATUS_WAITING)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update(['status' => BookReservation::STATUS_EXPIRED]);
    }

    private function school(Request $request, TenantContext $context): School
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Tenant context is required.');

        if ($request->user()?->school_id) {
            return $tenant->schools()->whereKey($request->user()->school_id)->firstOrFail();
        }
        abort_unless($tenant->schools()->count() === 1, 409, 'This user must have a school assigned to manage the library.');

        return $tenant->schools()->firstOrFail();
    }

    private function bookForSchool(School $school, int $id): Book
    {
        return Book::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
    }

    private function copyForSchool(School $school, int $id): BookCopy
    {
        return BookCopy::query()->where('school_id', $school->getKey())->whereKey($id)->with('book')->firstOrFail();
    }

    private function loanForSchool(School $school, int $id): BookLoan
    {
        return BookLoan::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
    }

    private function reservationForSchool(School $school, int $id): BookReservation
    {
        return BookReservation::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
    }

    private function perPage(Request $request): int
    {
        return $this->apiPerPage($request);
    }
}
