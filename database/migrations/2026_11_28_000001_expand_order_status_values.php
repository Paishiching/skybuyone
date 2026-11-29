<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const ORDER_STATUSES = "'pending','processing','shipped','delivered','completed','cancelled','returned','pending_payment','booking','ordered','prepared_by_delivery','prepaid_by_pathao','delivery_ongoing','delivery_by_pathao','delivered_by_pathao','returned_by_pathao'";

    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE orders MODIFY status ENUM(".self::ORDER_STATUSES.") NOT NULL DEFAULT 'pending'");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::table('orders')->whereIn('status', [
            'pending_payment', 'booking', 'ordered', 'prepared_by_delivery',
            'prepaid_by_pathao', 'delivery_ongoing', 'delivery_by_pathao',
            'delivered_by_pathao', 'returned_by_pathao',
        ])->update(['status' => 'pending']);

        DB::statement("ALTER TABLE orders MODIFY status ENUM('pending','processing','shipped','delivered','completed','cancelled','returned') NOT NULL DEFAULT 'pending'");
    }
};
