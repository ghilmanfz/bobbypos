<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('package_quantity', 10, 3)->default(1)->after('unit_id')
                ->comment('Quantity per package (e.g., Beras 5kg = 5, Minyak 1L = 1, Permen 1pcs = 1)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('package_quantity');
        });
    }
};
