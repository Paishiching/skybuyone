<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('shipping_rates', 'alternate_shipping_zone_id')) {
            Schema::table('shipping_rates', function (Blueprint $table) {
                $table->foreignId('alternate_shipping_zone_id')
                    ->nullable()
                    ->after('shipping_zone_id')
                    ->constrained('shipping_zones')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('shipping_rates', 'alternate_rate')) {
            Schema::table('shipping_rates', function (Blueprint $table) {
                $table->decimal('alternate_rate', 10, 2)->nullable()->after('rate');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('shipping_rates', 'alternate_rate')) {
            Schema::table('shipping_rates', function (Blueprint $table) {
                $table->dropColumn('alternate_rate');
            });
        }

        if (Schema::hasColumn('shipping_rates', 'alternate_shipping_zone_id')) {
            Schema::table('shipping_rates', function (Blueprint $table) {
                $table->dropConstrainedForeignId('alternate_shipping_zone_id');
            });
        }
    }
};
