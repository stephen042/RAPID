<?php

namespace App\Livewire\Dash;

use App\Models\Setting;
use App\Support\EmailLanguage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

class AdminSettings extends Component
{
    #[Layout('layouts.dash')]
    #[Title('Email Settings')]

    public string $email_language = 'de';

    public function mount(): void
    {
        $this->authorizeManager();

        $this->email_language = app(EmailLanguage::class)->default();
    }

    public function save(): void
    {
        $this->authorizeManager();

        $validated = $this->validate([
            'email_language' => ['required', Rule::in(EmailLanguage::SUPPORTED)],
        ]);

        Setting::set('email_language', $validated['email_language']);

        session()->flash('message', 'The default email language has been updated successfully.');
    }

    protected function authorizeManager(): void
    {
        abort_unless(Auth::user()?->account_role === 'MANAGER', 403);
    }

    public function render()
    {
        return view('livewire.dash.admin-settings', [
            'options' => app(EmailLanguage::class)->options(),
        ]);
    }
}
