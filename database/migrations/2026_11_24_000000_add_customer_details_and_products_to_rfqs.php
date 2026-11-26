<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rfqs', function (Blueprint $table) {
            $table->string('customer_name', 120)->nullable()->after('user_id');
            $table->string('customer_phone', 30)->nullable()->after('customer_name');
            $table->string('customer_whatsapp', 30)->nullable()->after('customer_phone');
            $table->string('customer_email', 150)->nullable()->after('customer_whatsapp');
            $table->string('payment_method', 60)->nullable()->after('requirements');

            // Quantity and unit are no longer collected in the buyer form.
            $table->unsignedInteger('quantity')->nullable()->change();
            $table->string('unit', 40)->nullable()->change();
        });

        Schema::create('rfq_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rfq_id')->constrained('rfqs')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('name', 180);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rfq_products');

        Schema::table('rfqs', function (Blueprint $table) {
            $table->dropColumn([
                'customer_name',
                'customer_phone',
                'customer_whatsapp',
                'customer_email',
                'payment_method',
            ]);
        });

        DB::table('rfqs')->update(['quantity' => 0, 'unit' => 'Piece/Pieces']);

        Schema::table('rfqs', function (Blueprint $table) {
            $table->unsignedInteger('quantity')->nullable(false)->change();
            $table->string('unit', 40)->nullable(false)->change();
        });
    }
};
