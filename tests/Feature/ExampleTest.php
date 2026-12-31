<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_root_url_redirects_permanently_to_the_default_locale(): void
    {
        $response = $this->get('/');

        $response
            ->assertStatus(301)
            ->assertRedirect('/en');
    }
}
