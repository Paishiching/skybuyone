<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('rfq_products', 'note')) {
            Schema::table('rfq_products', function (Blueprint $table) {
                $table->dropColumn('note');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('rfq_products', 'note')) {
            Schema::table('rfq_products', function (Blueprint $table) {
                $table->string('note', 500)->nullable()->after('expected_price');
            });
        }
    }
};
