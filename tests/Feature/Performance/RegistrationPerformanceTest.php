<?php

use Illuminate\Support\Facades\DB;
use Livewire\Volt\Volt;

test('registration email validation order is optimized', function () {
    // We want to verify that for a long string, the unique check is NOT executed.
    $longEmail = str_repeat('a', 256).'@example.com';

    DB::enableQueryLog();

    Volt::test('pages.auth.register')
        ->set('name', 'Test User')
        ->set('email', $longEmail)
        ->set('password', 'password')
        ->set('password_confirmation', 'password')
        ->call('register')
        ->assertHasErrors(['email' => 'max']);

    $queries = DB::getQueryLog();

    // If max:255 is before unique, no query should be made to the users table for the email.
    $userQueries = collect($queries)->filter(function ($query) {
        return str_contains($query['query'], 'select count(*) as aggregate from "users"');
    });

    expect($userQueries)->toBeEmpty();
});

test('registration succeeds with valid data', function () {
    Volt::test('pages.auth.register')
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->set('password', 'password')
        ->set('password_confirmation', 'password')
        ->call('register')
        ->assertHasNoErrors()
        ->assertRedirect('/dashboard');

    $this->assertDatabaseHas('users', [
        'name' => 'Test User',
        'email' => 'test@example.com',
    ]);
});
