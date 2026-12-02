<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('tet');
        session()->forget('locale');
        try {
            \App\Models\User::query()->update(['locale' => 'tet']);
        } catch (\Throwable $e) {}
    }
}
