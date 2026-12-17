<?php

namespace Tests\Feature;

use App\Models\FailedLoginAccess;
use App\Models\FailedLoginAttempt;
use App\Models\SuccessfulLoginAccess;
use App\Services\Security\GeoIpService;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SecuritySystemTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        // Isolate assertions from any existing local application records inside
        // the active test transaction (rolled back after each test).
        DB::table('failed_login_attempts')->delete();
        DB::table('failed_login_accesses')->delete();
        DB::table('successful_login_accesses')->delete();

        config([
            'security.geoip.enabled' => true,
            'security.geoip.endpoint' => 'https://geo.test/{ip}',
            'security.geoip.threat_enabled' => true,
            'security.geoip.threat_endpoint' => 'https://threat.test/{ip}',
            'security.geoip.threat_required' => true,
            'security.geoip.public_ip_endpoint' => 'https://public-ip.test/json',
            'security.geoip.verify_local_public_ip' => false,
            'security.geoip.local_verification_cache_ttl' => 0,
            'security.geoip.allow_local_ips' => true,
            'security.geoip.local_allowed_environments' => ['local', 'testing'],
            'security.geoip.cache_ttl' => 0,
            'security.geoip.failure_cache_ttl' => 0,
            'security.rate_limits.login_ip' => 1000,
            'security.rate_limits.login_account' => 1000,
            'security.rate_limits.guest' => 1000,
            'security.rate_limits.authenticated' => 1000,
            'security.rate_limits.admin' => 1000,
        ]);
    }

    private function makeUser(int $type, array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => 'Security Test '.uniqid(),
            'position' => 'Tester',
            'phone' => '0700000000',
            'email' => 'security_test_'.uniqid().'@example.test',
            'password' => 'Password@123',
            'active' => 1,
            'type' => $type,
            'university_id' => -1,
        ], $overrides));
    }

    private function makeAdmin(): User
    {
        $admin = $this->makeUser(1, [
            'name' => 'Security Admin '.uniqid(),
            'email' => 'admin_'.uniqid().'@example.test',
        ]);

        $roleId = DB::table('roles')->where('name', 'super-admin')->value('id');
        DB::table('model_has_roles')->insert([
            'role_id' => $roleId,
            'model_type' => 'App\\User',
            'model_id' => $admin->id,
        ]);

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return $admin;
    }

    private function fakeGeo(string $countryCode = 'AF', array $flags = [], array $geoOverrides = []): void
    {
        $geo = array_merge([
            'success' => true,
            'country' => $countryCode === 'AF' ? 'Afghanistan' : 'United States',
            'country_code' => $countryCode,
            'city' => $countryCode === 'AF' ? 'Kabul' : 'New York',
            'region' => 'Test Region',
            'latitude' => 34.5553,
            'longitude' => 69.2075,
            'connection' => ['isp' => 'Test ISP'],
        ], $geoOverrides);

        $threat = [
            'status' => 'success',
            'countryCode' => $countryCode,
            'proxy' => (bool) ($flags['proxy'] ?? false),
            'hosting' => (bool) ($flags['hosting'] ?? false),
            'vpn' => (bool) ($flags['vpn'] ?? false),
            'tor' => (bool) ($flags['tor'] ?? false),
        ];

        Http::fake([
            'https://geo.test/*' => Http::response($geo),
            'https://threat.test/*' => Http::response($threat),
        ]);
    }

    public function test_foreign_ip_login_page_is_blocked_before_showing_login_form(): void
    {
        $this->fakeGeo('US');

        $response = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])->get('/login');

        $response->assertStatus(403);
        $response->assertSee(trans('general.access_denied_message'), false);
        $response->assertDontSee('login-email');
        $response->assertDontSee('login-password');

        $this->assertDatabaseHas('failed_login_accesses', [
            'ip_address' => '203.0.113.10',
            'access_type' => 'country_blocked',
            'country' => 'United States',
            'city' => 'New York',
        ]);
        $this->assertDatabaseCount('failed_login_attempts', 0);
        $this->assertDatabaseCount('successful_login_accesses', 0);
    }

    public function test_foreign_ip_direct_login_post_is_blocked_before_authentication(): void
    {
        $user = $this->makeUser(2);
        $this->fakeGeo('US');

        $response = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.11'])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'Password@123',
            ]);

        $response->assertStatus(403);
        $this->assertGuest('user');

        $this->assertDatabaseHas('failed_login_accesses', [
            'user_id' => $user->id,
            'user_type' => 'archive',
            'email' => $user->email,
            'ip_address' => '203.0.113.11',
            'access_type' => 'country_blocked',
        ]);
        $this->assertDatabaseCount('successful_login_accesses', 0);
        $this->assertDatabaseCount('failed_login_attempts', 0);
    }

    public function test_vpn_proxy_tor_and_hosting_ips_are_blocked(): void
    {
        $cases = [
            'vpn' => ['vpn' => true],
            'proxy' => ['proxy' => true],
            'tor' => ['tor' => true],
            'hosting' => ['hosting' => true],
        ];

        $flagsByIp = [];
        $i = 20;
        foreach ($cases as $flags) {
            $flagsByIp['203.0.113.'.($i++)] = $flags;
        }

        Http::fake(function ($request) use ($flagsByIp) {
            $path = trim(parse_url($request->url(), PHP_URL_PATH) ?: '', '/');
            $ip = $path;
            if (str_contains($request->url(), 'geo.test')) {
                return Http::response([
                    'success' => true,
                    'country' => 'Afghanistan',
                    'country_code' => 'AF',
                    'city' => 'Kabul',
                    'region' => 'Kabul',
                    'latitude' => 34.5553,
                    'longitude' => 69.2075,
                    'connection' => ['isp' => 'Test ISP'],
                ]);
            }
            $flags = $flagsByIp[$ip] ?? [];
            return Http::response([
                'status' => 'success',
                'countryCode' => 'AF',
                'proxy' => (bool) ($flags['proxy'] ?? false),
                'hosting' => (bool) ($flags['hosting'] ?? false),
                'vpn' => (bool) ($flags['vpn'] ?? false),
                'tor' => (bool) ($flags['tor'] ?? false),
            ]);
        });

        $i = 20;
        foreach ($cases as $expected => $flags) {
            $ip = '203.0.113.'.($i++);

            $response = $this->withServerVariables(['REMOTE_ADDR' => $ip])->get('/login');

            $response->assertStatus(403);
            $response->assertSee(trans('general.access_denied_message'), false);

            $this->assertDatabaseHas('failed_login_accesses', [
                'ip_address' => $ip,
                'access_type' => $expected.'_detected',
            ]);
        }
    }

    public function test_geoip_unavailable_fails_closed(): void
    {
        Http::fake([
            'https://geo.test/*' => Http::response(['error' => 'unavailable'], 500),
            'https://threat.test/*' => Http::response(['status' => 'fail'], 500),
        ]);

        $response = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.40'])->get('/login');

        $response->assertStatus(403);
        $response->assertSee(trans('general.access_denied_message'), false);
        $this->assertDatabaseHas('failed_login_accesses', [
            'ip_address' => '203.0.113.40',
            'access_type' => 'geoip_unavailable',
        ]);
    }

    public function test_local_development_request_is_blocked_when_public_egress_is_vpn_proxy(): void
    {
        config([
            'security.geoip.verify_local_public_ip' => true,
            'security.geoip.allow_local_ips' => true,
        ]);

        Http::fake([
            'https://public-ip.test/json' => Http::response(['ip' => '203.0.113.200']),
            'https://geo.test/*' => Http::response([
                'success' => true,
                'country' => 'Afghanistan',
                'country_code' => 'AF',
                'city' => 'Kabul',
                'region' => 'Kabul',
                'latitude' => 34.5553,
                'longitude' => 69.2075,
                'connection' => ['isp' => 'Test ISP'],
            ]),
            'https://threat.test/*' => Http::response([
                'status' => 'success',
                'countryCode' => 'AF',
                'proxy' => true,
                'hosting' => false,
                'vpn' => false,
                'tor' => false,
            ]),
        ]);

        $response = $this->get('/login');

        $response->assertStatus(403);
        $response->assertSee(trans('general.access_denied_message'), false);
        $response->assertDontSee('login-email');
        $this->assertDatabaseHas('failed_login_accesses', [
            'ip_address' => '127.0.0.1',
            'country' => 'Afghanistan',
            'country_code' => 'AF',
            'access_type' => 'proxy_detected',
        ]);
    }

    public function test_local_development_request_is_blocked_when_public_egress_is_foreign(): void
    {
        config([
            'security.geoip.verify_local_public_ip' => true,
            'security.geoip.allow_local_ips' => true,
        ]);

        Http::fake([
            'https://public-ip.test/json' => Http::response(['ip' => '203.0.113.201']),
            'https://geo.test/*' => Http::response([
                'success' => true,
                'country' => 'United States',
                'country_code' => 'US',
                'city' => 'New York',
                'region' => 'New York',
                'latitude' => 40.7128,
                'longitude' => -74.0060,
                'connection' => ['isp' => 'Test VPN ISP'],
            ]),
            'https://threat.test/*' => Http::response([
                'status' => 'success',
                'countryCode' => 'US',
                'proxy' => false,
                'hosting' => false,
                'vpn' => false,
                'tor' => false,
            ]),
        ]);

        $response = $this->get('/login');

        $response->assertStatus(403);
        $this->assertDatabaseHas('failed_login_accesses', [
            'ip_address' => '127.0.0.1',
            'country' => 'United States',
            'country_code' => 'US',
            'access_type' => 'country_blocked',
        ]);
    }

    public function test_local_development_request_is_blocked_when_threat_service_is_unavailable(): void
    {
        config([
            'security.geoip.verify_local_public_ip' => true,
            'security.geoip.allow_local_ips' => true,
            'security.geoip.threat_required' => true,
        ]);

        Http::fake([
            'https://public-ip.test/json' => Http::response(['ip' => '203.0.113.202']),
            'https://geo.test/*' => Http::response([
                'success' => true,
                'country' => 'Afghanistan',
                'country_code' => 'AF',
                'city' => 'Kabul',
                'connection' => ['isp' => 'Test ISP'],
            ]),
            'https://threat.test/*' => Http::response(['status' => 'fail'], 500),
        ]);

        $response = $this->get('/login');

        $response->assertStatus(403);
        $this->assertDatabaseHas('failed_login_accesses', [
            'ip_address' => '127.0.0.1',
            'access_type' => 'geoip_unavailable',
        ]);
    }

    public function test_local_ip_is_blocked_when_local_development_access_is_disabled(): void
    {
        config(['security.geoip.allow_local_ips' => false]);

        $response = $this->get('/login');

        $response->assertStatus(403);
        $this->assertDatabaseHas('failed_login_accesses', [
            'ip_address' => '127.0.0.1',
            'access_type' => 'local_ip_blocked',
        ]);
    }

    public function test_archive_user_successful_login_from_afghanistan_is_logged(): void
    {
        $user = $this->makeUser(2);
        $this->fakeGeo('AF');

        $response = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.50'])
            ->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36')
            ->post('/login', [
                'email' => $user->email,
                'password' => 'Password@123',
            ]);

        $response->assertRedirect();
        $this->assertAuthenticatedAs($user, 'user');

        $this->assertDatabaseHas('successful_login_accesses', [
            'user_id' => $user->id,
            'user_type' => 'archive',
            'username' => $user->name,
            'email' => $user->email,
            'ip_address' => '203.0.113.50',
            'country' => 'Afghanistan',
            'country_code' => 'AF',
            'city' => 'Kabul',
            'region' => 'Test Region',
            'isp' => 'Test ISP',
            'browser' => 'Chrome',
            'browser_version' => '120.0.0.0',
            'operating_system' => 'Windows 10/11',
            'device' => 'Desktop',
        ]);
        $this->assertDatabaseCount('failed_login_attempts', 0);
        $this->assertDatabaseCount('failed_login_accesses', 0);
    }

    public function test_system_user_successful_login_from_afghanistan_is_logged(): void
    {
        $user = $this->makeUser(1);
        $this->fakeGeo('AF');

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.51'])
            ->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36')
            ->post('/login', [
                'email' => $user->email,
                'password' => 'Password@123',
            ])
            ->assertRedirect();

        $this->assertAuthenticatedAs($user, 'user');
        $this->assertDatabaseHas('successful_login_accesses', [
            'user_id' => $user->id,
            'user_type' => 'system',
            'ip_address' => '203.0.113.51',
            'browser' => 'Chrome',
            'operating_system' => 'Android 13',
            'device' => 'Mobile',
        ]);
    }

    public function test_wrong_passwords_are_logged_and_fifth_attempt_locks_account_for_fifteen_minutes(): void
    {
        $user = $this->makeUser(2);
        $this->fakeGeo('AF');

        for ($i = 1; $i <= 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.60'])
                ->post('/login', [
                    'email' => $user->email,
                    'password' => 'WrongPassword@123',
                ])
                ->assertRedirect();

            $this->assertGuest('user');
        }

        $fresh = $user->fresh();
        $this->assertSame(5, (int) $fresh->security_attempt_count);
        $this->assertSame(1, (int) $fresh->lockout_level);
        $this->assertNotNull($fresh->locked_until);
        $this->assertTrue($fresh->locked_until->between(now()->addMinutes(14), now()->addMinutes(16)));

        $this->assertDatabaseCount('failed_login_attempts', 5);
        $this->assertDatabaseHas('failed_login_attempts', [
            'user_id' => $user->id,
            'user_type' => 'archive',
            'attempt_count' => 5,
            'lockout_level' => 1,
        ]);
        $this->assertDatabaseCount('failed_login_accesses', 0);
        $this->assertDatabaseCount('successful_login_accesses', 0);

        // Attempt while locked must go to failed_login_accesses, not failed_login_attempts.
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.60'])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'Password@123',
            ])
            ->assertRedirect();

        $this->assertGuest('user');
        $this->assertDatabaseCount('failed_login_attempts', 5);
        $this->assertDatabaseHas('failed_login_accesses', [
            'user_id' => $user->id,
            'user_type' => 'archive',
            'access_type' => 'locked_account',
        ]);
        $this->assertDatabaseCount('successful_login_accesses', 0);
    }

    public function test_progressive_lockout_escalates_to_one_hour_then_disables_account(): void
    {
        $user = $this->makeUser(1);
        $this->fakeGeo('AF');

        $attemptBatch = function () use ($user) {
            for ($i = 1; $i <= 5; $i++) {
                $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.70'])
                    ->post('/login', [
                        'email' => $user->email,
                        'password' => 'WrongPassword@123',
                    ]);
            }
        };

        $attemptBatch();
        $fresh = $user->fresh();
        $this->assertSame(1, (int) $fresh->lockout_level);
        $this->assertTrue($fresh->locked_until->between(now()->addMinutes(14), now()->addMinutes(16)));

        // Simulate expiry of stage 1 lockout.
        $fresh->locked_until = now()->subMinute();
        $fresh->save();

        $attemptBatch();
        $fresh = $user->fresh();
        $this->assertSame(2, (int) $fresh->lockout_level);
        $this->assertTrue($fresh->locked_until->between(now()->addMinutes(59), now()->addMinutes(61)));
        $this->assertSame(1, (int) $fresh->active);

        // Simulate expiry of stage 2 lockout.
        $fresh->locked_until = now()->subMinute();
        $fresh->save();

        $attemptBatch();
        $fresh = $user->fresh();
        $this->assertSame(3, (int) $fresh->lockout_level);
        $this->assertSame(0, (int) $fresh->active);
        $this->assertTrue((bool) $fresh->security_disabled);
        $this->assertNotNull($fresh->security_disabled_at);
        $this->assertStringContainsString('progressive lockout stage 3', (string) $fresh->security_disabled_reason);

        $this->assertDatabaseHas('failed_login_attempts', [
            'user_id' => $user->id,
            'user_type' => 'system',
            'lockout_level' => 3,
            'failure_reason' => 'account_disabled_lockout',
        ]);

        // Disabled account login attempts are blocked and recorded in failed_login_accesses.
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.70'])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'Password@123',
            ])
            ->assertRedirect();

        $this->assertGuest('user');
        $this->assertDatabaseHas('failed_login_accesses', [
            'user_id' => $user->id,
            'user_type' => 'system',
            'access_type' => 'security_disabled_account',
        ]);
    }

    public function test_inactive_account_login_attempt_is_logged_as_blocked_access(): void
    {
        $user = $this->makeUser(2, ['active' => 0]);
        $this->fakeGeo('AF');

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.80'])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'Password@123',
            ])
            ->assertRedirect();

        $this->assertGuest('user');
        $this->assertDatabaseHas('failed_login_accesses', [
            'user_id' => $user->id,
            'user_type' => 'archive',
            'access_type' => 'inactive_account',
        ]);
        $this->assertDatabaseCount('failed_login_attempts', 0);
        $this->assertDatabaseCount('successful_login_accesses', 0);
    }

    public function test_security_login_rate_limit_returns_429_with_headers(): void
    {
        config([
            'security.rate_limits.login_ip' => 2,
            'security.rate_limits.login_account' => 100,
        ]);
        $this->fakeGeo('AF');

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.90'])
            ->post('/login', ['email' => 'a1@example.test', 'password' => 'Wrong@123']);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.90'])
            ->post('/login', ['email' => 'a2@example.test', 'password' => 'Wrong@123']);

        $response = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.90'])
            ->post('/login', ['email' => 'a3@example.test', 'password' => 'Wrong@123']);

        $response->assertStatus(429);
        $response->assertHeader('Retry-After');
        $response->assertHeader('X-RateLimit-Limit', '2');
        $response->assertHeader('X-RateLimit-Remaining', '0');
        $response->assertHeader('X-RateLimit-Reset');
    }

    public function test_security_page_renders_translated_labels_for_authenticated_admin(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin, 'user')->get('/security');

        $response->assertOk();
        $response->assertSee(trans('general.security_management'), false);
        $response->assertSee(trans('general.security_tab_failed'), false);
        $response->assertSee(trans('general.security_tab_blocked'), false);
        $response->assertSee(trans('general.security_tab_successful'), false);
        $response->assertSee(trans('general.security_filter_user_name'), false);
        $response->assertDontSee('Failed Password Attempts');
    }

    public function test_security_management_apis_require_admin_role(): void
    {
        $archiveUser = $this->makeUser(2);

        $this->getJson('/api/private/security/failed-login-attempts')->assertStatus(401);

        $this->actingAs($archiveUser, 'user')
            ->getJson('/api/private/security/failed-login-attempts')
            ->assertStatus(403);

        $this->actingAs($archiveUser, 'user')
            ->get('/security')
            ->assertStatus(403);
    }

    public function test_security_management_apis_return_filtered_paginated_data_for_each_table(): void
    {
        $admin = $this->makeAdmin();

        $attempt = FailedLoginAttempt::create([
            'user_type' => 'archive',
            'username' => 'Unique Attempt User',
            'email' => 'attempt_unique@example.test',
            'ip_address' => '198.51.100.101',
            'country' => 'Afghanistan',
            'city' => 'Kabul',
            'browser' => 'Chrome',
            'operating_system' => 'Windows 10/11',
            'attempt_count' => 2,
            'lockout_level' => 0,
            'failure_reason' => 'invalid_password',
        ]);
        FailedLoginAttempt::create([
            'user_type' => 'system',
            'username' => 'Another Attempt User',
            'email' => 'another_attempt@example.test',
            'ip_address' => '198.51.100.102',
            'country' => 'Afghanistan',
            'city' => 'Herat',
            'browser' => 'Firefox',
            'attempt_count' => 1,
            'lockout_level' => 0,
            'failure_reason' => 'invalid_password',
        ]);
        $blocked = FailedLoginAccess::create([
            'user_type' => 'system',
            'username' => 'Blocked User',
            'email' => 'blocked_unique@example.test',
            'ip_address' => '198.51.100.103',
            'country' => 'United States',
            'city' => 'New York',
            'browser' => 'Chrome',
            'access_type' => 'country_blocked',
            'block_reason' => 'Blocked: access from country US is not allowed',
        ]);
        $success = SuccessfulLoginAccess::create([
            'user_id' => $admin->id,
            'user_type' => 'system',
            'username' => 'Successful Admin',
            'email' => $admin->email,
            'ip_address' => '198.51.100.104',
            'country' => 'Afghanistan',
            'city' => 'Kabul',
            'browser' => 'Chrome',
            'operating_system' => 'Windows 10/11',
            'device' => 'Desktop',
            'login_at' => now(),
        ]);

        $response = $this->actingAs($admin, 'user')
            ->getJson('/api/private/security/failed-login-attempts?per_page=1&sort_by=id&sort_dir=asc&user_type=archive&country=Afghanistan&browser=Chrome&name=Unique&email=attempt_unique&ip=198.51.100.101');

        $response->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('data.0.id', $attempt->id)
            ->assertJsonPath('data.0.username', 'Unique Attempt User');

        $this->actingAs($admin, 'user')
            ->getJson('/api/private/security/failed-login-attempts?per_page=500')
            ->assertStatus(422);

        $this->actingAs($admin, 'user')
            ->getJson('/api/private/security/blocked-accesses?ip=198.51.100.103&user_type=system&country=United%20States&browser=Chrome&sort_by=id&sort_dir=desc')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $blocked->id)
            ->assertJsonPath('data.0.access_type', 'country_blocked');

        $this->actingAs($admin, 'user')
            ->getJson('/api/private/security/successful-logins?name=Successful&email='.urlencode($admin->email).'&ip=198.51.100.104&user_type=system&date_from='.now()->toDateString().'&date_to='.now()->toDateString())
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $success->id)
            ->assertJsonPath('data.0.device', 'Desktop');

        // Ensure each table only contains its own event type.
        $this->assertDatabaseCount('failed_login_attempts', 2);
        $this->assertDatabaseCount('failed_login_accesses', 1);
        $this->assertDatabaseCount('successful_login_accesses', 1);
    }

    public function test_statistics_api_returns_totals_and_breakdown_for_both_user_types(): void
    {
        $admin = $this->makeAdmin();

        $before = $this->actingAs($admin, 'user')->getJson('/api/private/security/statistics')->assertOk()->json();

        FailedLoginAttempt::create(['user_type' => 'archive', 'username' => 'A', 'ip_address' => '198.51.100.120']);
        FailedLoginAttempt::create(['user_type' => 'archive', 'username' => 'A2', 'ip_address' => '198.51.100.121']);
        FailedLoginAttempt::create(['user_type' => 'system', 'username' => 'S', 'ip_address' => '198.51.100.122']);
        FailedLoginAccess::create(['user_type' => 'system', 'username' => 'S', 'ip_address' => '198.51.100.123', 'access_type' => 'country_blocked']);
        SuccessfulLoginAccess::create(['user_id' => $admin->id, 'user_type' => 'archive', 'username' => 'A', 'ip_address' => '198.51.100.124', 'login_at' => now()]);
        $this->makeUser(2, ['active' => 0, 'security_disabled' => 1, 'security_disabled_reason' => 'test', 'security_disabled_at' => now()]);
        $this->makeUser(1, ['active' => 0, 'security_disabled' => 1, 'security_disabled_reason' => 'test', 'security_disabled_at' => now()]);

        $response = $this->actingAs($admin, 'user')->getJson('/api/private/security/statistics');

        $response->assertOk();
        $data = $response->json();

        $this->assertSame($before['totals']['failed_login_attempts'] + 3, $data['totals']['failed_login_attempts']);
        $this->assertSame($before['totals']['blocked_accesses'] + 1, $data['totals']['blocked_accesses']);
        $this->assertSame($before['totals']['successful_logins'] + 1, $data['totals']['successful_logins']);
        $this->assertSame($before['totals']['security_disabled_accounts'] + 2, $data['totals']['security_disabled_accounts']);
        $this->assertSame($before['by_type']['archive']['failed_login_attempts'] + 2, $data['by_type']['archive']['failed_login_attempts']);
        $this->assertSame($before['by_type']['system']['failed_login_attempts'] + 1, $data['by_type']['system']['failed_login_attempts']);
        $this->assertSame($before['by_type']['archive']['successful_logins'] + 1, $data['by_type']['archive']['successful_logins']);
        $this->assertSame($before['by_type']['archive']['security_disabled_accounts'] + 1, $data['by_type']['archive']['security_disabled_accounts']);
        $this->assertSame($before['by_type']['system']['security_disabled_accounts'] + 1, $data['by_type']['system']['security_disabled_accounts']);
    }

    public function test_admin_can_enable_single_and_bulk_security_disabled_accounts_for_both_groups_with_audit_log(): void
    {
        $admin = $this->makeAdmin();
        $archiveUser = $this->makeUser(2, [
            'active' => 0,
            'security_disabled' => 1,
            'security_disabled_reason' => 'Lockout stage 3',
            'security_disabled_at' => now(),
            'lockout_level' => 3,
            'security_attempt_count' => 5,
            'locked_until' => now(),
        ]);
        $systemUser = $this->makeUser(1, [
            'active' => 0,
            'security_disabled' => 1,
            'security_disabled_reason' => 'Lockout stage 3',
            'security_disabled_at' => now(),
            'lockout_level' => 3,
        ]);
        $archiveUser2 = $this->makeUser(2, [
            'active' => 0,
            'security_disabled' => 1,
            'security_disabled_reason' => 'Lockout stage 3',
            'security_disabled_at' => now(),
        ]);

        $this->actingAs($admin, 'user')
            ->post('/security/accounts/'.$archiveUser->id.'/enable')
            ->assertRedirect();

        $fresh = $archiveUser->fresh();
        $this->assertSame(1, (int) $fresh->active);
        $this->assertFalse((bool) $fresh->security_disabled);
        $this->assertNull($fresh->security_disabled_reason);
        $this->assertNull($fresh->security_disabled_at);
        $this->assertNull($fresh->locked_until);
        $this->assertSame(0, (int) $fresh->lockout_level);
        $this->assertSame(0, (int) $fresh->security_attempt_count);

        $this->assertDatabaseHas('activity_log', [
            'subject_id' => $archiveUser->id,
            'subject_type' => \App\User::class,
            'event' => 'security_account_enabled',
        ]);

        // Bulk enable only archive group when user_type=archive.
        $this->actingAs($admin, 'user')
            ->post('/security/accounts/enable-bulk', [
                'ids' => [$archiveUser2->id, $systemUser->id],
                'user_type' => 'archive',
            ])
            ->assertRedirect();

        $this->assertSame(1, (int) $archiveUser2->fresh()->active);
        $this->assertFalse((bool) $archiveUser2->fresh()->security_disabled);
        $this->assertSame(0, (int) $systemUser->fresh()->active);
        $this->assertTrue((bool) $systemUser->fresh()->security_disabled);

        // Bulk enable system group.
        $this->actingAs($admin, 'user')
            ->post('/security/accounts/enable-bulk', [
                'ids' => [$systemUser->id],
                'user_type' => 'system',
            ])
            ->assertRedirect();

        $this->assertSame(1, (int) $systemUser->fresh()->active);
        $this->assertFalse((bool) $systemUser->fresh()->security_disabled);

        // Non-admin cannot enable accounts.
        $regularUser = $this->makeUser(2);
        $this->actingAs($regularUser, 'user')
            ->post('/security/accounts/'.$archiveUser->id.'/enable')
            ->assertStatus(403);
    }

    public function test_archive_and_system_user_search_apis_are_separate_and_rate_limited(): void
    {
        config([
            'security.rate_limits.archive_user_search' => 2,
            'security.rate_limits.system_user_search' => 2,
        ]);

        $admin = $this->makeAdmin();
        $unique = 'SearchTag'.uniqid();
        $archive = $this->makeUser(2, ['name' => 'Archive '.$unique]);
        $system = $this->makeUser(1, ['name' => 'System '.$unique]);

        $this->actingAs($admin, 'user')
            ->getJson('/api/private/users/archive?q='.$unique)
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $archive->id);

        $this->actingAs($admin, 'user')
            ->getJson('/api/private/users/system?q='.$unique)
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $system->id);

        $this->actingAs($admin, 'user')
            ->getJson('/api/private/users/archive?q='.$unique)
            ->assertOk();

        $limited = $this->actingAs($admin, 'user')
            ->getJson('/api/private/users/archive?q='.$unique);

        $limited->assertStatus(429);
        $limited->assertHeader('Retry-After');
        $limited->assertHeader('X-RateLimit-Limit', '2');
    }

    public function test_admin_security_api_rate_limit_returns_429_with_headers(): void
    {
        config(['security.rate_limits.admin' => 2]);

        $admin = $this->makeAdmin();

        $this->actingAs($admin, 'user')->getJson('/api/private/security/statistics')->assertOk();
        $this->actingAs($admin, 'user')->getJson('/api/private/security/statistics')->assertOk();

        $response = $this->actingAs($admin, 'user')->getJson('/api/private/security/statistics');

        $response->assertStatus(429);
        $response->assertHeader('Retry-After');
        $response->assertHeader('X-RateLimit-Limit', '2');
        $response->assertHeader('X-RateLimit-Remaining', '0');
    }

    public function test_security_page_labels_are_translated_in_dari_and_pashto(): void
    {
        $admin = $this->makeAdmin();

        foreach (['da' => 'مدیریت امنیت', 'pa' => 'امنیت مدیریت'] as $locale => $label) {
            app()->setLocale($locale);
            $response = $this->actingAs($admin, 'user')->get('/security');

            $response->assertOk();
            $response->assertSee($label, false);
            $response->assertDontSee('general.security_management', false);
        }
    }
}

