<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserDetail;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;

class CustomerImportService
{
    private const IGNORED_HEADERS = [
        'receivable_balance',
        'payable_balance',
        'receivable',
        'payable',
        'opening_receivable',
        'opening_payable',
        'opening_balance',
        'opening_receivable_balance',
        'opening_payable_balance',
        'credit_balance',
        'debit_balance',
        'dr_balance',
        'cr_balance',
        'balance',
    ];

    public static function targetBranchIds($authUser): array
    {
        $role = strtolower((string) ($authUser->role ?? ''));

        if ($role === 'staff') {
            $id = (int) ($authUser->branch_id ?: $authUser->id);

            return $id > 0 ? [$id] : [];
        }

        if ($role === 'sub-admin') {
            return [(int) $authUser->id];
        }

        $ids = [(int) $authUser->id];
        $subIds = User::where('role', 'sub-admin')
            ->where('isDeleted', 0)
            ->pluck('id')
            ->all();

        return array_values(array_unique(array_filter(array_map('intval', array_merge($ids, $subIds)))));
    }

    public static function branchLabels(array $branchIds): array
    {
        $users = User::whereIn('id', $branchIds)->get(['id', 'name', 'company_name', 'role']);
        $labels = [];
        foreach ($branchIds as $id) {
            $user = $users->firstWhere('id', $id);
            if (! $user) {
                $labels[] = 'Branch #' . $id;
                continue;
            }
            if (strtolower((string) $user->role) === 'admin') {
                $labels[] = 'Main Branch';
                continue;
            }
            $labels[] = $user->company_name ?: ($user->name ?: ('Branch #' . $id));
        }

        return $labels;
    }

    public static function getSession(string $token, int $userId): ?array
    {
        $cached = Cache::get(CustomerImportPreviewStore::cacheKey($token));
        if (! is_array($cached) || (int) ($cached['user_id'] ?? 0) !== $userId) {
            return null;
        }

        return $cached;
    }

    public static function patchSession(string $token, array $patch): void
    {
        $key = CustomerImportPreviewStore::cacheKey($token);
        $cached = Cache::get($key, []);
        Cache::put($key, array_merge(is_array($cached) ? $cached : [], $patch), now()->addHours(3));
    }

    public static function processPreview(string $token): array
    {
        @set_time_limit(180);
        @ini_set('memory_limit', '512M');

        $cached = Cache::get(CustomerImportPreviewStore::cacheKey($token));
        if (! is_array($cached)) {
            return ['status' => false, 'message' => 'Import preview expired. Please upload the file again.'];
        }

        $status = (string) ($cached['status'] ?? 'pending');
        if ($status === 'complete') {
            return [
                'status' => true,
                'process_status' => 'complete',
                'total_count' => (int) ($cached['total_count'] ?? 0),
                'valid_count' => (int) ($cached['valid_count'] ?? 0),
                'create_count' => (int) ($cached['create_count'] ?? 0),
                'update_count' => (int) ($cached['update_count'] ?? 0),
                'skip_count' => (int) ($cached['skip_count'] ?? 0),
                'processed_rows' => (int) ($cached['processed_rows'] ?? 0),
            ];
        }

        $uploadFile = (string) ($cached['upload_file'] ?? '');
        if ($uploadFile === '' || ! Storage::exists($uploadFile)) {
            self::patchSession($token, ['status' => 'failed', 'error' => 'Uploaded import file not found. Please upload again.']);

            return ['status' => false, 'message' => 'Uploaded import file not found. Please upload again.'];
        }

        self::patchSession($token, ['status' => 'processing', 'error' => null]);

        try {
            $parsed = self::parseFile(Storage::path($uploadFile));
        } catch (\Throwable $e) {
            self::patchSession($token, [
                'status' => 'failed',
                'error' => 'Unable to read import file. Please check the format and try again.',
            ]);

            return ['status' => false, 'message' => 'Unable to read import file. Please check the format and try again.'];
        }

        if (! empty($parsed['error'])) {
            self::patchSession($token, ['status' => 'failed', 'error' => $parsed['error']]);

            return ['status' => false, 'message' => $parsed['error']];
        }

        Storage::makeDirectory('temp/customer-imports');
        $rowsPath = (string) ($cached['rows_file'] ?? CustomerImportPreviewStore::rowsFilePath($token));
        $handle = fopen(Storage::path($rowsPath), 'wb');
        foreach ($parsed['rows'] as $row) {
            fwrite($handle, json_encode($row, JSON_UNESCAPED_UNICODE) . "\n");
        }
        fclose($handle);

        self::patchSession($token, [
            'status' => 'complete',
            'rows_file' => $rowsPath,
            'total_count' => $parsed['total_count'],
            'valid_count' => $parsed['valid_count'],
            'create_count' => $parsed['create_count'],
            'update_count' => $parsed['update_count'],
            'skip_count' => $parsed['skip_count'],
            'processed_rows' => $parsed['total_count'],
            'error' => null,
        ]);

        return [
            'status' => true,
            'process_status' => 'complete',
            'total_count' => $parsed['total_count'],
            'valid_count' => $parsed['valid_count'],
            'create_count' => $parsed['create_count'],
            'update_count' => $parsed['update_count'],
            'skip_count' => $parsed['skip_count'],
            'processed_rows' => $parsed['total_count'],
        ];
    }

    public static function previewRowsPage(string $token, int $page, int $perPage, string $action = 'create', string $search = ''): array
    {
        $cached = Cache::get(CustomerImportPreviewStore::cacheKey($token));
        if (! is_array($cached) || empty($cached['rows_file']) || ! Storage::exists($cached['rows_file'])) {
            return ['items' => [], 'page' => 1, 'last_page' => 1, 'filtered_count' => 0];
        }

        $page = max(1, $page);
        $perPage = max(1, min(200, $perPage));
        $action = $action === 'update' ? 'update' : 'create';
        $search = strtolower(trim($search));

        $matched = [];
        $handle = fopen(Storage::path($cached['rows_file']), 'rb');
        if ($handle === false) {
            return ['items' => [], 'page' => 1, 'last_page' => 1, 'filtered_count' => 0];
        }

        while (($line = fgets($handle)) !== false) {
            $row = json_decode(trim($line), true);
            if (! is_array($row) || ($row['import_action'] ?? '') !== $action) {
                continue;
            }
            if ($search !== '') {
                $hay = strtolower(implode(' ', [
                    $row['row'] ?? '',
                    $row['name'] ?? '',
                    $row['phone'] ?? '',
                    $row['email'] ?? '',
                    $row['address'] ?? '',
                    $row['tin'] ?? '',
                ]));
                if (! str_contains($hay, $search)) {
                    continue;
                }
            }
            $matched[] = $row;
        }
        fclose($handle);

        $filtered = count($matched);
        $lastPage = max(1, (int) ceil($filtered / $perPage));
        $page = min($page, $lastPage);
        $items = array_slice($matched, ($page - 1) * $perPage, $perPage);

        return [
            'items' => $items,
            'page' => $page,
            'last_page' => $lastPage,
            'filtered_count' => $filtered,
            'total_count' => (int) ($cached['total_count'] ?? 0),
            'valid_count' => (int) ($cached['valid_count'] ?? 0),
            'create_count' => (int) ($cached['create_count'] ?? 0),
            'update_count' => (int) ($cached['update_count'] ?? 0),
            'skip_count' => (int) ($cached['skip_count'] ?? 0),
        ];
    }

    public static function importSelected(string $token, $authUser, array $selection): array
    {
        @set_time_limit(120);
        @ini_set('memory_limit', '512M');
        DB::connection()->disableQueryLog();

        $cached = self::getSession($token, (int) $authUser->id);
        if (! $cached || empty($cached['rows_file']) || ! Storage::exists($cached['rows_file'])) {
            return ['status' => false, 'message' => 'Import preview expired. Please upload the file again.'];
        }

        $homeBranchId = customer_home_branch_id($authUser);
        if ($homeBranchId <= 0) {
            return ['status' => false, 'message' => 'Unable to resolve the customer home branch.'];
        }

        $selectedList = self::selectedRowList($token, $cached, $selection);
        if ($selectedList === []) {
            return ['status' => false, 'message' => 'Please select at least one row to import.'];
        }

        $offset = max(0, (int) ($selection['file_offset'] ?? 0));
        $batchSize = max(5, min(120, (int) ($selection['batch_size'] ?? 60)));
        $slice = array_slice($selectedList, $offset, $batchSize);
        $want = array_flip($slice);
        $totalSelected = count($selectedList);

        if ($slice === []) {
            return [
                'status' => true,
                'done' => true,
                'next_offset' => $offset,
                'created' => 0,
                'updated' => 0,
                'skipped' => 0,
                'created_count' => 0,
                'updated_count' => 0,
                'branch_count' => 1,
                'selected_count' => $totalSelected,
                'errors' => [],
            ];
        }

        $minRow = min($slice);
        $maxRow = max($slice);
        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];
        $codeSeq = self::nextCustomerCodeNumber();

        $handle = fopen(Storage::path($cached['rows_file']), 'rb');
        if ($handle === false) {
            return ['status' => false, 'message' => 'Unable to read preview rows.'];
        }

        while (($line = fgets($handle)) !== false) {
            $row = json_decode(trim($line), true);
            if (! is_array($row)) {
                continue;
            }
            $rowNumber = (int) ($row['row'] ?? 0);
            if ($rowNumber < $minRow) {
                continue;
            }
            if ($rowNumber > $maxRow) {
                break;
            }
            if (! isset($want[$rowNumber])) {
                continue;
            }
            if (($row['import_action'] ?? '') === 'skip') {
                $skipped++;
                continue;
            }

            try {
                $result = self::upsertRow($row, $homeBranchId, $authUser, $codeSeq);
                if ($result['created']) {
                    $created++;
                    $codeSeq++;
                } elseif ($result['updated']) {
                    $updated++;
                }
            } catch (\Throwable $e) {
                $skipped++;
                if (count($errors) < 8) {
                    $errors[] = 'Row ' . $rowNumber . ': ' . $e->getMessage();
                }
            }
        }
        fclose($handle);

        $nextOffset = $offset + count($slice);

        return [
            'status' => true,
            'done' => $nextOffset >= $totalSelected,
            'next_offset' => $nextOffset,
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'created_count' => $created,
            'updated_count' => $updated,
            'branch_count' => 1,
            'selected_count' => $totalSelected,
            'errors' => $errors,
        ];
    }

    private static function selectedRowList(string $token, array $cached, array $selection): array
    {
        $key = CustomerImportPreviewStore::cacheKey($token) . '_selected';
        $cachedSel = Cache::get($key);
        if (is_array($cachedSel) && $cachedSel !== []) {
            return $cachedSel;
        }

        $picked = self::selectedRowNumbers($cached, $selection);
        $list = array_map('intval', array_keys($picked));
        Cache::put($key, $list, now()->addHours(3));

        return $list;
    }

    private static function selectedRowNumbers(array $cached, array $selection): array
    {
        $selectAllCreates = ! empty($selection['select_all_creates']);
        $selectAllUpdates = ! empty($selection['select_all_updates']);
        $deselectedCreates = array_flip(array_map('intval', $selection['deselected_create_rows'] ?? []));
        $selectedCreates = array_flip(array_map('intval', $selection['selected_create_rows'] ?? []));
        $deselectedUpdates = array_flip(array_map('intval', $selection['deselected_update_rows'] ?? []));
        $selectedUpdates = array_flip(array_map('intval', $selection['selected_update_rows'] ?? []));

        $picked = [];
        $handle = fopen(Storage::path($cached['rows_file']), 'rb');
        if ($handle === false) {
            return [];
        }

        while (($line = fgets($handle)) !== false) {
            $row = json_decode(trim($line), true);
            if (! is_array($row)) {
                continue;
            }
            $rowNumber = (int) ($row['row'] ?? 0);
            $action = (string) ($row['import_action'] ?? '');
            if ($action === 'create') {
                $include = $selectAllCreates ? ! isset($deselectedCreates[$rowNumber]) : isset($selectedCreates[$rowNumber]);
            } elseif ($action === 'update') {
                $include = $selectAllUpdates ? ! isset($deselectedUpdates[$rowNumber]) : isset($selectedUpdates[$rowNumber]);
            } else {
                $include = false;
            }
            if ($include) {
                $picked[$rowNumber] = true;
            }
        }
        fclose($handle);

        return $picked;
    }

    private static function parseFile(string $path): array
    {
        $spreadsheet = IOFactory::load($path);
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        $headers = [];
        $headerRowNumber = null;
        foreach ($rows as $rowNumber => $candidate) {
            $candidateHeaders = [];
            foreach ($candidate as $column => $heading) {
                $normalized = self::normalizeHeader((string) $heading);
                if ($normalized !== '' && ! in_array($normalized, self::IGNORED_HEADERS, true)) {
                    $candidateHeaders[$column] = $normalized;
                }
            }
            if (in_array('name', $candidateHeaders, true)) {
                $headers = $candidateHeaders;
                $headerRowNumber = $rowNumber;
                break;
            }
        }

        if ($headerRowNumber === null) {
            return ['error' => 'Could not find the header row. Please include a Name column.'];
        }

        $lookups = self::existingLookups();
        $out = [];
        $createCount = 0;
        $updateCount = 0;
        $skipCount = 0;

        foreach ($rows as $index => $row) {
            if ((int) $index <= (int) $headerRowNumber) {
                continue;
            }
            $mapped = self::mapRow($row, $headers);
            if (self::isEmptyRow($mapped)) {
                continue;
            }

            $preview = self::buildPreviewRow((int) $index, $mapped, $lookups);
            $out[] = $preview;
            if ($preview['import_action'] === 'create') {
                $createCount++;
            } elseif ($preview['import_action'] === 'update') {
                $updateCount++;
            } else {
                $skipCount++;
            }
        }

        return [
            'rows' => $out,
            'total_count' => count($out),
            'valid_count' => $createCount + $updateCount,
            'create_count' => $createCount,
            'update_count' => $updateCount,
            'skip_count' => $skipCount,
        ];
    }

    private static function existingLookups(): array
    {
        $byPhone = [];
        $byEmail = [];
        $byName = [];

        User::where('role', 'customer')
            ->where('isDeleted', 0)
            ->select(['id', 'name', 'phone', 'email'])
            ->chunkById(1000, function ($customers) use (&$byPhone, &$byEmail, &$byName) {
                foreach ($customers as $customer) {
                    $phone = self::normalizePhone((string) $customer->phone);
                    if ($phone !== '') {
                        $byPhone[$phone] = (int) $customer->id;
                    }
                    $email = strtolower(trim((string) $customer->email));
                    if ($email !== '') {
                        $byEmail[$email] = (int) $customer->id;
                    }
                    $name = strtolower(trim((string) $customer->name));
                    if ($name !== '') {
                        $byName[$name] = (int) $customer->id;
                    }
                }
            });

        return compact('byPhone', 'byEmail', 'byName');
    }

    private static function buildPreviewRow(int $rowNumber, array $mapped, array $lookups): array
    {
        $name = self::stringValue($mapped, 'name');
        $phone = self::normalizePhone(self::stringValue($mapped, 'phone_1') ?: self::stringValue($mapped, 'phone'));
        $email = self::normalizeEmail(self::stringValue($mapped, 'email'));
        $address = self::stringValue($mapped, 'address_line1');
        $tin = self::stringValue($mapped, 'tin_number');

        $skipReason = '';
        if ($name === '') {
            $skipReason = 'Name is required.';
        } elseif (! preg_match('/\p{L}/u', $name)) {
            $skipReason = 'Name must contain letters.';
        }

        $existsIn = 0;
        if ($skipReason === '' && self::matchInLookups($lookups, $phone, $email, $name)) {
            $existsIn = 1;
        }

        $action = 'skip';
        if ($skipReason === '') {
            $action = $existsIn > 0 ? 'update' : 'create';
        }

        return [
            'row' => $rowNumber,
            'name' => $name,
            'phone' => $phone,
            'email' => $email,
            'address' => $address,
            'tin' => $tin,
            'import_action' => $action,
            'skip_reason' => $skipReason,
            'exists_in' => $existsIn,
            'mapped' => [
                'name' => $name,
                'phone_1' => $phone,
                'email' => $email,
                'address_line1' => $address,
                'tin_number' => $tin,
            ],
        ];
    }

    private static function matchInLookups(array $lookups, string $phone, string $email, string $name): bool
    {
        if ($phone !== '' && isset($lookups['byPhone'][$phone])) {
            return true;
        }
        if ($email !== '' && isset($lookups['byEmail'][$email])) {
            return true;
        }
        if ($phone === '' && $email === '' && $name !== '' && isset($lookups['byName'][strtolower($name)])) {
            return true;
        }

        return false;
    }

    private static function upsertRow(array $preview, int $branchId, $authUser, int $codeSeq): array
    {
        $mapped = $preview['mapped'] ?? [];
        $name = trim((string) ($mapped['name'] ?? ''));
        $phone = self::normalizePhone((string) ($mapped['phone_1'] ?? ''));
        $email = self::normalizeEmail((string) ($mapped['email'] ?? ''));
        $address = trim((string) ($mapped['address_line1'] ?? ''));
        $tin = trim((string) ($mapped['tin_number'] ?? ''));

        $customer = self::findCustomer($branchId, $name, $phone, $email);
        $created = false;
        if (! $customer) {
            $customer = new User([
                'role' => 'customer',
                'branch_id' => $branchId,
                'created_by' => $authUser->id,
                'status' => 1,
                'customer_code' => 'CUST' . str_pad((string) $codeSeq, 4, '0', STR_PAD_LEFT),
            ]);
            $created = true;
        }

        $customer->name = $name;
        if ($phone !== '') {
            $customer->phone = $phone;
        }
        if ($email !== '' && self::emailAvailable($email, $customer->id)) {
            $customer->email = $email;
        }
        if ($tin !== '') {
            $customer->tin_number = $tin;
        }

        $wasDirty = $customer->isDirty();
        try {
            $customer->save();
        } catch (QueryException $e) {
            if (! self::isUniqueConflict($e)) {
                throw $e;
            }
            $customer->phone = null;
            $customer->email = null;
            $customer->save();
        }

        $detail = UserDetail::firstOrNew(['user_id' => $customer->id]);
        if ($address !== '') {
            $detail->address = $address;
        }
        $detailWasDirty = $detail->isDirty();
        $detail->save();

        return [
            'created' => $created,
            'updated' => ! $created && ($wasDirty || $detailWasDirty),
        ];
    }

    private static function findCustomer(int $branchId, string $name, string $phone, string $email): ?User
    {
        $base = User::where('role', 'customer')
            ->where('isDeleted', 0);

        if ($phone !== '') {
            $found = (clone $base)->where('phone', $phone)->orderBy('id')->first();
            if ($found) {
                return $found;
            }
        }

        if ($email !== '') {
            $found = (clone $base)->where('email', $email)->orderBy('id')->first();
            if ($found) {
                return $found;
            }
        }

        if ($name !== '' && $phone === '' && $email === '') {
            return (clone $base)->where('name', $name)->orderBy('id')->first();
        }

        return null;
    }

    private static function isUniqueConflict(\Throwable $e): bool
    {
        $msg = strtolower($e->getMessage());

        return str_contains($msg, '1062')
            || str_contains($msg, 'unique')
            || str_contains($msg, 'duplicate');
    }

    private static function emailAvailable(string $email, ?int $currentId): bool
    {
        return ! User::where('email', $email)
            ->where('role', 'customer')
            ->where('isDeleted', 0)
            ->when($currentId, fn ($q) => $q->where('id', '!=', $currentId))
            ->exists();
    }

    private static function nextCustomerCodeNumber(): int
    {
        $lastCustomer = User::where('role', 'customer')
            ->where('isDeleted', 0)
            ->whereNotNull('customer_code')
            ->where('customer_code', '!=', '')
            ->orderByRaw('LENGTH(customer_code) DESC, customer_code DESC')
            ->first();

        if ($lastCustomer && preg_match('/(\d+)$/', (string) $lastCustomer->customer_code, $m)) {
            return ((int) $m[1]) + 1;
        }

        return 1;
    }

    private static function normalizeHeader(string $header): string
    {
        $header = strtolower(trim($header));
        $header = preg_replace('/[^a-z0-9]+/', '_', $header);
        $header = trim((string) $header, '_');

        return match ($header) {
            's_no', 'sn', 'sr_no', 'serial_no' => 'sn',
            'customer_name', 'customer', 'party_name', 'party', 'name' => 'name',
            'company_name', 'company' => 'company_name',
            'e_mail', 'email', 'email_id', 'email_address' => 'email',
            'phone_1', 'phone1', 'phone_no_1', 'phone_number_1', 'mobile_1', 'mobile1' => 'phone_1',
            'phone', 'phone_no', 'phone_number', 'mobile', 'mobile_no', 'contact', 'contact_no' => 'phone_1',
            'address_line1', 'address_line_1', 'address1', 'address_1', 'address' => 'address_line1',
            'tin', 'tin_no', 'tin_number' => 'tin_number',
            'gstin', 'gst_number', 'gst_no' => 'gst_number',
            default => $header,
        };
    }

    private static function mapRow(array $row, array $headers): array
    {
        $mapped = [];
        foreach ($headers as $column => $field) {
            $mapped[$field] = $row[$column] ?? null;
        }

        return $mapped;
    }

    private static function isEmptyRow(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    private static function stringValue(array $mapped, string $field): string
    {
        return array_key_exists($field, $mapped) ? trim((string) $mapped[$field]) : '';
    }

    private static function normalizePhone(string $phone): string
    {
        return normalize_customer_phone($phone);
    }

    private static function normalizeEmail(string $email): string
    {
        $email = strtolower(trim($email));

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '';
    }
}
