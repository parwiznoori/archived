<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('successful_login_accesses')) {
            return;
        }

        Schema::create('successful_login_accesses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('user_type', 20);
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
            $table->timestamp('login_at')->nullable();
            $table->timestamps();

            $table->index('user_id');
            $table->index('user_type');
            $table->index(['user_id', 'user_type']);
            $table->index('ip_address');
            $table->index('email');
            $table->index('login_at');
            $table->index('created_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('successful_login_accesses');
    }
};
