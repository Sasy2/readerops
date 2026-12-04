<?php

namespace App\Models;

use App\Enums\SmsTemplateKey;
use Illuminate\Database\Eloquent\Model;

/**
 * An SMS text an admin has edited (A-57). Templates nobody edited have no row and use
 * their default text: always read one with forKey().
 *
 * @property int $id
 * @property SmsTemplateKey $key
 * @property string $body
 */
class SmsTemplate extends Model
{
    /**
     * Longest text an admin may save: two parts of a multi-part SMS (2 × 153 GSM-7 characters).
     */
    public const MAX_LENGTH = 306;

    /**
     * @var list<string>
     */
    protected $fillable = ['key', 'body'];

    /**
     * The saved template, or an unsaved one holding the default text.
     */
    public static function forKey(SmsTemplateKey $key): self
    {
        return self::firstOrNew(['key' => $key], ['body' => $key->defaultBody()]);
    }

    /**
     * @return array<string, class-string>
     */
    protected function casts(): array
    {
        return [
            'key' => SmsTemplateKey::class,
        ];
    }
}
