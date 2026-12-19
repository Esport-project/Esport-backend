<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiDocsTest extends TestCase
{
    public function test_docs_are_forbidden_in_production_without_public_flag(): void
    {
        $this->app['env'] = 'production';
        config(['scramble.public' => false]);

        $this->get('/docs/api')->assertForbidden();
    }

    public function test_docs_are_available_in_production_with_public_flag(): void
    {
        $this->app['env'] = 'production';
        config(['scramble.public' => true]);

        $this->get('/docs/api')->assertOk();

        $this->getJson('/docs/api.json')
            ->assertOk()
            ->assertJsonStructure(['openapi', 'info' => ['title', 'version'], 'paths']);
    }

    public function test_docs_are_available_locally_without_flag(): void
    {
        $this->app['env'] = 'local';
        config(['scramble.public' => false]);

        $this->get('/docs/api')->assertOk();
    }
}