<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Volt\Volt;

test('password update bails after confirmation failure', function () {
    $user = User::factory()->create([
        'password' => Hash::make('password123'),
    ]);

    $this->actingAs($user);

    // We set a password that is too short (fails Password::defaults)
    // AND doesn't match confirmation (fails confirmed).
    // Because 'confirmed' is now before Password::defaults() and we have 'bail',
    // it should only report the confirmation error.

    $component = Volt::test('profile.update-password-form')
        ->set('current_password', 'password123')
        ->set('password', 'short')
        ->set('password_confirmation', 'mismatch')
        ->call('updatePassword');

    $component->assertHasErrors(['password' => 'confirmed']);

    // Check that it DOES NOT have the error from Password::defaults()
    // By default Password::defaults() requires 8 chars.
    $errors = $component->errors()->get('password');

    // It should only have 1 error message.
    expect(count($errors))->toBe(1);
    expect($errors[0])->toContain('confirmation');
});

test('forgot password bails on invalid email format', function () {
    // If I had a rule after email that was expensive, I'd check it here.
    // For now, let's just ensure it has exactly one error when multiple could apply.
    // 'email' and 'max:255'.

    $component = Volt::test('pages.auth.forgot-password')
        ->set('email', 'not-an-email'.str_repeat('a', 300))
        ->call('sendPasswordResetLink');

    $errors = $component->errors()->get('email');
    expect(count($errors))->toBe(1);
});
