@php($kind = $screenConfig['kind'])
<div class="vendor-page" data-vendor-kind="{{ $kind }}">
    @php($headingTarget = match ($screen) { 'all-products' => 'add-product', 'stock' => 'stock-adjustments', default => null })
    <div class="vendor-breadcrumbs"><a href="{{ route('vendor.dashboard', ['workspace' => 'vendor']) }}">Vendor Portal</a><span>/</span><a href="{{ route('vendor.screen', ['screen' => $moduleConfig['default']]) }}">{{ $moduleConfig['label'] }}</a><span>/</span><strong>{{ $screenConfig['title'] }}</strong></div>
    <section class="vendor-page-heading"><div><span class="vendor-eyebrow"><svg class="icon icon-sm"><use href="#icon-{{ $moduleConfig['icon'] }}"/></svg>{{ $moduleConfig['label'] }} workspace</span><h1>{{ $screenConfig['title'] }}</h1><p>{{ $screenConfig['description'] }}@if ($kind === 'dashboard' && ! empty($roleUx['heroLine'] ?? null)) {{ $roleUx['heroLine'] }}@endif</p></div>@if($headingTarget)<div class="vendor-heading-actions"><a class="ui-button ui-button--outline" href="{{ route('vendor.screen', ['screen' => $headingTarget]) }}">{{ $screenConfig['action'] }}</a></div>@endif</section>
    @if (session('status'))<div class="vendor-success-notice" role="status">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="vendor-error-notice" role="alert">Please correct the highlighted fields and try again.</div>@endif
    <section class="vendor-stat-grid" aria-label="{{ $moduleConfig['label'] }} summary">@foreach($stats as $stat)<article class="vendor-stat-card"><div class="vendor-stat-card__top"><span class="vendor-stat-icon vendor-stat-icon--{{ $stat['tone'] }}"><svg class="icon"><use href="#icon-{{ $stat['icon'] }}"/></svg></span><span class="vendor-stat-live">Live</span></div><strong>{{ $stat['value'] }}</strong><span>{{ $stat['label'] }}</span><small>{{ $stat['hint'] }}</small></article>@endforeach</section>

    @if($module === 'schools' && $screen === 'assigned-schools')
        <section class="module-card vendor-form-card"><div class="module-card__heading"><div><h2>Request a school assignment</h2><p>School access must be approved before products can be mapped to its catalogue.</p></div></div>
            @if($availableSchools->isNotEmpty())
                <form class="vendor-form" method="POST" action="{{ route('vendor.school-assignments.store') }}">@csrf<div class="vendor-field-grid"><label class="vendor-field"><span>School <em>*</em></span><select name="school_id" required>@foreach($availableSchools as $availableSchool)<option value="{{ $availableSchool->id }}">{{ $availableSchool->name }}</option>@endforeach</select></label></div><div class="vendor-form-actions"><button class="ui-button ui-button--primary" type="submit">Request assignment</button></div></form>
            @else
                <div class="vendor-empty-state"><strong>No additional schools available</strong><span>All active schools are already assigned or awaiting review.</span></div>
            @endif
        </section>
    @elseif($module === 'schools' && $screen === 'school-catalogues')
        <section class="module-card vendor-form-card"><div class="module-card__heading"><div><h2>Map a product</h2><p>Publish a vendor product for an approved school and optionally restrict it to classes.</p></div></div>
            @if($products->isNotEmpty() && $catalogueSchools->isNotEmpty())
                <form class="vendor-form" method="POST" action="{{ route('vendor.product-school-mappings.store') }}">@csrf<div class="vendor-field-grid"><label class="vendor-field"><span>Product <em>*</em></span><select name="vendor_product_id" required>@foreach($products as $product)<option value="{{ $product->id }}">{{ $product->name }} ({{ $product->sku }})</option>@endforeach</select></label><label class="vendor-field"><span>School <em>*</em></span><select name="school_id" required>@foreach($catalogueSchools as $assignment)<option value="{{ $assignment->school_id }}">{{ $assignment->school->name }}</option>@endforeach</select></label><label class="vendor-field"><span>Class eligibility</span><input type="text" name="class_eligibility" placeholder="10-A, 10-B"></label><label class="vendor-field"><span>School price (₹)</span><input type="number" name="price" min="0.01" step="0.01" placeholder="Use product price"></label></div><div class="vendor-form-actions"><button class="ui-button ui-button--primary" type="submit">Save catalogue mapping</button></div></form>
            @else
                <div class="vendor-empty-state"><strong>Approve a school and add a product first</strong><span>Catalogue mappings become available after both records exist.</span></div>
            @endif
        </section>
    @endif

    @if(in_array($kind, ['product-form', 'inventory-form', 'business-form', 'bank-form'], true))
        @php($formAction = match ($screen) { 'add-product' => route('vendor.products.store'), 'stock-adjustments' => route('vendor.inventory-adjustments.store'), 'business-profile' => route('vendor.profile.update'), 'bank-details' => route('vendor.bank-details.update'), default => route('vendor.screen', ['screen' => $screen]) })
        <form class="vendor-form" method="POST" action="{{ $formAction }}">@csrf @if(in_array($screen, ['business-profile', 'bank-details'], true))@method('PUT')@endif
            <section class="module-card"><div class="module-card__heading"><div><h2>{{ $screenConfig['title'] }}</h2><p>Enter values for this vendor record. Required fields are marked.</p></div></div>
                <div class="vendor-field-grid">@foreach($fields as $field)<label class="vendor-field {{ $field['type'] === 'textarea' ? 'vendor-field--wide' : '' }}"><span>{{ $field['label'] }} @if($field['required'] ?? false)<em>*</em>@endif</span>
                    @if($field['type'] === 'textarea')<textarea name="{{ $field['name'] }}" rows="4" @required($field['required'] ?? false)>{{ old($field['name'], $field['value'] ?? '') }}</textarea>
                    @elseif($field['type'] === 'product-select')<select name="{{ $field['name'] }}" @required($field['required'] ?? false)>@foreach($products as $product)<option value="{{ $product->id }}">{{ $product->name }} ({{ $product->stock_quantity }} in stock)</option>@endforeach</select>
                    @else<input type="{{ $field['type'] }}" name="{{ $field['name'] }}" value="{{ old($field['name'], $field['value'] ?? '') }}" @if(isset($field['step']))step="{{ $field['step'] }}"@endif @required($field['required'] ?? false)>@endif
                    @error($field['name'])<small class="field-error">{{ $message }}</small>@enderror</label>@endforeach</div>
                <div class="vendor-form-actions"><button class="ui-button ui-button--primary" type="submit">{{ $screenConfig['action'] }}</button></div>
            </section>
        </form>
    @elseif($kind === 'detail')
        <section class="vendor-detail-grid"><article class="module-card"><div class="module-card__heading"><h2>Business details</h2></div><div class="vendor-detail-list">@foreach($detailBlocks as $block)<div><small>{{ $block['label'] }}</small><strong>{{ $block['value'] }}</strong></div>@endforeach</div></article><article class="module-card"><div class="module-card__heading"><h2>Activity</h2></div><div class="vendor-empty-state"><strong>No activity records</strong><span>New activity will appear here as your workspace is used.</span></div></article></section>
    @elseif($kind === 'dashboard' || $kind === 'analytics')
        <section class="vendor-dashboard-grid">
            <article class="module-card vendor-chart-card">
                <div class="module-card__heading"><div><h2>Sales overview</h2><p>Live order and fulfilment activity from this vendor account.</p></div><span class="vendor-stat-live">Database connected</span></div>
                <div class="vendor-live-chart">
                    <div class="vendor-live-chart__summary"><div><span>Records in this view</span><strong>{{ count($rows) }}</strong></div><small>Updated {{ now()->format('d M Y, H:i') }}</small></div>
                    <div class="vendor-live-bars" aria-label="Live vendor metrics">
                        @foreach($stats as $stat)
                            @php($barHeight = max(12, min(100, ((int) $stat['value']) * 8)))
                            <div><i title="{{ $stat['value'] }} {{ $stat['label'] }}"></i><small>{{ $stat['label'] }}</small></div>
                        @endforeach
                    </div>
                </div>
                <div class="vendor-live-order-list">
                    @forelse($rows as $row)
                        <a href="{{ route('vendor.screen', ['screen' => 'new-orders']) }}"><span><strong>{{ $row['name'] ?? 'Vendor record' }}</strong><small>{{ $row['detail'] ?? '—' }}</small></span><span class="vendor-status-chip">{{ $row['status'] ?? '—' }}</span></a>
                    @empty
                        <div class="vendor-empty-state"><strong>No live order records yet</strong><span>Orders will appear here after a school places a marketplace order.</span></div>
                    @endforelse
                </div>
            </article>
            <article class="module-card vendor-action-card"><div class="module-card__heading"><h2>Next actions</h2></div><a href="{{ route('vendor.screen', ['screen' => 'add-product']) }}"><strong>Add a product</strong><small>Publish a new catalogue item.</small></a><a href="{{ route('vendor.screen', ['screen' => 'stock']) }}"><strong>Check low stock</strong><small>Review stock that needs replenishment.</small></a><a href="{{ route('vendor.screen', ['screen' => 'new-orders']) }}"><strong>Fulfill orders</strong><small>Process new school purchases.</small></a></article>
        </section>
    @elseif($kind === 'dashboard' || $kind === 'analytics')
        <section class="vendor-dashboard-grid"><article class="module-card vendor-chart-card"><div class="module-card__heading"><div><h2>Sales overview</h2><p>Sales and order totals from your vendor account.</p></div></div><div class="vendor-empty-state"><strong>{{ count($rows) }} recent order items</strong><span>Open Orders to update fulfillment status.</span></div></article><article class="module-card vendor-action-card"><div class="module-card__heading"><h2>Next actions</h2></div><a href="{{ route('vendor.screen', ['screen' => 'add-product']) }}"><strong>Add a product</strong><small>Publish a new catalogue item.</small></a><a href="{{ route('vendor.screen', ['screen' => 'stock']) }}"><strong>Check low stock</strong><small>Review stock that needs replenishment.</small></a><a href="{{ route('vendor.screen', ['screen' => 'new-orders']) }}"><strong>Fulfill orders</strong><small>Process new school purchases.</small></a></article></section>
    @else
        <section class="module-card vendor-list-card">
            <div class="module-card__heading"><div><h2>{{ $screenConfig['title'] }}</h2><p>Records are scoped to the current vendor account.</p></div></div>
            <div class="vendor-toolbar">
                <label class="vendor-search" for="vendor-record-search"><svg class="icon icon-sm"><use href="#icon-search"/></svg><input id="vendor-record-search" type="search" placeholder="Search records" aria-label="Search vendor records" data-vendor-search><kbd>/</kbd></label>
                <div class="vendor-toolbar-actions"><select data-vendor-status aria-label="Filter by status"><option value="">All statuses</option><option value="active">Active</option><option value="new">New</option><option value="processing">Processing</option><option value="shipped">Shipped</option><option value="delivered">Delivered</option><option value="pending">Pending</option><option value="rejected">Rejected</option></select><button class="ui-button ui-button--outline" type="button" data-vendor-reset>Reset</button></div>
            </div>
            <div class="vendor-list-meta"><strong><span data-vendor-count>{{ count($rows) }}</span> records</strong><span>Search and status filters apply to the current live result set.</span></div>
            <div class="vendor-table-wrap"><table class="data-table vendor-table"><thead><tr>@foreach($columns as $column)<th>{{ $column['label'] }}</th>@endforeach @if($module === 'orders')<th>Fulfillment</th>@endif</tr></thead><tbody>
                @forelse($rows as $row)
                    <tr data-vendor-row data-search="{{ strtolower(($row['name'] ?? '').' '.($row['detail'] ?? '').' '.($row['owner'] ?? '').' '.($row['status'] ?? '')) }}" data-status="{{ strtolower((string) ($row['status'] ?? '')) }}">@foreach($columns as $column)<td>{{ $row[$column['key']] ?? '—' }}</td>@endforeach
                        @if($module === 'orders')<td>@if($row['availableStatuses'])<form method="POST" action="{{ route('vendor.order-items.update', ['item' => $row['id']]) }}" class="vendor-inline-action">@csrf @method('PATCH')<select name="status" aria-label="Update order status">@foreach($row['availableStatuses'] as $status)<option value="{{ $status }}">{{ ucfirst($status) }}</option>@endforeach</select><button class="ui-button ui-button--outline" type="submit">Update</button></form>@else{{ $row['status'] }}@endif</td>@endif
                    </tr>
                @empty
                    <tr><td colspan="{{ count($columns) + ($module === 'orders' ? 1 : 0) }}"><div class="vendor-empty-state"><strong>No records found</strong><span>Records will appear here after activity is recorded.</span></div></td></tr>
                @endforelse
            </tbody></table><div class="vendor-empty" data-vendor-empty hidden><strong>No matching records</strong><span>Try another search or status filter.</span></div></div>
            <div class="vendor-list-footer"><span>Showing <b data-vendor-footer-count>{{ count($rows) }}</b> of {{ count($rows) }}</span><div><button class="vendor-page-button" type="button" disabled>‹</button><button class="vendor-page-button is-current" type="button">1</button><button class="vendor-page-button" type="button" disabled>›</button></div></div>
        </section>
    @endif
</div>
