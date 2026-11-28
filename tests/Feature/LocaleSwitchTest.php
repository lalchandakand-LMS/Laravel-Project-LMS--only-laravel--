<?php

namespace Tests\Feature;

use App\Http\Middleware\HandleSeoRedirects;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LocaleSwitchTest extends TestCase
{
    public function test_bangla_is_the_default_locale_when_no_language_is_selected(): void
    {
        Route::middleware('web')->get('/__test/default-locale', fn () => response(app()->getLocale()));

        $this->get('/__test/default-locale')->assertOk()->assertSeeText('bn');
        $this->assertSame('অনলাইন কোর্স', __('Online Course'));
    }

    public function test_selected_locale_is_applied_on_the_next_web_request(): void
    {
        Route::middleware('web')->get('/__test/current-locale', fn () => response(app()->getLocale()));

        $this->get('/language/bn')->assertRedirect();

        $this->get('/__test/current-locale')->assertOk()->assertSeeText('bn');
    }

    public function test_unsupported_locale_cannot_be_selected(): void
    {
        $this->withoutMiddleware(HandleSeoRedirects::class);

        $this->get('/language/fr')->assertNotFound();
    }
}
