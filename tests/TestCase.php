<?php

namespace Tests;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Request;
use Illuminate\Testing\TestResponse;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // finished pages are cached on disk; the tests use their own folder so they never touch the site's cache
        config(['nz.pagecache_dir' => storage_path('framework/testing-pagecache')]);
    }

    /**
     * GET a page exactly as typed. The saved pages live at addresses with a trailing slash, and $this->get() strips it
     * (which the site would answer with a redirect), so the request is built by hand.
     */
    protected function page(string $path, string $host = 'localhost', array $headers = []): TestResponse
    {
        $request = Request::create('http://'.$host.$path, 'GET', [], [], [], array_merge(['HTTP_HOST' => $host], $headers));
        $response = $this->app->make(Kernel::class)->handle($request);

        return TestResponse::fromBaseResponse($response, $request);
    }
}
