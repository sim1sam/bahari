<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'source')) {
                $table->string('source', 20)->nullable()->after('is_manual')->index();
            }
        });

        Schema::table('order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('order_items', 'product_source')) {
                $table->string('product_source', 20)->nullable()->after('product_slug')->index();
            }
        });

        // Backfill from category channel / API / manual flags.
        if (Schema::hasColumn('products', 'source') && Schema::hasColumn('categories', 'channel')) {
            DB::table('products')
                ->join('categories', 'categories.id', '=', 'products.category_id')
                ->whereNull('products.source')
                ->where('categories.channel', 'l2d')
                ->update(['products.source' => 'l2d']);

            DB::table('products')
                ->join('categories', 'categories.id', '=', 'products.category_id')
                ->whereNull('products.source')
                ->where('categories.channel', 'ka2d')
                ->update(['products.source' => 'ka2d']);

            DB::table('products')
                ->join('categories', 'categories.id', '=', 'products.category_id')
                ->whereNull('products.source')
                ->where('categories.channel', 'k2d')
                ->update(['products.source' => 'k2d']);
        }

        if (Schema::hasTable('api_received_items') && Schema::hasColumn('products', 'source')) {
            DB::table('products')
                ->whereNull('source')
                ->whereExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('api_received_items')
                        ->whereColumn('api_received_items.product_id', 'products.id');
                })
                ->update(['source' => 'k2d']);
        }

        if (Schema::hasColumn('products', 'source')) {
            DB::table('products')->whereNull('source')->where('is_manual', true)->update(['source' => 'custom']);
            DB::table('products')->whereNull('source')->update(['source' => 'k2d']);
        }

        if (Schema::hasColumn('order_items', 'product_source') && Schema::hasColumn('products', 'source')) {
            DB::table('order_items')
                ->join('products', 'products.slug', '=', 'order_items.product_slug')
                ->whereNull('order_items.product_source')
                ->whereNotNull('products.source')
                ->update(['order_items.product_source' => DB::raw('products.source')]);
        }
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (Schema::hasColumn('order_items', 'product_source')) {
                $table->dropColumn('product_source');
            }
        });

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'source')) {
                $table->dropColumn('source');
            }
        });
    }
};
