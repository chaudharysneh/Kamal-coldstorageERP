<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MergeDuplicateCustomers extends Command
{
    protected $signature = 'customers:merge-duplicates
                            {--apply : Actually merge and hide duplicate customer copies}
                            {--limit=0 : Stop after this many duplicate groups (0 = all)}';

    protected $description = 'Keep one customer per phone and move bills/loyalty/deposit onto that record';

    public function handle(): int
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '512M');

        $apply = (bool) $this->option('apply');
        $limit = max(0, (int) $this->option('limit'));

        $customers = User::query()
            ->where('role', 'customer')
            ->where(function ($q) {
                $q->where('isDeleted', 0)->orWhereNull('isDeleted');
            })
            ->get(['id', 'name', 'phone', 'email', 'branch_id']);

        $groups = [];
        foreach ($customers as $customer) {
            $name = strtolower(trim((string) $customer->name));
            if (in_array($name, ['default customer', 'walk-in customer'], true)) {
                continue;
            }

            $phone = normalize_customer_phone($customer->phone);
            if ($phone === '' || strlen($phone) < 8) {
                continue;
            }

            $groups[$phone][] = $customer;
        }

        $duplicateGroups = array_values(array_filter($groups, fn ($rows) => count($rows) > 1));
        if ($limit > 0) {
            $duplicateGroups = array_slice($duplicateGroups, 0, $limit);
        }

        $extraCount = 0;
        foreach ($duplicateGroups as $rows) {
            $extraCount += count($rows) - 1;
        }

        $this->info('Customers scanned: ' . $customers->count());
        $this->info('Duplicate phone groups: ' . count($duplicateGroups));
        $this->info('Extra copies to hide: ' . $extraCount);

        if ($duplicateGroups === []) {
            $this->info('No duplicate customer phones found.');

            return self::SUCCESS;
        }

        $this->table(
            ['Keep ID', 'Phone', 'Name', 'Extra IDs'],
            array_map(function ($rows) {
                usort($rows, fn ($a, $b) => $a->id <=> $b->id);
                $keep = $rows[0];

                return [
                    $keep->id,
                    normalize_customer_phone($keep->phone),
                    $keep->name,
                    implode(', ', array_map(fn ($row) => $row->id, array_slice($rows, 1))),
                ];
            }, array_slice($duplicateGroups, 0, 12))
        );

        if (! $apply) {
            $this->warn('Dry run only. Nothing was changed.');
            $this->warn('On live run: php artisan customers:merge-duplicates --apply');

            return self::SUCCESS;
        }

        $merged = 0;
        foreach ($duplicateGroups as $rows) {
            usort($rows, fn ($a, $b) => $a->id <=> $b->id);
            $keep = $rows[0];
            $extras = array_slice($rows, 1);
            $keepId = (int) $keep->id;
            $phone = normalize_customer_phone($keep->phone);

            DB::transaction(function () use ($keep, $keepId, $extras, $phone) {
                if ($phone !== '' && (string) $keep->phone !== $phone) {
                    User::where('id', $keepId)->update(['phone' => $phone]);
                }

                foreach ($extras as $extra) {
                    $fromId = (int) $extra->id;
                    $this->reassignCustomerId($fromId, $keepId);
                    User::where('id', $fromId)->update(['isDeleted' => 1]);
                }
            });

            $merged++;
            if ($merged % 100 === 0) {
                $this->info('Merged ' . $merged . ' / ' . count($duplicateGroups) . ' groups');
            }
        }

        $this->info('Done. Merged ' . $merged . ' duplicate phone groups.');

        return self::SUCCESS;
    }

    private function reassignCustomerId(int $fromId, int $toId): void
    {
        $maps = [
            ['orders', 'user_id'],
            ['loyalty_ledgers', 'customer_id'],
            ['customer_deposits', 'customer_id'],
            ['tickets', 'customer_id'],
            ['meetings', 'customer_id'],
            ['follow_ups', 'customer_id'],
            ['custom_invoice', 'customer_id'],
            ['challan_bills', 'customer_id'],
            ['payment_ins', 'customer_id'],
            ['leads', 'converted_customer_id'],
            ['customer_face_data', 'customer_id'],
            ['sales_returns', 'user_id'],
            ['rental_returns', 'user_id'],
            ['notifications', 'user_id'],
        ];

        foreach ($maps as [$table, $column]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            DB::table($table)->where($column, $fromId)->update([$column => $toId]);
        }
    }
}
