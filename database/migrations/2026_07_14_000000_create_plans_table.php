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
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('duration_type')->default('lifetime')->comment('days, lifetime');
            $table->integer('duration_value')->nullable()->comment('duration in days if duration_type is days');
            $table->integer('max_whitelist_ips')->default(1);
            $table->integer('limit_per_minute')->default(200);
            $table->integer('limit_per_day')->default(10000);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        // Insert a default Free Plan template
        DB::table('plans')->insert([
            'name' => 'Free Plan',
            'duration_type' => 'lifetime',
            'duration_value' => null,
            'max_whitelist_ips' => 1,
            'limit_per_minute' => 200,
            'limit_per_day' => 10000,
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
