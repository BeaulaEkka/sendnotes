<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Livewire\Volt\Volt;

test('update password avoids expensive validation when confirmation fails', function () {
    $user = User::factory()->create([
        'password' => Hash::make('password123'),
    ]);

    $this->actingAs($user);

    // Using a class to share the called state since anonymous classes can't easily capture by reference in PHP versions we might be on
    $tracker = new class
    {
        public $called = false;
    };

    // Store original defaults
    $originalDefaults = Password::defaults(function () {
        return Password::min(8);
    });

    // Set a custom default password rule that tracks if it was called
    Password::defaults(function () use ($tracker) {
        return new class($tracker) extends Password
        {
            private $tracker;

            public function __construct($tracker)
            {
                parent::__construct(8);
                $this->tracker = $tracker;
            }

            public function passes($attribute, $value)
            {
                $this->tracker->called = true;

                return parent::passes($attribute, $value);
            }
        };
    });

    try {
        Volt::test('profile.update-password-form')
            ->set('current_password', 'password123')
            ->set('password', 'new-password')
            ->set('password_confirmation', 'different-password')
            ->call('updatePassword');
    } catch (\Illuminate\Validation\ValidationException $e) {
        // Expected
    } finally {
        // Restore original defaults
        Password::defaults($originalDefaults);
    }

    expect($tracker->called)->toBeFalse();
});
