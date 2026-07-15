<?php

namespace App\Livewire\Subscriptions;

use App\Models\Provider;
use App\Models\Subscription;
use Illuminate\View\View;
use Livewire\Component;

class SubscriptionForm extends Component
{
    public ?Subscription $subscription = null;

    public string $providerId = '';

    public string $name = '';

    public string $accountReference = '';

    public string $monthlyPriceMinor = '';

    public string $currency = 'XOF';

    public string $billingCycle = 'monthly';

    public string $billingAnchorDay = '1';

    public string $timeZone = 'UTC';

    public bool $active = true;

    public string $monitorUrl = '';

    public bool $monitorEnabled = false;

    public function mount(?Subscription $subscription = null): void
    {
        if (! $subscription?->exists) {
            return;
        }

        $this->subscription = $subscription;
        $this->providerId = (string) $subscription->provider_id;
        $this->name = $subscription->name;
        $this->accountReference = $subscription->account_reference;
        $this->monthlyPriceMinor = (string) $subscription->monthly_price_minor;
        $this->currency = $subscription->currency;
        $this->billingCycle = $subscription->billing_cycle;
        $this->billingAnchorDay = (string) $subscription->billing_anchor_day;
        $this->timeZone = $subscription->time_zone;
        $this->active = $subscription->active;
        $this->monitorUrl = $subscription->monitor_url ?? '';
        $this->monitorEnabled = $subscription->monitor_enabled;
    }

    public function save(): void
    {
        $data = $this->validate();
        $provider = Provider::findOrFail($data['providerId']);

        ($this->subscription ?? new Subscription)->fill([
            'household_id' => $provider->household_id,
            'provider_id' => $provider->id,
            'name' => $data['name'],
            'account_reference' => $data['accountReference'],
            'monthly_price_minor' => (int) $data['monthlyPriceMinor'],
            'currency' => strtoupper($data['currency']),
            'billing_cycle' => $data['billingCycle'],
            'billing_anchor_day' => (int) $data['billingAnchorDay'],
            'time_zone' => $data['timeZone'],
            'active' => $data['active'],
            'monitor_url' => $data['monitorUrl'] ?: null,
            'monitor_enabled' => $data['monitorEnabled'],
        ])->save();

        $this->redirectRoute('subscriptions.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.subscriptions.subscription-form', [
            'providers' => Provider::query()->orderBy('name')->get(),
        ])->layout('components.layouts.app');
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'providerId' => ['required', 'integer', 'exists:providers,id'],
            'name' => ['required', 'string', 'max:255'],
            'accountReference' => ['required', 'string', 'max:255'],
            'monthlyPriceMinor' => ['required', 'integer', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'billingCycle' => ['required', 'string', 'max:255'],
            'billingAnchorDay' => ['required', 'integer', 'between:1,31'],
            'timeZone' => ['required', 'timezone'],
            'active' => ['boolean'],
            'monitorUrl' => ['nullable', 'url', 'max:255', 'required_if:monitorEnabled,true'],
            'monitorEnabled' => ['boolean'],
        ];
    }
}
