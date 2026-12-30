<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class EvidenceQuotaService
{
    public function limitBytes(): ?int
    {
        $mb = (int) config('reclamnet.evidence_storage_quota_mb', 50);

        return $mb > 0 ? $mb * 1024 * 1024 : null;
    }

    public function usedBytes(CurrentHousehold $household): int
    {
        return (int) $household->evidence()->sum('size_bytes');
    }

    public function remainingBytes(CurrentHousehold $household): ?int
    {
        $limit = $this->limitBytes();

        if ($limit === null) {
            return null;
        }

        return max(0, $limit - $this->usedBytes($household));
    }

    public function assertCanStore(CurrentHousehold $household, int $incomingBytes): void
    {
        if ($incomingBytes < 0) {
            throw new InvalidArgumentException('Incoming evidence size must be non-negative.');
        }

        $limit = $this->limitBytes();

        if ($limit === null) {
            return;
        }

        $used = $this->usedBytes($household);

        if ($used + $incomingBytes > $limit) {
            $remaining = max(0, $limit - $used);

            throw ValidationException::withMessages([
                'evidenceFile' => __('Storage quota exceeded. You have :remaining remaining of your :limit limit.', [
                    'remaining' => $this->formatBytes($remaining),
                    'limit' => $this->formatBytes($limit),
                ]),
            ]);
        }
    }

    public function formatBytes(int $bytes): string
    {
        $bytes = max(0, $bytes);

        if ($bytes < 1024) {
            return $bytes.' B';
        }

        $units = ['KB', 'MB', 'GB'];
        $value = $bytes / 1024;
        $unitIndex = 0;

        while (round($value, 1) >= 1024 && $unitIndex < count($units) - 1) {
            $value /= 1024;
            $unitIndex++;
        }

        $formatted = number_format($value, 1, '.', '');

        if (str_ends_with($formatted, '.0')) {
            $formatted = substr($formatted, 0, -2);
        }

        return $formatted.' '.$units[$unitIndex];
    }

    /** @return array{used_bytes: int, limit_bytes: ?int, remaining_bytes: ?int, percent: ?int} */
    public function summary(CurrentHousehold $household): array
    {
        $used = $this->usedBytes($household);
        $limit = $this->limitBytes();

        if ($limit === null) {
            return [
                'used_bytes' => $used,
                'limit_bytes' => null,
                'remaining_bytes' => null,
                'percent' => null,
            ];
        }

        return [
            'used_bytes' => $used,
            'limit_bytes' => $limit,
            'remaining_bytes' => max(0, $limit - $used),
            'percent' => min(100, (int) round(($used / $limit) * 100)),
        ];
    }
}
