<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('reviews')) {
            return;
        }

        Schema::table('reviews', function (Blueprint $table) {
            if (Schema::hasColumn('reviews', 'customer_id')) {
                $table->unsignedBigInteger('customer_id')->nullable()->change();
            }
            if (! Schema::hasColumn('reviews', 'customer_name')) {
                $table->string('customer_name')->nullable();
            }
            if (! Schema::hasColumn('reviews', 'customer_email')) {
                $table->string('customer_email')->nullable();
            }
            if (! Schema::hasColumn('reviews', 'rating')) {
                $table->unsignedTinyInteger('rating')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('reviews')) {
            return;
        }

        Schema::table('reviews', function (Blueprint $table) {
            $columns = [];
            foreach (['customer_name', 'customer_email', 'rating'] as $column) {
                if (Schema::hasColumn('reviews', $column)) {
                    $columns[] = $column;
                }
            }
            if ($columns) {
                $table->dropColumn($columns);
            }
            if (Schema::hasColumn('reviews', 'customer_id')) {
                $table->unsignedBigInteger('customer_id')->nullable(false)->change();
            }
        });
    }
};
