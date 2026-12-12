<?php

namespace App\Models;

use App\Support\EmailLanguage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmailCampaign extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_QUEUED = 'queued';
    public const STATUS_SENDING = 'sending';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'created_by',
        'language_mode',
        'recipient_scope',
        'selected_recipient_ids',
        'subject_de',
        'subject_en',
        'heading_de',
        'heading_en',
        'body_de',
        'body_en',
        'action_text_de',
        'action_text_en',
        'action_url',
        'status',
        'recipient_count',
        'sent_count',
        'failed_count',
        'queued_at',
        'completed_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'selected_recipient_ids' => 'array',
            'queued_at' => 'datetime',
            'completed_at' => 'datetime',
            'recipient_count' => 'integer',
            'sent_count' => 'integer',
            'failed_count' => 'integer',
        ];
    }

    /**
     * The manager that created the campaign.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * The individual delivery rows for this campaign.
     */
    public function recipients(): HasMany
    {
        return $this->hasMany(EmailCampaignRecipient::class);
    }

    /**
     * Get the campaign subject in the requested language.
     */
    public function subjectFor(?string $locale = null): string
    {
        return $this->localizedValue('subject', $locale)
            ?: __('mail.campaigns.untitled');
    }

    /**
     * Get the campaign heading in the requested language.
     */
    public function headingFor(?string $locale = null): string
    {
        return $this->localizedValue('heading', $locale)
            ?: $this->subjectFor($locale);
    }

    /**
     * Get the campaign body in the requested language.
     */
    public function bodyFor(?string $locale = null): string
    {
        return $this->localizedValue('body', $locale) ?: '';
    }

    /**
     * Get the optional campaign button label in the requested language.
     */
    public function actionTextFor(?string $locale = null): ?string
    {
        return $this->localizedValue('action_text', $locale) ?: null;
    }

    /**
     * Replace recipient placeholders in campaign copy.
     *
     * Supported placeholders: {name}, {{name}}, {email}, {{email}}.
     */
    public function personalize(?string $value, ?string $name = null, ?string $email = null): string
    {
        $value = (string) $value;
        $name = trim((string) $name);
        $email = trim((string) $email);

        if ($name === '') {
            $name = __('mail.campaigns.customer');
        }

        return strtr($value, [
            '{{name}}' => $name,
            '{name}' => $name,
            '{{email}}' => $email,
            '{email}' => $email,
        ]);
    }

    /**
     * Resolve the campaign language for a recipient email address.
     */
    public function localeFor(string $email): string
    {
        if ($this->language_mode === EmailLanguage::FALLBACK
            || $this->language_mode === 'en') {
            return $this->language_mode;
        }

        return app(EmailLanguage::class)->forEmail($email);
    }

    /**
     * Whether every recipient should receive one fixed language.
     */
    public function usesFixedLanguage(): bool
    {
        return in_array($this->language_mode, ['de', 'en'], true);
    }

    /**
     * Refresh the stored delivery statistics and final status.
     */
    public function syncStatus(): void
    {
        $counts = $this->recipients()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $sent = (int) ($counts['sent'] ?? 0);
        $failed = (int) ($counts['failed'] ?? 0);
        $pending = (int) ($counts['pending'] ?? 0)
            + (int) ($counts['queued'] ?? 0)
            + (int) ($counts['sending'] ?? 0);

        $this->sent_count = $sent;
        $this->failed_count = $failed;
        $this->recipient_count = $sent + $failed + $pending;

        if ($this->status !== self::STATUS_DRAFT) {
            if ($this->recipient_count > 0 && $pending === 0) {
                $this->status = $sent > 0
                    ? self::STATUS_COMPLETED
                    : self::STATUS_FAILED;
                $this->completed_at = now();
            } elseif ($this->recipient_count > 0) {
                $this->status = self::STATUS_SENDING;
                $this->completed_at = null;
            }
        }

        $this->save();
    }

    /**
     * Read a localized attribute with a sensible fallback.
     */
    protected function localizedValue(string $attribute, ?string $locale = null): ?string
    {
        $locale = $locale === 'en' ? 'en' : 'de';

        return $this->{$attribute . '_' . $locale}
            ?: $this->{$attribute . '_' . ($locale === 'de' ? 'en' : 'de')};
    }
}
