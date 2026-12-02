<?php

namespace Tests\Feature;

use App\Auth\SupabaseAdminException;
use App\Auth\SupabaseAuthService;
use App\Enums\ProfileRole;
use App\Enums\ProfileStatus;
use App\Models\Profile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Tests\TestCase;

/**
 * A-02, A-05, A-06: creating, resetting and disabling logins through the Supabase Admin API.
 * Supabase is faked with the response shapes the real Admin API returns.
 */
class SupabaseAuthServiceTest extends TestCase
{
    use RefreshDatabase;

    private const SERVICE_KEY = 'sb_secret_test_service_role_key';

    private const ADMIN_USERS = 'http://supabase.test/auth/v1/admin/users';

    private const USER_ID = 'd33904f6-1111-4222-8333-444455556666';

    private SupabaseAuthService $service;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.supabase.service_role_key' => self::SERVICE_KEY]);
        $this->service = app(SupabaseAuthService::class);
    }

    public function test_creating_a_distributor_login_creates_the_supabase_user_and_an_active_profile(): void
    {
        Http::fake([self::ADMIN_USERS => Http::response(['id' => self::USER_ID, 'email' => 'kofi@example.test'])]);

        $profile = $this->service->createDistributorLogin('kofi@example.test', 'secret123', 'Kofi Asante', '0244123456');

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === self::ADMIN_USERS
            && $request['email'] === 'kofi@example.test'
            && $request['password'] === 'secret123'
            && $request['email_confirm'] === true);
        $this->assertSame(self::USER_ID, $profile->id);
        $this->assertSame(ProfileRole::Distributor, $profile->role);
        $this->assertSame(ProfileStatus::Active, $profile->status);
        $this->assertDatabaseHas('profiles', ['id' => self::USER_ID, 'full_name' => 'Kofi Asante', 'phone' => '0244123456']);
    }

    public function test_a_taken_email_is_reported_and_no_profile_is_created(): void
    {
        Http::fake([self::ADMIN_USERS => Http::response(
            ['code' => 422, 'error_code' => 'email_exists', 'msg' => 'A user with this email address has already been registered'], 422,
        )]);

        $exception = $this->catchAdminException(fn () => $this->service->createDistributorLogin('kofi@example.test', 'secret123', 'Kofi Asante'));

        $this->assertTrue($exception->isEmailTaken());
        $this->assertSame(422, $exception->status);
        $this->assertDatabaseCount('profiles', 0);
        // The exception reaches the logs: it must not carry Supabase's message or the email.
        $this->assertStringNotContainsString('kofi@example.test', $exception->getMessage());
        $this->assertStringNotContainsString('already been registered', $exception->getMessage());
    }

    public function test_a_weak_password_is_reported(): void
    {
        Http::fake([self::ADMIN_USERS => Http::response(['code' => 422, 'error_code' => 'weak_password'], 422)]);

        $exception = $this->catchAdminException(fn () => $this->service->createDistributorLogin('kofi@example.test', '12345', 'Kofi Asante'));

        $this->assertTrue($exception->isWeakPassword());
    }

    public function test_the_supabase_user_is_deleted_again_if_the_profile_cannot_be_saved(): void
    {
        // A profile with that id already exists, so saving the new one fails.
        Profile::factory()->create(['id' => self::USER_ID]);
        Http::fake([
            self::ADMIN_USERS => Http::response(['id' => self::USER_ID]),
            self::ADMIN_USERS.'/'.self::USER_ID => Http::response([]),
        ]);

        try {
            $this->service->createDistributorLogin('kofi@example.test', 'secret123', 'Kofi Asante');
            $this->fail('Saving the duplicate profile should have failed.');
        } catch (SupabaseAdminException) {
            $this->fail('The profile error, not a Supabase error, should be reported.');
        } catch (\Throwable) {
            Http::assertSent(fn (Request $request): bool => $request->method() === 'DELETE'
                && $request->url() === self::ADMIN_USERS.'/'.self::USER_ID);
        }
    }

    public function test_a_phone_login_uses_the_email_built_from_the_phone_and_the_pin(): void
    {
        Http::fake([self::ADMIN_USERS => Http::response(['id' => self::USER_ID])]);

        $profile = $this->service->createDistributorPhoneLogin('024 123 4567', '482913', 'Kofi Asante');

        // Exactly what the client signs in with (client/src/lib/phone.ts).
        Http::assertSent(fn (Request $request): bool => $request->url() === self::ADMIN_USERS
            && $request['email'] === '233241234567@phone.readerops.invalid'
            && $request['password'] === '482913'
            && $request['email_confirm'] === true);
        $this->assertSame('+233241234567', $profile->phone);
        $this->assertSame(ProfileRole::Distributor, $profile->role);
    }

    public function test_a_phone_login_needs_a_ghana_number(): void
    {
        Http::fake();

        try {
            $this->service->createDistributorPhoneLogin('+44 7700 900123', '482913', 'Kofi Asante');
            $this->fail('A non-Ghana number should be refused.');
        } catch (InvalidArgumentException) {
            Http::assertNothingSent();
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function badPins(): array
    {
        return ['too short' => ['12345'], 'too long' => ['1234567'], 'letters' => ['12a456'], 'spaces' => ['123 456']];
    }

    #[DataProvider('badPins')]
    public function test_a_phone_login_needs_a_six_digit_pin(string $pin): void
    {
        Http::fake();

        try {
            $this->service->createDistributorPhoneLogin('0241234567', $pin, 'Kofi Asante');
            $this->fail("PIN [$pin] should be refused.");
        } catch (InvalidArgumentException) {
            Http::assertNothingSent();
        }
    }

    public function test_a_phone_that_already_has_a_login_is_reported_as_taken(): void
    {
        Http::fake([self::ADMIN_USERS => Http::response(['code' => 422, 'error_code' => 'email_exists'], 422)]);

        $exception = $this->catchAdminException(fn () => $this->service->createDistributorPhoneLogin('0241234567', '482913', 'Kofi Asante'));

        $this->assertTrue($exception->isEmailTaken());
        $this->assertDatabaseCount('profiles', 0);
    }

    public function test_resetting_a_password(): void
    {
        Http::fake([self::ADMIN_USERS.'/'.self::USER_ID => Http::response(['id' => self::USER_ID])]);

        $this->service->resetPassword(self::USER_ID, 'newsecret1');

        Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
            && $request->url() === self::ADMIN_USERS.'/'.self::USER_ID
            && $request->data() === ['password' => 'newsecret1']);
    }

    public function test_resetting_the_password_of_an_unknown_user_is_reported(): void
    {
        Http::fake([self::ADMIN_USERS.'/*' => Http::response(['code' => 404, 'error_code' => 'user_not_found'], 404)]);

        $exception = $this->catchAdminException(fn () => $this->service->resetPassword(self::USER_ID, 'newsecret1'));

        $this->assertTrue($exception->isUserNotFound());
    }

    public function test_disabling_deactivates_the_profile_and_bans_the_supabase_user(): void
    {
        Profile::factory()->create(['id' => self::USER_ID]);
        Http::fake([self::ADMIN_USERS.'/'.self::USER_ID => Http::response(['id' => self::USER_ID])]);

        $this->service->disable(self::USER_ID);

        $this->assertSame(ProfileStatus::Deactivated, Profile::findOrFail(self::USER_ID)->status);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
            && $request->data() === ['ban_duration' => '876000h']);
    }

    public function test_disabling_still_blocks_api_access_if_the_ban_fails(): void
    {
        Profile::factory()->create(['id' => self::USER_ID]);
        Http::fake([self::ADMIN_USERS.'/*' => Http::response(['code' => 500, 'error_code' => 'unexpected_failure'], 500)]);

        $this->catchAdminException(fn () => $this->service->disable(self::USER_ID));

        // auth.supabase refuses a deactivated profile on every request, ban or not.
        $this->assertSame(ProfileStatus::Deactivated, Profile::findOrFail(self::USER_ID)->status);
    }

    public function test_supabase_being_unreachable_is_a_503(): void
    {
        Http::fake([self::ADMIN_USERS => fn () => throw new ConnectionException('timed out')]);

        $this->expectException(ServiceUnavailableHttpException::class);

        $this->service->createDistributorLogin('kofi@example.test', 'secret123', 'Kofi Asante');
    }

    public function test_the_service_role_key_is_only_ever_sent_to_supabase(): void
    {
        Http::fake([self::ADMIN_USERS.'*' => Http::response(['id' => self::USER_ID])]);
        Profile::factory()->create(['id' => self::USER_ID]);

        $this->service->resetPassword(self::USER_ID, 'newsecret1');
        $this->service->disable(self::USER_ID);

        Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'http://supabase.test/auth/v1/')
            && $request->header('apikey') === [self::SERVICE_KEY]
            && $request->header('Authorization') === ['Bearer '.self::SERVICE_KEY]);
        Http::assertSentCount(2);
    }

    public function test_a_missing_service_role_key_fails_loudly(): void
    {
        config(['services.supabase.service_role_key' => null]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('SUPABASE_SERVICE_ROLE_KEY is not set');

        $this->service->resetPassword(self::USER_ID, 'newsecret1');
    }

    /**
     * @param  callable(): mixed  $call
     */
    private function catchAdminException(callable $call): SupabaseAdminException
    {
        try {
            $call();
        } catch (SupabaseAdminException $exception) {
            return $exception;
        }

        $this->fail('Expected a SupabaseAdminException.');
    }
}
