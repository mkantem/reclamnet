<?php

namespace App\Domain\Compensation;

final readonly class CompensationResult
{
    public function __construct(
        public bool $eligible,
        public ?string $reason,
        public int $outageMinutes,
        public int $eligibleMinutes,
        public int|float $billableUnits,
        public int $potentialCreditMinor,
    ) {}
}
