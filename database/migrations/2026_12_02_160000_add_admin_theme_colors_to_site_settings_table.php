<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $columns = [
        'admin_primary',
        'admin_primary_dark',
        'admin_sidebar_bg',
        'admin_sidebar_text',
        'admin_navbar_bg',
        'admin_navbar_text',
        'admin_background',
    ];

    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            foreach ($this->columns as $column) {
                if (! Schema::hasColumn('site_settings', $column)) {
                    $table->string($column, 20)->nullable();
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn(array_values(array_filter(
                $this->columns,
                fn ($column) => Schema::hasColumn('site_settings', $column)
            )));
        });
    }
};
