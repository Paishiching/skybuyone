<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipping_rates', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->after('shipping_zone_id')->constrained('categories')->nullOnDelete();
            $table->foreignId('sub_category_id')->nullable()->after('category_id')->constrained('categories')->nullOnDelete();
            $table->string('product_keyword', 120)->nullable()->after('sub_category_id');
            $table->index(['shipping_zone_id', 'category_id', 'sub_category_id'], 'shipping_rates_product_match_idx');
        });
    }

    public function down(): void
    {
        Schema::table('shipping_rates', function (Blueprint $table) {
            $table->dropIndex('shipping_rates_product_match_idx');
            $table->dropConstrainedForeignId('category_id');
            $table->dropConstrainedForeignId('sub_category_id');
            $table->dropColumn('product_keyword');
        });
    }
};
