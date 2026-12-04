<?php

namespace App\Auth;

/**
 * What only Supabase knows about a login: its email, and whether an invited person has
 * signed in yet (A-52).
 */
final readonly class SupabaseLogin
{
    public function __construct(public ?string $email, public bool $invited) {}

    /**
     * @param  array<string, mixed>  $user  a user from the Supabase Admin API
     */
    public static function fromSupabaseUser(array $user): self
    {
        // An invite is accepted by signing in through its link, so a login that has never
        // signed in is still only invited.
        return new self(
            email: isset($user['email']) ? (string) $user['email'] : null,
            invited: ($user['last_sign_in_at'] ?? null) === null,
        );
    }
}
