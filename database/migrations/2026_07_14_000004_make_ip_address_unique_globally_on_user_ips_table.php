<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('user_ips', function (Blueprint $table) {
            // Create a non-unique index on user_id so the foreign key is satisfied
            $table->index('user_id');
            
            // Drop old composite unique index
            $table->dropUnique('user_ips_user_id_ip_address_unique');
            
            // Add new global unique index
            $table->unique('ip_address');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_ips', function (Blueprint $table) {
            $table->dropUnique(['ip_address']);
            $table->unique(['user_id', 'ip_address']);
            $table->dropIndex(['user_id']);
        });
    }
};
