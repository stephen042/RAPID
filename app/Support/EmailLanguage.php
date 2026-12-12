<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\User;

class EmailLanguage
{
    /**
     * The final fallback language when nothing else is configured.
     */
    public const FALLBACK = 'de';

    /**
     * Languages supported by the application's email templates.
     *
     * @var array<int, string>
     */
    public const SUPPORTED = ['de', 'en'];

    /**
     * Resolve the email language for the given customer.
     *
     * Priority:
     * 1. The customer's saved preference.
     * 2. The admin-configured default.
     * 3. German.
     */
    public function resolve(?User $user = null): string
    {
        if ($user && $this->isSupported($user->email_language)) {
            return $user->email_language;
        }

        return $this->default();
    }

    /**
     * Resolve the email language from a recipient email address.
     */
    public function forEmail(?string $email): string
    {
        if (! $email) {
            return $this->default();
        }

        $user = User::query()
            ->whereRaw('LOWER(TRIM(email_address)) = ?', [mb_strtolower(trim($email))])
            ->first();

        return $this->resolve($user);
    }

    /**
     * Get the admin-configured default email language.
     */
    public function default(): string
    {
        $configured = Setting::get('email_language');

        if ($this->isSupported($configured)) {
            return $configured;
        }

        $fallback = config('mail.default_language', self::FALLBACK);

        return $this->isSupported($fallback) ? $fallback : self::FALLBACK;
    }

    /**
     * Determine whether the given language code is supported.
     */
    public function isSupported(?string $locale): bool
    {
        return in_array($locale, self::SUPPORTED, true);
    }

    /**
     * Get the available languages for select inputs.
     *
     * @return array<string, string>
     */
    public function options(): array
    {
        return [
            'de' => 'German (Deutsch)',
            'en' => 'English',
        ];
    }
}
