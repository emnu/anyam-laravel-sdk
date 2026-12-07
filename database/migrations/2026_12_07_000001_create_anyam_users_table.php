<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('anyam_users')) {
            Schema::create('anyam_users', function (Blueprint $table): void {
                $table->string('id', 64)->primary();
                $table->string('name');
                $table->string('email')->index();
                $table->string('status', 32)->default('active');
                $table->timestamp('synced_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('anyam_users');
    }
};
