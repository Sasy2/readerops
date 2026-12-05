<?php

namespace Tests\Feature;

use App\Enums\SmsTemplateKey;
use App\Models\Customer;
use App\Models\Profile;
use App\Sms\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * C-07, C-08: a customer who replies STOP is never texted again, nor is one whose personal
 * data was deleted (#29). SmsService enforces it, so every send path is covered. The inbound
 * webhook is unauthenticated, so it needs the shared secret and is rate limited.
 */
class SmsOptOutTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE = '0244123456';

    private const SECRET = 'test-inbound-secret';

    /**
     * @var list<MessageLogged>
     */
    private array $logged = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.sms.inbound_secret' => self::SECRET]);
        Event::listen(MessageLogged::class, function (MessageLogged $entry): void {
            $this->logged[] = $entry;
        });
    }

    /**
     * Every way SmsService can text a customer, each returning what it sent.
     *
     * @return array<string, array{callable(SmsService, string, string): array<int, mixed>}>
     */
    public static function customerSendPaths(): array
    {
        return [
            'sale messages' => [fn (SmsService $sms, string $id, string $phone): array => $sms->sendSaleMessages($id, $phone, 'Kofi Asante', '25.00', now())],
            'referral' => [fn (SmsService $sms, string $id, string $phone): array => [$sms->sendReferral($id, $phone, 'Kofi Asante')]],
            'referral reminder' => [fn (SmsService $sms, string $id, string $phone): array => [$sms->sendReferralReminder($id, $phone, 'Kofi Asante')]],
            'second-pair offer' => [fn (SmsService $sms, string $id, string $phone): array => [$sms->sendSecondPairOffer($id, $phone, 'Kofi Asante')]],
            'send() directly' => [fn (SmsService $sms, string $id, string $phone): array => [$sms->send(SmsTemplateKey::Aftercare, $id, $phone, [])]],
        ];
    }

    #[DataProvider('customerSendPaths')]
    public function test_a_customer_who_can_be_texted_is_texted(callable $send): void
    {
        $customer = Customer::factory()->create(['phone' => self::PHONE]);

        $messages = $send(app(SmsService::class), (string) $customer->id, self::PHONE);

        $this->assertNotContains(null, $messages);
        $this->assertDatabaseCount('sms_messages', count($messages));
    }

    #[DataProvider('customerSendPaths')]
    public function test_an_opted_out_customer_is_never_texted(callable $send): void
    {
        $customer = Customer::factory()->create(['phone' => self::PHONE]);
        $customer->optOutOfSms();

        $messages = $send(app(SmsService::class), (string) $customer->id, self::PHONE);

        $this->assertSame([null], array_unique($messages, SORT_REGULAR));
        $this->assertDatabaseCount('sms_messages', 0);
    }

    #[DataProvider('customerSendPaths')]
    public function test_a_customer_whose_personal_data_was_deleted_is_never_texted(callable $send): void
    {
        $customer = Customer::factory()->create(['phone' => self::PHONE]);
        $customer->deletePersonalData(null);

        $messages = $send(app(SmsService::class), (string) $customer->id, self::PHONE);

        $this->assertSame([null], array_unique($messages, SORT_REGULAR));
        $this->assertDatabaseCount('sms_messages', 0);
    }

    public function test_an_opted_out_number_cant_be_reached_through_another_customers_id(): void
    {
        Customer::factory()->create(['phone' => self::PHONE])->optOutOfSms();
        $other = Customer::factory()->create();

        $this->assertNull(app(SmsService::class)->sendReferral((string) $other->id, self::PHONE, 'Kofi Asante'));
        $this->assertDatabaseCount('sms_messages', 0);
    }

    public function test_an_unknown_customer_is_never_texted(): void
    {
        $this->assertNull(app(SmsService::class)->sendReferral('999', self::PHONE, 'Kofi Asante'));
        $this->assertDatabaseCount('sms_messages', 0);
    }

    public function test_a_skipped_sms_is_logged_with_ids_only(): void
    {
        $customer = Customer::factory()->create(['phone' => self::PHONE]);
        $customer->optOutOfSms();

        app(SmsService::class)->sendReferral((string) $customer->id, self::PHONE, 'Kofi Asante');

        $this->assertCount(1, $this->logged);
        $this->assertSame(['template' => 'referral', 'customer_id' => (string) $customer->id], $this->logged[0]->context);
    }

    public function test_opt_out_does_not_stop_a_distributors_repayment_receipt(): void
    {
        $distributor = Profile::factory()->distributor()->create(['phone' => self::PHONE]);
        Customer::factory()->create(['phone' => self::PHONE])->optOutOfSms();

        $this->assertNotNull(app(SmsService::class)->sendRepaymentReceipt($distributor, '50.00', '150.00', now()));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function stopReplies(): array
    {
        return ['upper case' => ['STOP'], 'lower case' => ['stop'], 'with spaces' => ['  Stop ']];
    }

    #[DataProvider('stopReplies')]
    public function test_replying_stop_opts_the_customer_out(string $reply): void
    {
        $customer = Customer::factory()->create(['phone' => self::PHONE]);

        // Another written form of the same number still finds the customer.
        $this->inbound(['from' => '+233 24 412 3456', 'text' => $reply])->assertNoContent();

        $this->assertNotNull($customer->fresh()->sms_opted_out_at);
        $this->assertNull(app(SmsService::class)->sendReferral((string) $customer->id, self::PHONE, 'Kofi Asante'));
    }

    public function test_replying_stop_again_keeps_the_first_opt_out_time(): void
    {
        $customer = Customer::factory()->create(['phone' => self::PHONE]);
        $this->inbound(['from' => self::PHONE, 'text' => 'STOP']);
        $firstTime = $customer->fresh()->sms_opted_out_at;

        $this->travel(1)->days();
        $this->inbound(['from' => self::PHONE, 'text' => 'STOP'])->assertNoContent();

        $this->assertEquals($firstTime, $customer->fresh()->sms_opted_out_at);
    }

    public function test_any_other_reply_is_ignored(): void
    {
        $customer = Customer::factory()->create(['phone' => self::PHONE]);

        $this->inbound(['from' => self::PHONE, 'text' => 'Please stop by tomorrow'])->assertNoContent();

        $this->assertNull($customer->fresh()->sms_opted_out_at);
    }

    public function test_a_number_that_isnt_a_customer_gets_the_same_answer(): void
    {
        $this->inbound(['from' => self::PHONE, 'text' => 'STOP'])->assertNoContent();
    }

    public function test_the_webhook_never_logs_the_number_or_the_text(): void
    {
        $customer = Customer::factory()->create(['phone' => self::PHONE]);

        $this->inbound(['from' => self::PHONE, 'text' => 'STOP']);

        $this->assertCount(1, $this->logged);
        $this->assertSame(['customer_id' => $customer->id], $this->logged[0]->context);
        $this->assertStringNotContainsString('244123456', json_encode($this->logged[0]->context).$this->logged[0]->message);
    }

    /**
     * @return array<string, array{array<string, string>}>
     */
    public static function badSecrets(): array
    {
        return ['missing' => [[]], 'wrong' => [['X-Sms-Webhook-Secret' => 'guess']]];
    }

    /**
     * @param  array<string, string>  $headers
     */
    #[DataProvider('badSecrets')]
    public function test_without_the_secret_nothing_changes(array $headers): void
    {
        $customer = Customer::factory()->create(['phone' => self::PHONE]);

        $this->postJson('/api/sms/inbound', ['from' => self::PHONE, 'text' => 'STOP'], $headers)
            ->assertForbidden()
            ->assertJsonPath('error.code', 'forbidden');

        $this->assertNull($customer->fresh()->sms_opted_out_at);
    }

    public function test_the_webhook_refuses_everything_while_no_secret_is_set(): void
    {
        config(['services.sms.inbound_secret' => null]);

        $this->postJson('/api/sms/inbound', ['from' => self::PHONE, 'text' => 'STOP'], ['X-Sms-Webhook-Secret' => ''])
            ->assertForbidden();
    }

    public function test_the_body_is_validated_after_the_secret(): void
    {
        $this->inbound(['from' => 'not a phone'])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonStructure(['error' => ['details' => ['from', 'text']]]);
    }

    public function test_the_webhook_is_rate_limited_per_ip(): void
    {
        config(['services.sms.inbound_rate_limit_per_minute' => 2]);

        $this->inbound(['from' => self::PHONE, 'text' => 'hi'])->assertNoContent();
        $this->inbound(['from' => self::PHONE, 'text' => 'hi'])->assertNoContent();

        $this->inbound(['from' => self::PHONE, 'text' => 'hi'])
            ->assertTooManyRequests()
            ->assertJsonPath('error.code', 'too_many_requests');
    }

    public function test_swagger_shows_the_webhook_with_the_secret_header_and_no_bearer_token(): void
    {
        $this->app->detectEnvironment(fn () => 'local');

        $spec = $this->getJson('/docs/api.json')->assertOk();
        $operation = $spec->json('paths./sms/inbound.post');

        $this->assertSame([], $operation['security']);
        $this->assertContains('X-Sms-Webhook-Secret', array_column($operation['parameters'], 'name'));
        $this->assertSame('#/components/schemas/InboundSmsRequest', $operation['requestBody']['content']['application/json']['schema']['$ref']);
        $this->assertSame(['from', 'text'], $spec->json('components.schemas.InboundSmsRequest.required'));
        $this->assertArrayHasKey('204', $operation['responses']);
        $this->assertArrayHasKey('403', $operation['responses']);
    }

    /**
     * @param  array<string, string>  $body
     * @return TestResponse<Response>
     */
    private function inbound(array $body): TestResponse
    {
        return $this->postJson('/api/sms/inbound', $body, ['X-Sms-Webhook-Secret' => self::SECRET]);
    }
}
