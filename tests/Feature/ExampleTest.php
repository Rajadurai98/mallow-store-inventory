<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_billing_pages_return_successful_responses(): void
    {
        $this->get('/')->assertStatus(200);
        $this->get('/billing')->assertStatus(200);
    }
}
