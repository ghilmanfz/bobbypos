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
        Schema::table('sales', function (Blueprint $table) {
            $table->decimal('customer_discount_amount', 10, 2)->default(0)->after('discount_amount');
            $table->decimal('manual_discount_amount', 10, 2)->default(0)->after('customer_discount_amount');
            $table->decimal('customer_discount_percentage', 5, 2)->default(0)->after('manual_discount_amount');
            $table->decimal('manual_discount_percentage', 5, 2)->default(0)->after('customer_discount_percentage');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn([
                'customer_discount_amount',
                'manual_discount_amount', 
                'customer_discount_percentage',
                'manual_discount_percentage'
            ]);
        });
    }
};
