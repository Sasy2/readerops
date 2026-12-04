<?php

namespace Tests\Feature;

use App\Enums\SmsRecipientType;
use App\Enums\SmsStatus;
use App\Enums\SmsTemplateKey;
use App\Models\SmsMessage;
use App\Models\SmsTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A-57, A-58: admins edit the SMS texts and see the delivery status of every SMS.
 */
class SmsAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_lists_every_template_with_its_default_text(): void
    {
        $this->actingAsAdmin();

        $response = $this->getJson('/api/admin/sms-templates')->assertOk();

        $this->assertSame(array_column(SmsTemplateKey::cases(), 'value'), $response->json('data.*.key'));
        $response->assertJsonPath('data.0', [
            'key' => 'receipt',
            'recipient' => 'customer',
            'body' => SmsTemplateKey::Receipt->defaultBody(),
            'placeholders' => ['distributor_name', 'amount', 'date'],
            'edited' => false,
            'updated_at' => null,
        ]);
        $response->assertJsonPath('data.5.recipient', 'distributor');
    }

    public function test_an_admin_edits_a_template(): void
    {
        $this->actingAsAdmin();
        $body = 'Thanks! {distributor_name} got GHS {amount} from you on {date}.';

        $this->putJson('/api/admin/sms-templates/receipt', ['body' => $body])
            ->assertOk()
            ->assertJsonPath('data.key', 'receipt')
            ->assertJsonPath('data.body', $body)
            ->assertJsonPath('data.edited', true);

        $this->assertDatabaseHas('sms_templates', ['key' => 'receipt', 'body' => $body]);
        $this->getJson('/api/admin/sms-templates')->assertJsonPath('data.0.body', $body);
    }

    public function test_editing_again_replaces_the_text(): void
    {
        $this->actingAsAdmin();
        SmsTemplate::create(['key' => SmsTemplateKey::Aftercare, 'body' => 'Old text']);

        $this->putJson('/api/admin/sms-templates/aftercare', ['body' => 'New text'])->assertOk();

        $this->assertDatabaseCount('sms_templates', 1);
        $this->assertDatabaseHas('sms_templates', ['key' => 'aftercare', 'body' => 'New text']);
    }

    public function test_a_placeholder_the_template_does_not_have_is_refused(): void
    {
        $this->actingAsAdmin();

        $this->putJson('/api/admin/sms-templates/referral', ['body' => 'See {distributor_name} about {amount}.'])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonPath('error.details.body.0', 'Unknown placeholder {amount}. Use only: {distributor_name}.');

        $this->assertDatabaseCount('sms_templates', 0);
    }

    public function test_the_text_is_required_and_kept_to_two_sms_parts(): void
    {
        $this->actingAsAdmin();

        $this->putJson('/api/admin/sms-templates/aftercare', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('body', 'error.details');
        $this->putJson('/api/admin/sms-templates/aftercare', ['body' => str_repeat('a', SmsTemplate::MAX_LENGTH + 1)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('body', 'error.details');
    }

    public function test_an_unknown_template_is_not_found(): void
    {
        $this->actingAsAdmin();

        $this->putJson('/api/admin/sms-templates/birthday', ['body' => 'Happy birthday'])
            ->assertNotFound()
            ->assertJsonPath('error.code', 'not_found');
    }

    public function test_an_admin_lists_sent_sms_newest_first_without_phone_or_text(): void
    {
        $this->actingAsAdmin();
        $older = $this->message(['created_at' => now()->subHour()]);
        $newer = $this->message(['status' => SmsStatus::Failed, 'sent_at' => null]);

        $response = $this->getJson('/api/admin/sms-messages')->assertOk();

        $this->assertSame([$newer->id, $older->id], $response->json('data.*.id'));
        $this->assertSame(
            ['id', 'template', 'recipient_type', 'recipient_id', 'status', 'driver', 'sent_at', 'created_at'],
            array_keys($response->json('data.0')),
        );
        $response->assertJsonPath('data.0.status', 'failed')->assertJsonPath('meta.per_page', 50);
    }

    public function test_sent_sms_are_filtered_by_status_and_template(): void
    {
        $this->actingAsAdmin();
        $wanted = $this->message(['status' => SmsStatus::Failed]);
        $this->message(['status' => SmsStatus::Sent]);
        $this->message(['status' => SmsStatus::Failed, 'template' => SmsTemplateKey::Aftercare]);

        $this->getJson('/api/admin/sms-messages?status=failed&template=referral')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $wanted->id);

        $this->getJson('/api/admin/sms-messages?status=lost')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status', 'error.details');
    }

    public function test_distributors_cannot_reach_the_sms_admin_endpoints(): void
    {
        $this->actingAsDistributor();

        $this->getJson('/api/admin/sms-templates')->assertForbidden();
        $this->putJson('/api/admin/sms-templates/receipt', ['body' => 'Hi'])->assertForbidden();
        $this->getJson('/api/admin/sms-messages')->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function message(array $overrides = []): SmsMessage
    {
        $message = new SmsMessage(array_merge([
            'template' => SmsTemplateKey::Referral,
            'recipient_type' => SmsRecipientType::Customer,
            'recipient_id' => '42',
            'status' => SmsStatus::Sent,
            'driver' => 'log',
            'sent_at' => now(),
        ], $overrides));
        // created_at is not fillable; set it directly to control the order.
        $message->created_at = $overrides['created_at'] ?? now();
        $message->save();

        return $message;
    }
}
