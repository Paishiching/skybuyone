<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('categories', 'show_on_home')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->boolean('show_on_home')->default(false)->after('status');
            });
        }

        // Keep the existing storefront's main category sections enabled.
        DB::table('categories')
            ->whereIn('slug', [
                'air-conditioner',
                'television',
                'refrigerator',
                'washing-machine',
                'geyser',
                'small-appliances',
                'vacuum-cleaner',
            ])
            ->update(['show_on_home' => true]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('categories', 'show_on_home')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->dropColumn('show_on_home');
            });
        }
    }
};
