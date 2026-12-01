<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Replace wrong K2D-style L2D pricing categories with London2Dhaka weight tiers.
        DB::table('shipping_charges')->where('channel', 'l2d')->delete();

        $now = now();
        $l2dPricing = [
            ['100g', 1, 225, 100],
            ['300g', 2, 675, 300],
            ['500g', 3, 1125, 500],
            ['700g', 4, 1575, 700],
            ['1.00KG', 5, 2250, 1000],
            ['1.50KG', 6, 3375, 1500],
            ['2.00KG', 7, 4500, 2000],
        ];

        foreach ($l2dPricing as [$name, $sort, $rate, $weight]) {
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

        // GBP → BDT rate from London2Dhaka.
        if (Schema::hasTable('cost_calculation_settings')) {
            DB::table('cost_calculation_settings')->update([
                'gbp_conversion_rate' => 180,
                'updated_at' => $now,
            ]);
        }

        Schema::table('categories', function (Blueprint $table) {
            if (! Schema::hasColumn('categories', 'channel')) {
                $table->string('channel', 10)->default('k2d')->after('id');
                $table->index('channel');
            }
        });

        DB::table('categories')->whereNull('channel')->orWhere('channel', '')->update(['channel' => 'k2d']);
        DB::table('categories')->where('channel', '!=', 'l2d')->update(['channel' => 'k2d']);

        $l2dProducts = [
            ['Skin Care', 'skin-care', 1],
            ['Makeup', 'makeup', 2],
            ['Accessories', 'accessories', 3],
            ['Dress', 'dress', 4],
            ['Footwear', 'footwear', 5],
        ];

        foreach ($l2dProducts as [$name, $slug, $sort]) {
            $existing = DB::table('categories')->where('slug', $slug)->first();
            if ($existing) {
                DB::table('categories')->where('id', $existing->id)->update([
                    'channel' => 'l2d',
                    'name' => $name,
                    'is_active' => true,
                    'sort_order' => $sort,
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('categories')->insert([
                    'channel' => 'l2d',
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
        DB::table('shipping_charges')->where('channel', 'l2d')->delete();
        DB::table('categories')->where('channel', 'l2d')->update(['channel' => 'k2d']);

        Schema::table('categories', function (Blueprint $table) {
            if (Schema::hasColumn('categories', 'channel')) {
                $table->dropIndex(['channel']);
                $table->dropColumn('channel');
            }
        });
    }
};
