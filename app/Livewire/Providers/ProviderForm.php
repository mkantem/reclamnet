<?php

namespace App\Livewire\Providers;

use App\Domain\Policies\ProviderPolicy;
use App\Models\Provider;
use App\Services\CurrentHousehold;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ProviderForm extends Component
{
    #[Locked]
    public ?Provider $provider = null;

    public string $name = '';

    public string $countryCode = '';

    public string $website = '';

    public string $telephone = '';

    public string $email = '';

    public string $office = '';

    public string $contactChannels = '';

    public string $ticketPattern = '';

    public string $responseTargetMinutes = '';

    public string $restorationTargetMinutes = '';

    public string $claimInstructions = '';

    public string $evidenceRequirements = '';

    public string $policyNotes = '';

    /** @var array<string, mixed> */
    public array $policy = [
        'eligibility_start' => 'outage_start',
        'require_customer_service_report' => false,
        'minimum_outage_minutes' => 0,
        'deductible_minutes_per_incident' => 0,
        'credit_unit' => 'day',
        'rounding' => 'floor',
        'credit_method' => 'proportional_monthly',
        'fixed_credit_minor' => null,
        'maximum_credit_per_period_minor' => null,
        'accumulation' => 'billing_period',
        'compensation_threshold_minutes' => 0,
        'excluded_classifications' => [],
    ];

    public string $excludedClassifications = '';

    public string $selectedPreset = '';

    #[Locked]
    public string $presetStatus = '';

    public function mount(?Provider $provider = null): void
    {
        if (! $provider?->exists) {
            return;
        }

        $provider = app(CurrentHousehold::class)->provider($provider->id);
        $this->provider = $provider;
        $this->name = $provider->name;
        $this->countryCode = $provider->country_code;
        $this->website = $provider->website ?? '';
        $this->telephone = $provider->contacts['telephone'] ?? '';
        $this->email = $provider->contacts['email'] ?? '';
        $this->office = $provider->office['address'] ?? '';
        $this->contactChannels = implode("\n", $provider->complaint_channels ?? []);
        $this->ticketPattern = $provider->ticket_pattern ?? '';
        $this->responseTargetMinutes = (string) ($provider->response_target_minutes ?? '');
        $this->restorationTargetMinutes = (string) ($provider->restoration_target_minutes ?? '');
        $this->claimInstructions = $provider->claim_instructions ?? '';
        $this->evidenceRequirements = implode("\n", $provider->required_evidence ?? []);
        $this->policy = array_merge($this->policy, array_intersect_key($provider->policy, $this->policy));
        $this->policyNotes = $provider->policy['notes'] ?? '';
        $this->excludedClassifications = implode("\n", $this->policy['excluded_classifications'] ?? []);
    }

    public function applyPreset(): void
    {
        if ($this->selectedPreset === '') {
            $this->presetStatus = '';

            return;
        }

        $presets = config('provider_presets', []);

        if (! is_array($presets) || ! array_key_exists($this->selectedPreset, $presets) || ! is_array($presets[$this->selectedPreset])) {
            $this->presetStatus = '';

            return;
        }

        $preset = $presets[$this->selectedPreset];

        $this->resetErrorBag();

        if (($preset['name'] ?? '') !== '') {
            $this->name = (string) $preset['name'];
        }

        if (($preset['country'] ?? '') !== '') {
            $this->countryCode = (string) $preset['country'];
        }

        if (($preset['website'] ?? '') !== '') {
            $this->website = (string) $preset['website'];
        }

        if (($preset['contact_channels'] ?? []) !== []) {
            $this->contactChannels = implode("\n", $preset['contact_channels']);
        }

        if (($preset['claim_instructions'] ?? '') !== '') {
            $this->claimInstructions = (string) $preset['claim_instructions'];
        }

        if (($preset['required_evidence'] ?? []) !== []) {
            $this->evidenceRequirements = implode("\n", $preset['required_evidence']);
        }

        $presetPolicy = is_array($preset['policy'] ?? null) ? $preset['policy'] : [];
        $policy = array_merge($this->policy, array_intersect_key($presetPolicy, $this->policy));

        if (($policy['credit_method'] ?? null) !== 'fixed_per_unit') {
            $policy['fixed_credit_minor'] = null;
        }

        $this->policy = $policy;
        $this->excludedClassifications = implode("\n", $this->policy['excluded_classifications'] ?? []);
        $this->policyNotes = (string) ($preset['notes'] ?? '');
        $this->presetStatus = 'Preset applied. Review the details below before saving.';
    }

    public function save(): void
    {
        $this->resetErrorBag();
        $data = $this->validate();
        $data['policy']['excluded_classifications'] = $this->lines($this->excludedClassifications);

        try {
            $policy = ProviderPolicy::fromArray($this->normalisedPolicy($data['policy']))->toArray();
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['policy' => $exception->getMessage()]);
        }

        if ($this->policyNotes !== '') {
            $policy['notes'] = $this->policyNotes;
        }

        $provider = $this->provider
            ? app(CurrentHousehold::class)->provider($this->provider->id)
            : new Provider([
                'household_id' => app(CurrentHousehold::class)->ensureForCurrentUser()->id,
            ]);

        $provider->fill([
            'name' => $data['name'],
            'country_code' => Str::upper($data['countryCode']),
            'website' => ($data['website'] ?? '') === '' ? null : $data['website'],
            'contacts' => array_filter(
                ['telephone' => $data['telephone'], 'email' => $data['email']],
                fn (?string $v): bool => $v !== null && $v !== '',
            ),
            'office' => $data['office'] === '' ? null : ['address' => $data['office']],
            'complaint_channels' => $this->lines($data['contactChannels']),
            'ticket_pattern' => ($data['ticketPattern'] ?? '') === '' ? null : $data['ticketPattern'],
            'response_target_minutes' => $data['responseTargetMinutes'] === '' ? null : (int) $data['responseTargetMinutes'],
            'restoration_target_minutes' => $data['restorationTargetMinutes'] === '' ? null : (int) $data['restorationTargetMinutes'],
            'claim_instructions' => ($data['claimInstructions'] ?? '') === '' ? null : $data['claimInstructions'],
            'required_evidence' => $this->lines($data['evidenceRequirements']),
            'policy' => $policy,
        ])->save();

        $this->redirectRoute('providers.index', navigate: true);
    }

    public function deleteProvider(): void
    {
        if (! $this->provider?->exists) {
            return;
        }

        $provider = app(CurrentHousehold::class)->provider($this->provider->id);

        DB::transaction(function () use ($provider): void {
            $lockedProvider = Provider::whereKey($provider->id)->lockForUpdate()->firstOrFail();

            if ($lockedProvider->subscriptions()->exists()) {
                throw ValidationException::withMessages([
                    'providerDelete' => 'Cannot delete a provider while subscriptions still use it.',
                ]);
            }

            $lockedProvider->delete();
        });

        $this->redirectRoute('providers.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.providers.provider-form', [
            'presets' => config('provider_presets', []),
        ])->layout('components.layouts.app');
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'countryCode' => ['required', 'string', 'size:2', 'alpha:ascii'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'office' => ['nullable', 'string', 'max:5000'],
            'contactChannels' => ['nullable', 'string', 'max:5000'],
            'ticketPattern' => ['nullable', 'string', 'max:255'],
            'responseTargetMinutes' => ['nullable', 'integer', 'min:0', 'max:525600'],
            'restorationTargetMinutes' => ['nullable', 'integer', 'min:0', 'max:525600'],
            'claimInstructions' => ['nullable', 'string', 'max:5000'],
            'evidenceRequirements' => ['nullable', 'string', 'max:5000'],
            'policyNotes' => ['nullable', 'string', 'max:5000'],
            'excludedClassifications' => ['nullable', 'string', 'max:1000'],
            'policy' => ['required', 'array'],
            'policy.eligibility_start' => ['required', 'in:outage_start,first_report'],
            'policy.require_customer_service_report' => ['required', 'boolean'],
            'policy.minimum_outage_minutes' => ['required', 'integer', 'min:0', 'max:525600'],
            'policy.deductible_minutes_per_incident' => ['required', 'integer', 'min:0', 'max:525600'],
            'policy.credit_unit' => ['required', 'in:hour,day'],
            'policy.rounding' => ['required', 'in:floor,ceil,exact'],
            'policy.credit_method' => ['required', 'in:proportional_monthly,fixed_per_unit'],
            'policy.fixed_credit_minor' => ['nullable', 'integer', 'min:0', 'max:1000000000000'],
            'policy.maximum_credit_per_period_minor' => ['nullable', 'integer', 'min:0', 'max:1000000000000'],
            'policy.accumulation' => ['required', 'in:billing_period,carry_forward'],
            'policy.compensation_threshold_minutes' => ['required', 'integer', 'min:0', 'max:525600'],
            'policy.excluded_classifications' => ['present', 'array'],
            'policy.excluded_classifications.*' => ['string'],
        ];
    }

    /** @param array<string, mixed> $policy
     * @return array<string, mixed>
     */
    private function normalisedPolicy(array $policy): array
    {
        foreach ([
            'minimum_outage_minutes',
            'deductible_minutes_per_incident',
            'compensation_threshold_minutes',
        ] as $field) {
            $policy[$field] = (int) $policy[$field];
        }

        foreach (['fixed_credit_minor', 'maximum_credit_per_period_minor'] as $field) {
            $policy[$field] = $policy[$field] === null || $policy[$field] === '' ? null : (int) $policy[$field];
        }

        $policy['require_customer_service_report'] = filter_var($policy['require_customer_service_report'], FILTER_VALIDATE_BOOLEAN);

        return $policy;
    }

    /** @return list<string> */
    private function lines(string $value): array
    {
        return array_values(array_filter(
            array_map('trim', preg_split('/\R/', $value) ?: []),
            fn (string $line): bool => $line !== '',
        ));
    }
}
