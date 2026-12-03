<?php

use App\Models\Avatar;
use App\Models\Interest;
use App\Models\ProductOnboardingSetting;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('local'));

test('a member changes discovery filters from account settings by keyboard on mobile', function (string $locale) {
    $member = User::factory()->withProfile()->create(['locale' => $locale]);
    $member->profile->update(['is_cast_member' => true]);
    $interest = Interest::factory()->create();
    $member->profile->interests()->attach($interest);
    $eligible = User::factory()->withProfile()->create();
    $eligible->profile->interests()->attach($interest);
    $eligible->profile->update(['is_cast_member' => true]);
    User::factory()->withProfile()->create()->profile->interests()->attach($interest);
    foreach (Avatar::all() as $avatar) {
        Storage::disk('local')->put($avatar->image_path, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIHWP4z8DwHwAFgAI/ScL8WQAAAABJRU5ErkJggg==',
        ));
    }
    $this->actingAs($member);

    $minSelector = '[role="slider"][aria-label="'.__('account.settings.discovery.min_age', [], $locale).'"]';
    $maxSelector = '[role="slider"][aria-label="'.__('account.settings.discovery.max_age', [], $locale).'"]';
    $page = visit('/settings/account')->on()->mobile();
    $page->assertSee(__('account.settings.discovery.title', [], $locale))
        ->assertAttribute($minSelector, 'aria-valuenow', '20')
        ->assertAttribute($maxSelector, 'aria-valuenow', '30')
        ->keys($minSelector, 'ArrowRight')
        ->keys($maxSelector, 'ArrowLeft')
        ->fill('min_common_interests', '1')
        ->keys('#cast_members_only', 'Space')
        ->press('[data-test="save-discovery-preferences"]')
        ->assertSee(__('account.settings.discovery.saved', [], $locale));

    expect($member->fresh()->discoveryPreferences())->toBe([
        'min_age' => 21, 'max_age' => 29, 'min_common_interests' => 1, 'cast_members_only' => true,
    ]);
    $page->refresh()
        ->assertAttribute($minSelector, 'aria-valuenow', '21')
        ->assertAttribute($maxSelector, 'aria-valuenow', '29')
        ->assertAttribute('#cast_members_only', 'aria-checked', 'true')
        ->assertValue('[name="min_common_interests"]', '1')
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth', true)
        ->assertNoJavaScriptErrors()
        ->screenshotElement('[aria-labelledby="discovery-preferences-title"]', filename: "discovery-preferences-{$locale}");

    $page = visit('/discover')->on()->mobile();
    $page->assertPresent('[data-test="discovery-card-stack-item"]')
        ->assertScript('document.querySelectorAll("[data-test=discovery-card-stack-item]").length', 1)
        ->click('a[href="/settings/account#discovery-preferences-title"]')
        ->assertPathIs('/settings/account')
        ->fill('min_common_interests', '2')
        ->press('[data-test="save-discovery-preferences"]')
        ->assertSee(__('account.settings.discovery.saved', [], $locale));

    visit('/discover')->on()->mobile()
        ->assertSee(__('discovery.page.empty_title', [], $locale))
        ->assertSee(__('discovery.page.empty_description', [], $locale))
        ->assertNoJavaScriptErrors();
})->with(['fr', 'en']);

test('only new cast members can opt into cast-only suggestions during profile onboarding', function (bool $isCastMember) {
    [$passAvatar, $likeAvatar] = Avatar::factory()->count(2)->create();
    ProductOnboardingSetting::query()->create([
        'id' => ProductOnboardingSetting::SINGLETON_ID,
        'pass_avatar_id' => $passAvatar->id,
        'like_avatar_id' => $likeAvatar->id,
    ]);
    foreach ([$passAvatar, $likeAvatar] as $avatar) {
        Storage::disk('local')->put($avatar->image_path, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIHWP4z8DwHwAFgAI/ScL8WQAAAABJRU5ErkJggg==',
        ));
    }
    $member = User::factory()->create();
    $this->actingAs($member);

    $page = visit('/profile/create')->on()->mobile()
        ->click('Suivant')
        ->fill('display_name', 'Camille');

    if ($isCastMember) {
        $page->click('label[for=is_cast_member]');
    }

    $page->click('Suivant')
        ->click('Souvent')
        ->click('Suivant');

    if ($isCastMember) {
        $page->assertAttribute('#cast_members_only', 'aria-checked', 'false')
            ->screenshotElement('#profile-discovery-preferences', filename: 'onboarding-cast-option-decochée')
            ->click('label[for=cast_members_only]')
            ->assertAttribute('#cast_members_only', 'aria-checked', 'true')
            ->screenshotElement('#profile-discovery-preferences', filename: 'onboarding-cast-option-cochée');
    } else {
        $page->click('#profile-discovery-preferences summary')
            ->assertNotPresent('#cast_members_only');
    }

    $page->press('Créer mon profil')
        ->assertPathIs('/onboarding')
        ->assertNoJavaScriptErrors();

    $member->refresh();
    expect($member->profile->is_cast_member)->toBe($isCastMember)
        ->and($member->discoveryPreferences()['cast_members_only'])->toBe($isCastMember)
        ->and($member->discovery_min_age)->toBeNull()
        ->and($member->discovery_max_age)->toBeNull();
})->with(['cast' => true, 'non-cast' => false]);
