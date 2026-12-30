<?php

return [
    'scoring' => [
        'question_points' => 10,
        'maximum_questions' => 10,
        'speed_bonus' => [
            'easy' => [120 => 50, 240 => 40, 360 => 30, 480 => 20],
            'medium' => [180 => 50, 360 => 40, 540 => 30, 720 => 20],
            'hard' => [240 => 50, 480 => 40, 720 => 30, 960 => 20],
        ],
        'diamonds_per_ten_points' => 1,
    ],
];
