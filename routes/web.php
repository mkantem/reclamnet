<?php

use App\Livewire\Dashboard;
use App\Livewire\Outages\Index as OutageIndex;
use App\Livewire\Outages\OutageForm;
use App\Livewire\Outages\Show as OutageShow;
use App\Livewire\Providers\Index as ProviderIndex;
use App\Livewire\Providers\ProviderForm;
use App\Livewire\Subscriptions\Index as SubscriptionIndex;
use App\Livewire\Subscriptions\SubscriptionForm;
use Illuminate\Support\Facades\Route;

Route::get('/', Dashboard::class)->name('home');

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
