<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cost_calculation_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('cost_calculation_settings', 'karachi_addition')) {
                $table->unsignedInteger('karachi_addition')->default(600)->after('gbp_conversion_rate');
            }
            if (! Schema::hasColumn('cost_calculation_settings', 'karachi_divider')) {
                $table->decimal('karachi_divider', 8, 2)->default(2)->after('karachi_addition');
            }
            if (! Schema::hasColumn('cost_calculation_settings', 'karachi_margin_retail')) {
                $table->decimal('karachi_margin_retail', 8, 2)->default(30)->after('karachi_divider');
            }
            if (! Schema::hasColumn('cost_calculation_settings', 'karachi_margin_reselling')) {
                $table->decimal('karachi_margin_reselling', 8, 2)->default(20)->after('karachi_margin_retail');
            }
            if (! Schema::hasColumn('cost_calculation_settings', 'karachi_margin_wholesale')) {
                $table->decimal('karachi_margin_wholesale', 8, 2)->default(10)->after('karachi_margin_reselling');
            }
            if (! Schema::hasColumn('cost_calculation_settings', 'karachi_round_off')) {
                $table->unsignedInteger('karachi_round_off')->default(50)->after('karachi_margin_wholesale');
            }
        });

        $now = now();

        if (Schema::hasTable('cost_calculation_settings')) {
            DB::table('cost_calculation_settings')->update([
                'karachi_addition' => 600,
                'karachi_divider' => 2,
                'karachi_margin_retail' => 30,
                'karachi_margin_reselling' => 20,
                'karachi_margin_wholesale' => 10,
                'karachi_round_off' => 50,
                'updated_at' => $now,
            ]);
        }

        DB::table('shipping_charges')->where('channel', 'ka2d')->delete();

        // Live karachi2dhaka.com dress categories + shipping (BDT).
        $ka2dPricing = [
            ['Kurti (1 Pc)', 1, 450, null],
            ['Kurti-Pants Set (2 Pcs Set)', 2, 900, null],
            ['Stitched 3 Pcs Set (Light Weight)', 3, 1350, null],
            ['Salwar Suit (Till 1.2 Kg)', 4, 1800, 1200],
        ];

        foreach ($ka2dPricing as [$name, $sort, $rate, $weight]) {
            DB::table('shipping_charges')->insert([
                'channel' => 'ka2d',
                'item_name' => $name,
                'sort_order' => $sort,
                'unit' => 'PC',
                'retail_rate' => $rate,
                'approx_weight' => $weight,
                'show_in_cost_calculation' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $ka2dProducts = [
            ['Kurti', 'ka2d-kurti', 1],
            ['Kurti-Pants Set', 'ka2d-kurti-pants-set', 2],
            ['Stitched 3 Pcs Set', 'ka2d-stitched-3pcs', 3],
            ['Salwar Suit', 'ka2d-salwar-suit', 4],
        ];

        foreach ($ka2dProducts as [$name, $slug, $sort]) {
            $existing = DB::table('categories')->where('slug', $slug)->first();
            if ($existing) {
                DB::table('categories')->where('id', $existing->id)->update([
                    'channel' => 'ka2d',
                    'name' => $name,
                    'is_active' => true,
                    'sort_order' => $sort,
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('categories')->insert([
                    'channel' => 'ka2d',
                    'name' => $name,
                    'slug' => $slug,
                    'is_active' => true,
                    'sort_order' => $sort,
                    'is_featured' => false,
                    'is_sale' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('shipping_charges')->where('channel', 'ka2d')->delete();
        DB::table('categories')->where('channel', 'ka2d')->delete();

        Schema::table('cost_calculation_settings', function (Blueprint $table) {
            foreach ([
                'karachi_addition',
                'karachi_divider',
                'karachi_margin_retail',
                'karachi_margin_reselling',
                'karachi_margin_wholesale',
                'karachi_round_off',
            ] as $column) {
                if (Schema::hasColumn('cost_calculation_settings', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
