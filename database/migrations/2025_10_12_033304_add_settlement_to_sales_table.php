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
            $table->boolean('is_settled')->default(false)->after('status');
            $table->timestamp('settled_at')->nullable()->after('is_settled');
            $table->unsignedBigInteger('settled_by')->nullable()->after('settled_at');
            $table->text('settlement_notes')->nullable()->after('settled_by');
            
            $table->foreign('settled_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropForeign(['settled_by']);
            $table->dropColumn(['is_settled', 'settled_at', 'settled_by', 'settlement_notes']);
        });
    }
};
