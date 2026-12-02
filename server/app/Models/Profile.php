<?php

namespace App\Models;

use App\Enums\ProfileRole;
use App\Enums\ProfileStatus;
use Database\Factories\ProfileFactory;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A signed-in person's role and status (X-02). The id is their Supabase user id, so a
 * profile is created with the id Supabase returned, never an auto-generated one.
 *
 * @property string $id
 * @property ProfileRole $role
 * @property string $full_name
 * @property string|null $phone
 * @property ProfileStatus $status
 */
class Profile extends Model implements AuthenticatableContract
{
    // The signed-in user for a request ($request->user()), set by `auth.supabase`. Supabase
    // holds the password; the password methods of this trait are never used.
    use Authenticatable;

    /** @use HasFactory<ProfileFactory> */
    use HasFactory;

    public $incrementing = false;

    protected $keyType = 'string';

    /**
     * @var list<string>
     */
    protected $fillable = ['id', 'role', 'full_name', 'phone', 'status'];

    /**
     * Unset status means active, matching the column default.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => ProfileStatus::Active->value,
    ];

    /**
     * @return array<string, class-string>
     */
    protected function casts(): array
    {
        return [
            'role' => ProfileRole::class,
            'status' => ProfileStatus::class,
        ];
    }
}
