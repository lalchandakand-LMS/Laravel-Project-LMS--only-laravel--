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

    public function test_role_dashboard_labels_have_bengali_translations(): void
    {
        $this->assertSame('শিক্ষক', __('Teacher'));
        $this->assertSame('অভিভাবক', __('Guardian'));
        $this->assertSame('শাখা ব্যবস্থাপক', __('Branch Manager'));
        $this->assertSame('আমার শিক্ষার্থী', __('My students'));
        $this->assertSame('শাখার শিক্ষার্থী', __('Branch students'));
        $this->assertSame('শিক্ষার্থী যোগ করুন', __('Add Student'));
        $this->assertSame('ব্যবহারকারী', __('Users'));
        $this->assertSame('কোর্সসমূহ', __('Courses'));
        $this->assertSame('ব্যাচসমূহ', __('Batches'));
        $this->assertSame('সবার জন্য, সর্বত্র মানসম্মত শিক্ষা।', __('Quality education for everyone, everywhere.'));
        $this->assertSame('গুরুত্বপূর্ণ লিংক', __('Links'));
        $this->assertSame('যেভাবে পেমেন্ট করবেন', __('Pay With'));
        $this->assertSame('শিগগিরই আসছে', __('Coming soon'));
        $this->assertSame('ইংরেজি কোর্স, স্পোকেন ইংলিশ ও গ্রামার', __('English Courses, Spoken English & Grammar'));
        $this->assertSame('ফ্ল্যাশ সেল', __('FLASH SALE'));
        $this->assertSame('প্রশ্ন ব্যাংক', __('Question Bank'));
        $this->assertSame('অর্ডার', __('Orders'));
        $this->assertSame('হোমপেজ স্লাইডার', __('Home page slider'));
        $this->assertSame('মোবাইল নম্বর যাচাই', __('Mobile number verification'));
        $this->assertSame('যোগাযোগ', __('Communication'));
        $this->assertSame('স্বাগতম!', __('Welcome back!'));
    }

    public function test_selected_locale_is_applied_on_the_next_web_request(): void
    {
        Route::middleware('web')->get('/__test/current-locale', fn () => response(app()->getLocale()));

        $this->get('/language/en')->assertRedirect();

        $this->get('/__test/current-locale')->assertOk()->assertSeeText('en');
    }

    public function test_unsupported_locale_cannot_be_selected(): void
    {
        $this->withoutMiddleware(HandleSeoRedirects::class);

        $this->get('/language/fr')->assertNotFound();
    }
}
