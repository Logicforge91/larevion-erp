@php
    $libraryBooks = $libraryBooks ?? collect();
    $libraryCopies = $libraryCopies ?? collect();
    $libraryReservations = $libraryReservations ?? collect();
    $libraryActiveLoans = $libraryActiveLoans ?? collect();
    $libraryBorrowers = $libraryBorrowers ?? collect();
    $availableCopies = $libraryCopies->where('status', \App\Models\BookCopy::STATUS_AVAILABLE);
@endphp

@if (in_array($screen, ['catalogue', 'add-book'], true))
<section class="module-card operations-form-card" id="library-book-form">
    <div class="module-card__heading"><div><h2>Add book</h2><p>Add a title to the {{ $school->name }} catalogue. Register physical copies afterwards from Book copies.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.library.books.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Title</span><input name="title" value="{{ old('title') }}" maxlength="255" required></label>
            <label class="operations-field"><span>Author</span><input name="author" value="{{ old('author') }}" maxlength="255"></label>
            <label class="operations-field"><span>ISBN</span><input name="isbn" value="{{ old('isbn') }}" maxlength="20"></label>
            <label class="operations-field"><span>Publisher</span><input name="publisher" value="{{ old('publisher') }}" maxlength="255"></label>
            <label class="operations-field"><span>Edition</span><input name="edition" value="{{ old('edition') }}" maxlength="60"></label>
            <label class="operations-field"><span>Published year</span><input name="published_year" type="number" min="1000" max="{{ now()->year }}" value="{{ old('published_year') }}"></label>
            <label class="operations-field"><span>Category</span><input name="category" value="{{ old('category') }}" maxlength="120"></label>
            <label class="operations-field"><span>Shelf location</span><input name="shelf_location" value="{{ old('shelf_location') }}" maxlength="120"></label>
            <label class="operations-field operations-field--wide"><span>Description</span><textarea name="description" rows="3">{{ old('description') }}</textarea></label>
        </div>
        <div class="operations-form-footer"><span>Catalogue entries are scoped to {{ $school->name }}.</span><button class="ui-button ui-button--primary" type="submit">Add book</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Book catalogue</h2><p>{{ $libraryBooks->count() }} titles · {{ $libraryCopies->count() }} copies · {{ $availableCopies->count() }} available</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Title</th><th>Author</th><th>ISBN</th><th>Category</th><th>Copies</th><th>Available</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($libraryBooks as $book)
            <tr>
                <td><strong>{{ $book->title }}</strong>@if($book->shelf_location)<small>{{ $book->shelf_location }}</small>@endif</td>
                <td>{{ $book->author ?: '—' }}</td><td>{{ $book->isbn ?: '—' }}</td><td>{{ $book->category ?: '—' }}</td>
                <td>{{ $book->copies_count }}</td><td>{{ $book->available_copies_count }}</td><td>{{ $book->is_active ? 'Active' : 'Inactive' }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.library.books.update', ['book' => $book->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Title<input name="title" value="{{ $book->title }}" maxlength="255" required></label>
                            <label>Author<input name="author" value="{{ $book->author }}" maxlength="255"></label>
                            <label>ISBN<input name="isbn" value="{{ $book->isbn }}" maxlength="20"></label>
                            <label>Category<input name="category" value="{{ $book->category }}" maxlength="120"></label>
                            <label>Shelf location<input name="shelf_location" value="{{ $book->shelf_location }}" maxlength="120"></label>
                            <label>Status<select name="is_active"><option value="1" @selected($book->is_active)>Active</option><option value="0" @selected(! $book->is_active)>Inactive</option></select></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('school-admin.library.books.destroy', ['book' => $book->id]) }}" data-confirm="Delete {{ $book->title }}? Copies with active loans cannot be deleted." class="operations-row-actions">@csrf @method('DELETE')<button class="operations-row-button operations-row-button--danger" type="submit">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="8"><div class="operations-empty"><strong>No books yet</strong><span>Add the first title using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if (in_array($screen, ['book-copies', 'stock-verification'], true))
<section class="module-card operations-form-card" id="library-copy-form">
    <div class="module-card__heading"><div><h2>Register copy</h2><p>Each physical copy needs a unique accession number within {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.library.copies.store', ['book' => '__BOOK__']) }}" data-library-copy-form>
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Book</span><select name="book_id" required data-library-book-select><option value="">Select a book</option>@foreach($libraryBooks as $book)<option value="{{ $book->id }}" @selected((string) old('book_id') === (string) $book->id)>{{ $book->title }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Accession number</span><input name="accession_number" value="{{ old('accession_number') }}" maxlength="60" required></label>
            <label class="operations-field"><span>Barcode</span><input name="barcode" value="{{ old('barcode') }}" maxlength="60"></label>
            <label class="operations-field"><span>Condition</span><select name="condition"><option value="good">Good</option><option value="fair">Fair</option><option value="poor">Poor</option></select></label>
            <label class="operations-field"><span>Purchased on</span><input name="purchased_on" type="date" value="{{ old('purchased_on') }}"></label>
            <label class="operations-field"><span>Price</span><input name="price" type="number" min="0" step="0.01" value="{{ old('price') }}"></label>
        </div>
        <div class="operations-form-footer"><span>New copies start as available.</span><button class="ui-button ui-button--primary" type="submit">Register copy</button></div>
    </form>
</section>
<script>document.querySelectorAll('[data-library-copy-form]').forEach(function (f) { var s = f.querySelector('[data-library-book-select]'); var template = f.action; var sync = function () { f.action = template.replace('__BOOK__', s.value || '__BOOK__'); }; s.addEventListener('change', sync); sync(); });</script>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>{{ $screen === 'stock-verification' ? 'Stock verification' : 'Book copies' }}</h2><p>{{ $libraryCopies->count() }} copies on record for {{ $school->name }}.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Accession</th><th>Book</th><th>Barcode</th><th>Condition</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($libraryCopies as $copy)
            <tr>
                <td><strong>{{ $copy->accession_number }}</strong></td><td>{{ $copy->book?->title ?: '—' }}</td><td>{{ $copy->barcode ?: '—' }}</td><td>{{ $copy->condition ?: '—' }}</td><td>{{ ucfirst($copy->status) }}</td>
                <td>
                    @if($screen === 'stock-verification')
                        <form method="POST" action="{{ route('school-admin.library.copies.verify', ['copy' => $copy->id]) }}" class="operations-row-actions">@csrf<input type="hidden" name="present" value="1"><button class="operations-row-button" type="submit">Verify present</button></form>
                        <form method="POST" action="{{ route('school-admin.library.copies.verify', ['copy' => $copy->id]) }}" class="operations-row-actions">@csrf<input type="hidden" name="present" value="0"><button class="operations-row-button" type="submit">Mark missing</button></form>
                    @else
                        <form method="POST" action="{{ route('school-admin.library.copies.update', ['copy' => $copy->id]) }}" class="operations-row-actions">@csrf @method('PATCH')
                            <select name="status" aria-label="Status for {{ $copy->accession_number }}">@foreach(\App\Models\BookCopy::STATUSES as $status)<option value="{{ $status }}" @selected($copy->status === $status)>{{ ucfirst($status) }}</option>@endforeach</select>
                            <button class="operations-row-button" type="submit">Save</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No copies yet</strong><span>Register a copy using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'issue')
<section class="module-card operations-form-card" id="library-issue-form">
    <div class="module-card__heading"><div><h2>Issue book</h2><p>Select an available copy and a student or staff borrower.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.library.loans.issue') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Copy</span><select name="book_copy_id" required><option value="">Select an available copy</option>@foreach($availableCopies as $copy)<option value="{{ $copy->id }}" @selected((string) old('book_copy_id') === (string) $copy->id)>{{ $copy->accession_number }} — {{ $copy->book?->title }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Borrower</span><select name="borrower" required><option value="">Select borrower</option>@foreach($libraryBorrowers as $borrower)<option value="{{ $borrower['value'] }}" @selected(old('borrower') === $borrower['value'])>{{ $borrower['label'] }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Due date</span><input name="due_at" type="date" value="{{ old('due_at') }}"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Default loan period is 14 days.</span><button class="ui-button ui-button--primary" type="submit">Issue book</button></div>
    </form>
</section>
@endif

@if (in_array($screen, ['issue', 'return', 'overdue'], true))
<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>{{ $screen === 'overdue' ? 'Overdue loans' : 'Active loans' }}</h2><p>{{ $libraryActiveLoans->count() }} books currently out.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Borrower</th><th>Book</th><th>Accession</th><th>Issued</th><th>Due</th><th>Status</th><th>Fine</th><th>Actions</th></tr></thead><tbody>
        @forelse($libraryActiveLoans->when($screen === 'overdue', fn ($loans) => $loans->filter(fn ($loan) => $loan->isOverdue())) as $loan)
            <tr>
                <td><strong>{{ $loan->borrower_name }}</strong><small>{{ ucfirst($loan->borrower_type) }}</small></td>
                <td>{{ $loan->copy?->book?->title ?: '—' }}</td><td>{{ $loan->copy?->accession_number ?: '—' }}</td>
                <td>{{ $loan->issued_at?->format('d M Y') }}</td><td>{{ $loan->due_at?->format('d M Y') }}</td>
                <td>{{ $loan->isOverdue() ? 'Overdue' : ucfirst($loan->status) }}</td>
                <td>{{ number_format(app(\App\Services\LibraryService::class)->calculateFine($loan->school, $loan), 2) }}</td>
                <td>
                    <form method="POST" action="{{ route('school-admin.library.loans.return', ['loan' => $loan->id]) }}" class="operations-row-actions">@csrf
                        <select name="copy_status" aria-label="Return condition"><option value="available">Available</option><option value="damaged">Damaged</option><option value="lost">Lost</option></select>
                        <button class="operations-row-button" type="submit">Return</button>
                    </form>
                    <form method="POST" action="{{ route('school-admin.library.loans.renew', ['loan' => $loan->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Renew 14 days</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="8"><div class="operations-empty"><strong>No active loans</strong><span>Issued books will appear here.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>

@if ($screen === 'return')
<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Closed loans &amp; fines</h2><p>Record fine payments or waive fines for returned books.</p></div></div>
    @php
        $closedLoans = \App\Models\BookLoan::query()->where('school_id', $school->getKey())->whereNotIn('status', \App\Models\BookLoan::ACTIVE_STATUSES)->with('copy.book')->latest('returned_at')->limit(50)->get();
    @endphp
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Borrower</th><th>Book</th><th>Returned</th><th>Status</th><th>Fine</th><th>Paid</th><th>Outstanding</th><th>Actions</th></tr></thead><tbody>
        @forelse($closedLoans as $loan)
            <tr>
                <td>{{ $loan->borrower_name }}</td><td>{{ $loan->copy?->book?->title ?: '—' }}</td><td>{{ $loan->returned_at?->format('d M Y') ?: '—' }}</td><td>{{ ucfirst($loan->status) }}{{ $loan->fine_waived ? ' (waived)' : '' }}</td>
                <td>{{ number_format((float) $loan->fine_amount, 2) }}</td><td>{{ number_format((float) $loan->fine_paid_amount, 2) }}</td><td>{{ number_format((float) $loan->fine_outstanding, 2) }}</td>
                <td>
                    @if((float) $loan->fine_outstanding > 0)
                        <form method="POST" action="{{ route('school-admin.library.loans.fine-payment', ['loan' => $loan->id]) }}" class="operations-row-actions">@csrf<input name="amount" type="number" min="0.01" step="0.01" max="{{ $loan->fine_outstanding }}" required aria-label="Payment amount"><button class="operations-row-button" type="submit">Record payment</button></form>
                        <form method="POST" action="{{ route('school-admin.library.loans.waive-fine', ['loan' => $loan->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Waive fine</button></form>
                    @else
                        <span>Settled</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8"><div class="operations-empty"><strong>No closed loans yet</strong><span>Returned books and their fines will appear here.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif
@endif

@if ($screen === 'reservation')
<section class="module-card operations-form-card" id="library-reservation-form">
    <div class="module-card__heading"><div><h2>New reservation</h2><p>Reserve a title for a student or staff borrower.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.library.reservations.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Book</span><select name="book_id" required><option value="">Select a book</option>@foreach($libraryBooks->where('is_active', true) as $book)<option value="{{ $book->id }}" @selected((string) old('book_id') === (string) $book->id)>{{ $book->title }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Borrower</span><select name="borrower" required><option value="">Select borrower</option>@foreach($libraryBorrowers as $borrower)<option value="{{ $borrower['value'] }}" @selected(old('borrower') === $borrower['value'])>{{ $borrower['label'] }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Expires</span><input name="expires_at" type="date" value="{{ old('expires_at') }}"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Reservations expire after 7 days by default.</span><button class="ui-button ui-button--primary" type="submit">Create reservation</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Reservations</h2><p>Fulfil a waiting reservation by issuing an available copy of the book.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Borrower</th><th>Book</th><th>Reserved</th><th>Expires</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($libraryReservations as $reservation)
            <tr>
                <td><strong>{{ $reservation->borrower_name }}</strong><small>{{ ucfirst($reservation->borrower_type) }}</small></td>
                <td>{{ $reservation->book?->title ?: '—' }}</td><td>{{ $reservation->reserved_at?->format('d M Y') }}</td><td>{{ $reservation->expires_at?->format('d M Y') ?: '—' }}</td>
                <td>{{ ucfirst($reservation->status) }}</td>
                <td>
                    @if($reservation->status === \App\Models\BookReservation::STATUS_WAITING)
                        <form method="POST" action="{{ route('school-admin.library.reservations.fulfil', ['reservation' => $reservation->id]) }}" class="operations-row-actions">@csrf
                            <select name="book_copy_id" required aria-label="Copy to issue"><option value="">Select copy</option>@foreach($availableCopies->where('book_id', $reservation->book_id) as $copy)<option value="{{ $copy->id }}">{{ $copy->accession_number }}</option>@endforeach</select>
                            <button class="operations-row-button" type="submit">Fulfil &amp; issue</button>
                        </form>
                        <form method="POST" action="{{ route('school-admin.library.reservations.cancel', ['reservation' => $reservation->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Cancel</button></form>
                    @else
                        <span>—</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No reservations yet</strong><span>Create a reservation using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif
