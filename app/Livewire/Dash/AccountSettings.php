<?php

namespace App\Livewire\Dash;

use App\Support\EmailLanguage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

class AccountSettings extends Component
{
    #[Layout('layouts.dash')]
    #[Title('Language Preference')]

    public ?string $email_language = null;

    public string $default_language = 'de';

    public function mount(): void
    {
        $user = Auth::user();
        $languages = app(EmailLanguage::class);

        $this->email_language = $languages->isSupported($user->email_language)
            ? $user->email_language
            : null;
        $this->default_language = $languages->default();
    }

    public function save(): void
    {
        $validated = $this->validate([
            'email_language' => ['nullable', Rule::in(EmailLanguage::SUPPORTED)],
        ]);

        $this->email_language = $validated['email_language'] ?: null;

        Auth::user()->update([
            'email_language' => $this->email_language,
        ]);

        session()->flash('message', 'Your email language preference has been updated successfully.');
    }

    public function render()
    {
        return view('livewire.dash.account-settings', [
            'options' => app(EmailLanguage::class)->options(),
        ]);
    }
}
