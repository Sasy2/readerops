<?php

namespace Tests\Feature;

use App\Enums\SmsTemplateKey;
use App\Models\Customer;
use App\Models\Profile;
use App\Models\SmsMessage;
use App\Models\SmsTemplate;
use App\Sms\LogSmsSender;
use App\Sms\SmsSender;
use App\Sms\SmsService;
use App\Sms\TemplateText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

/**
 * A-57, A-58, C-03, C-04, S-91, D-44: one service sends every SMS, records its delivery
 * status, and with the log driver logs ids only, never the phone number (X-07, X-14).
 */
class SmsServiceTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE = '0244123456';

    /**
     * A customer whose own number is PHONE: SmsService only texts a customer at their stored number.
     */
    private string $customerId;

    /**
     * Every log call, exactly as the code passed it: before the Redactor runs, so the tests
     * prove the driver never logs the phone, not only that redaction would hide it.
     *
     * @var list<MessageLogged>
     */
    private array $logged = [];

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-04 10:00:00');
        $this->customerId = (string) Customer::factory()->create(['phone' => self::PHONE])->id;
        Event::listen(MessageLogged::class, function (MessageLogged $entry): void {
            $this->logged[] = $entry;
        });
    }

    public function test_the_log_driver_is_the_default_sender(): void
    {
        $this->assertInstanceOf(LogSmsSender::class, app(SmsSender::class));
    }

    public function test_an_unknown_driver_is_refused(): void
    {
        config(['services.sms.driver' => 'carrier-pigeon']);

        $this->expectException(InvalidArgumentException::class);

        app(SmsSender::class);
    }

    public function test_the_log_driver_logs_the_message_id_and_template(): void
    {
        $message = $this->sms()->sendReferral($this->customerId, self::PHONE, 'Kofi Asante');

        $entry = $this->onlyLogEntry();
        $this->assertSame('info', $entry->level);
        $this->assertSame('SMS sent (log driver)', $entry->message);
        $this->assertSame([
            'sms_message_id' => $message->id,
            'template' => 'referral',
            'recipient_type' => 'customer',
            'recipient_id' => $this->customerId,
            'characters' => mb_strlen(TemplateText::render(SmsTemplateKey::Referral->defaultBody(), ['distributor_name' => 'Kofi Asante'])),
        ], $entry->context);
    }

    public function test_the_log_never_holds_the_phone_number_or_the_text(): void
    {
        $this->sms()->sendSaleMessages($this->customerId, self::PHONE, 'Kofi Asante', '25.00', now());
        $this->sms()->sendRepaymentReceipt(Profile::factory()->distributor()->create(['phone' => '0209876543']), '50.00', '150.00', now());

        $this->assertCount(3, $this->logged);
        foreach ($this->logged as $entry) {
            $raw = $entry->message.json_encode($entry->context);
            // Without the leading 0 too, in case a driver reformats it as +233.
            foreach (['0244123456', '244123456', '0209876543', '209876543', 'Kofi Asante', '25.00', '150.00'] as $personal) {
                $this->assertStringNotContainsString($personal, $raw);
            }
        }
    }

    public function test_a_sale_sends_a_receipt_then_the_aftercare_message(): void
    {
        [$receipt, $aftercare] = $this->sms()->sendSaleMessages($this->customerId, self::PHONE, 'Kofi Asante', '25.00', now());

        $this->assertSame(SmsTemplateKey::Receipt, $receipt->template);
        $this->assertSame(SmsTemplateKey::Aftercare, $aftercare->template);
        $this->assertDatabaseCount('sms_messages', 2);
        $this->assertDatabaseHas('sms_messages', [
            'id' => $receipt->id,
            'recipient_type' => 'customer',
            'recipient_id' => $this->customerId,
            'status' => 'sent',
            'driver' => 'log',
            'sent_at' => '2026-12-04 10:00:00',
        ]);
    }

    public function test_a_repayment_receipt_goes_to_the_distributor(): void
    {
        $distributor = Profile::factory()->distributor()->create();

        $message = $this->sms()->sendRepaymentReceipt($distributor, '50.00', '150.00', now());

        $this->assertDatabaseHas('sms_messages', [
            'id' => $message?->id,
            'template' => 'repayment_receipt',
            'recipient_type' => 'distributor',
            'recipient_id' => $distributor->id,
            'status' => 'sent',
        ]);
    }

    public function test_no_repayment_receipt_is_sent_to_a_distributor_without_a_phone(): void
    {
        $distributor = Profile::factory()->distributor()->create(['phone' => null]);

        $this->assertNull($this->sms()->sendRepaymentReceipt($distributor, '50.00', '150.00', now()));
        $this->assertDatabaseCount('sms_messages', 0);
    }

    public function test_an_admins_edited_text_is_the_one_sent(): void
    {
        SmsTemplate::create(['key' => SmsTemplateKey::Referral, 'body' => 'Please see the eye nurse. {distributor_name}']);
        $sender = $this->recordingSender();

        $this->sms()->sendReferral($this->customerId, self::PHONE, 'Kofi Asante');

        $this->assertSame([[self::PHONE, 'Please see the eye nurse. Kofi Asante']], $sender->sent);
    }

    public function test_the_default_text_is_filled_in(): void
    {
        $sender = $this->recordingSender();

        $this->sms()->sendSaleMessages($this->customerId, self::PHONE, 'Kofi Asante', '25.00', now());

        $this->assertSame(
            'Thank you for buying reading glasses from Kofi Asante. You paid GHS 25.00 on 4 Dec 2026. Keep this SMS as your receipt.',
            $sender->sent[0][1],
        );
    }

    public function test_a_failed_send_is_recorded_without_throwing_or_logging_the_phone(): void
    {
        $this->app->instance(SmsSender::class, new class implements SmsSender
        {
            public function send(SmsMessage $message, string $phone, string $text): ?string
            {
                throw new RuntimeException("Provider rejected $phone");
            }
        });

        $message = $this->sms()->sendReferral($this->customerId, self::PHONE, 'Kofi Asante');

        $this->assertDatabaseHas('sms_messages', ['id' => $message->id, 'status' => 'failed', 'sent_at' => null]);
        $entry = $this->onlyLogEntry();
        $this->assertSame('warning', $entry->level);
        $this->assertSame(['sms_message_id' => $message->id, 'exception' => RuntimeException::class], $entry->context);
    }

    private function sms(): SmsService
    {
        return app(SmsService::class);
    }

    /**
     * Swap in a sender that remembers what it was asked to send.
     */
    private function recordingSender(): object
    {
        $sender = new class implements SmsSender
        {
            /** @var list<array{string, string}> */
            public array $sent = [];

            public function send(SmsMessage $message, string $phone, string $text): ?string
            {
                $this->sent[] = [$phone, $text];

                return 'provider-1';
            }
        };
        $this->app->instance(SmsSender::class, $sender);

        return $sender;
    }

    private function onlyLogEntry(): MessageLogged
    {
        $this->assertCount(1, $this->logged);

        return $this->logged[0];
    }
}
