@php
    $inventoryCategories = $inventoryCategories ?? collect();
    $inventoryWarehouses = $inventoryWarehouses ?? collect();
    $inventorySuppliers = $inventorySuppliers ?? collect();
    $inventoryItems = $inventoryItems ?? collect();
    $inventoryMovements = $inventoryMovements ?? collect();
    $inventoryPurchaseOrders = $inventoryPurchaseOrders ?? collect();
    $inventoryReceipts = $inventoryReceipts ?? collect();
    $inventoryAssets = $inventoryAssets ?? collect();
    $inventoryUsers = $inventoryUsers ?? collect();
@endphp

@if ($screen === 'items')
<section class="module-card operations-form-card" id="inventory-items-form">
    <div class="module-card__heading"><div><h2>Add inventory item</h2><p>SKU must be unique within {{ $school->name }}. Stock on hand is calculated from stock movements.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.inventory.items.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>SKU</span><input name="sku" value="{{ old('sku') }}" maxlength="80" required></label>
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Category</span><select name="category_id"><option value="">No category</option>@foreach($inventoryCategories as $category)<option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Warehouse</span><select name="warehouse_id"><option value="">No warehouse</option>@foreach($inventoryWarehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected((string) old('warehouse_id') === (string) $warehouse->id)>{{ $warehouse->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Preferred supplier</span><select name="supplier_id"><option value="">No supplier</option>@foreach($inventorySuppliers as $supplier)<option value="{{ $supplier->id }}" @selected((string) old('supplier_id') === (string) $supplier->id)>{{ $supplier->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Unit</span><input name="unit" value="{{ old('unit', 'pcs') }}" maxlength="40"></label>
            <label class="operations-field"><span>Unit cost</span><input name="unit_cost" type="number" min="0" step="0.01" value="{{ old('unit_cost') }}"></label>
            <label class="operations-field"><span>Reorder level</span><input name="reorder_level" type="number" min="0" step="1" value="{{ old('reorder_level', 0) }}"></label>
            <label class="operations-field"><span>Description</span><input name="description" value="{{ old('description') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Record an opening balance with a stock-in movement below.</span><button class="ui-button ui-button--primary" type="submit">Add item</button></div>
    </form>
</section>

<section class="module-card operations-form-card">
    <div class="module-card__heading"><div><h2>Record stock movement</h2><p>Stock out cannot exceed the item's on-hand quantity. Adjustments use a signed quantity.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.inventory.movements.store', ['item' => '__ITEM__']) }}" id="inventory-movement-form" data-action-template="{{ route('school-admin.inventory.movements.store', ['item' => '__ITEM__']) }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Item</span><select name="item_id" required onchange="this.form.action = this.form.dataset.actionTemplate.replace('__ITEM__', this.value)"><option value="">Select item</option>@foreach($inventoryItems as $item)<option value="{{ $item->id }}">{{ $item->name }} ({{ $item->sku }}) — {{ $item->on_hand ?? 0 }} on hand</option>@endforeach</select></label>
            <label class="operations-field"><span>Type</span><select name="type" required><option value="in">Stock in</option><option value="out">Stock out</option><option value="adjustment">Adjustment</option></select></label>
            <label class="operations-field"><span>Quantity</span><input name="quantity" type="number" step="1" required></label>
            <label class="operations-field"><span>Warehouse</span><select name="warehouse_id"><option value="">Item's warehouse</option>@foreach($inventoryWarehouses as $warehouse)<option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Date</span><input name="moved_at" type="date" value="{{ now()->toDateString() }}"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Select an item first so the movement is posted against it.</span><button class="ui-button ui-button--primary" type="submit">Record movement</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Items</h2><p>{{ $inventoryItems->count() }} items on record for {{ $school->name }}.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Item</th><th>Category / Warehouse</th><th>On hand</th><th>Unit cost</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($inventoryItems as $item)
            <tr>
                <td><strong>{{ $item->name }}</strong><small>{{ $item->sku }}{{ $item->supplier?->name ? ' · '.$item->supplier->name : '' }}</small></td>
                <td>{{ $item->category?->name ?: '—' }}<small>{{ $item->warehouse?->name ?: 'No warehouse' }}</small></td>
                <td>{{ $item->on_hand ?? $item->onHand() }} {{ $item->unit }}<small>Reorder at {{ $item->reorder_level }}</small></td>
                <td>{{ number_format((float) $item->unit_cost, 2) }}</td>
                <td>{{ ! $item->is_active ? 'Inactive' : ($item->isLowStock() ? 'Low stock' : 'Active') }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.inventory.items.update', ['item' => $item->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $item->name }}" maxlength="180" required></label>
                            <label>Unit<input name="unit" value="{{ $item->unit }}" maxlength="40"></label>
                            <label>Unit cost<input name="unit_cost" type="number" min="0" step="0.01" value="{{ $item->unit_cost }}"></label>
                            <label>Reorder level<input name="reorder_level" type="number" min="0" step="1" value="{{ $item->reorder_level }}"></label>
                            <label>Category<select name="category_id"><option value="">No category</option>@foreach($inventoryCategories as $category)<option value="{{ $category->id }}" @selected((int) $item->category_id === (int) $category->id)>{{ $category->name }}</option>@endforeach</select></label>
                            <label>Warehouse<select name="warehouse_id"><option value="">No warehouse</option>@foreach($inventoryWarehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected((int) $item->warehouse_id === (int) $warehouse->id)>{{ $warehouse->name }}</option>@endforeach</select></label>
                            <label>Supplier<select name="supplier_id"><option value="">No supplier</option>@foreach($inventorySuppliers as $supplier)<option value="{{ $supplier->id }}" @selected((int) $item->supplier_id === (int) $supplier->id)>{{ $supplier->name }}</option>@endforeach</select></label>
                            <label>Status<select name="is_active"><option value="1" @selected($item->is_active)>Active</option><option value="0" @selected(! $item->is_active)>Inactive</option></select></label>
                            <label>Description<input name="description" value="{{ $item->description }}" maxlength="255"></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No inventory items yet</strong><span>Add the first item using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'categories')
<section class="module-card operations-form-card" id="inventory-categories-form">
    <div class="module-card__heading"><div><h2>Add category</h2><p>Categories group items for reporting within {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.inventory.categories.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Description</span><input name="description" value="{{ old('description') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Category names must be unique within the school.</span><button class="ui-button ui-button--primary" type="submit">Add category</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Categories</h2><p>{{ $inventoryCategories->count() }} categories on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Name</th><th>Description</th><th>Items</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($inventoryCategories as $category)
            <tr>
                <td><strong>{{ $category->name }}</strong></td><td>{{ $category->description ?: '—' }}</td><td>{{ $category->items_count ?? $category->items->count() }}</td>
                <td>{{ $category->is_active ? 'Active' : 'Inactive' }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.inventory.categories.update', ['category' => $category->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $category->name }}" maxlength="120" required></label>
                            <label>Description<input name="description" value="{{ $category->description }}" maxlength="255"></label>
                            <label>Status<select name="is_active"><option value="1" @selected($category->is_active)>Active</option><option value="0" @selected(! $category->is_active)>Inactive</option></select></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><div class="operations-empty"><strong>No categories yet</strong><span>Add the first category using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'warehouses')
<section class="module-card operations-form-card" id="inventory-warehouses-form">
    <div class="module-card__heading"><div><h2>Add warehouse</h2><p>Stock locations within {{ $school->name }}. Movements can be scoped per warehouse.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.inventory.warehouses.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="120" required></label>
            <label class="operations-field"><span>Location</span><input name="location" value="{{ old('location') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Warehouse names must be unique within the school.</span><button class="ui-button ui-button--primary" type="submit">Add warehouse</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Warehouses</h2><p>{{ $inventoryWarehouses->count() }} warehouses on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Name</th><th>Location</th><th>Items</th><th>Movements</th><th>Status</th><th>Manage</th></tr></thead><tbody>
        @forelse($inventoryWarehouses as $warehouse)
            <tr>
                <td><strong>{{ $warehouse->name }}</strong></td><td>{{ $warehouse->location ?: '—' }}</td>
                <td>{{ $warehouse->items_count ?? $warehouse->items->count() }}</td><td>{{ $warehouse->movements_count ?? $warehouse->movements->count() }}</td>
                <td>{{ $warehouse->is_active ? 'Active' : 'Inactive' }}</td>
                <td>
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.inventory.warehouses.update', ['warehouse' => $warehouse->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $warehouse->name }}" maxlength="120" required></label>
                            <label>Location<input name="location" value="{{ $warehouse->location }}" maxlength="255"></label>
                            <label>Status<select name="is_active"><option value="1" @selected($warehouse->is_active)>Active</option><option value="0" @selected(! $warehouse->is_active)>Inactive</option></select></label>
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No warehouses yet</strong><span>Add the first warehouse using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'stock-movements')
<section class="module-card operations-form-card" id="inventory-stock-movements-form">
    <div class="module-card__heading"><div><h2>Record stock movement</h2><p>Stock out cannot exceed on-hand quantity. Adjustment quantities are signed (negative reduces stock).</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.inventory.movements.store', ['item' => '__ITEM__']) }}" id="inventory-movement-form" data-action-template="{{ route('school-admin.inventory.movements.store', ['item' => '__ITEM__']) }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Item</span><select name="item_id" required onchange="this.form.action = this.form.dataset.actionTemplate.replace('__ITEM__', this.value)"><option value="">Select item</option>@foreach($inventoryItems as $item)<option value="{{ $item->id }}">{{ $item->name }} ({{ $item->sku }}) — {{ $item->on_hand ?? 0 }} on hand</option>@endforeach</select></label>
            <label class="operations-field"><span>Type</span><select name="type" required><option value="in">Stock in</option><option value="out">Stock out</option><option value="adjustment">Adjustment</option></select></label>
            <label class="operations-field"><span>Quantity</span><input name="quantity" type="number" step="1" required></label>
            <label class="operations-field"><span>Warehouse</span><select name="warehouse_id"><option value="">Item's warehouse</option>@foreach($inventoryWarehouses as $warehouse)<option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Date</span><input name="moved_at" type="date" value="{{ now()->toDateString() }}"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Select an item first so the movement is posted against it.</span><button class="ui-button ui-button--primary" type="submit">Record movement</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Stock movements</h2><p>Most recent {{ $inventoryMovements->count() }} movements for {{ $school->name }}.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Item</th><th>Type</th><th>Quantity</th><th>Warehouse</th><th>Date</th><th>Recorded by</th><th>Notes</th></tr></thead><tbody>
        @forelse($inventoryMovements as $movement)
            <tr>
                <td><strong>{{ $movement->item?->name ?: '—' }}</strong><small>{{ $movement->item?->sku }}</small></td>
                <td>{{ ucfirst($movement->type) }}</td>
                <td>{{ $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity }} {{ $movement->item?->unit }}</td>
                <td>{{ $movement->warehouse?->name ?: 'Main stock' }}</td>
                <td>{{ $movement->moved_at?->format('d M Y') ?: '—' }}</td>
                <td>{{ $movement->performer?->name ?: '—' }}</td>
                <td>{{ $movement->notes ?: '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="7"><div class="operations-empty"><strong>No stock movements yet</strong><span>Record a movement using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'purchase-orders')
<section class="module-card operations-form-card" id="inventory-purchase-orders-form">
    <div class="module-card__heading"><div><h2>Create purchase order</h2><p>Draft orders must be approved before goods can be received against them.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.inventory.purchase-orders.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Supplier</span><select name="supplier_id" required><option value="">Select supplier</option>@foreach($inventorySuppliers->where('status', 'active') as $supplier)<option value="{{ $supplier->id }}" @selected((string) old('supplier_id') === (string) $supplier->id)>{{ $supplier->name }}</option>@endforeach</select></label>
            <label class="operations-field"><span>Order date</span><input name="order_date" type="date" value="{{ old('order_date', now()->toDateString()) }}"></label>
            <label class="operations-field"><span>Expected date</span><input name="expected_date" type="date" value="{{ old('expected_date') }}"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
            @for($i = 0; $i < 3; $i++)
                <label class="operations-field"><span>Line {{ $i + 1 }} item</span><select name="line_item_id[]"><option value="">Select item</option>@foreach($inventoryItems as $item)<option value="{{ $item->id }}">{{ $item->name }} ({{ $item->sku }})</option>@endforeach</select></label>
                <label class="operations-field"><span>Line {{ $i + 1 }} quantity</span><input name="line_quantity[]" type="number" min="1" step="1"></label>
                <label class="operations-field"><span>Line {{ $i + 1 }} unit cost</span><input name="line_unit_cost[]" type="number" min="0" step="0.01" placeholder="Item cost"></label>
            @endfor
        </div>
        <div class="operations-form-footer"><span>Add at least one line. Leave unit cost blank to use the item's cost.</span><button class="ui-button ui-button--primary" type="submit">Create purchase order</button></div>
    </form>
</section>

<section class="module-card operations-form-card">
    <div class="module-card__heading"><div><h2>Suppliers</h2><p>Active suppliers available for purchase orders.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.inventory.suppliers.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Supplier name</span><input name="name" maxlength="180" required></label>
            <label class="operations-field"><span>Contact person</span><input name="contact_person" maxlength="120"></label>
            <label class="operations-field"><span>Email</span><input name="email" type="email" maxlength="180"></label>
            <label class="operations-field"><span>Phone</span><input name="phone" maxlength="60"></label>
            <label class="operations-field"><span>Address</span><input name="address" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>Supplier names must be unique within the school.</span><button class="ui-button ui-button--primary" type="submit">Add supplier</button></div>
    </form>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Supplier</th><th>Contact</th><th>Status</th></tr></thead><tbody>
        @forelse($inventorySuppliers as $supplier)
            <tr><td><strong>{{ $supplier->name }}</strong></td><td>{{ trim(($supplier->contact_person ?: '').($supplier->phone ? ' · '.$supplier->phone : '')) ?: '—' }}</td><td>{{ ucfirst($supplier->status) }}</td></tr>
        @empty
            <tr><td colspan="3"><div class="operations-empty"><strong>No suppliers yet</strong><span>Add the first supplier using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Purchase orders</h2><p>{{ $inventoryPurchaseOrders->count() }} orders on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Order</th><th>Supplier</th><th>Lines</th><th>Total</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($inventoryPurchaseOrders as $order)
            <tr>
                <td><strong>{{ $order->po_number }}</strong><small>{{ $order->order_date?->format('d M Y') }}</small></td>
                <td>{{ $order->supplier?->name ?: '—' }}</td>
                <td>{{ $order->items->count() }} lines<small>{{ $order->items->map(fn ($line) => ($line->item?->name ?: 'Item').' × '.$line->quantity.' ('.$line->quantity_received.' received)')->implode(', ') }}</small></td>
                <td>{{ number_format((float) $order->total_amount, 2) }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $order->status)) }}</td>
                <td>
                    @if($order->status === \App\Models\PurchaseOrder::STATUS_DRAFT)
                        <form method="POST" action="{{ route('school-admin.inventory.purchase-orders.approve', ['order' => $order->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Approve</button></form>
                        <form method="POST" action="{{ route('school-admin.inventory.purchase-orders.cancel', ['order' => $order->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Cancel</button></form>
                    @elseif(in_array($order->status, [\App\Models\PurchaseOrder::STATUS_APPROVED, \App\Models\PurchaseOrder::STATUS_PARTIALLY_RECEIVED], true))
                        <form method="POST" action="{{ route('school-admin.inventory.purchase-orders.cancel', ['order' => $order->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Cancel</button></form>
                        <details class="operations-record-menu"><summary class="operations-row-button">Receive goods</summary>
                            <form method="POST" action="{{ route('school-admin.inventory.purchase-orders.receive', ['order' => $order->id]) }}" class="operations-record-edit">@csrf
                                <label>Received date<input name="received_at" type="date" value="{{ now()->toDateString() }}"></label>
                                <label>Invoice reference<input name="invoice_reference" maxlength="120"></label>
                                <label>Invoice amount<input name="invoice_amount" type="number" min="0" step="0.01"></label>
                                @foreach($order->items as $line)
                                    @if($line->pendingQuantity() > 0)
                                        <input type="hidden" name="received_order_item_id[]" value="{{ $line->id }}">
                                        <label>Receive {{ $line->item?->name }} (pending {{ $line->pendingQuantity() }})<input name="received_quantity[]" type="number" min="0" max="{{ $line->pendingQuantity() }}" step="1" value="{{ $line->pendingQuantity() }}"></label>
                                        <label>Warehouse<select name="received_warehouse_id[]"><option value="">Item's warehouse</option>@foreach($inventoryWarehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected((int) ($line->item?->warehouse_id) === (int) $warehouse->id)>{{ $warehouse->name }}</option>@endforeach</select></label>
                                    @endif
                                @endforeach
                                <button class="ui-button ui-button--primary" type="submit">Record receipt</button>
                            </form>
                        </details>
                    @else
                        <span>{{ ucfirst(str_replace('_', ' ', $order->status)) }}</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No purchase orders yet</strong><span>Create the first order using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif

@if ($screen === 'goods-receipts')
<section class="module-card operations-list-card" id="inventory-goods-receipts-form">
    <div class="module-card__heading"><div><h2>Goods receipts</h2><p>Receipts post stock-in movements and advance purchase order status.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Receipt</th><th>Purchase order</th><th>Received</th><th>Invoice</th><th>Lines</th><th>Received by</th></tr></thead><tbody>
        @forelse($inventoryReceipts as $receipt)
            <tr>
                <td><strong>#{{ $receipt->id }}</strong></td>
                <td>{{ $receipt->purchaseOrder?->po_number ?: '—' }}<small>{{ ucfirst(str_replace('_', ' ', (string) $receipt->purchaseOrder?->status)) }}</small></td>
                <td>{{ $receipt->received_at?->format('d M Y') ?: '—' }}</td>
                <td>{{ $receipt->invoice_reference ?: '—' }}<small>{{ $receipt->invoice_amount !== null ? number_format((float) $receipt->invoice_amount, 2) : '' }}</small></td>
                <td>@foreach($receipt->lines ?? [] as $line)<small>{{ $inventoryItems->firstWhere('id', $line['inventory_item_id'])?->name ?: 'Item #'.$line['inventory_item_id'] }} × {{ $line['quantity'] }}</small>@endforeach</td>
                <td>{{ $receipt->receiver?->name ?: '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No goods receipts yet</strong><span>Receive goods against an approved purchase order to create a receipt.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
    <div class="operations-form-footer"><a class="operations-row-button" href="{{ route('school-admin.operations.screen', ['module' => 'inventory', 'screen' => 'purchase-orders']) }}">Open purchase orders</a></div>
</section>
@endif

@if ($screen === 'assets')
<section class="module-card operations-form-card" id="inventory-assets-form">
    <div class="module-card__heading"><div><h2>Add asset</h2><p>Asset tags must be unique within {{ $school->name }}.</p></div></div>
    <form class="operations-form" method="POST" action="{{ route('school-admin.inventory.assets.store') }}">
        @csrf
        <div class="operations-field-grid">
            <label class="operations-field"><span>Asset tag</span><input name="asset_tag" value="{{ old('asset_tag') }}" maxlength="80" required></label>
            <label class="operations-field"><span>Name</span><input name="name" value="{{ old('name') }}" maxlength="180" required></label>
            <label class="operations-field"><span>Linked item</span><select name="inventory_item_id"><option value="">None</option>@foreach($inventoryItems as $item)<option value="{{ $item->id }}" @selected((string) old('inventory_item_id') === (string) $item->id)>{{ $item->name }} ({{ $item->sku }})</option>@endforeach</select></label>
            <label class="operations-field"><span>Serial number</span><input name="serial_number" value="{{ old('serial_number') }}" maxlength="120"></label>
            <label class="operations-field"><span>Location</span><input name="location" value="{{ old('location') }}" maxlength="255"></label>
            <label class="operations-field"><span>Purchase date</span><input name="purchase_date" type="date" value="{{ old('purchase_date') }}"></label>
            <label class="operations-field"><span>Purchase cost</span><input name="purchase_cost" type="number" min="0" step="0.01" value="{{ old('purchase_cost') }}"></label>
            <label class="operations-field"><span>Notes</span><input name="notes" value="{{ old('notes') }}" maxlength="255"></label>
        </div>
        <div class="operations-form-footer"><span>New assets start as available.</span><button class="ui-button ui-button--primary" type="submit">Add asset</button></div>
    </form>
</section>

<section class="module-card operations-list-card">
    <div class="module-card__heading"><div><h2>Assets</h2><p>{{ $inventoryAssets->count() }} assets on record.</p></div></div>
    <div class="operations-table-wrap"><table class="data-table operations-table"><thead><tr><th>Asset</th><th>Tag / Serial</th><th>Status</th><th>Assigned to</th><th>Location</th><th>Actions</th></tr></thead><tbody>
        @forelse($inventoryAssets as $asset)
            <tr>
                <td><strong>{{ $asset->name }}</strong><small>{{ $asset->item?->name }}</small></td>
                <td>{{ $asset->asset_tag }}<small>{{ $asset->serial_number ?: '—' }}</small></td>
                <td>{{ ucfirst($asset->status) }}</td>
                <td>{{ $asset->assignedTo?->name ?: '—' }}<small>{{ $asset->assigned_at?->format('d M Y') }}</small></td>
                <td>{{ $asset->location ?: '—' }}</td>
                <td>
                    @if($asset->status === \App\Models\SchoolAsset::STATUS_AVAILABLE)
                        <form method="POST" action="{{ route('school-admin.inventory.assets.assign', ['asset' => $asset->id]) }}" class="operations-row-actions">@csrf
                            <select name="user_id" required><option value="">Assign to…</option>@foreach($inventoryUsers as $user)<option value="{{ $user->id }}">{{ $user->name }}</option>@endforeach</select>
                            <button class="operations-row-button" type="submit">Assign</button>
                        </form>
                    @elseif($asset->status === \App\Models\SchoolAsset::STATUS_ASSIGNED)
                        <form method="POST" action="{{ route('school-admin.inventory.assets.release', ['asset' => $asset->id]) }}" class="operations-row-actions">@csrf<button class="operations-row-button" type="submit">Release</button></form>
                    @endif
                    <details class="operations-record-menu"><summary class="operations-row-button">Edit</summary>
                        <form method="POST" action="{{ route('school-admin.inventory.assets.update', ['asset' => $asset->id]) }}" class="operations-record-edit">@csrf @method('PATCH')
                            <label>Name<input name="name" value="{{ $asset->name }}" maxlength="180" required></label>
                            <label>Serial number<input name="serial_number" value="{{ $asset->serial_number }}" maxlength="120"></label>
                            <label>Location<input name="location" value="{{ $asset->location }}" maxlength="255"></label>
                            <label>Purchase cost<input name="purchase_cost" type="number" min="0" step="0.01" value="{{ $asset->purchase_cost }}"></label>
                            @if($asset->status !== \App\Models\SchoolAsset::STATUS_ASSIGNED)
                                <label>Status<select name="status">
                                    @foreach([\App\Models\SchoolAsset::STATUS_AVAILABLE, \App\Models\SchoolAsset::STATUS_MAINTENANCE, \App\Models\SchoolAsset::STATUS_RETIRED] as $status)
                                        <option value="{{ $status }}" @selected($asset->status === $status)>{{ ucfirst($status) }}</option>
                                    @endforeach
                                </select></label>
                            @endif
                            <button class="ui-button ui-button--primary" type="submit">Save changes</button>
                        </form>
                    </details>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="operations-empty"><strong>No assets yet</strong><span>Add the first asset using the form above.</span></div></td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endif
