<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipping_charges', function (Blueprint $table) {
            $table->string('channel', 10)->default('k2d')->after('id');
            $table->index('channel');
        });

        // Existing rows = K2D (Kolkata) categories.
        DB::table('shipping_charges')->update(['channel' => 'k2d']);

        $now = now();
        // Placeholder — replaced by 2026_12_01_150000 with real London2Dhaka weight tiers.
        $l2d = [
            ['100g', 1, 225, 100],
            ['300g', 2, 675, 300],
            ['500g', 3, 1125, 500],
            ['700g', 4, 1575, 700],
            ['1.00KG', 5, 2250, 1000],
            ['1.50KG', 6, 3375, 1500],
            ['2.00KG', 7, 4500, 2000],
        ];

        foreach ($l2d as [$name, $sort, $rate, $weight]) {
            DB::table('shipping_charges')->insert([
                'channel' => 'l2d',
                'item_name' => $name,
                'sort_order' => $sort,
                'unit' => 'KG',
                'retail_rate' => $rate,
                'approx_weight' => $weight,
                'show_in_cost_calculation' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('shipping_charges')->where('channel', 'l2d')->delete();

        Schema::table('shipping_charges', function (Blueprint $table) {
            $table->dropIndex(['channel']);
            $table->dropColumn('channel');
        });
    }
};
