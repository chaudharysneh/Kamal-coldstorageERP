<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Setting;
use App\Models\User;
use App\Services\StaffDepartmentScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class SalesPoolReportController extends Controller
{
    private function fallbackSetting(?int $branchId = null): Setting
    {
        return Setting::where('branch_id', $branchId)->first()
            ?? Setting::first()
            ?? new Setting([
                'name' => 'Fablead Developer & Technolab',
                'email' => 'info@gmail.com',
                'phone' => 1234567890,
                'address' => 'Adajan Surat',
                'logo' => 'admin/assets/img/logo-image.jpg',
                'currency_symbol' => '₹',
                'currency_position' => 'left',
            ]);
    }

    /**
     * Build the Sales Pool Report dataset (shared by index, Excel export, and PDF export).
     */
    private function getSalesPoolReportData(Request $request): array
    {
        $user = Auth::user();
        $subAdminId = session('selectedSubAdminId');
        $branchIdToUse = StaffDepartmentScope::resolveBranchId($user, $subAdminId);

        // Customer dropdown list for filter
        $customersQuery = shared_customers_query((int) $branchIdToUse)
            ->orderBy('name');
        StaffDepartmentScope::applyStaffCreatedByScope($customersQuery, $user);
        $customers = $customersQuery->get(['id', 'name', 'phone']);

        // Date range filters (default to last 30 days)
        $fromDateInput = $request->input('from_date');
        $toDateInput = $request->input('to_date');
        $customerId = $request->input('customer_id');

        $fromDate = $fromDateInput
            ? Carbon::parse($fromDateInput)->startOfDay()
            : Carbon::now()->subDays(30)->startOfDay();
        $toDate = $toDateInput
            ? Carbon::parse($toDateInput)->endOfDay()
            : Carbon::now()->endOfDay();

        // Base Orders Query (scoped to branch / staff department)
        $ordersQuery = Order::query()
            ->where('isDeleted', 0)
            ->where(function ($query) {
                $query->whereNull('quotation_status')
                    ->orWhere('quotation_status', '!=', 'quotation');
            })
            ->whereBetween('created_at', [$fromDate, $toDate]);

        StaffDepartmentScope::applyOrderScope($ordersQuery, $user, $subAdminId);

        if ($customerId && $customerId !== 'all' && $customerId !== '0') {
            $ordersQuery->where('user_id', $customerId);
        }

        $orders = (clone $ordersQuery)->get(['id', 'user_id', 'total_amount']);
        $orderIds = $orders->pluck('id')->all();

        // Summary Calculations
        $totalBills = $orders->count();
        $totalSales = (float) $orders->sum('total_amount');

        $totalQtySold = ! empty($orderIds)
            ? (float) OrderItem::whereIn('order_id', $orderIds)
                ->where('isDeleted', 0)
                ->sum('quantity')
            : 0.0;

        // Top Customer
        $topCustomerGroup = ! empty($orderIds)
            ? Order::whereIn('id', $orderIds)
                ->selectRaw('user_id, SUM(total_amount) as total_spent')
                ->whereNotNull('user_id')
                ->groupBy('user_id')
                ->orderByDesc('total_spent')
                ->first()
            : null;

        $topCustomerName = 'N/A';
        $topCustomerSpent = 0.0;
        if ($topCustomerGroup && $topCustomerGroup->user_id) {
            $topCustUser = User::find($topCustomerGroup->user_id);
            if ($topCustUser) {
                $topCustomerName = $topCustUser->name;
            }
            $topCustomerSpent = (float) $topCustomerGroup->total_spent;
        }

        // HOT SELLING ITEMS aggregation
        $safeOrderIds = empty($orderIds) ? [0] : $orderIds;

        $hotItems = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('products', 'order_items.product_id', '=', 'products.id')
            ->leftJoin('categories as oi_cat', 'order_items.category_id', '=', 'oi_cat.id')
            ->leftJoin('categories as p_cat', 'products.category_id', '=', 'p_cat.id')
            ->whereIn('orders.id', $safeOrderIds)
            ->where('order_items.isDeleted', 0)
            ->where('orders.isDeleted', 0)
            ->select(
                DB::raw('COALESCE(products.id, order_items.product_id) as product_id'),
                DB::raw('COALESCE(MAX(products.name), "Unnamed Product") as product_name'),
                DB::raw('COALESCE(MAX(products.SKU), "N/A") as product_sku'),
                DB::raw('COALESCE(MAX(oi_cat.name), MAX(p_cat.name), "Default Category") as category_name'),
                DB::raw('SUM(order_items.quantity) as total_qty'),
                DB::raw('SUM(order_items.total_amount) as total_amount'),
                DB::raw('COUNT(DISTINCT order_items.order_id) as bills_count')
            )
            ->groupBy(DB::raw('COALESCE(products.id, order_items.product_id)'))
            ->orderByDesc(DB::raw('SUM(order_items.quantity)'))
            ->orderByDesc(DB::raw('SUM(order_items.total_amount)'))
            ->get();

        // HOT CUSTOMERS aggregation (accurate per-order totals without item-join inflation)
        $hotCustomersRaw = DB::table('orders')
            ->join('users', 'orders.user_id', '=', 'users.id')
            ->whereIn('orders.id', $safeOrderIds)
            ->where('orders.isDeleted', 0)
            ->select(
                'users.id as customer_id',
                'users.name as customer_name',
                'users.email as customer_email',
                'users.phone as customer_phone',
                DB::raw('COUNT(orders.id) as total_bills'),
                DB::raw('SUM(orders.total_amount) as total_spent')
            )
            ->groupBy('users.id', 'users.name', 'users.email', 'users.phone')
            ->orderByDesc('total_spent')
            ->get();

        $qtyByCustomer = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereIn('orders.id', $safeOrderIds)
            ->where('order_items.isDeleted', 0)
            ->where('orders.isDeleted', 0)
            ->select('orders.user_id', DB::raw('SUM(order_items.quantity) as total_qty'))
            ->groupBy('orders.user_id')
            ->pluck('total_qty', 'orders.user_id');

        $topItemsByCustomerRows = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('products', 'order_items.product_id', '=', 'products.id')
            ->whereIn('orders.id', $safeOrderIds)
            ->where('order_items.isDeleted', 0)
            ->where('orders.isDeleted', 0)
            ->select(
                'orders.user_id',
                'products.name as product_name',
                DB::raw('SUM(order_items.quantity) as item_qty')
            )
            ->groupBy('orders.user_id', 'order_items.product_id', 'products.name')
            ->orderByDesc('item_qty')
            ->get();

        $topItemNameByCustomer = [];
        foreach ($topItemsByCustomerRows as $row) {
            if (! isset($topItemNameByCustomer[$row->user_id])) {
                $topItemNameByCustomer[$row->user_id] = $row->product_name ?: 'N/A';
            }
        }

        $hotCustomers = [];
        foreach ($hotCustomersRaw as $cust) {
            $cust->total_qty = (float) ($qtyByCustomer[$cust->customer_id] ?? 0);
            $cust->top_purchased_item = $topItemNameByCustomer[$cust->customer_id] ?? 'N/A';
            $hotCustomers[] = $cust;
        }

        $selectedCustomerName = 'All Customers';
        if ($customerId && $customerId !== 'all' && $customerId !== '0') {
            $foundCust = $customers->firstWhere('id', (int) $customerId);
            if ($foundCust) {
                $selectedCustomerName = $foundCust->name;
            } else {
                $fallbackCust = User::find((int) $customerId);
                if ($fallbackCust) {
                    $selectedCustomerName = $fallbackCust->name;
                }
            }
        }

        $settings = $this->fallbackSetting((int) $branchIdToUse);

        return [
            'customers' => $customers,
            'fromDate' => $fromDate->format('Y-m-d'),
            'toDate' => $toDate->format('Y-m-d'),
            'selectedCustomer' => $customerId,
            'selectedCustomerName' => $selectedCustomerName,
            'totalBills' => $totalBills,
            'totalQtySold' => $totalQtySold,
            'totalSales' => $totalSales,
            'topCustomerName' => $topCustomerName,
            'topCustomerSpent' => $topCustomerSpent,
            'hotItems' => $hotItems,
            'hotCustomers' => $hotCustomers,
            'branchId' => $branchIdToUse,
            'currencySymbol' => $settings->currency_symbol ?? '₹',
        ];
    }

    /**
     * Display the Sales Pool Report page.
     */
    public function index(Request $request)
    {
        $data = $this->getSalesPoolReportData($request);

        return view('sales.sales_pool_report', $data);
    }

    /**
     * Export Sales Pool Report to Excel (.xlsx).
     */
    public function exportExcel(Request $request)
    {
        $data = $this->getSalesPoolReportData($request);
        $type = $request->input('type', 'hot_items');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        if ($type === 'hot_customers') {
            $sheet->setTitle('Hot Customers');
            $fileName = 'Hot_Customers_Report_' . date('Y-m-d') . '.xlsx';

            $sheet->setCellValue('A1', 'Sales Pool Report - Hot Customers');
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

            $sheet->setCellValue('A2', 'Period: ' . $data['fromDate'] . ' to ' . $data['toDate'] . ' | Customer Filter: ' . $data['selectedCustomerName']);
            $sheet->getStyle('A2')->getFont()->setItalic(true);

            $headers = ['Rank', 'Customer Name', 'Total Bills', 'Qty Purchased', 'Total Amount Spent (INR)', 'Top Purchased Item'];
            $sheet->fromArray([$headers], null, 'A4');
            $sheet->getStyle('A4:F4')->getFont()->setBold(true);
            $sheet->getStyle('A4:F4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFFF9F43');

            $rowIdx = 5;
            foreach ($data['hotCustomers'] as $index => $cust) {
                $qty = number_format($cust->total_qty ?? 0, ($cust->total_qty ?? 0) == (int) ($cust->total_qty ?? 0) ? 0 : 2);
                $sheet->setCellValue("A{$rowIdx}", '#' . ($index + 1));
                $sheet->setCellValue("B{$rowIdx}", $cust->customer_name);
                $sheet->setCellValue("C{$rowIdx}", $cust->total_bills);
                $sheet->setCellValue("D{$rowIdx}", $qty);
                $sheet->setCellValue("E{$rowIdx}", number_format($cust->total_spent, 2));
                $sheet->setCellValue("F{$rowIdx}", $cust->top_purchased_item);
                $rowIdx++;
            }

            foreach (range('A', 'F') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
        } else {
            $sheet->setTitle('Hot Selling Items');
            $fileName = 'Hot_Selling_Items_Report_' . date('Y-m-d') . '.xlsx';

            $sheet->setCellValue('A1', 'Sales Pool Report - Hot Selling Items');
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

            $sheet->setCellValue('A2', 'Period: ' . $data['fromDate'] . ' to ' . $data['toDate'] . ' | Customer Filter: ' . $data['selectedCustomerName']);
            $sheet->getStyle('A2')->getFont()->setItalic(true);

            $headers = ['Rank', 'Product Name', 'Category', 'SKU', 'Qty Sold', 'Amount (INR)', 'Bills'];
            $sheet->fromArray([$headers], null, 'A4');
            $sheet->getStyle('A4:G4')->getFont()->setBold(true);
            $sheet->getStyle('A4:G4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFFF9F43');

            $rowIdx = 5;
            foreach ($data['hotItems'] as $index => $item) {
                $qty = number_format($item->total_qty, $item->total_qty == (int) $item->total_qty ? 0 : 2);
                $sheet->setCellValue("A{$rowIdx}", '#' . ($index + 1));
                $sheet->setCellValue("B{$rowIdx}", $item->product_name ?? 'N/A');
                $sheet->setCellValue("C{$rowIdx}", $item->category_name ?? 'Default Category');
                $sheet->setCellValue("D{$rowIdx}", $item->product_sku ?? 'N/A');
                $sheet->setCellValue("E{$rowIdx}", $qty);
                $sheet->setCellValue("F{$rowIdx}", number_format($item->total_amount, 2));
                $sheet->setCellValue("G{$rowIdx}", $item->bills_count);
                $rowIdx++;
            }

            foreach (range('A', 'G') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
        }

        $writer = new Xlsx($spreadsheet);

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');
        $writer->save('php://output');
        exit;
    }

    /**
     * Export Sales Pool Report to PDF.
     */
    public function exportPdf(Request $request)
    {
        $data = $this->getSalesPoolReportData($request);
        $type = $request->input('type', 'hot_items');
        $data['type'] = $type;
        $data['settings'] = $this->fallbackSetting((int) $data['branchId']);

        $pdf = Pdf::loadView('sales.sales_pool_report_pdf', $data);
        $fileName = ($type === 'hot_customers' ? 'Hot_Customers_Report_' : 'Hot_Selling_Items_Report_') . date('Y-m-d') . '.pdf';

        return $pdf->download($fileName);
    }

    /**
     * Legacy AJAX endpoints kept for backward compatibility.
     */
    public function getHotSellingItems(Request $request)
    {
        $data = $this->getSalesPoolReportData($request);
        $items = [];
        foreach ($data['hotItems'] as $index => $item) {
            $items[] = [
                'rank' => $index + 1,
                'product_id' => $item->product_id,
                'product_name' => $item->product_name,
                'category' => $item->category_name,
                'sku' => $item->product_sku,
                'qty_sold' => (float) $item->total_qty,
                'amount' => round((float) $item->total_amount, 2),
                'bills' => (int) $item->bills_count,
            ];
        }

        return response()->json([
            'status' => true,
            'data' => $items,
            'currency_symbol' => $data['currencySymbol'],
            'currency_position' => 'left',
            'count' => count($items),
        ]);
    }

    public function getHotCustomers(Request $request)
    {
        $data = $this->getSalesPoolReportData($request);
        $customers = [];
        foreach ($data['hotCustomers'] as $index => $cust) {
            $customers[] = [
                'rank' => $index + 1,
                'customer_id' => $cust->customer_id,
                'customer_name' => $cust->customer_name,
                'total_bills' => (int) $cust->total_bills,
                'total_qty_purchased' => (float) ($cust->total_qty ?? 0),
                'total_amount_spent' => round((float) $cust->total_spent, 2),
                'top_purchased_item' => $cust->top_purchased_item,
            ];
        }

        return response()->json([
            'status' => true,
            'data' => $customers,
            'currency_symbol' => $data['currencySymbol'],
            'currency_position' => 'left',
            'count' => count($customers),
        ]);
    }

    public function getSummaryStats(Request $request)
    {
        $data = $this->getSalesPoolReportData($request);

        return response()->json([
            'status' => true,
            'data' => [
                'total_bills' => $data['totalBills'],
                'total_qty_sold' => (float) $data['totalQtySold'],
                'total_sales' => round((float) $data['totalSales'], 2),
                'top_customer' => $data['topCustomerName'],
                'top_customer_amount' => round((float) $data['topCustomerSpent'], 2),
            ],
            'currency_symbol' => $data['currencySymbol'],
            'currency_position' => 'left',
        ]);
    }

    public function getCustomers(Request $request)
    {
        $user = Auth::user();
        $branchId = StaffDepartmentScope::resolveBranchId($user, session('selectedSubAdminId'));
        $customers = shared_customers_query((int) $branchId)
            ->orderBy('name', 'ASC')
            ->select('id', 'name')
            ->get();

        return response()->json(['status' => true, 'data' => $customers]);
    }

    public function getStaffMembers(Request $request)
    {
        $user = Auth::user();
        $branchId = StaffDepartmentScope::resolveBranchId($user, session('selectedSubAdminId'));
        $staffMembers = User::where('branch_id', $branchId)
            ->whereIn('role', ['admin', 'staff', 'sub-admin'])
            ->where('isDeleted', 0)
            ->orderBy('name', 'ASC')
            ->select('id', 'name')
            ->get();

        return response()->json(['status' => true, 'data' => $staffMembers]);
    }
}
