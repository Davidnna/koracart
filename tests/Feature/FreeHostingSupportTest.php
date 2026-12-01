<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class FreeHostingSupportTest extends TestCase
{
    public function test_reservation_expiry_is_triggered_on_application_traffic(): void
    {
        Artisan::shouldReceive('call')->once()->with('koracart:expire-reservations')->andReturn(0);

        $this->get(route('storefront.home'))->assertOk();
    }

    public function test_reservation_expiry_is_not_run_again_within_five_minutes(): void
    {
        Artisan::shouldReceive('call')->once()->with('koracart:expire-reservations')->andReturn(0);

        $this->get(route('storefront.home'))->assertOk();
        $this->get(route('storefront.products'))->assertOk();
    }
}
