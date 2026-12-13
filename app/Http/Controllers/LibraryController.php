<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BookLoan;
use App\Models\BookReservation;
use App\Models\School;
use App\Services\LibraryService;
use App\Support\SchoolWorkspace;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LibraryController extends Controller
{
    public function __construct(
        private readonly LibraryService $library,
        private readonly SchoolWorkspace $workspace,
    ) {}

    public function storeBook(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->bookRules());
        $this->library->createBook($school, $data, $request->user());

        return back()->with('status', 'Book added to the catalogue.');
    }

    public function updateBook(Request $request, int $book): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->bookRules(updating: true));
        $this->library->updateBook($school, $this->bookForSchool($school, $book), $data);

        return back()->with('status', 'Book updated.');
    }

    public function destroyBook(int $book): RedirectResponse
    {
        $school = $this->school();
        $this->library->deleteBook($school, $this->bookForSchool($school, $book));

        return back()->with('status', 'Book deleted.');
    }

    public function storeCopy(Request $request, int $book): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'accession_number' => ['required', 'string', 'max:60', Rule::unique('book_copies', 'accession_number')->where('school_id', $school->getKey())],
            'barcode' => ['nullable', 'string', 'max:60', Rule::unique('book_copies', 'barcode')->where('school_id', $school->getKey())],
            'condition' => ['nullable', 'string', 'max:20'],
            'purchased_on' => ['nullable', 'date'],
            'price' => ['nullable', 'numeric', 'min:0'],
        ]);
        $this->library->createCopy($school, $this->bookForSchool($school, $book), $data);

        return back()->with('status', 'Copy registered.');
    }

    public function updateCopy(Request $request, int $copy): RedirectResponse
    {
        $school = $this->school();
        $model = $this->copyForSchool($school, $copy);
        $data = $request->validate([
            'status' => ['sometimes', 'string', Rule::in(BookCopy::STATUSES)],
            'condition' => ['nullable', 'string', 'max:20'],
            'barcode' => ['nullable', 'string', 'max:60', Rule::unique('book_copies', 'barcode')->where('school_id', $school->getKey())->ignore($model->getKey())],
        ]);
        $this->library->updateCopy($school, $model, $data);

        return back()->with('status', 'Copy updated.');
    }

    public function verifyCopy(Request $request, int $copy): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate(['present' => ['required', 'boolean']]);
        $this->library->verifyCopy($school, $this->copyForSchool($school, $copy), (bool) $data['present'], $request->user());

        return back()->with('status', $data['present'] ? 'Copy verified in stock.' : 'Copy marked missing.');
    }

    public function issueBook(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'book_copy_id' => ['required', 'integer', Rule::exists('book_copies', 'id')->where('school_id', $school->getKey())],
            'borrower' => ['required', 'string'],
            'due_at' => ['nullable', 'date', 'after:now'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        [$type, $id] = $this->parseBorrower($data['borrower']);

        $this->library->issueBook(
            $school,
            $this->copyForSchool($school, (int) $data['book_copy_id']),
            $type,
            $id,
            $request->user(),
            isset($data['due_at']) ? Carbon::parse($data['due_at']) : null,
            $data['notes'] ?? null,
        );

        return back()->with('status', 'Book issued.');
    }

    public function returnBook(Request $request, int $loan): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'copy_status' => ['sometimes', 'string', Rule::in([BookCopy::STATUS_AVAILABLE, BookCopy::STATUS_DAMAGED, BookCopy::STATUS_LOST])],
            'condition' => ['nullable', 'string', 'max:20'],
        ]);

        $returned = $this->library->returnBook(
            $school,
            $this->loanForSchool($school, $loan),
            $request->user(),
            $data['copy_status'] ?? BookCopy::STATUS_AVAILABLE,
            $data['condition'] ?? null,
        );

        return back()->with('status', (float) $returned->fine_amount > 0
            ? 'Book returned. Fine of '.$returned->fine_amount.' recorded.'
            : 'Book returned.');
    }

    public function renewLoan(Request $request, int $loan): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate(['due_at' => ['nullable', 'date']]);
        $this->library->renewLoan($school, $this->loanForSchool($school, $loan), isset($data['due_at']) ? Carbon::parse($data['due_at']) : null);

        return back()->with('status', 'Loan renewed.');
    }

    public function payFine(Request $request, int $loan): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate(['amount' => ['required', 'numeric', 'min:0.01']]);
        $this->library->recordFinePayment($school, $this->loanForSchool($school, $loan), (float) $data['amount']);

        return back()->with('status', 'Fine payment recorded.');
    }

    public function waiveFine(int $loan): RedirectResponse
    {
        $school = $this->school();
        $this->library->waiveFine($school, $this->loanForSchool($school, $loan));

        return back()->with('status', 'Fine waived.');
    }

    public function storeReservation(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'book_id' => ['required', 'integer', Rule::exists('books', 'id')->where('school_id', $school->getKey())],
            'borrower' => ['required', 'string'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        [$type, $id] = $this->parseBorrower($data['borrower']);

        $this->library->createReservation(
            $school,
            $this->bookForSchool($school, (int) $data['book_id']),
            $type,
            $id,
            isset($data['expires_at']) ? Carbon::parse($data['expires_at']) : null,
            $data['notes'] ?? null,
        );

        return back()->with('status', 'Reservation created.');
    }

    public function fulfilReservation(Request $request, int $reservation): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'book_copy_id' => ['required', 'integer', Rule::exists('book_copies', 'id')->where('school_id', $school->getKey())],
            'due_at' => ['nullable', 'date', 'after:now'],
        ]);

        $this->library->fulfilReservation(
            $school,
            $this->reservationForSchool($school, $reservation),
            $this->copyForSchool($school, (int) $data['book_copy_id']),
            $request->user(),
            isset($data['due_at']) ? Carbon::parse($data['due_at']) : null,
        );

        return back()->with('status', 'Reservation fulfilled and book issued.');
    }

    public function cancelReservation(int $reservation): RedirectResponse
    {
        $school = $this->school();
        $this->library->cancelReservation($school, $this->reservationForSchool($school, $reservation));

        return back()->with('status', 'Reservation cancelled.');
    }

    /**
     * @return array{0: string, 1: int}
     */
    private function parseBorrower(string $borrower): array
    {
        $parts = explode(':', $borrower, 2);
        if (count($parts) !== 2 || ! ctype_digit($parts[1])) {
            throw ValidationException::withMessages(['borrower' => 'Select a student or staff borrower.']);
        }
        $this->library->validateBorrowerInput($parts[0], (int) $parts[1]);

        return [$parts[0], (int) $parts[1]];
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

    private function school(): School
    {
        $school = $this->workspace->current();
        abort_unless($school->exists, 403, 'Select an active school workspace before using the library.');

        return $school;
    }

    private function bookForSchool(School $school, int $id): Book
    {
        return Book::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
    }

    private function copyForSchool(School $school, int $id): BookCopy
    {
        return BookCopy::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
    }

    private function loanForSchool(School $school, int $id): BookLoan
    {
        return BookLoan::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
    }

    private function reservationForSchool(School $school, int $id): BookReservation
    {
        return BookReservation::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
    }
}
