<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $subcategories = DB::table('subcategories')
            ->where('isDeleted', 0)
            ->get();

        foreach ($subcategories as $subcategory) {
            $names = preg_split('/[\r\n,]+/', (string) $subcategory->name);
            $names = array_values(array_filter(array_map('trim', $names ?: [])));

            if (count($names) <= 1) {
                continue;
            }

            $existingNames = DB::table('subcategories')
                ->where('category_id', $subcategory->category_id)
                ->where('isDeleted', 0)
                ->pluck('name')
                ->map(fn ($name) => strtolower(trim((string) $name)))
                ->all();

            DB::table('subcategories')
                ->where('id', $subcategory->id)
                ->update([
                    'name' => $names[0],
                    'updated_at' => now(),
                ]);

            $existingNames[] = strtolower($names[0]);

            foreach (array_slice($names, 1) as $name) {
                $normalizedName = strtolower($name);
                if (in_array($normalizedName, $existingNames, true)) {
                    continue;
                }

                DB::table('subcategories')->insert([
                    'category_id' => $subcategory->category_id,
                    'branch_id' => $subcategory->branch_id,
                    'name' => $name,
                    'isDeleted' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $existingNames[] = $normalizedName;
            }
        }
    }

    public function down(): void
    {
        // Data cleanup migration; original combined value cannot be reconstructed safely.
    }
};
