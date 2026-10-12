<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Sanctum RequestGuard meng-cache user per guard instance. Dalam satu test
     * method, App instance (dan AuthManager) dipakai lintas beberapa call — token
     * kedua bisa "mewarisi" user dari request sebelumnya sehingga guard permission
     * salah. Flush guard sesudah setiap call: aman untuk actingAs (yang di-set
     * sebelum call), dan request berikutnya resolve ulang dari Bearer token.
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $response = parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);

        $this->app['auth']->forgetGuards();

        return $response;
    }
}
