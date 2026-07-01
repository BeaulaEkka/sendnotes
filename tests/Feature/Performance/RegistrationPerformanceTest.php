<?php

namespace Tests\Feature\Performance;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Volt\Volt;
use Tests\TestCase;

class RegistrationPerformanceTest extends TestCase
{
    /** @test */
    public function registration_validation_bails_on_oversized_email_before_database_query()
    {
        DB::enableQueryLog();

        try {
            Volt::test('pages.auth.register')
                ->set('name', 'Test User')
                ->set('email', str_repeat('a', 256) . '@example.com') // 268 chars, exceeds max:255
                ->set('password', 'password')
                ->set('password_confirmation', 'password')
                ->call('register');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('email', $e->errors());
        }

        $queries = DB::getQueryLog();

        $uniqueQueries = array_filter($queries, function ($query) {
            return str_contains($query['query'], 'select count(*) from "users" where "email" =');
        });

        // The 'unique' check should NOT have been performed because 'max:255' failed first and we have 'bail'.
        $this->assertCount(0, $uniqueQueries, 'Redundant unique check query was executed for oversized email.');
    }

    /** @test */
    public function registration_email_validation_rules_are_ordered_efficiently()
    {
        // We verify the order of rules by manually inspecting the validator if possible,
        // or by asserting that 'max' rule precedes 'lowercase' and 'email'.

        $component = Volt::test('pages.auth.register');

        // This is a bit of a hack since we can't easily peek into Livewire's internal validator,
        // but we can verify the order in the source file via reflection or simple string check
        // if we assume the code we just wrote is what's running.

        $viewPath = resource_path('views/livewire/pages/auth/register.blade.php');
        $content = file_get_contents($viewPath);

        $pattern = "/'max:255'.*?'lowercase'.*?'email'/s";
        $this->assertMatchesRegularExpression($pattern, $content, 'Validation rules for email are not ordered optimally.');
    }
}
