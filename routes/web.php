<?php

use App\Livewire\Auth\Login;
use App\Livewire\Dash\AccountSettings;
use App\Livewire\Dash\AdminSettings;
use App\Livewire\Dash\CreateShipment;
use App\Livewire\Dash\Dashboard;
use App\Livewire\Dash\EmailCampaigns;
use App\Livewire\Dash\ManageShipment;
use App\Livewire\Main\Contact;
use App\Livewire\Main\Homepage;
use App\Livewire\Main\Tracker;
use Illuminate\Support\Facades\Route;

/**
 * PUBLIC ROUTES (GUEST ONLY)
 * 
 * Define accessible pages for general users.
 */
Route::prefix('/')->group(function () {
    // Main pages accessible to all users
    Route::get('/', Homepage::class)->name('homepage');
    Route::get('/contact', Contact::class)->name('contact');
    // Canonical public tracking page. The /tracker alias is kept so old
    // bookmarks and previously sent emails continue to work.
    Route::get('/track', Tracker::class)->name('track');
    Route::get('/tracker', Tracker::class)->name('tracker');
});

/**
 * AUTHENTICATION ROUTES (GUEST ONLY)
 * 
 * Manage user authentication and account-related pages.
 */
Route::prefix('auth')->group(function () {
    // Login route for Managers
    Route::get('/login', Login::class)->name('login');
});

/**
 * AUTHENTICATED USER ROUTES (REGISTERED ONLY)
 * 
 * Define pages for authenticated users.
 */
Route::prefix('dashboard')->middleware(['auth'])->group(function () {
    // Dashboard route for Managers
    Route::get('/', Dashboard::class)->name('dashboard');
    Route::get('/manage-shipment', ManageShipment::class)->name('manage-shipment');
    Route::get('/create-shipment', CreateShipment::class)->name('create-shipment');
    Route::get('/account-settings', AccountSettings::class)->name('account-settings');
    Route::get('/settings', AdminSettings::class)->name('admin-settings');
    Route::get('/email-campaigns', EmailCampaigns::class)->name('email-campaigns');
});
