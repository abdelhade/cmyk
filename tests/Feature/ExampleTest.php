<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_the_prd_page_returns_a_successful_response(): void
    {
        $response = $this->get('/prd');

        $response->assertStatus(200);
    }

    public function test_the_srs_page_returns_a_successful_response(): void
    {
        $response = $this->get('/srs');

        $response->assertStatus(200);
    }

    public function test_the_workflow_page_returns_a_successful_response(): void
    {
        $response = $this->get('/workflow');

        $response->assertStatus(200);
    }
}
