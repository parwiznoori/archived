<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'security_attempt_count')) {
                $table->unsignedInteger('security_attempt_count')->default(0)->after('active');
            }
            if (! Schema::hasColumn('users', 'lockout_level')) {
                $table->unsignedTinyInteger('lockout_level')->default(0)->after('security_attempt_count');
            }
            if (! Schema::hasColumn('users', 'locked_until')) {
                $table->timestamp('locked_until')->nullable()->after('lockout_level');
            }
            if (! Schema::hasColumn('users', 'security_disabled')) {
                $table->boolean('security_disabled')->default(false)->after('locked_until');
            }
            if (! Schema::hasColumn('users', 'security_disabled_reason')) {
                $table->string('security_disabled_reason', 255)->nullable()->after('security_disabled');
            }
            if (! Schema::hasColumn('users', 'security_disabled_at')) {
                $table->timestamp('security_disabled_at')->nullable()->after('security_disabled_reason');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index('security_disabled', 'users_security_disabled_idx');
            $table->index('locked_until', 'users_locked_until_idx');
            $table->index(['type', 'security_disabled'], 'users_type_security_disabled_idx');
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_security_disabled_idx');
            $table->dropIndex('users_locked_until_idx');
            $table->dropIndex('users_type_security_disabled_idx');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'security_attempt_count',
                'lockout_level',
                'locked_until',
                'security_disabled',
                'security_disabled_reason',
                'security_disabled_at',
            ]);
        });
    }
};
