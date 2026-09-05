<?php

use App\Models\User;
use App\Models\WordSense;

test('cefr xp weights return correct values for learn and game contexts', function () {
    expect(WordSense::getCefrXpWeight('A1', 'learn'))->toBe(8)
        ->and(WordSense::getCefrXpWeight('A2', 'learn'))->toBe(10)
        ->and(WordSense::getCefrXpWeight('B1', 'learn'))->toBe(13)
        ->and(WordSense::getCefrXpWeight('B2', 'learn'))->toBe(16)
        ->and(WordSense::getCefrXpWeight('C1', 'learn'))->toBe(20)
        ->and(WordSense::getCefrXpWeight('A1', 'game'))->toBe(6)
        ->and(WordSense::getCefrXpWeight('C1', 'game'))->toBe(16);
});

test('cefr score multipliers scale correctly from 1.0x to 2.2x', function () {
    expect(WordSense::getCefrScoreMultiplier('A1'))->toBe(1.0)
        ->and(WordSense::getCefrScoreMultiplier('A2'))->toBe(1.2)
        ->and(WordSense::getCefrScoreMultiplier('B1'))->toBe(1.5)
        ->and(WordSense::getCefrScoreMultiplier('B2'))->toBe(1.8)
        ->and(WordSense::getCefrScoreMultiplier('C1'))->toBe(2.2);
});

test('user leveling curve calculates realistic xp thresholds up to level 100', function () {
    expect(User::getRequiredXpForLevel(1))->toBe(0)
        ->and(User::getRequiredXpForLevel(2))->toBe(65)
        ->and(User::getRequiredXpForLevel(15))->toBe(14784)
        ->and(User::getRequiredXpForLevel(50))->toBe(198487)
        ->and(User::getRequiredXpForLevel(100))->toBe(858593);
});

test('user addXp correctly updates user level based on cumulative xp', function () {
    $user = User::factory()->create([
        'xp' => 0,
        'level' => 1,
    ]);

    $user->addXp(100);
    $user->refresh();
    expect($user->level)->toBe(2);

    $user->addXp(15000);
    $user->refresh();
    expect($user->level)->toBeGreaterThanOrEqual(15);
});

test('user rank details attribute returns correct badges and titles', function () {
    $userBronze = new User(['level' => 5]);
    expect($userBronze->rank_details['tier'])->toBe('bronze')
        ->and($userBronze->rank_details['title'])->toBe('Novice Explorer');

    $userGold = new User(['level' => 35]);
    expect($userGold->rank_details['tier'])->toBe('gold')
        ->and($userGold->rank_details['title'])->toBe('Master Scholar');

    $userLegend = new User(['level' => 100]);
    expect($userLegend->rank_details['tier'])->toBe('radiant')
        ->and($userLegend->rank_details['title'])->toBe('Oxford Legend');
});
