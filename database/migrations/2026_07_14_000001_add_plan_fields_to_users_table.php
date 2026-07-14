<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('plan_id')->nullable()->constrained('plans')->nullOnDelete();
            $table->timestamp('plan_expired_at')->nullable()->comment('null if lifetime/never expires');
            $table->integer('max_whitelist_ips')->nullable()->comment('Null to use Plan default');
            $table->integer('limit_per_minute')->nullable()->comment('Null to use Plan default');
            $table->integer('limit_per_day')->nullable()->comment('Null to use Plan default');
        });

        // Set existing users to the default Free Plan
        $defaultPlan = DB::table('plans')->where('is_default', true)->first();
        if ($defaultPlan) {
            DB::table('users')->update([
                'plan_id' => $defaultPlan->id,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['plan_id']);
            $table->dropColumn([
                'plan_id',
                'plan_expired_at',
                'max_whitelist_ips',
                'limit_per_minute',
                'limit_per_day'
            ]);
        });
    }
};
