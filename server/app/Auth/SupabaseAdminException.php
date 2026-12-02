<?php

namespace App\Auth;

use RuntimeException;

/**
 * The Supabase Admin API refused a request. Carries only the HTTP status and Supabase's
 * error code, never the response body: it can contain the person's email, and exception
 * messages end up in the logs (X-14).
 */
class SupabaseAdminException extends RuntimeException
{
    public function __construct(public readonly int $status, public readonly ?string $errorCode)
    {
        parent::__construct("Supabase Admin API answered $status (".($errorCode ?? 'no error code').').');
    }

    /**
     * Another account already uses this email.
     */
    public function isEmailTaken(): bool
    {
        return $this->errorCode === 'email_exists';
    }

    /**
     * The password does not meet Supabase's rules (at least 6 characters).
     */
    public function isWeakPassword(): bool
    {
        return $this->errorCode === 'weak_password';
    }

    /**
     * No Supabase user has this id.
     */
    public function isUserNotFound(): bool
    {
        return $this->errorCode === 'user_not_found';
    }
}
