@php
    $productFormUser = auth()->user();
    $defaultProductFormSetting = \App\Models\Setting::first();
    $productFormSetting = \App\Models\Setting::where('branch_id', $productFormUser->branch_id)->first()
        ?? $defaultProductFormSetting;
    $productFormColumnOptions = [
        'branch' => strtolower($productFormUser->role ?? '') === 'admin' && empty($productFormUser->branch_id),
        'rental' => (bool) ($defaultProductFormSetting?->rental),
        'variants' => $productFormSetting ? (bool) $productFormSetting->enable_variant_product : true,
    ];
@endphp
var productFormColumnOptions = {{ \Illuminate\Support\Js::from($productFormColumnOptions) }};
