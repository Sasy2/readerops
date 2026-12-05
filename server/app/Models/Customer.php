<?php

namespace App\Models;

use App\Auth\GhanaPhone;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * A person screened (C-02). The phone is encrypted at rest (X-14) and found through
 * `phone_hash`; set `phone` and the hash follows. Name and phone are cleared when the customer
 * asks for their personal data to be deleted (#29).
 *
 * @property int $id
 * @property string|null $phone +233XXXXXXXXX, decrypted
 * @property string|null $phone_hash
 * @property string|null $name
 * @property Carbon $date_of_birth
 * @property string $sex `female` or `male`
 * @property string $language
 * @property Carbon $consented_at
 * @property Carbon|null $personal_data_deleted_at
 * @property Carbon|null $sms_opted_out_at when they replied STOP (C-07)
 * @property string $distributor_id
 * @property-read Profile $distributor
 */
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['phone', 'name', 'date_of_birth', 'sex', 'language', 'consented_at', 'distributor_id'];

    /**
     * X-14: never in an API response or a log by accident.
     *
     * @var list<string>
     */
    protected $hidden = ['phone', 'phone_hash'];

    protected static function booted(): void
    {
        // The hash always matches the phone, so a lookup can never miss a stored customer.
        static::saving(function (Customer $customer): void {
            if ($customer->isDirty('phone')) {
                $customer->phone_hash = $customer->phone === null ? null : self::phoneHash($customer->phone);
            }
        });
    }

    /**
     * The keyed hash a phone is stored under. Any written form of the same number gives the
     * same hash. Keyed with APP_KEY, so the hashes can't be reversed by trying every number
     * without the key.
     */
    public static function phoneHash(string $phone): string
    {
        return hash_hmac('sha256', GhanaPhone::normalize($phone) ?? $phone, (string) config('app.key'));
    }

    /**
     * C-09: deletes the name and phone, keeping the row so their screenings, sales and
     * referrals still count in statistics. Records who did it in the audit log, without the
     * deleted values. Deleting again changes nothing.
     *
     * @param  string|null  $deletedBy  the admin's Supabase user id; null for the retention job
     */
    public function deletePersonalData(?string $deletedBy): void
    {
        if ($this->personal_data_deleted_at !== null) {
            return;
        }

        DB::transaction(function () use ($deletedBy): void {
            $this->forceFill(['name' => null, 'phone' => null, 'personal_data_deleted_at' => now()])->save();

            AuditLog::create([
                'user_id' => $deletedBy,
                'action' => 'updated',
                'entity_type' => $this->getTable(),
                'entity_id' => (string) $this->id,
                'new_values' => ['personal_data_deleted_at' => $this->personal_data_deleted_at->toIso8601String()],
            ]);
        });
    }

    /**
     * C-07, C-08: the customer replied STOP, so App\Sms\SmsService never texts them again.
     * Opting out again keeps the first time. There is no way back in: that is not decided.
     */
    public function optOutOfSms(): void
    {
        if ($this->sms_opted_out_at !== null) {
            return;
        }

        $this->forceFill(['sms_opted_out_at' => now()])->save();
    }

    /**
     * C-08, #29: whether an SMS may go to this number for this customer: it is their own
     * stored number, it hasn't been deleted, and they haven't replied STOP.
     */
    public function canReceiveSmsAt(string $phone): bool
    {
        return $this->sms_opted_out_at === null
            && $this->phone_hash !== null
            && hash_equals($this->phone_hash, self::phoneHash($phone));
    }

    /**
     * Customers who may still be texted (C-08, #29): not opted out, phone not deleted.
     *
     * @param  Builder<Customer>  $query
     * @return Builder<Customer>
     */
    public function scopeTextable(Builder $query): Builder
    {
        return $query->whereNull('sms_opted_out_at')->whereNotNull('phone_hash');
    }

    /**
     * @param  Builder<Customer>  $query
     * @return Builder<Customer>
     */
    public function scopeWithPhone(Builder $query, string $phone): Builder
    {
        return $query->where('phone_hash', self::phoneHash($phone));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'phone' => 'encrypted',
            'date_of_birth' => 'date',
            'consented_at' => 'datetime',
            'personal_data_deleted_at' => 'datetime',
            'sms_opted_out_at' => 'datetime',
        ];
    }

    /**
     * The distributor who registered them and recorded their consent (X-15).
     *
     * @return BelongsTo<Profile, $this>
     */
    public function distributor(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'distributor_id');
    }

    /**
     * @return HasMany<Referral, $this>
     */
    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class);
    }

    /**
     * @return HasMany<Screening, $this>
     */
    public function screenings(): HasMany
    {
        return $this->hasMany(Screening::class);
    }
}
