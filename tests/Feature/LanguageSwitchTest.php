<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LanguageSwitchTest extends TestCase
{
    use RefreshDatabase;

    public function test_switching_to_arabic_renders_the_site_in_rtl_with_translated_navigation(): void
    {
        $this->from(route('dashboard'))
            ->get(route('language.switch', 'ar'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('locale', 'ar');

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl"', false)
            ->assertSeeText('الطيور');
    }
}
