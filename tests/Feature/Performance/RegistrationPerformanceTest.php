<?php

use Illuminate\Support\Facades\DB;
use Livewire\Volt\Volt;

test('registration validation bails on oversized email before database checks', function () {
    DB::enableQueryLog();

    $oversizedEmail = str_repeat('a', 1000).'@example.com';

    try {
        Volt::test('pages.auth.register')
            ->set('email', $oversizedEmail)
            ->call('register');
    } catch (\Illuminate\Validation\ValidationException $e) {
    }

    $queries = DB::getQueryLog();
    $uniqueQueries = array_filter($queries, function ($query) {
        return str_contains($query['query'], 'select count(*)');
    });

    // Verification: No database queries should be executed for the 'unique' rule
    // if any preceding rule (like max:255) fails and 'bail' is present.
    expect(count($uniqueQueries))->toBe(0);
});

test('registration validation bails on oversized email before expensive rules', function () {
    $oversizedEmail = str_repeat('a', 1000000).'@example.com'; // 1MB payload

    $start = microtime(true);
    try {
        Volt::test('pages.auth.register')
            ->set('email', $oversizedEmail)
            ->call('register');
    } catch (\Illuminate\Validation\ValidationException $e) {
    }
    $duration = microtime(true) - $start;

    // This is a rough benchmark. The goal is to ensure it doesn't take seconds.
    // Without optimization, lowercase and email (regex) on 1MB might be slow.
    // With max:255 first, it should be near-instant.
    expect($duration)->toBeLessThan(0.5); // Allow more overhead for sandbox environments.
});
