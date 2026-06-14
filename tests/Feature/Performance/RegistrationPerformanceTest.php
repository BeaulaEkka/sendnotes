<?php

use Illuminate\Support\Facades\DB;
use Livewire\Volt\Volt;

test('registration validation behavior with bail and max length', function () {
    DB::enableQueryLog();

    try {
        Volt::test('pages.auth.register')
            ->set('email', str_repeat('a', 256).'@example.com') // too long
            ->call('register');
    } catch (\Illuminate\Validation\ValidationException $e) {
    }

    $queries = DB::getQueryLog();
    $uniqueQueries = array_filter($queries, function ($query) {
        return str_contains($query['query'], 'select count(*)');
    });

    // If max:255 is before unique, no DB query should happen for oversized email.
    expect(count($uniqueQueries))->toBe(0);
});
