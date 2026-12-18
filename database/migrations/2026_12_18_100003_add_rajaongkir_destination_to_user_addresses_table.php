<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_addresses', function (Blueprint $table) {
            $table->unsignedInteger('rajaongkir_destination_id')->nullable()->after('no_telepon');
            $table->index(['user_id', 'is_default'], 'idx_user_addresses_user_default');
        });
    }

    public function down(): void
    {
        Schema::table('user_addresses', function (Blueprint $table) {
            $table->dropIndex('idx_user_addresses_user_default');
            $table->dropColumn('rajaongkir_destination_id');
        });
    }
};
