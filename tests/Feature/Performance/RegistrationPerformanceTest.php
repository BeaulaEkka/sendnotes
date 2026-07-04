<?php

use Illuminate\Support\Facades\DB;
use Livewire\Volt\Volt;

test('registration email validation skips expensive rules for oversized payload', function () {
    // 1MB email payload to test impact of early bail-out
    $massiveEmail = str_repeat('a', 1000000).'@example.com';

    DB::enableQueryLog();

    $startTime = microtime(true);

    Volt::test('pages.auth.register')
        ->set('name', 'Test User')
        ->set('email', $massiveEmail)
        ->set('password', 'password')
        ->set('password_confirmation', 'password')
        ->call('register')
        ->assertHasErrors(['email' => 'max']);

    $endTime = microtime(true);
    $executionTime = $endTime - $startTime;

    $queries = DB::getQueryLog();

    // Ensure no database queries were made to the users table for email uniqueness
    $uniqueQueries = collect($queries)->filter(function ($query) {
        return str_contains($query['query'], 'users') && str_contains($query['query'], 'email');
    });

    expect($uniqueQueries->count())->toBe(0);

    // Document execution time for comparison
    // Placing max:255 before lowercase/email is expected to reduce this further.
    // PHP's strtolower and regex on 1MB can take measurable time.
    // Theoretical improvement: skipping O(N) string operations.
});
