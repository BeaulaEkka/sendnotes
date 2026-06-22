<?php

use Livewire\Volt\Volt;

test('registration email validation benchmark for oversized payload', function () {
    $oversizedEmail = str_repeat('a', 1024 * 1024).'@example.com';
    $iterations = 100;

    $start = microtime(true);

    for ($i = 0; $i < $iterations; $i++) {
        try {
            Volt::test('pages.auth.register')
                ->set('email', $oversizedEmail)
                ->call('register');
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Expected
        }
    }

    $duration = microtime(true) - $start;

    echo "\nOversized email validation (100 iterations) took: ".number_format($duration, 4)."s\n";

    expect(true)->toBeTrue();
});
