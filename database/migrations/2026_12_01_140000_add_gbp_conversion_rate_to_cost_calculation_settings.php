<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cost_calculation_settings', function (Blueprint $table) {
            $table->decimal('gbp_conversion_rate', 12, 2)->nullable()->after('conversion_rate');
        });
    }

    public function down(): void
    {
        Schema::table('cost_calculation_settings', function (Blueprint $table) {
            $table->dropColumn('gbp_conversion_rate');
        });
    }
};
