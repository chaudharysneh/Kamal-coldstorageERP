<?php
namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

    class Setting extends Model
    {
        use HasFactory;

        protected $fillable = [
            'branch_id',
            'name',
            'email',
            'phone',
            'state_code',
            'gst_num',
            'low_stock',
            'address',
            'terms_condition_eng',
            'terms_condition_guj',
            'logo',
            'currency_position',
            'currency_symbol',
            'bank_name',
            'branch',
            'ac_no',
            'ifsc_code',
            'qr_code',
            'favicon',
            'working_hours',
            'sunday_off',
            'saturday_off',
            'grace_period',
            'lunch_break',
            'open_time',
            'close_time',
            'invoice_size',
            'invoice_customization',
            'invoice_print_settings',
            'send_mail',
            'customer_whatsapp_message',
            'admin_whatsapp_message',
            'appointment_reminder_hours_before',
            'admin_whatsapp_number',
            'financial_year',
            'tds_apply',
            'show_crm_dashboard',
            'show_hr_dashboard',
            'show_erp_dashboard',
            'show_crm_lead_pipeline',
            'show_crm_conversion',
            'show_crm_followup_load',
            'show_crm_meeting_momentum',
            'show_crm_lead_status_mix',
            'show_crm_activity_trend',
            'show_crm_pipeline_quality',
            'show_crm_recent_leads',
            'show_crm_next_7_days',
            'show_hr_staff_strength',
            'show_hr_active_staff',
            'show_hr_monthly_attendance',
            'show_hr_personal_progress',
            'show_hr_attendance_pattern',
            'show_hr_salary_payroll_trend',
            'show_hr_payroll_snapshot',
            'show_hr_attendance_watch',
            'show_hr_payroll_status',
            'show_erp_total_sales',
            'show_erp_total_purchase',
            'show_erp_total_expense',
            'show_erp_sales_invoice_count',
            'show_erp_purchase_invoice_count',
            'show_erp_customers_count',
            'show_erp_vendors_count',
            'show_erp_sales_chart',
            'show_erp_purchase_chart',
            'show_erp_recent_sales',
            'show_erp_recent_purchases',
            'show_erp_recent_products',
            'show_erp_products_delivery',
            'show_erp_recent_rentals',
            'show_erp_outstanding_ledgers',
            'show_erp_daily_sales_profit',
            'show_erp_low_stock_products',
            'cin_no',
            'office_latitude',
            'office_longitude',
            'office_radius',
            'location_check_enabled',
            'overtime_after_hours',
            'tax_deduction_amount',
            'salary_exceeds_amount',
            'enable_eway_bill',
            'eway_gstin_number',
            'eway_legal_business_name',
            'eway_pan_number',
            'eway_state',
            'eway_state_code',
            'eway_address_line_1',
            'eway_address_line_2',
            'eway_city',
            'eway_pin_code',
            'eway_api_username',
            'eway_api_password',
            'eway_app_key_client_id',
            'enable_einvoice',
            'einvoice_api_username',
            'einvoice_api_password',
            'einvoice_client_id',
            'einvoice_client_secret',
            'einvoice_api_endpoint_url',
            'einvoice_gstin',
            'einvoice_nic_public_key',
            'advance_receipt',
            'rental',
            'quotation',
            'wholesale',
            'transfer',
            'enable_variant_product',
            'global_batch_no',
            'show_assign_staff',
            'show_order_type',
            'show_shipping',
            'show_additional_discount',
            'show_other_charges',
            'show_labour',
            'show_exchange',
            'show_remarks',
            'show_free_qty',
            'online_store_enabled',
            'online_store_slug',
            'online_store_tiles_desktop',
            'online_store_tiles_mobile',
            'barcode_type',
            'barcode_setting_type',
            'barcode_detail_option',
            'label_formats',
            'product_view_settings',
            'payment_methods',
            'created_at',
            'updated_at',
        ];

    protected $casts = [
        'send_mail'                  => 'boolean',
        'financial_year'             => 'boolean',
        'tds_apply'                  => 'boolean',
        'show_crm_dashboard'         => 'boolean',
        'show_hr_dashboard'          => 'boolean',
        'show_erp_dashboard'         => 'boolean',
        'show_crm_lead_pipeline'     => 'boolean',
        'show_crm_conversion'        => 'boolean',
        'show_crm_followup_load'     => 'boolean',
        'show_crm_meeting_momentum'  => 'boolean',
        'show_crm_lead_status_mix'   => 'boolean',
        'show_crm_activity_trend'    => 'boolean',
        'show_crm_pipeline_quality'  => 'boolean',
        'show_crm_recent_leads'      => 'boolean',
        'show_crm_next_7_days'       => 'boolean',
        'show_hr_staff_strength'     => 'boolean',
        'show_hr_active_staff'       => 'boolean',
        'show_hr_monthly_attendance' => 'boolean',
        'show_hr_personal_progress'  => 'boolean',
        'show_hr_attendance_pattern' => 'boolean',
        'show_hr_salary_payroll_trend' => 'boolean',
        'show_hr_payroll_snapshot'   => 'boolean',
        'show_hr_attendance_watch'   => 'boolean',
        'show_hr_payroll_status'     => 'boolean',
        'show_erp_total_sales'       => 'boolean',
        'show_erp_total_purchase'    => 'boolean',
        'show_erp_total_expense'     => 'boolean',
        'show_erp_sales_invoice_count' => 'boolean',
        'show_erp_purchase_invoice_count' => 'boolean',
        'show_erp_customers_count'   => 'boolean',
        'show_erp_vendors_count'     => 'boolean',
        'show_erp_sales_chart'       => 'boolean',
        'show_erp_purchase_chart'    => 'boolean',
        'show_erp_recent_sales'      => 'boolean',
        'show_erp_recent_purchases'  => 'boolean',
        'show_erp_recent_products'   => 'boolean',
        'show_erp_products_delivery' => 'boolean',
        'show_erp_recent_rentals'    => 'boolean',
        'show_erp_outstanding_ledgers' => 'boolean',
        'show_erp_daily_sales_profit' => 'boolean',
        'show_erp_low_stock_products' => 'boolean',
        'customer_whatsapp_message'  => 'boolean',
        'admin_whatsapp_message'     => 'boolean',
        'location_check_enabled'     => 'boolean',
        'enable_eway_bill'           => 'boolean',
        'enable_einvoice'            => 'boolean',
        'office_latitude'            => 'float',
        'office_longitude'           => 'float',
        'overtime_after_hours'       => 'float',
        'advance_receipt'            => 'boolean',
        'rental'                     => 'boolean',
        'quotation'                  => 'boolean',
        'wholesale'                  => 'boolean',
        'transfer'                   => 'boolean',
        'enable_variant_product'     => 'boolean',
        'show_assign_staff'          => 'boolean',
        'show_order_type'            => 'boolean',
        'show_shipping'              => 'boolean',
        'show_additional_discount'   => 'boolean',
        'show_other_charges'         => 'boolean',
        'show_labour'                => 'boolean',
        'show_exchange'              => 'boolean',
        'show_remarks'               => 'boolean',
        'show_free_qty'              => 'boolean',
        'online_store_enabled'       => 'boolean',
        'payment_methods'            => 'array',
        'label_formats'              => 'array',
        'invoice_customization'      => 'array',
        'invoice_print_settings'     => 'array',
        'product_view_settings'      => 'array',
    ];

    // Automatically append extra fields
    protected $appends = ['logo_url', 'favicon_url', 'qr_code_url'];

    // ✅ Full logo path
    public function getLogoUrlAttribute()
    {
        $basePath = env('ImagePath', '/');
        if ($this->logo) {
            return url($basePath . 'storage/' . $this->logo);
        }
        return url($basePath . 'admin/assets/img/no-logo.png'); // fallback
    }

    // ✅ Favicon URL
    public function getFaviconUrlAttribute()
    {
        $basePath = env('ImagePath', '/');
        if ($this->favicon) {
            return url($basePath . 'storage/' . $this->favicon);
        }
        return url($basePath . 'admin/assets/img/no-favicon.png'); // fallback
    }

    public function getQrCodeUrlAttribute()
    {
        $basePath = env('ImagePath', '/');
        if ($this->qr_code) {
            return url($basePath . 'storage/' . $this->qr_code);
        }
        return url($basePath . 'admin/assets/img/no-favicon.png'); // fallback
    }

    private function shouldBypassDummyData()
    {
        $request = request();
        if (!$request) {
            return false;
        }

        $path = $request->path();
        
        return str_contains($path, 'setting') || str_contains($path, 'general-settings');
    }

    public function getNameAttribute($value)
    {
        if ($this->shouldBypassDummyData()) return $value;
        return $value ?: 'Fablead Developer & Technolab';
    }

    public function getEmailAttribute($value)
    {
        if ($this->shouldBypassDummyData()) return $value;
        return $value ?: 'info@gmail.com';
    }

    public function getPhoneAttribute($value)
    {
        if ($this->shouldBypassDummyData()) return $value;
        return $value ?: '9999999999';
    }

    public function getAddressAttribute($value)
    {
        if ($this->shouldBypassDummyData()) return $value;
        return $value ?: 'Your Business Address, City, State';
    }

    public function getGstNumAttribute($value)
    {
        if ($this->shouldBypassDummyData()) return $value;
        return $value ?: 'GST123';
    }

    public function getCurrencyPositionAttribute($value)
    {
        if ($this->shouldBypassDummyData()) return $value;
        return $value ?: 'left';
    }

    public function getCurrencySymbolAttribute($value)
    {
        if ($this->shouldBypassDummyData()) return $value;
        return $value ?: '₹';
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->created_at = Carbon::now('Asia/Kolkata');
            $model->updated_at = Carbon::now('Asia/Kolkata');
        });

        static::updating(function ($model) {
            $model->updated_at = Carbon::now('Asia/Kolkata');
        });
    }

    /**
     * Ensure the product_view_settings JSON column exists on settings.
     */
    public static function ensureProductViewSettingsColumn(): void
    {
        if (! Schema::hasColumn('settings', 'product_view_settings')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->json('product_view_settings')->nullable();
            });
        }
    }

    /**
     * Default field definitions for the Product View page.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function defaultProductViewFields(): array
    {
        return [
            ['key' => 'sku', 'label' => 'SKU', 'section' => 'top', 'enabled' => true, 'full_width' => false, 'note' => ''],
            ['key' => 'hsn_code', 'label' => 'HSN Code', 'section' => 'top', 'enabled' => true, 'full_width' => false, 'note' => ''],
            ['key' => 'brand', 'label' => 'Brand', 'section' => 'top', 'enabled' => true, 'full_width' => false, 'note' => ''],
            ['key' => 'gst_option', 'label' => 'GST Option', 'section' => 'top', 'enabled' => true, 'full_width' => false, 'note' => ''],
            ['key' => 'product_gst', 'label' => 'Product GST', 'section' => 'top', 'enabled' => true, 'full_width' => false, 'note' => ''],
            ['key' => 'stock_status', 'label' => 'Stock Status', 'section' => 'top', 'enabled' => true, 'full_width' => false, 'note' => ''],
            ['key' => 'status', 'label' => 'Status', 'section' => 'top', 'enabled' => true, 'full_width' => false, 'note' => ''],
            ['key' => 'unit', 'label' => 'Unit', 'section' => 'top', 'enabled' => true, 'full_width' => false, 'note' => ''],
            ['key' => 'rent_availability', 'label' => 'Rent Availability', 'section' => 'top', 'enabled' => true, 'full_width' => false, 'note' => 'Rental'],
            ['key' => 'rent_type', 'label' => 'Rent Type', 'section' => 'top', 'enabled' => true, 'full_width' => false, 'note' => 'Rental'],
            ['key' => 'rent_price', 'label' => 'Rent Price', 'section' => 'top', 'enabled' => true, 'full_width' => false, 'note' => 'Rental'],
            ['key' => 'imei_no', 'label' => 'IMEI/Serial Numbers', 'section' => 'top', 'enabled' => true, 'full_width' => true, 'note' => 'Full width'],

            ['key' => 'purchase_price', 'label' => 'Purchase Price', 'section' => 'info', 'enabled' => true, 'full_width' => false, 'note' => ''],
            ['key' => 'sale_price', 'label' => 'Sale Price', 'section' => 'info', 'enabled' => true, 'full_width' => false, 'note' => ''],
            ['key' => 'quantity', 'label' => 'Quantity', 'section' => 'info', 'enabled' => true, 'full_width' => false, 'note' => ''],
            ['key' => 'mrp', 'label' => 'MRP', 'section' => 'info', 'enabled' => true, 'full_width' => false, 'note' => ''],
            ['key' => 'batch_no', 'label' => 'Batch No', 'section' => 'info', 'enabled' => true, 'full_width' => false, 'note' => ''],
            ['key' => 'label_code', 'label' => 'Label Code', 'section' => 'info', 'enabled' => true, 'full_width' => false, 'note' => ''],
            ['key' => 'wholesale', 'label' => 'Wholesale', 'section' => 'info', 'enabled' => true, 'full_width' => false, 'note' => ''],
            ['key' => 'tax_rate', 'label' => 'Tax Rate (%)', 'section' => 'info', 'enabled' => true, 'full_width' => false, 'note' => ''],
            ['key' => 'item_location', 'label' => 'Item Location', 'section' => 'info', 'enabled' => true, 'full_width' => false, 'note' => ''],
            ['key' => 'min_stock', 'label' => 'Min Stock', 'section' => 'info', 'enabled' => true, 'full_width' => false, 'note' => ''],
            ['key' => 'discount_type', 'label' => 'Discount Type', 'section' => 'info', 'enabled' => true, 'full_width' => false, 'note' => ''],
            ['key' => 'sale_discount', 'label' => 'Sale Discount', 'section' => 'info', 'enabled' => true, 'full_width' => false, 'note' => ''],
            ['key' => 'inclusive_of_tax', 'label' => 'Inclusive of Tax', 'section' => 'info', 'enabled' => true, 'full_width' => false, 'note' => ''],
            ['key' => 'secondary_unit', 'label' => 'Secondary Unit', 'section' => 'info', 'enabled' => true, 'full_width' => false, 'note' => ''],
            ['key' => 'conversion_rate', 'label' => 'Conversion Rate', 'section' => 'info', 'enabled' => true, 'full_width' => false, 'note' => ''],
            ['key' => 'barcode', 'label' => 'Barcode', 'section' => 'info', 'enabled' => true, 'full_width' => true, 'note' => 'Full width'],
        ];
    }

    /**
     * Merge saved product_view_settings with defaults, preserving custom order & sections.
     *
     * @param  mixed  $rawConfig
     * @return array<int, array<string, mixed>>
     */
    public static function resolveProductViewFields($rawConfig = null): array
    {
        $defaults = self::defaultProductViewFields();
        $defaultMap = [];
        foreach ($defaults as $idx => $def) {
            $def['default_index'] = $idx;
            $defaultMap[$def['key']] = $def;
        }

        if (is_string($rawConfig) && trim($rawConfig) !== '') {
            $decoded = json_decode($rawConfig, true);
            $rawConfig = is_array($decoded) ? $decoded : null;
        }

        $savedMap = [];
        if (is_array($rawConfig)) {
            foreach ($rawConfig as $pos => $item) {
                if (! is_array($item) || empty($item['key']) || ! isset($defaultMap[$item['key']])) {
                    continue;
                }
                $key = $item['key'];
                if (isset($savedMap[$key])) {
                    continue;
                }
                $def = $defaultMap[$key];
                $section = isset($item['section']) && in_array($item['section'], ['top', 'info'], true)
                    ? $item['section']
                    : $def['section'];
                $enabled = array_key_exists('enabled', $item)
                    ? filter_var($item['enabled'], FILTER_VALIDATE_BOOLEAN)
                    : $def['enabled'];
                $order = isset($item['order']) && is_numeric($item['order'])
                    ? (int) $item['order']
                    : ($pos + 1);

                $savedMap[$key] = [
                    'key' => $key,
                    'label' => $def['label'],
                    'section' => $section,
                    'enabled' => $enabled,
                    'order' => $order,
                    'full_width' => $def['full_width'],
                    'note' => $def['note'],
                    '_tie' => $pos,
                ];
            }
        }

        $topItems = [];
        $infoItems = [];

        foreach ($defaults as $idx => $def) {
            $key = $def['key'];
            $entry = $savedMap[$key] ?? [
                'key' => $key,
                'label' => $def['label'],
                'section' => $def['section'],
                'enabled' => $def['enabled'],
                'order' => 10000 + $idx,
                'full_width' => $def['full_width'],
                'note' => $def['note'],
                '_tie' => 10000 + $idx,
            ];

            if ($entry['section'] === 'top') {
                $topItems[] = $entry;
            } else {
                $infoItems[] = $entry;
            }
        }

        $sortFn = static function ($a, $b) {
            if ($a['order'] === $b['order']) {
                return $a['_tie'] <=> $b['_tie'];
            }
            return $a['order'] <=> $b['order'];
        };

        usort($topItems, $sortFn);
        usort($infoItems, $sortFn);

        $result = [];
        foreach ($topItems as $i => $item) {
            unset($item['_tie']);
            $item['order'] = $i + 1;
            $result[] = $item;
        }
        foreach ($infoItems as $i => $item) {
            unset($item['_tie']);
            $item['order'] = $i + 1;
            $result[] = $item;
        }

        return $result;
    }
}
