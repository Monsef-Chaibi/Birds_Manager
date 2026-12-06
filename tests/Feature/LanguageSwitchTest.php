<?php

namespace Tests\Feature;

use App\Models\Egg;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\AuthenticatesAsUser;
use Tests\TestCase;

class LanguageSwitchTest extends TestCase
{
    use AuthenticatesAsUser;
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

    public function test_egg_page_renders_arabic_filters_and_species_labels(): void
    {
        $this->withSession(['locale' => 'ar'])
            ->get(route('eggs.index'))
            ->assertOk()
            ->assertSeeText('ابحث عن البيض')
            ->assertSeeText('تفاصيل وضع البيض');

        $this->get(route('birds.index'))
            ->assertOk()
            ->assertSeeText('كناري');
    }

    public function test_validation_errors_use_arabic_messages_and_attribute_names(): void
    {
        $this->withSession(['locale' => 'ar'])
            ->from(route('birds.create'))
            ->post(route('birds.store'), [])
            ->assertSessionHasErrors(['species' => 'حقل النوع مطلوب.']);
    }

    public function test_egg_dates_use_arabic_day_month_year_order(): void
    {
        $egg = Egg::factory()->create([
            'laying_date' => '2026-12-04',
            'incubation_start_date' => '2026-12-04',
            'minimum_hatch_date' => '2026-12-17',
            'estimated_hatch_date' => '2026-12-18',
            'maximum_hatch_date' => '2026-12-18',
        ]);

        $this->withSession(['locale' => 'ar'])
            ->get(route('eggs.show', $egg))
            ->assertOk()
            ->assertSeeText('4 ديسمبر 2026');
    }
}
