<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $k2d = [
            ['Dresses', 'dresses', 1],
            ['Tops & Blouses', 'tops-blouses', 2],
            ['Skirts', 'skirts', 3],
            ['Party Wear', 'party-wear', 4],
            ['Casual', 'casual', 5],
            ['New In', 'new-in', 6],
            ['Western Dress', 'western-dress', 7],
            ['Ethnic Dress', 'ethnic-dress', 8],
            ['Salwar Suit', 'salwar-suit', 9],
            ['Ethnic Saree', 'ethnic-saree', 10],
            ['Bridal Collection', 'bridal-collection', 11],
            ['Lingerie', 'lingerie', 12],
            ['K2D Footwear', 'k2d-footwear', 13],
        ];

        foreach ($k2d as [$name, $slug, $sort]) {
            $exists = DB::table('categories')->where('slug', $slug)->exists();
            if ($exists) {
                DB::table('categories')->where('slug', $slug)->update([
                    'channel' => 'k2d',
                    'name' => $name,
                    'is_active' => true,
                    'sort_order' => $sort,
                    'updated_at' => $now,
                ]);

                continue;
            }

            DB::table('categories')->insert([
                'channel' => 'k2d',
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

    public function down(): void
    {
        // Keep restored categories.
    }
};
