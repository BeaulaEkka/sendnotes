<?php

use Illuminate\Support\Facades\DB;
use Livewire\Volt\Volt;

test('registration email validation skips expensive rules on oversized payload', function () {
    DB::enableQueryLog();

    try {
        Volt::test('pages.auth.register')
            ->set('email', str_repeat('a', 300).'@example.com') // Fails max:255
            ->call('register');
    } catch (\Illuminate\Validation\ValidationException $e) {
    }

    $queries = DB::getQueryLog();
    $uniqueQueries = array_filter($queries, function ($query) {
        return str_contains($query['query'], 'select count(*)');
    });

    // Should be 0 because max:255 fails and 'bail' stops further validation, including unique check.
    expect(count($uniqueQueries))->toBe(0);
});

test('registration email validation still works for valid email', function () {
    Volt::test('pages.auth.register')
        ->set('name', 'Test User')
        ->set('email', 'new@example.com')
        ->set('password', 'password')
        ->set('password_confirmation', 'password')
        ->call('register')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('users', ['email' => 'new@example.com']);
});
