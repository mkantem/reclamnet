<?php

namespace App\Livewire\Claims;

use App\Domain\Claims\ClaimGenerationService;
use App\Models\Claim;
use App\Models\Subscription;
use App\Services\CurrentHousehold;
use Carbon\CarbonImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;
use Throwable;

class ClaimForm extends Component
{
    public string $subscriptionId = '';

    public string $periodStart = '';

    public string $periodEnd = '';

    public string $requestedMinor = '';

    public string $notes = '';

    public bool $allowOverlap = false;

    public bool $requestedMinorTouched = false;

    private ?string $cachedPreviewKey = null;

    /** @var array<string, mixed>|null */
    private ?array $cachedPreview = null;

    public function mount(ClaimGenerationService $service): void
    {
        $household = app(CurrentHousehold::class);

        if ($household->idOrNull() === null) {
            return;
        }

        $firstSubscription = $household->subscriptions()->orderBy('name')->first();

        if ($firstSubscription !== null) {
            $this->subscriptionId = (string) $firstSubscription->id;
            $this->applyPreset('last_30_days', $service);
        } else {
            $end = CarbonImmutable::now()->startOfMinute();
            $this->periodStart = $end->subDays(30)->format('Y-m-d\TH:i');
            $this->periodEnd = $end->format('Y-m-d\TH:i');
        }
    }

    public function applyPreset(string $preset, ClaimGenerationService $service): void
    {
        if (! in_array($preset, ['last_30_days', 'current_month', 'previous_month'], true)) {
            return;
        }

        $subscription = $this->selectedSubscription();

        if ($subscription === null) {
            $end = CarbonImmutable::now()->startOfMinute();
            $this->periodStart = $end->subDays(30)->format('Y-m-d\TH:i');
            $this->periodEnd = $end->format('Y-m-d\TH:i');

            return;
        }

        $period = $service->presetPeriod($subscription, $preset);
        $this->periodStart = $period['start']->format('Y-m-d\TH:i');
        $this->periodEnd = $period['end']->format('Y-m-d\TH:i');
        $this->requestedMinorTouched = false;
        $this->syncSuggestedAmount($service);
    }

    public function updatedSubscriptionId(ClaimGenerationService $service): void
    {
        $this->requestedMinorTouched = false;
        $this->syncSuggestedAmount($service);
    }

    public function updatedPeriodStart(ClaimGenerationService $service): void
    {
        if (! $this->requestedMinorTouched) {
            $this->syncSuggestedAmount($service);
        }
    }

    public function updatedPeriodEnd(ClaimGenerationService $service): void
    {
        if (! $this->requestedMinorTouched) {
            $this->syncSuggestedAmount($service);
        }
    }

    public function updatedRequestedMinor(): void
    {
        $this->requestedMinorTouched = true;
    }

    public function save(ClaimGenerationService $service): void
    {
        $data = $this->validate();
        $subscription = app(CurrentHousehold::class)->subscription((int) $data['subscriptionId']);
        $bounds = $this->parsePeriodBounds($subscription, $data['periodStart'], $data['periodEnd']);

        if ($bounds === null) {
            throw ValidationException::withMessages([
                'periodEnd' => 'The claim period end must be after the period start.',
            ]);
        }

        [$start, $end] = $bounds;
        $requestedMinor = ($data['requestedMinor'] === null || $data['requestedMinor'] === '') ? null : (int) $data['requestedMinor'];

        $claim = DB::transaction(function () use ($service, $subscription, $start, $end, $requestedMinor, $data): Claim {
            $lockedSubscription = Subscription::whereKey($subscription->id)->lockForUpdate()->firstOrFail();

            if (! $this->allowOverlap && $service->overlappingClaims($lockedSubscription, $start, $end)->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'allowOverlap' => 'This period overlaps an existing claim. Confirm the override checkbox to create it anyway.',
                ]);
            }

            return $service->createClaim($lockedSubscription, $start, $end, $requestedMinor, $data['notes']);
        });

        $this->redirectRoute('claims.show', $claim, navigate: true);
    }

    public function render(ClaimGenerationService $service): View
    {
        $household = app(CurrentHousehold::class);
        $subscriptions = $household->idOrNull() === null
            ? collect()
            : $household->subscriptions()->with('provider')->orderBy('name')->get();

        $preview = $this->preview($service);
        $overlappingClaims = $preview === null
            ? collect()
            : $service->overlappingClaims($preview['subscription'], $preview['period_start'], $preview['period_end']);

        return view('livewire.claims.claim-form', [
            'subscriptions' => $subscriptions,
            'preview' => $preview,
            'overlappingClaims' => $overlappingClaims,
        ])->layout('components.layouts.app');
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'subscriptionId' => [
                'required',
                'integer',
                Rule::exists('subscriptions', 'id')->where('household_id', app(CurrentHousehold::class)->idOrNull() ?? 0),
            ],
            'periodStart' => ['required', 'date_format:Y-m-d\TH:i'],
            'periodEnd' => ['required', 'date_format:Y-m-d\TH:i', 'after:periodStart'],
            'requestedMinor' => ['nullable', 'integer', 'min:0', 'max:1000000000000'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    private function selectedSubscription(): ?Subscription
    {
        if ($this->subscriptionId === '' || ! ctype_digit($this->subscriptionId)) {
            return null;
        }

        $household = app(CurrentHousehold::class);

        if ($household->idOrNull() === null) {
            return null;
        }

        return $household->subscriptions()->with('provider')->find((int) $this->subscriptionId);
    }

    /** @return array<string, mixed>|null */
    private function preview(ClaimGenerationService $service): ?array
    {
        $key = $this->subscriptionId.'|'.$this->periodStart.'|'.$this->periodEnd;

        if ($this->cachedPreviewKey === $key) {
            return $this->cachedPreview;
        }

        $this->cachedPreviewKey = $key;
        $this->cachedPreview = null;

        $subscription = $this->selectedSubscription();

        if ($subscription === null || $this->periodStart === '' || $this->periodEnd === '') {
            return null;
        }

        $bounds = $this->parsePeriodBounds($subscription, $this->periodStart, $this->periodEnd);

        if ($bounds === null) {
            return null;
        }

        [$start, $end] = $bounds;

        return $this->cachedPreview = $service->evaluatePeriod($subscription, $start, $end);
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable}|null */
    private function parsePeriodBounds(Subscription $subscription, string $periodStart, string $periodEnd): ?array
    {
        $tz = $this->subscriptionTimeZone($subscription);

        try {
            $start = CarbonImmutable::createFromFormat('Y-m-d\TH:i', $periodStart, $tz);
            $end = CarbonImmutable::createFromFormat('Y-m-d\TH:i', $periodEnd, $tz);
        } catch (Throwable) {
            return null;
        }

        if ($start === false || $end === false) {
            return null;
        }

        $startUtc = $start->startOfMinute()->utc();
        $endUtc = $end->startOfMinute()->utc();

        if ($endUtc->lessThanOrEqualTo($startUtc)) {
            return null;
        }

        return [$startUtc, $endUtc];
    }

    private function subscriptionTimeZone(Subscription $subscription): string
    {
        $tz = trim((string) $subscription->time_zone);

        if ($tz !== '' && in_array($tz, DateTimeZone::listIdentifiers(), true)) {
            return $tz;
        }

        return 'UTC';
    }

    private function syncSuggestedAmount(ClaimGenerationService $service): void
    {
        $preview = $this->preview($service);

        if ($preview === null) {
            return;
        }

        $this->requestedMinor = (string) $preview['calculated_deduction_minor'];
    }
}
