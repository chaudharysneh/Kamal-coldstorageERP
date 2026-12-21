<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CustomerImportPreviewStore
{
    public static function cacheKey(string $token): string
    {
        return 'customer_import_preview_' . $token;
    }

    public static function rowsFilePath(string $token): string
    {
        return 'temp/customer-imports/' . $token . '.jsonl';
    }

    public static function createPendingFromUpload($uploadedFile, int $userId, array $branchIds): string
    {
        $token     = (string) Str::uuid();
        $extension = strtolower($uploadedFile->getClientOriginalExtension() ?: 'xlsx');

        Storage::makeDirectory('temp/customer-imports');
        $uploadRelative = 'temp/customer-imports/' . $token . '_source.' . $extension;
        $uploadedFile->storeAs('temp/customer-imports', $token . '_source.' . $extension);

        Cache::put(self::cacheKey($token), [
            'user_id'        => $userId,
            'branch_ids'     => array_values(array_map('intval', $branchIds)),
            'file_name'      => (string) $uploadedFile->getClientOriginalName(),
            'upload_file'    => $uploadRelative,
            'rows_file'      => self::rowsFilePath($token),
            'status'         => 'pending',
            'total_count'    => 0,
            'valid_count'    => 0,
            'create_count'   => 0,
            'update_count'   => 0,
            'skip_count'     => 0,
            'processed_rows' => 0,
            'error'          => null,
            'created_at'     => now()->toDateTimeString(),
        ], now()->addHours(3));

        return $token;
    }
}
