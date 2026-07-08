<?php

namespace Tests\Feature\Performance;

use Illuminate\Support\Facades\DB;
use Livewire\Volt\Volt;
use Tests\TestCase;

class RegistrationPerformanceTest extends TestCase
{
    /** @test */
    public function registration_email_validation_bails_on_oversized_payload()
    {
        DB::enableQueryLog();

        // Create an oversized email (1MB)
        $oversizedEmail = str_repeat('a', 1024 * 1024).'@example.com';

        $start = microtime(true);

        try {
            Volt::test('pages.auth.register')
                ->set('name', 'Test User')
                ->set('email', $oversizedEmail)
                ->set('password', 'password')
                ->set('password_confirmation', 'password')
                ->call('register');
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Expected
        }

        $duration = microtime(true) - $start;

        $queries = DB::getQueryLog();

        $uniqueQueries = array_filter($queries, function ($query) {
            return str_contains($query['query'], 'select count(*)');
        });

        // Ensure no database unique check was performed
        $this->assertCount(0, $uniqueQueries, 'Database unique check should have been skipped due to bail on max:255');

        // Document duration for before/after comparison
        echo "\nValidation duration for 1MB email: ".number_format($duration, 4)."s\n";
    }

    /** @test */
    public function registration_validation_is_fast_for_normal_payload()
    {
        $start = microtime(true);

        try {
            Volt::test('pages.auth.register')
                ->set('name', 'Test User')
                ->set('email', 'test@example.com')
                ->set('password', 'password')
                ->set('password_confirmation', 'password')
                ->call('register');
        } catch (\Illuminate\Validation\ValidationException $e) {
        }

        $duration = microtime(true) - $start;

        $this->assertLessThan(0.5, $duration, 'Standard registration validation should be very fast');
    }
}
