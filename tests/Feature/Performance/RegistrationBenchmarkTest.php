<?php

namespace Tests\Feature\Performance;

use Livewire\Volt\Volt;
use Tests\TestCase;

class RegistrationBenchmarkTest extends TestCase
{
    /** @test */
    public function benchmark_registration_validation_with_oversized_email()
    {
        // 1MB email address
        $largeEmail = str_repeat('a', 1024 * 1024).'@example.com';

        $start = microtime(true);

        for ($i = 0; $i < 100; $i++) {
            try {
                Volt::test('pages.auth.register')
                    ->set('email', $largeEmail)
                    ->call('register');
            } catch (\Illuminate\Validation\ValidationException $e) {
                // Expected
            }
        }

        $end = microtime(true);
        $duration = $end - $start;

        echo "\nValidation duration for 100 iterations with 1MB email: ".number_format($duration, 4)."s\n";

        $this->assertTrue(true);
    }
}
