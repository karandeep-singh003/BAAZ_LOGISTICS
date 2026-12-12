<?php

namespace Tests;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/** Every feature test runs against the full demo dataset (seeded once, rolled back per test). */
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function admin(): User
    {
        return User::where('email', 'admin@baazlogistics.in')->firstOrFail();
    }

    protected function demoCustomer(): User
    {
        return User::where('email', 'demo@baazlogistics.in')->firstOrFail();
    }

    protected function otherCustomer(): Customer
    {
        return Customer::where('code', 'BZC00004')->firstOrFail();
    }

    /** Valid public-form payload helpers: timing trap needs a start time in the past. */
    protected function formStart(): array
    {
        return ['_t' => time() - 30, 'website' => '', 'consent' => '1'];
    }
}
