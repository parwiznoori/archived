<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('failed_login_accesses')) {
            return;
        }

        Schema::create('failed_login_accesses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_type', 20)->nullable();
            $table->string('username', 191)->nullable();
            $table->string('email', 191)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('browser', 100)->nullable();
            $table->string('browser_version', 50)->nullable();
            $table->string('operating_system', 100)->nullable();
            $table->string('device', 50)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('access_type', 50)->nullable();
            $table->string('block_reason', 255)->nullable();
            $table->unsignedInteger('attempt_count')->default(1);
            $table->timestamps();

            $table->index('user_id');
            $table->index('user_type');
            $table->index(['user_id', 'user_type']);
            $table->index('ip_address');
            $table->index('email');
            $table->index('access_type');
            $table->index('created_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('failed_login_accesses');
    }
};
