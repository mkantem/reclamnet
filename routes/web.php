<?php

use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\ClaimPdfController;
use App\Http\Controllers\EvidenceController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\LocaleController;
use App\Http\Middleware\EnsureEmailIsVerifiedIfRequired;
use App\Livewire\Account\Settings as AccountSettings;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\Claims\ClaimForm;
use App\Livewire\Claims\Index as ClaimIndex;
use App\Livewire\Claims\Show as ClaimShow;
use App\Livewire\Dashboard;
use App\Livewire\Outages\Index as OutageIndex;
use App\Livewire\Outages\OutageForm;
use App\Livewire\Outages\Show as OutageShow;
use App\Livewire\Providers\Index as ProviderIndex;
use App\Livewire\Providers\ProviderForm;
use App\Livewire\Subscriptions\Index as SubscriptionIndex;
use App\Livewire\Subscriptions\SubscriptionForm;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'show'])->name('landing');
Route::get('/sample-dossier', [LandingController::class, 'samplePdf'])
    ->middleware('throttle:20,1')
    ->name('sample.dossier');
Route::get('/privacy', [LegalController::class, 'privacy'])->name('legal.privacy');
Route::get('/terms', [LegalController::class, 'terms'])->name('legal.terms');
Route::post('/locale', [LocaleController::class, 'update'])
    ->middleware('throttle:30,1')
    ->name('locale.switch');

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', Register::class)->name('register');
    Route::get('/forgot-password', ForgotPassword::class)->name('password.request');
    Route::get('/reset-password/{token}', ResetPassword::class)->name('password.reset');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', LogoutController::class)->name('logout');

    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])
        ->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('/account', AccountSettings::class)->name('account.settings');

    Route::middleware(EnsureEmailIsVerifiedIfRequired::class)->group(function () {
        Route::get('/dashboard', Dashboard::class)->name('home');

        Route::get('/providers', ProviderIndex::class)->name('providers.index');
        Route::get('/providers/create', ProviderForm::class)->name('providers.create');
        Route::get('/providers/{provider}/edit', ProviderForm::class)->name('providers.edit');

        Route::get('/subscriptions', SubscriptionIndex::class)->name('subscriptions.index');
        Route::get('/subscriptions/create', SubscriptionForm::class)->name('subscriptions.create');
        Route::get('/subscriptions/{subscription}/edit', SubscriptionForm::class)->name('subscriptions.edit');

        Route::get('/outages', OutageIndex::class)->name('outages.index');
        Route::get('/outages/create', OutageForm::class)->name('outages.create');
        Route::get('/outages/{outage}', OutageShow::class)->name('outages.show');
        Route::get('/outages/{outage}/edit', OutageForm::class)->name('outages.edit');

        Route::get('/claims', ClaimIndex::class)->name('claims.index');
        Route::get('/claims/create', ClaimForm::class)->name('claims.create');
        Route::get('/claims/{claim}', ClaimShow::class)->name('claims.show');
        Route::get('/claims/{claim}/pdf', [ClaimPdfController::class, 'show'])
            ->middleware('throttle:20,1')
            ->name('claims.pdf');
        Route::get('/claims/{claim}/package', [ClaimPdfController::class, 'package'])
            ->middleware('throttle:20,1')
            ->name('claims.package');

        Route::get('/evidence/{evidence}', [EvidenceController::class, 'show'])
            ->middleware('throttle:60,1')
            ->name('evidence.show');
    });
});
