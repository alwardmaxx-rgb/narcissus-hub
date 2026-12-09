<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CodespaceUrlTest extends TestCase
{
    public function test_redirects_use_the_codespace_address_not_localhost(): void
    {
        config(['app.codespace_url' => 'https://demo-abc-8000.app.github.dev']);
        (new \App\Providers\AppServiceProvider($this->app))->boot();

        $this->get('/admin', ['Host' => 'localhost:8000'])
            ->assertRedirect('https://demo-abc-8000.app.github.dev/admin/login');

        URL::forceRootUrl(null);
        URL::forceScheme(null);
    }
}
