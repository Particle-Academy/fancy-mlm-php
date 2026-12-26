<?php

declare(strict_types=1);

use FancyMlm\Member;
use FancyMlm\Plan\CompensationPlan;
use FancyMlm\Referral\ReferralEngine;
use FancyMlm\Referral\RewardComputation;
use FancyMlm\Tests\Support\ArrayMemberRepository;
use FancyMlm\Tests\Support\CorrectionFixture;
use FancyMlm\Tests\Support\RecordingRewardSink;
use FancyMlm\Tests\Support\ReferralFixture;
use FancyMlm\Tree\TreeFactory;
use ParticleAcademy\Conformance\Conformance;

/*
 * The shared `mlm/*` tables. `@particle-academy/fancy-mlm` (Node) runs the same
 * rows from the same files, so a rule the two disagree on is a red row on one
 * side. Read from the INSTALLED package, never a sibling checkout.
 */

/** Moved deliberately, with the range in composer.json. A pin that follows disk asserts nothing. */
const PINNED_SUITE_VERSION = '0.70.0';

const MLM_SUITES = [
    'mlm/compensation' => 50,
    'mlm/referral-attribution' => 52,
    'mlm/sponsor-correction' => 23,
];

/** @param array<string,mixed> $case */
function runCompensation(array $case): mixed
{
    $in = $case['input'];
    if ($case['fn'] === 'amountAsInt') {
        return (new RewardComputation('o', 'r', 1, 'm', 1.0, 'default', 1.0, 1.0, (float) $in['amount']))->amountAsInt();
    }

    $plan = CompensationPlan::fromArray($in['plan']);
    if ($case['fn'] === 'plan') {
        return $plan->toArray() + ['frontlineCap' => TreeFactory::for($plan)->frontlineCap($plan)];
    }

    $members = array_map(static fn (array $m): Member => new Member(
        $m['id'], $m['sponsorId'], $m['tier'] ?? 'default', $m['active'] ?? true, $m['placementId'] ?? null,
    ), $in['members']);
    $sink = new RecordingRewardSink();
    $rewards = (new ReferralEngine($plan, new ArrayMemberRepository(...$members), $sink))
        ->distribute($in['originMemberId'], (float) $in['baseAmount']);
    expect($sink->paid)->toBe($rewards);

    return array_map(static fn (RewardComputation $r): array => array_diff_key($r->toArray(), ['context' => 1]), $rewards);
}

it('runs the pinned suite version', function () {
    $composer = json_decode((string) file_get_contents(__DIR__.'/../composer.json'), true, 512, JSON_THROW_ON_ERROR);

    expect($composer['require-dev']['particle-academy/fancy-conformance'])->toBe('^'.PINNED_SUITE_VERSION);
    expect(Conformance::version())->toBe(PINNED_SUITE_VERSION);
});

it('covers every mlm suite there is', function () {
    $shipped = array_values(array_filter(Conformance::listSuites(), static fn (string $s): bool => str_starts_with($s, 'mlm/')));

    expect($shipped)->toBe(array_keys(MLM_SUITES));
});

it('agrees with', function (string $suite, int $rows) {
    $summary = Conformance::runTable($suite, static fn (array $case): mixed => match ($suite) {
        'mlm/compensation' => runCompensation($case),
        'mlm/referral-attribution' => ReferralFixture::run($case),
        'mlm/sponsor-correction' => CorrectionFixture::run($case),
    });
    fwrite(STDERR, "\n".Conformance::formatSummary($summary)."\n");

    expect($summary['ok'])->toBeTrue(Conformance::formatSummary($summary));
    // Every row RAN: "ok" over zero rows would also be true.
    expect($summary['passed'])->toBe($rows);
    expect($summary['skipped'])->toBe(0);
})->with(array_map(null, array_keys(MLM_SUITES), array_values(MLM_SUITES)));
