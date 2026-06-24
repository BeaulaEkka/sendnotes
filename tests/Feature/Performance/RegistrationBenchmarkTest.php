<?php

use Livewire\Volt\Volt;

test('registration validation benchmark for oversized email', function () {
    $oversizedEmail = str_repeat('a', 1024 * 1024).'@example.com'; // 1MB email

    $start = microtime(true);

    for ($i = 0; $i < 100; $i++) {
        Volt::test('pages.auth.register')
            ->set('name', 'Test User')
            ->set('email', $oversizedEmail)
            ->set('password', 'password')
            ->set('password_confirmation', 'password')
            ->call('register')
            ->assertHasErrors(['email' => 'max']);
    }

    $end = microtime(true);
    $duration = $end - $start;

    echo "\nTime taken for 100 iterations: ".round($duration, 4)."s\n";
});
