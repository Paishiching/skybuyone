<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'billing_address_line1')) {
                $table->string('billing_address_line1')->nullable()->after('email');
            }
            if (! Schema::hasColumn('orders', 'billing_address_line2')) {
                $table->string('billing_address_line2')->nullable()->after('billing_address_line1');
            }
            if (! Schema::hasColumn('orders', 'billing_city')) {
                $table->string('billing_city', 100)->nullable()->after('billing_address_line2');
            }
            if (! Schema::hasColumn('orders', 'billing_state')) {
                $table->string('billing_state', 100)->nullable()->after('billing_city');
            }
            if (! Schema::hasColumn('orders', 'billing_postal_code')) {
                $table->string('billing_postal_code', 20)->nullable()->after('billing_state');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            foreach (['billing_address_line1', 'billing_address_line2', 'billing_city', 'billing_state', 'billing_postal_code'] as $column) {
                if (Schema::hasColumn('orders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
