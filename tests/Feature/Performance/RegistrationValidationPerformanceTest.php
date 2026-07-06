<?php

use Illuminate\Support\Facades\DB;
use Livewire\Volt\Volt;

test('registration validation behavior with bail on oversized email', function () {
    DB::enableQueryLog();

    try {
        Volt::test('pages.auth.register')
            ->set('email', str_repeat('a', 256).'@example.com') // oversized, fails 'max:255'
            ->call('register');
    } catch (\Illuminate\Validation\ValidationException $e) {
    }

    $queries = DB::getQueryLog();
    $uniqueQueries = array_filter($queries, function ($query) {
        return str_contains($query['query'], 'select count(*)');
    });

    // Should be 0 because 'max:255' failed and 'bail' is used, skipping 'unique' check.
    expect(count($uniqueQueries))->toBe(0);
});
