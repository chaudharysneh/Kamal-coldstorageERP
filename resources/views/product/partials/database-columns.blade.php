@php
    $productColumnLabels = [
        'vendor_id' => 'Vendor Name',
        'hsn_code' => 'HSN Code',
        'label_reference' => 'Label Reference',
        'isDeleted' => 'Deleted',
        'online_store_active' => 'Online Store Active',
        'create_by' => 'Created By',
    ];
    $productColumnGroups = [
        'vendor_id' => 'Basic',
        'product_code' => 'Basic',
        'supplier_code' => 'Basic',
        'international_code' => 'Basic',
        'cost_price' => 'Price & Stock',
        'landing_cost' => 'Price & Stock',
        'selling_prices' => 'Extra MRP & Rate',
    ];
    $productDatabaseColumns = array_map(static fn (string $field) => [
        'key' => $field,
        'label' => $productColumnLabels[$field] ?? \Illuminate\Support\Str::headline($field),
        'group' => $productColumnGroups[$field] ?? 'Details',
    ], array_values(array_filter($productColumns, static fn (string $field) =>
        !in_array($field, ['id', 'created_at', 'updated_at', 'stock_override'], true)
        && (!\Illuminate\Support\Str::endsWith($field, '_id') || $field === 'vendor_id')
    )));
@endphp
var productDatabaseColumns = {{ \Illuminate\Support\Js::from($productDatabaseColumns) }};

function productDatabaseValue(product, field) {
    if (field === 'vendor_id') return product.vendor?.name?.trim() || 'No vendor assigned';
    if (field === 'create_by') return product.creator?.name?.trim() || 'Creator unavailable';

    var value = product[field];
    if (value == null || value === '') return '';
    if (['isDeleted', 'online_store_active'].includes(field)) {
        return [true, 1, '1', 'true'].includes(value) ? 'Yes' : 'No';
    }
    if (typeof value === 'object') return JSON.stringify(value);
    return String(value);
}
