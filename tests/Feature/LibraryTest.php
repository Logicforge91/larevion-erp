<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BookLoan;
use App\Models\BookReservation;
use App\Models\School;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\LibraryService;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Library module (sprint gap-fill): real Book/BookCopy/BookLoan/BookReservation
 * records replace the generic WorkspaceRecord JSON used by the library screens.
 * Permissions library.* are granted to the global librarian role by migration
 * 2026_12_11_083947, which PermissionService falls back to.
 */
class LibraryTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private School $school;

    private School $otherSchool;

    private User $librarian;

    private Student $student;

    private Student $otherSchoolStudent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Library Test Tenant',
            'slug' => 'library-test',
            'status' => 'active',
        ]);
        $this->school = School::forceCreate([
            'name' => 'Greenwood Academy',
            'tenant_id' => $this->tenant->id,
            'slug' => 'library-greenwood',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        $this->otherSchool = School::forceCreate([
            'name' => 'Riverdale School',
            'tenant_id' => $this->tenant->id,
            'slug' => 'library-riverdale',
            'status' => 'active',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
        app(TenantContext::class)->set($this->tenant);

        $this->librarian = $this->userFor('librarian', 'librarian@example.test');
        $this->student = Student::forceCreate([
            'school_id' => $this->school->id,
            'admission_number' => 'ADM-001',
            'first_name' => 'Asha',
            'last_name' => 'Rao',
            'class_name' => 'Class 6',
            'section' => 'A',
            'status' => 'active',
        ]);
        $this->otherSchoolStudent = Student::forceCreate([
            'school_id' => $this->otherSchool->id,
            'admission_number' => 'ADM-002',
            'first_name' => 'Ravi',
            'last_name' => 'Khan',
            'class_name' => 'Class 6',
            'section' => 'B',
            'status' => 'active',
        ]);
    }

    private function userFor(string $role, string $email, ?School $school = null): User
    {
        $user = User::forceCreate([
            'name' => ucfirst(str_replace('_', ' ', $role)).' User',
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'school_id' => ($school ?? $this->school)->id,
            'is_active' => true,
        ]);
        TenantMembership::forceCreate([
            'tenant_id' => $this->tenant->id,
            'user_id' => $user->id,
            'role' => $role,
            'status' => 'active',
        ]);

        return $user;
    }

    private function createBookWithCopy(string $accession = 'ACC-1'): array
    {
        $book = Book::forceCreate([
            'school_id' => $this->school->id,
            'title' => 'A Brief History of Time',
            'author' => 'Stephen Hawking',
            'isbn' => '9780553380163',
            'category' => 'Science',
            'is_active' => true,
        ]);
        $copy = BookCopy::forceCreate([
            'school_id' => $this->school->id,
            'book_id' => $book->id,
            'accession_number' => $accession,
            'barcode' => 'BC-'.$accession,
            'status' => BookCopy::STATUS_AVAILABLE,
            'condition' => 'good',
        ]);

        return [$book, $copy];
    }

    public function test_librarian_creates_book_and_copy_and_dashboard_reports_them(): void
    {
        $this->actingAs($this->librarian)
            ->postJson('/api/v1/library/books', [
                'title' => 'The Selfish Gene',
                'author' => 'Richard Dawkins',
                'isbn' => '9780198789065',
                'category' => 'Science',
            ])
            ->assertCreated()
            ->assertJsonPath('data.title', 'The Selfish Gene');

        $book = Book::query()->where('title', 'The Selfish Gene')->firstOrFail();

        $this->actingAs($this->librarian)
            ->postJson("/api/v1/library/books/{$book->id}/copies", [
                'accession_number' => 'ACC-100',
                'barcode' => 'BC-100',
                'condition' => 'good',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', BookCopy::STATUS_AVAILABLE);

        $this->actingAs($this->librarian)
            ->getJson('/api/v1/library/dashboard')
            ->assertOk()
            ->assertJsonPath('data.books', 1)
            ->assertJsonPath('data.copies', 1)
            ->assertJsonPath('data.available_copies', 1)
            ->assertJsonPath('data.fine_per_day', 5);
    }

    public function test_issue_to_student_marks_copy_issued_and_blocks_second_issue(): void
    {
        [, $copy] = $this->createBookWithCopy();

        $response = $this->actingAs($this->librarian)
            ->postJson('/api/v1/library/loans/issue', [
                'book_copy_id' => $copy->id,
                'borrower_type' => BookLoan::BORROWER_STUDENT,
                'borrower_id' => $this->student->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.borrower_name', 'Asha Rao')
            ->assertJsonPath('data.status', BookLoan::STATUS_ISSUED);

        $this->assertSame(BookCopy::STATUS_ISSUED, $copy->refresh()->status);
        $this->assertDatabaseHas('book_loans', ['id' => $response->json('data.id'), 'school_id' => $this->school->id]);

        $this->actingAs($this->librarian)
            ->postJson('/api/v1/library/loans/issue', [
                'book_copy_id' => $copy->id,
                'borrower_type' => BookLoan::BORROWER_STUDENT,
                'borrower_id' => $this->student->id,
            ])
            ->assertUnprocessable();
    }

    public function test_overdue_return_records_fine_and_fine_can_be_paid(): void
    {
        [, $copy] = $this->createBookWithCopy();
        $service = app(LibraryService::class);

        $loan = $service->issueBook(
            $this->school,
            $copy,
            BookLoan::BORROWER_STUDENT,
            (int) $this->student->id,
            $this->librarian,
            Carbon::now()->subDays(6),
        );

        $this->assertSame(1, $service->sweepOverdue($this->school));
        $this->actingAs($this->librarian)
            ->getJson('/api/v1/library/loans?status='.BookLoan::STATUS_OVERDUE)
            ->assertOk()
            ->assertJsonPath('data.data.0.id', $loan->id);

        $returned = $service->returnBook($this->school, $loan, $this->librarian);
        $this->assertSame(BookLoan::STATUS_RETURNED, $returned->status);
        $this->assertSame('30.00', (string) $returned->fine_amount);
        $this->assertSame('30.00', $returned->fine_outstanding);
        $this->assertSame(BookCopy::STATUS_AVAILABLE, $copy->refresh()->status);

        $this->actingAs($this->librarian)
            ->postJson("/api/v1/library/loans/{$loan->id}/fine-payment", ['amount' => 30])
            ->assertOk()
            ->assertJsonPath('data.fine_outstanding', '0.00');
    }

    public function test_fine_can_be_waived_and_overpayment_rejected(): void
    {
        [, $copy] = $this->createBookWithCopy();
        $service = app(LibraryService::class);
        $loan = $service->issueBook($this->school, $copy, BookLoan::BORROWER_STUDENT, (int) $this->student->id, $this->librarian, Carbon::now()->subDays(2));
        $service->returnBook($this->school, $loan, $this->librarian);
        $this->assertSame('10.00', (string) $loan->refresh()->fine_amount);

        $this->actingAs($this->librarian)
            ->postJson("/api/v1/library/loans/{$loan->id}/fine-payment", ['amount' => 11])
            ->assertUnprocessable();

        $this->actingAs($this->librarian)
            ->postJson("/api/v1/library/loans/{$loan->id}/waive-fine")
            ->assertOk()
            ->assertJsonPath('data.fine_waived', true)
            ->assertJsonPath('data.fine_outstanding', '0.00');
    }

    public function test_reservation_is_fulfilled_by_issuing_a_copy(): void
    {
        [$book, $copy] = $this->createBookWithCopy('ACC-9');

        $this->actingAs($this->librarian)
            ->postJson('/api/v1/library/reservations', [
                'book_id' => $book->id,
                'borrower_type' => BookLoan::BORROWER_USER,
                'borrower_id' => $this->librarian->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', BookReservation::STATUS_WAITING);

        $this->actingAs($this->librarian)
            ->postJson('/api/v1/library/reservations', [
                'book_id' => $book->id,
                'borrower_type' => BookLoan::BORROWER_USER,
                'borrower_id' => $this->librarian->id,
            ])
            ->assertUnprocessable();

        $reservation = BookReservation::query()->firstOrFail();

        $this->actingAs($this->librarian)
            ->postJson("/api/v1/library/reservations/{$reservation->id}/fulfil", ['book_copy_id' => $copy->id])
            ->assertCreated()
            ->assertJsonPath('data.borrower_name', $this->librarian->name);

        $reservation->refresh();
        $this->assertSame(BookReservation::STATUS_FULFILLED, $reservation->status);
        $this->assertSame($copy->id, (int) $reservation->fulfilled_copy_id);
        $this->assertNotNull($reservation->fulfilled_loan_id);
    }

    public function test_borrowers_and_copies_from_another_school_are_rejected(): void
    {
        [, $copy] = $this->createBookWithCopy();

        $this->actingAs($this->librarian)
            ->postJson('/api/v1/library/loans/issue', [
                'book_copy_id' => $copy->id,
                'borrower_type' => BookLoan::BORROWER_STUDENT,
                'borrower_id' => $this->otherSchoolStudent->id,
            ])
            ->assertUnprocessable();

        $otherBook = Book::forceCreate([
            'school_id' => $this->otherSchool->id,
            'title' => 'Other School Book',
            'is_active' => true,
        ]);
        $otherCopy = BookCopy::forceCreate([
            'school_id' => $this->otherSchool->id,
            'book_id' => $otherBook->id,
            'accession_number' => 'ACC-OTHER',
            'status' => BookCopy::STATUS_AVAILABLE,
        ]);

        $this->actingAs($this->librarian)
            ->postJson('/api/v1/library/loans/issue', [
                'book_copy_id' => $otherCopy->id,
                'borrower_type' => BookLoan::BORROWER_STUDENT,
                'borrower_id' => $this->student->id,
            ])
            ->assertUnprocessable();

        $this->actingAs($this->librarian)
            ->getJson("/api/v1/library/books/{$otherBook->id}")
            ->assertNotFound();
    }

    public function test_user_without_library_create_permission_is_forbidden(): void
    {
        $teacher = $this->userFor('teacher', 'teacher-lib@example.test');

        $this->actingAs($teacher)
            ->postJson('/api/v1/library/books', ['title' => 'Forbidden Book'])
            ->assertForbidden();
    }

    public function test_library_screens_render_real_books_and_generic_records_are_closed(): void
    {
        [$book] = $this->createBookWithCopy();

        $this->actingAs($this->librarian)
            ->get(route('school-admin.operations.screen', ['module' => 'library', 'screen' => 'catalogue']))
            ->assertOk()
            ->assertSee('A Brief History of Time')
            ->assertSee(route('school-admin.library.books.store', [], false), false);

        $this->actingAs($this->librarian)
            ->post(route('school-admin.workspace.records.store', ['module' => 'library', 'screen' => 'catalogue']), [
                'name' => 'Generic placeholder',
                'status' => 'active',
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('workspace_records', ['name' => 'Generic placeholder']);
        $this->assertSame(1, Book::query()->whereKey($book->id)->count());
    }

    public function test_catalogue_screen_paginates_books(): void
    {
        for ($i = 1; $i <= 30; $i++) {
            Book::forceCreate([
                'school_id' => $this->school->id,
                'title' => sprintf('Paged Book %02d', $i),
                'author' => 'Paged Author',
                'is_active' => true,
            ]);
        }

        $url = route('school-admin.operations.screen', ['module' => 'library', 'screen' => 'catalogue']);

        $this->actingAs($this->librarian)
            ->get($url)
            ->assertOk()
            ->assertSee('30 titles')
            ->assertSee('Paged Book 01')
            ->assertDontSee('Paged Book 30')
            ->assertSee('page=2', false);

        $this->actingAs($this->librarian)
            ->get($url.'?page=2')
            ->assertOk()
            ->assertSee('Paged Book 30')
            ->assertDontSee('Paged Book 01');
    }
}
