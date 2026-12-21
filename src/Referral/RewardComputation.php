<?php

declare(strict_types=1);

namespace FancyMlm\Referral;

use RangeException;

/**
 * One reward the engine computed for one upline member, fully traced back to the
 * referral action that triggered it (the origin), the level reached, and the
 * exact factors applied — so a sink can record an auditable, reversible entry.
 */
final class RewardComputation
{
    /**
     * @param array<string,mixed> $context arbitrary host context (e.g. the source action)
     */
    public function __construct(
        public readonly string $originMemberId,
        public readonly string $recipientMemberId,
        public readonly int $level,
        public readonly string $metric,
        public readonly float $baseAmount,
        public readonly string $tier,
        public readonly float $tierMultiplier,
        public readonly float $levelFactor,
        public readonly float $amount,
        public readonly array $context = [],
    ) {}

    /**
     * Round the (float) reward to an integer — convenient for XP / points / cents.
     *
     * @throws RangeException when the amount is NAN, infinite, or too big for an int
     */
    public function amountAsInt(): int
    {
        $rounded = round($this->amount);

        // PHP's cast would wrap a big amount around and turn INF into 0. The upper
        // bound is PHP_INT_MAX + 1, because PHP_INT_MAX itself is not a float.
        if (! ($rounded >= (float) PHP_INT_MIN && $rounded < -(float) PHP_INT_MIN)) {
            throw new RangeException("fancy-mlm: a reward of {$this->amount} does not fit an integer.");
        }

        return (int) $rounded;
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'originMemberId' => $this->originMemberId,
            'recipientMemberId' => $this->recipientMemberId,
            'level' => $this->level,
            'metric' => $this->metric,
            'baseAmount' => $this->baseAmount,
            'tier' => $this->tier,
            'tierMultiplier' => $this->tierMultiplier,
            'levelFactor' => $this->levelFactor,
            'amount' => $this->amount,
            'context' => $this->context,
        ];
    }
}
