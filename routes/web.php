<?php

use App\Livewire\Providers\Index as ProviderIndex;
use App\Livewire\Providers\ProviderForm;
use App\Livewire\Subscriptions\Index as SubscriptionIndex;
use App\Livewire\Subscriptions\SubscriptionForm;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::get('/providers', ProviderIndex::class)->name('providers.index');
Route::get('/providers/create', ProviderForm::class)->name('providers.create');
Route::get('/providers/{provider}/edit', ProviderForm::class)->name('providers.edit');

Route::get('/subscriptions', SubscriptionIndex::class)->name('subscriptions.index');
Route::get('/subscriptions/create', SubscriptionForm::class)->name('subscriptions.create');
Route::get('/subscriptions/{subscription}/edit', SubscriptionForm::class)->name('subscriptions.edit');
