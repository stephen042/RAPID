<?php

namespace App\Models;

use App\Support\EmailLanguage;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable implements HasLocalePreference
{
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'email_address',
        'email_verified_at',
        'password',
        'account_role',
        'account_status',
        'email_language',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'action_token',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Get the customer's preferred email language.
     *
     * Returning the resolved value means Laravel mailables sent directly to
     * a User automatically use the same priority as our explicit resolver.
     */
    public function preferredLocale()
    {
        return app(EmailLanguage::class)->resolve($this);
    }

    /**
     * Get a readable customer name for admin interfaces and recipient chips.
     *
     * The users table has no dedicated name column in this application, so
     * fall back to the latest shipment recipient name and finally to a
     * readable version of the email address.
     */
    public function getDisplayNameAttribute(): string
    {
        $name = $this->attributes['name']
            ?? $this->attributes['shipment_name']
            ?? null;

        if (is_string($name) && trim($name) !== '') {
            return trim($name);
        }

        $localPart = Str::before((string) $this->email_address, '@');
        $derived = trim(str_replace(['.', '_', '-'], ' ', $localPart));

        return $derived !== ''
            ? Str::headline($derived)
            : (string) $this->email_address;
    }
}
