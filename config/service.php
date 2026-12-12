<?php
/**
 * 2048 Game Service Configuration
 */

return [
    'slug' => 'game2048',
    'name' => '2048 Game',
    'version' => '1.1.0',
    'panchan' => [
        'category' => 'puzzle',
        'tags' => ['숫자', '스와이프'],
        'summary' => '같은 숫자를 합쳐 2048까지, 몇 수 만에 해낼까요?',
        'cover' => 'assets/cover.png',
        'platforms' => ['web'],
    ],
    'features' => [
        'requires_login' => false,           // Anyone can play
        'has_leaderboard' => true,           // Has ranking system
        'leaderboard_requires_login' => true, // Only logged-in users on leaderboard
        'has_personal_history' => true,      // Track user's game history
    ],
];
