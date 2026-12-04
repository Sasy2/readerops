<?php

namespace Tests\Unit;

use App\Enums\SmsTemplateKey;
use App\Sms\TemplateText;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A-57: SMS template placeholders are found and filled exactly.
 */
class TemplateTextTest extends TestCase
{
    public function test_it_lists_each_placeholder_once_in_order(): void
    {
        $this->assertSame(
            ['amount', 'date'],
            TemplateText::placeholders('Paid {amount} on {date}; again {amount}. Not {a b} or {}.'),
        );
    }

    public function test_it_fills_every_placeholder(): void
    {
        $this->assertSame(
            'You paid GHS 25.00 on 4 Dec 2026.',
            TemplateText::render('You paid GHS {amount} on {date}.', ['amount' => '25.00', 'date' => '4 Dec 2026']),
        );
    }

    public function test_a_placeholder_without_a_value_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('{balance}');

        TemplateText::render('You owe {balance}.', ['amount' => '25.00']);
    }

    #[DataProvider('templates')]
    public function test_each_default_text_uses_only_its_own_placeholders(SmsTemplateKey $template): void
    {
        $this->assertSame([], array_diff(TemplateText::placeholders($template->defaultBody()), $template->placeholders()));
    }

    #[DataProvider('templates')]
    public function test_each_default_text_avoids_eye_test_wording(SmsTemplateKey $template): void
    {
        // AGENTS.md > UI rules: always "near vision screening", never "eye test".
        $this->assertStringNotContainsStringIgnoringCase('eye test', $template->defaultBody());
    }

    /**
     * @return array<string, array{SmsTemplateKey}>
     */
    public static function templates(): array
    {
        return array_combine(
            array_column(SmsTemplateKey::cases(), 'value'),
            array_map(fn (SmsTemplateKey $template): array => [$template], SmsTemplateKey::cases()),
        );
    }
}
