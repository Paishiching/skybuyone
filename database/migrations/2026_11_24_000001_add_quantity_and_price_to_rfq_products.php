<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rfq_products', function (Blueprint $table) {
            $table->unsignedInteger('quantity')->nullable()->after('name');
            $table->decimal('expected_price', 12, 2)->nullable()->after('quantity');
        });
    }

    public function down(): void
    {
        Schema::table('rfq_products', function (Blueprint $table) {
            $table->dropColumn(['quantity', 'expected_price']);
        });
    }
};
