<?php

namespace App\Livewire\Subscriptions;

use App\Models\Evidence;
use App\Models\Provider;
use App\Models\Subscription;
use App\Services\CurrentHousehold;
use App\Support\Money;
use App\Support\MonitorUrlValidator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class SubscriptionForm extends Component
{
    #[Locked]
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

        $this->subscription = $subscription = app(CurrentHousehold::class)->subscription($subscription->id);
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
        $provider = $this->providers()->find($data['providerId']);

        if ($provider === null) {
            throw ValidationException::withMessages(['providerId' => 'Select a provider for this household.']);
        }

        $monitorUrl = trim((string) ($data['monitorUrl'] ?? ''));

        if (($data['monitorEnabled'] || $monitorUrl !== '') && ! MonitorUrlValidator::isSafePublicUrl($monitorUrl)) {
            throw ValidationException::withMessages([
                'monitorUrl' => 'Enter a public HTTP or HTTPS monitoring URL (private or local network addresses are not allowed).',
            ]);
        }

        DB::transaction(function () use ($data, $provider, $monitorUrl): void {
            $subscription = $this->subscription
                ? app(CurrentHousehold::class)->subscriptions()->whereKey($this->subscription->id)->lockForUpdate()->firstOrFail()
                : new Subscription;

            $currency = Money::normalizeCurrency($data['currency']);
            $supportedCurrency = Money::supportsCurrency($currency);
            $currencyChanged = ! $subscription->exists || $currency !== Money::normalizeCurrency($subscription->currency);

            if ($currencyChanged && ! $supportedCurrency) {
                throw ValidationException::withMessages(['currency' => 'Enter a supported ISO 4217 currency code.']);
            }

            if ($currencyChanged && $subscription->exists && $subscription->claims()->lockForUpdate()->first(['id']) !== null) {
                throw ValidationException::withMessages(['currency' => 'The currency cannot change once claims exist.']);
            }

            $subscription->fill([
                'household_id' => $provider->household_id,
                'provider_id' => $provider->id,
                'name' => $data['name'],
                'account_reference' => $data['accountReference'],
                'monthly_price_minor' => (int) $data['monthlyPriceMinor'],
                'currency' => $supportedCurrency ? $currency : $subscription->currency,
                'billing_cycle' => $data['billingCycle'],
                'billing_anchor_day' => (int) $data['billingAnchorDay'],
                'time_zone' => $data['timeZone'],
                'active' => $data['active'],
                'monitor_url' => $monitorUrl !== '' ? $monitorUrl : null,
                'monitor_enabled' => $data['monitorEnabled'],
            ])->save();
        });

        $this->redirectRoute('subscriptions.index', navigate: true);
    }

    public function deleteSubscription(): void
    {
        if (! $this->subscription?->exists) {
            return;
        }

        $subscription = app(CurrentHousehold::class)->subscription($this->subscription->id);

        DB::transaction(function () use ($subscription): void {
            $lockedSubscription = Subscription::whereKey($subscription->id)->lockForUpdate()->firstOrFail();

            if ($lockedSubscription->claims()->exists()) {
                throw ValidationException::withMessages([
                    'subscriptionDelete' => 'Cannot delete a subscription that has recorded claims.',
                ]);
            }

            $evidencePaths = Evidence::query()
                ->whereHas('outage', fn (Builder $query) => $query->where('subscription_id', $lockedSubscription->id))
                ->pluck('stored_name')
                ->all();

            $lockedSubscription->delete();

            DB::afterCommit(function () use ($evidencePaths): void {
                $disk = Storage::disk('evidence');
                foreach ($evidencePaths as $path) {
                    if (is_string($path) && Str::startsWith($path, 'outage-evidence/') && ! str_contains($path, '..')) {
                        $disk->delete($path);
                    }
                }
            });
        });

        $this->redirectRoute('subscriptions.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.subscriptions.subscription-form', [
            'providers' => $this->providers()->orderBy('name')->get(),
        ])->layout('components.layouts.app');
    }

    /** @return Builder<Provider> */
    private function providers(): Builder
    {
        return Provider::query()->where('household_id', app(CurrentHousehold::class)->idOrNull());
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'providerId' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'accountReference' => ['required', 'string', 'max:255'],
            'monthlyPriceMinor' => ['required', 'integer', 'min:0', 'max:1000000000000'],
            'currency' => ['present', 'string'],
            'billingCycle' => ['required', 'string', Rule::in(['monthly', 'calendar_month'])],
            'billingAnchorDay' => ['required', 'integer', 'between:1,31'],
            'timeZone' => ['required', 'timezone'],
            'active' => ['boolean'],
            'monitorUrl' => ['nullable', 'url:http,https', 'max:255', 'required_if:monitorEnabled,true'],
            'monitorEnabled' => ['boolean'],
        ];
    }
}
