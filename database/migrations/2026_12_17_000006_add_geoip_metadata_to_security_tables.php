<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = [
        'failed_login_attempts',
        'failed_login_accesses',
        'successful_login_accesses',
    ];

    public function up()
    {
        foreach ($this->tables as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (! Schema::hasColumn($tableName, 'country_code')) {
                    $table->string('country_code', 10)->nullable()->after('country');
                }
                if (! Schema::hasColumn($tableName, 'region')) {
                    $table->string('region', 100)->nullable()->after('city');
                }
                if (! Schema::hasColumn($tableName, 'isp')) {
                    $table->string('isp', 191)->nullable()->after('region');
                }
                if (! Schema::hasColumn($tableName, 'is_vpn')) {
                    $table->boolean('is_vpn')->default(false);
                }
                if (! Schema::hasColumn($tableName, 'is_proxy')) {
                    $table->boolean('is_proxy')->default(false);
                }
                if (! Schema::hasColumn($tableName, 'is_tor')) {
                    $table->boolean('is_tor')->default(false);
                }
                if (! Schema::hasColumn($tableName, 'is_hosting')) {
                    $table->boolean('is_hosting')->default(false);
                }

                $table->index('country_code', $tableName.'_country_code_idx');
            });
        }
    }

    public function down()
    {
        foreach ($this->tables as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->dropIndex($tableName.'_country_code_idx');
                $table->dropColumn([
                    'country_code',
                    'region',
                    'isp',
                    'is_vpn',
                    'is_proxy',
                    'is_tor',
                    'is_hosting',
                ]);
            });
        }
    }
};
