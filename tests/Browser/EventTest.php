<?php

use App\Enums\EventRegistrationMode;
use App\Enums\EventRegistrationStatus;
use App\Enums\ProfileVisibility;
use App\Enums\SwipeDecision;
use App\Models\Block;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\GroupChat;
use App\Models\GroupChatMessage;
use App\Models\Swipe;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('local'));

test('manual and direct links open the same event panel over their workspace', function () {
    $organizer = eventBrowserMember('Alice');
    $event = Event::factory()->for($organizer, 'organizer')->create([
        'title' => 'Promenade du matin',
    ]);
    $this->actingAs($organizer);

    visit('/events')
        ->assertPresent('[data-test="discover-events"]')
        ->assertAttribute('[data-test="events-nav-discover"]', 'aria-current', 'page')
        ->assertPresent('[data-test="events-nav-mine"]')
        ->click("[data-test=\"event-link-{$event->id}\"]")
        ->assertPresent('[data-test="event-panel"]')
        ->assertPresent('[data-test="event-detail"]')
        ->assertPresent('[data-test="discover-events"]')
        ->assertPathIs("/events/{$event->id}")
        ->assertNoJavaScriptErrors();

    visit("/events/{$event->id}")
        ->assertPresent('[data-test="event-panel"]')
        ->assertPresent('[data-test="event-detail"]')
        ->assertPresent('[data-test="discover-events"]')
        ->assertNoJavaScriptErrors();

    visit("/events/{$event->id}?origin=mine")
        ->assertPresent('[data-test="event-panel"]')
        ->assertPresent('[data-test="event-detail"]')
        ->assertPresent('[data-test="mine-events"]')
        ->assertSee('Mes événements')
        ->assertNoJavaScriptErrors();
});

test('event workspace navigation is explicit and the whole event card opens its panel', function () {
    $organizer = eventBrowserMember('Alice');
    $event = Event::factory()->for($organizer, 'organizer')->create([
        'title' => 'Navigation évidente',
    ]);
    $this->actingAs($organizer);

    visit('/events')
        ->assertSee('Découvrir')
        ->click('[data-test="events-nav-mine"]')
        ->assertPathIs('/events/mine')
        ->assertAttribute('[data-test="events-nav-mine"]', 'aria-current', 'page')
        ->assertPresent("[data-event-card-link=\"event-card-link-{$event->id}\"]")
        ->assertScript(<<<JS
            (() => {
                const card = document.querySelector('[data-event-card-link="event-card-link-{$event->id}"]');
                return card?.tagName === 'A' && card.querySelector('button') === null;
            })()
            JS, true)
        ->click("[data-event-card-link=\"event-card-link-{$event->id}\"]")
        ->assertPresent('[data-test="event-detail"]')
        ->assertNoJavaScriptErrors();
});

test('event details use the shadcn drawer on mobile without a close icon and a dialog on desktop', function () {
    $organizer = eventBrowserMember('Alice');
    $event = Event::factory()->for($organizer, 'organizer')->create();
    $this->actingAs($organizer);

    $page = visit("/events/{$event->id}")->on()->mobile()
        ->assertAttribute('[data-test="event-panel"]', 'data-panel-mode', 'drawer')
        ->assertAttribute('[data-test="event-panel"]', 'data-slot', 'drawer-content')
        ->assertMissing('[data-test="event-panel"] [data-slot="drawer-close-icon"]')
        ->assertScript("getComputedStyle(document.querySelector('[data-test=event-panel]')).overflowY", 'hidden')
        ->assertNoJavaScriptErrors();

    $page->resize(1280, 800)
        ->assertAttribute('[data-test="event-panel"]', 'data-panel-mode', 'dialog')
        ->assertMissing('[data-test="event-panel"] [data-slot="dialog-close"]')
        ->assertNoJavaScriptErrors();
});

test('event discussion opens the full conversation page from the shared event detail', function () {
    $organizer = eventBrowserMember('Alice');
    $event = Event::factory()->for($organizer, 'organizer')->create(['title' => 'Discussion du groupe']);
    GroupChat::factory()->for($event)->create();
    $this->actingAs($organizer);

    visit("/events/{$event->id}?origin=mine")->resize(390, 700)
        ->click('[data-test="event-chat-open"]')
        ->assertPathIs("/events/{$event->id}/chat")
        ->assertPresent('[data-test="conversation-page"]')
        ->assertNotPresent('[data-test="member-bottom-navigation"]')
        ->assertMissing('[data-test="event-panel"]')
        ->assertPresent('[data-test="group-chat-back"]')
        ->assertPresent('#message-content')
        ->click('[data-test="group-chat-info"]')
        ->assertPresent('[data-test="event-detail"]')
        ->assertNotPresent('[data-test="member-bottom-navigation"]')
        ->back()->assertPathIs("/events/{$event->id}/chat")
        ->click('[data-test="group-chat-back"]')->assertPathIs("/events/{$event->id}")
        ->forward()->assertPathIs("/events/{$event->id}/chat")
        ->assertNotPresent('[data-test="member-bottom-navigation"]')
        ->assertScript("getComputedStyle(document.querySelector('[data-test=member-shell-content]')).paddingBottom", '0px')
        ->assertNoJavaScriptErrors();
});

test('event discussion likes another member message by double tap without zooming', function () {
    $organizer = eventBrowserMember('Alice');
    $participant = eventBrowserMember('Basile');
    $event = Event::factory()->for($organizer, 'organizer')->create();
    $chat = GroupChat::factory()->for($event)->create();
    EventRegistration::factory()->for($event)->for($participant)->accepted()->create();
    $message = GroupChatMessage::factory()->for($chat)->for($participant, 'author')->create();
    GroupChatMessage::factory()->for($chat)->for($organizer, 'author')->create();
    $this->actingAs($organizer);

    $page = visit("/events/{$event->id}/chat")->resize(390, 700)
        ->assertPresent('[data-test="message-like"]')
        ->assertScript("document.querySelectorAll('[data-test=message-like]').length", 1)
        ->assertScript("getComputedStyle(document.querySelector('[data-test=message-like]')).clipPath", 'inset(50%)');

    $defaultPrevented = $page->script(<<<'JS'
        (() => {
            const message = document.querySelector('[data-test="message-bubble"]');
            message.dispatchEvent(new TouchEvent('touchend', { bubbles: true, cancelable: true }));
            const secondTap = new TouchEvent('touchend', { bubbles: true, cancelable: true });
            message.dispatchEvent(secondTap);

            return secondTap.defaultPrevented;
        })()
    JS);

    expect($defaultPrevented)->toBeTrue();
    $page->assertPresent('[data-test="message-like"][aria-pressed="true"]')
        ->assertSeeIn('[data-test="message-like"]', '1')
        ->assertNoJavaScriptErrors();

    $this->assertDatabaseHas('group_chat_message_reactions', [
        'group_chat_message_id' => $message->id,
        'user_id' => $organizer->id,
    ]);
});

test('my events separates roles and keeps event details legible in dark theme', function () {
    $member = eventBrowserMember('Alice');
    $otherOrganizer = eventBrowserMember('Basile');
    $organized = Event::factory()->for($member, 'organizer')->create([
        'title' => 'Événement organisé',
    ]);
    $participating = Event::factory()->for($otherOrganizer, 'organizer')->create([
        'title' => 'Événement rejoint',
    ]);
    EventRegistration::factory()
        ->for($participating)
        ->for($member)
        ->accepted()
        ->create();
    $this->actingAs($member);

    $page = visit('/events/mine')
        ->assertPresent('[data-test="organized-events"]')
        ->assertPresent('[data-test="participating-events"]')
        ->assertPresent('[data-test="event-role-organizer"]')
        ->assertPresent('[data-test="event-role-participant"]')
        ->assertSee('J’organise')
        ->assertSee('Je participe');

    $page->script("localStorage.setItem('appearance', 'dark')");
    $page->navigate("/events/{$organized->id}?origin=mine")
        ->assertScript("document.documentElement.classList.contains('dark')", true)
        ->assertPresent('[data-test="event-detail-title"]')
        ->assertPresent('[data-test="event-detail-description"]')
        ->assertPresent('[data-test="event-private-location"]')
        ->assertScript(<<<'JS'
            (() => {
                const selectors = [
                    '[data-test="event-detail-title"]',
                    '[data-test="event-detail-description"]',
                    '[data-test="event-private-location"]',
                ];
                const channel = (value) => {
                    value /= 255;
                    return value <= 0.03928 ? value / 12.92 : Math.pow((value + 0.055) / 1.055, 2.4);
                };
                const luminance = (color) => {
                    const values = color.match(/[\d.]+/g).slice(0, 3).map(Number);
                    return 0.2126 * channel(values[0]) + 0.7152 * channel(values[1]) + 0.0722 * channel(values[2]);
                };
                return selectors.every((selector) => {
                    const element = document.querySelector(selector);
                    const style = getComputedStyle(element);
                    const foreground = luminance(style.color);
                    let backgroundElement = element;
                    let background = style.backgroundColor;
                    while (backgroundElement.parentElement && background === 'rgba(0, 0, 0, 0)') {
                        backgroundElement = backgroundElement.parentElement;
                        background = getComputedStyle(backgroundElement).backgroundColor;
                    }
                    const backgroundLuminance = luminance(background);
                    const lighter = Math.max(foreground, backgroundLuminance);
                    const darker = Math.min(foreground, backgroundLuminance);
                    return (lighter + 0.05) / (darker + 0.05) >= 4.5;
                });
            })()
            JS, true)
        ->assertNoJavaScriptErrors();
});

test('participant avatar stack stays within the mobile viewport and opens profiles', function () {
    $organizer = eventBrowserMember(str_repeat('AliceSansEspace', 5));
    $viewer = eventBrowserMember('Basile');
    $second = eventBrowserMember('Camille');
    $third = eventBrowserMember('Dorian');
    $event = Event::factory()->for($organizer, 'organizer')->create([
        'title' => 'Sortie à quatre',
        'capacity' => 6,
    ]);

    foreach ([$viewer, $second, $third] as $participant) {
        EventRegistration::factory()
            ->for($event)
            ->for($participant)
            ->accepted()
            ->create();
    }

    $this->actingAs($viewer);

    $page = visit('/events/mine')->on()->mobile()
        ->click("[data-test=\"event-link-{$event->id}\"]");
    $page->resize(320, 700);
    $page
        ->assertCount('[data-test="participant-stack-avatar"]', 3)
        ->assertScript(<<<'JS'
            Array.from(document.querySelectorAll('[data-test="participant-stack-avatar"]')).every(
                (avatar) => getComputedStyle(avatar).backgroundImage.includes('linear-gradient'),
            )
            JS, true)
        ->assertSee('+1')
        ->click('[data-test="participant-stack-trigger"]')
        ->assertPathIs("/events/{$event->id}/participants")
        ->assertPresent('[data-test="event-panel"]')
        ->assertCount('[data-test="participant-row"]', 4)
        ->assertSee('Moi')
        ->assertPresent("[data-test=\"participant-self-{$viewer->id}\"]")
        ->assertPresent("[data-test=\"participant-organizer-{$organizer->id}\"]")
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth', true)
        ->assertMissing('[data-test^="participant-like-"]')
        ->assertMissing('[data-test^="participant-discuss-"]')
        ->click("[data-test=\"participant-link-{$organizer->id}\"]")
        ->assertPresent('[data-test="event-panel"]')
        ->assertPresent('[data-test="event-participant-profile"]')
        ->assertPresent('[data-test="profile-presentation"]')
        ->assertPresent('[data-test="like-member"]')
        ->assertMissing('[data-test="event-panel-header"]')
        ->assertScript(<<<'JS'
            (() => {
                const back = document.querySelector('[data-test="participant-profile-back"]');
                const panel = document.querySelector('[data-test="event-panel"]');
                const profile = panel.querySelector('[data-test="profile-presentation"]');
                const backLayer = back.parentElement.parentElement;
                return back.getBoundingClientRect().left - panel.getBoundingClientRect().left <= 32
                    && back.getBoundingClientRect().top - panel.getBoundingClientRect().top <= 80
                    && getComputedStyle(backLayer).position === 'absolute'
                    && getComputedStyle(panel).overflow === 'hidden'
                    && profile.getBoundingClientRect().top - panel.getBoundingClientRect().top <= 8
                    && getComputedStyle(profile).borderTopWidth === '0px';
            })()
            JS, true);

    $page->back()
        ->assertPathIs("/events/{$event->id}/participants")
        ->assertPresent('[data-test="participant-list"]')
        ->assertCount('[data-test="participant-row"]', 4)
        ->back()
        ->assertPathIs("/events/{$event->id}")
        ->assertPresent('[data-test="event-detail"]')
        ->back()
        ->assertPathIs('/events/mine')
        ->assertPresent('[data-test="mine-events"]')
        ->assertMissing('[data-test="event-panel"]')
        ->assertNoJavaScriptErrors();
});

test('blocking a participant from the event profile returns to the event workspace without a 404', function () {
    $organizer = eventBrowserMember('Alice');
    $viewer = eventBrowserMember('Basile');
    $participant = eventBrowserMember('Camille');
    $event = Event::factory()->for($organizer, 'organizer')->create([
        'title' => 'Événement toujours visible',
    ]);
    foreach ([$viewer, $participant] as $member) {
        EventRegistration::factory()->for($event)->for($member)->accepted()->create();
    }
    $this->actingAs($viewer);

    visit("/events/{$event->id}/participants/{$participant->id}?origin=mine")
        ->click('[data-test="block-member-trigger"]')
        ->click('[data-test="confirm-block-member"]')
        ->assertPathIs('/events/mine')
        ->assertPresent('[data-test="mine-events"]')
        ->assertSee('Événement toujours visible')
        ->assertMissing('[data-test="event-panel"]')
        ->assertNoJavaScriptErrors();
});

test('blocking the organizer while viewing their event removes the registration and event from the workspace', function () {
    $organizer = eventBrowserMember('Alice');
    $viewer = eventBrowserMember('Basile');
    $event = Event::factory()->for($organizer, 'organizer')->create([
        'title' => 'Événement de l’organisateur bloqué',
    ]);
    EventRegistration::factory()->for($event)->for($viewer)->accepted()->create();
    $this->actingAs($viewer);

    visit("/events/{$event->id}/participants/{$organizer->id}?origin=mine")
        ->click('[data-test="block-member-trigger"]')
        ->click('[data-test="confirm-block-member"]')
        ->assertPathIs('/events/mine')
        ->assertDontSee('Événement de l’organisateur bloqué')
        ->assertMissing('[data-test="event-panel"]')
        ->assertNoJavaScriptErrors();
});

test('participant rows only open profiles and a blocked profile is redacted until unblocked', function () {
    $organizer = eventBrowserMember('Alice');
    $viewer = eventBrowserMember('Basile');
    $blocked = eventBrowserMember('Camille');
    $event = Event::factory()->for($organizer, 'organizer')->create();
    foreach ([$viewer, $blocked] as $participant) {
        EventRegistration::factory()->for($event)->for($participant)->accepted()->create();
    }
    Block::factory()->create([
        'blocker_user_id' => $viewer->id,
        'blocked_user_id' => $blocked->id,
    ]);
    $this->actingAs($viewer);

    visit("/events/{$event->id}/participants?origin=mine")
        ->assertSee('Utilisateur bloqué')
        ->assertPresent("[data-test=\"participant-blocked-{$blocked->id}\"]")
        ->assertPresent("[data-test=\"participant-link-{$blocked->id}\"]")
        ->assertMissing('[data-test^="participant-like-"]')
        ->assertMissing('[data-test^="participant-discuss-"]')
        ->assertMissing('[data-test^="participant-unblock-"]')
        ->click("[data-test=\"participant-link-{$blocked->id}\"]")
        ->assertPresent('[data-test="blocked-participant-profile"]')
        ->assertSee('Utilisateur bloqué')
        ->assertDontSee('Camille')
        ->assertPresent('[data-test="unblock-member"]')
        ->click('[data-test="unblock-member"]')
        ->assertSee('Camille')
        ->assertMissing('[data-test="blocked-participant-profile"]')
        ->assertNoJavaScriptErrors();
});

test('the compact participant stack uses the blocked profile icon and a grey background', function () {
    $organizer = eventBrowserMember('Alice');
    $viewer = eventBrowserMember('Basile');
    $blocked = eventBrowserMember('Camille');
    $event = Event::factory()->for($organizer, 'organizer')->create();
    foreach ([$viewer, $blocked] as $participant) {
        EventRegistration::factory()->for($event)->for($participant)->accepted()->create();
    }
    Block::factory()->create([
        'blocker_user_id' => $viewer->id,
        'blocked_user_id' => $blocked->id,
    ]);
    $this->actingAs($viewer);

    visit("/events/{$event->id}?origin=mine")
        ->assertPresent("[data-test-blocked=\"participant-stack-blocked-{$blocked->id}\"]")
        ->assertScript(<<<JS
            (() => {
                const blocked = document.querySelector('[data-test-blocked="participant-stack-blocked-{$blocked->id}"]');
                return blocked.querySelector('svg') !== null
                    && getComputedStyle(blocked).backgroundColor !== 'rgba(0, 0, 0, 0)';
            })()
            JS, true)
        ->assertNoJavaScriptErrors();
});

test('a reciprocal participant like keeps the event profile open', function () {
    $organizer = eventBrowserMember('Alice');
    $viewer = eventBrowserMember('Basile');
    $event = Event::factory()->for($organizer, 'organizer')->create();
    EventRegistration::factory()->for($event)->for($viewer)->accepted()->create();
    Swipe::factory()->create([
        'actor_user_id' => $organizer->id,
        'target_user_id' => $viewer->id,
        'decision' => SwipeDecision::Like,
    ]);
    $this->actingAs($viewer);

    visit("/events/{$event->id}/participants/{$organizer->id}?origin=mine")
        ->click('[data-test="like-member"]')
        ->assertPathIs("/events/{$event->id}/participants/{$organizer->id}")
        ->assertPresent('[data-test="event-participant-profile"]')
        ->assertSee('Vos univers se croisent')
        ->assertNoJavaScriptErrors();
});

test('an unavailable participant profile falls back inside the participant panel', function () {
    $organizer = eventBrowserMember('Alice');
    $viewer = eventBrowserMember('Basile');
    $event = Event::factory()->for($organizer, 'organizer')->create();
    EventRegistration::factory()->for($event)->for($viewer)->accepted()->create();
    $this->actingAs($viewer);

    $page = visit("/events/{$event->id}/participants?origin=mine");
    $organizer->profile?->update(['visibility' => ProfileVisibility::Hidden]);

    $page->click("[data-test=\"participant-link-{$organizer->id}\"]")
        ->assertPathIs("/events/{$event->id}/participants")
        ->assertPresent('[data-test="participant-list"]')
        ->assertSee('Ce profil n’est plus disponible')
        ->assertNoJavaScriptErrors();
});

test('a full event stays private in discovery but available to its organizer and accepted member', function () {
    $organizer = eventBrowserMember('Alice');
    $accepted = eventBrowserMember('Basile');
    $pending = eventBrowserMember('Camille');
    $outsider = eventBrowserMember('Dorian');
    $event = Event::factory()->for($organizer, 'organizer')->create([
        'title' => 'Complet entre amis',
        'capacity' => 2,
    ]);
    EventRegistration::factory()
        ->for($event)
        ->for($accepted)
        ->accepted()
        ->create();
    EventRegistration::factory()->for($event)->for($pending)->create();

    $this->actingAs($outsider);
    visit('/events')
        ->assertDontSee('Complet entre amis')
        ->assertNoJavaScriptErrors();

    $this->actingAs($organizer);
    visit('/events/mine')
        ->assertSee('Complet entre amis')
        ->click("[data-test=\"event-link-{$event->id}\"]")
        ->assertPresent('[data-test="event-private-location"]');

    $this->actingAs($accepted);
    visit('/events/mine')
        ->assertSee('Complet entre amis')
        ->click("[data-test=\"event-link-{$event->id}\"]")
        ->assertPresent('[data-test="participant-stack-trigger"]');

    $this->actingAs($pending);
    visit("/events/{$event->id}")
        ->assertSee('Le lieu précis et les participants sont visibles uniquement après acceptation.')
        ->assertMissing('[data-test="participant-stack-trigger"]')
        ->assertNoJavaScriptErrors();
});

test('an organizer creates an automatic event and a member joins then withdraws', function () {
    $organizer = eventBrowserMember('Alice');
    $member = eventBrowserMember('Basile');
    $this->actingAs($organizer);

    visit('/events')
        ->click('[data-test="event-create"]')
        ->assertPresent('[data-test="discover-events"]')
        ->assertPresent('[data-test="event-panel"]')
        ->fill('title', 'Matinée attractions')
        ->fill('description', 'Un moment amical entre fans.')
        ->fill('general_location', 'Disneyland Park')
        ->fill('detailed_location', 'Sous l’horloge de Main Street')
        ->fill('starts_at', now('Europe/Paris')->addDays(4)->format('Y-m-d\TH:i'))
        ->fill('capacity', '3')
        ->select('registration_mode', 'automatic')
        ->click('[data-test="event-submit"]')
        ->assertPresent('[data-test="discover-events"]')
        ->assertPresent('[data-test="event-detail"]')
        ->assertSee('Matinée attractions')
        ->assertSee('Sous l’horloge de Main Street')
        ->assertNoJavaScriptErrors();

    $event = Event::query()->where('title', 'Matinée attractions')->firstOrFail();
    $this->actingAs($member);

    $page = visit("/events/{$event->id}")->on()->mobile()
        ->assertDontSee('Sous l’horloge de Main Street')
        ->click('[data-test="event-register"]')
        ->assertSee('Sous l’horloge de Main Street')
        ->assertCount('[data-test="participant-stack-avatar"]', 2)
        ->assertPresent('[data-test="event-withdraw"]');

    $page->click('[data-test="event-withdraw"]')
        ->assertPresent('[data-test="event-confirm-dialog"]')
        ->assertAttribute('[data-test="event-confirm-dialog"]', 'data-slot', 'drawer-content')
        ->assertSee('Ton inscription ne sera plus active')
        ->click('[data-test="event-confirm-cancel"]')
        ->assertPresent('[data-test="event-withdraw"]');

    expect($event->registrations()->whereBelongsTo($member)->value('status'))
        ->toBe(EventRegistrationStatus::Accepted);

    $page->click('[data-test="event-withdraw"]')
        ->click('[data-test="event-confirm-submit"]')
        ->assertDontSee('Sous l’horloge de Main Street')
        ->assertNoJavaScriptErrors();

    expect($event->registrations()->whereBelongsTo($member)->value('status'))
        ->toBe(EventRegistrationStatus::Withdrawn);
});

test('a stale event panel explains when the last place has just been taken', function () {
    $organizer = eventBrowserMember('Alice');
    $viewer = eventBrowserMember('Basile');
    $lastMember = eventBrowserMember('Camille');
    $event = Event::factory()->for($organizer, 'organizer')->create([
        'capacity' => 2,
        'registration_mode' => EventRegistrationMode::Automatic,
    ]);
    $this->actingAs($viewer);

    $page = visit("/events/{$event->id}")
        ->assertPresent('[data-test="event-register"]');
    EventRegistration::factory()->for($event)->for($lastMember)->accepted()->create();

    $page->click('[data-test="event-register"]')
        ->assertSee('Cet événement est complet.')
        ->assertMissing('[data-test="event-register"]')
        ->assertNoJavaScriptErrors();
});

test('stale organizer requests explain a capacity conflict', function () {
    $organizer = eventBrowserMember('Alice');
    $pending = eventBrowserMember('Basile');
    $lastMember = eventBrowserMember('Camille');
    $event = Event::factory()->for($organizer, 'organizer')->create([
        'capacity' => 2,
        'registration_mode' => EventRegistrationMode::Manual,
    ]);
    $request = EventRegistration::factory()->for($event)->for($pending)->create();
    $this->actingAs($organizer);

    $page = visit("/events/{$event->id}/requests")
        ->assertSee('Basile');
    EventRegistration::factory()->for($event)->for($lastMember)->accepted()->create();

    $page->click('Accepter')
        ->assertSee('Cet événement est complet.')
        ->assertSee('En attente')
        ->assertNoJavaScriptErrors();

    expect($request->refresh()->status)->toBe(EventRegistrationStatus::Pending);
});

test('opening and closing an event preserves list scroll and restores opener focus', function (bool $denyStorage) {
    $organizer = eventBrowserMember('Alice');
    $this->actingAs($organizer);
    $events = collect(range(1, 14))->map(fn (int $day) => Event::factory()
        ->for($organizer, 'organizer')
        ->create(['starts_at' => now()->addDays($day)]));
    $target = $events->last();

    $page = visit('/events/mine')->resize(390, 700);
    if ($denyStorage) {
        $page->script("Object.defineProperty(window, 'sessionStorage', {get() { throw new DOMException('Storage denied', 'SecurityError'); }});");
    }
    $page->script('new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)))');
    $page->script("const opener = document.querySelector('[data-test=event-link-{$target->id}]'); opener.scrollIntoView({ block: 'center' }); window.__eventScroll = window.scrollY;");
    $page->assertScript('window.__eventScroll > 0', true)
        ->click("[data-test=\"event-link-{$target->id}\"]")
        ->assertPresent('[data-test="event-panel"]')
        ->click('[data-slot="drawer-overlay"]');
    $page->assertPathIs('/events/mine')
        ->assertScript("document.activeElement?.dataset.test === 'event-link-{$target->id}'", true)
        ->assertScript('Math.abs(window.scrollY - window.__eventScroll) < 2', true)
        ->assertNoJavaScriptErrors();
})->with([false, true]);

test('manual registration protects private data and lets the organizer accept refuse and remove', function () {
    $organizer = eventBrowserMember('Alice');
    $accepted = eventBrowserMember('Basile');
    $refused = eventBrowserMember('Camille');
    $event = Event::factory()->for($organizer, 'organizer')->create([
        'title' => 'Après-midi spectacles',
        'registration_mode' => EventRegistrationMode::Manual,
    ]);
    EventRegistration::factory()->for($event)->for($accepted)->create();
    EventRegistration::factory()->for($event)->for($refused)->create();

    $this->actingAs($accepted);
    visit("/events/{$event->id}")
        ->assertSee('Le lieu précis et les participants sont visibles uniquement après acceptation.')
        ->assertSee('En attente')
        ->assertDontSee($event->detailed_location)
        ->assertNoJavaScriptErrors();

    $this->actingAs($organizer);
    $page = visit("/events/{$event->id}")
        ->click('[data-test="event-registrations"]')
        ->assertPresent('[data-test="event-panel"]')
        ->assertSee('Basile')
        ->assertSee('Camille')
        ->assertScript(<<<'JS'
            (() => {
                const back = document.querySelector('[data-test="event-registrations-back"]');
                const panel = document.querySelector('[data-test="event-panel"]');
                const panelRect = panel.getBoundingClientRect();
                const backRect = back.getBoundingClientRect();
                return back.textContent.trim().includes('Retour')
                    && backRect.left - panelRect.left <= 32
                    && panelRect.bottom - backRect.bottom <= 32;
            })()
            JS, true)
        ->click('[data-test="event-registrations-back"]')
        ->assertPresent('[data-test="event-detail"]')
        ->click('[data-test="event-registrations"]')
        ->click('Accepter');
    $page->click('Refuser')
        ->assertSee('Cette décision est définitive')
        ->click('[data-test="event-confirm-cancel"]')
        ->assertSee('Camille');

    expect($event->registrations()->whereBelongsTo($refused)->value('status'))
        ->toBe(EventRegistrationStatus::Pending);

    $page->click('Refuser')
        ->click('[data-test="event-confirm-submit"]')
        ->assertNoJavaScriptErrors();

    expect($event->registrations()->whereBelongsTo($accepted)->value('status'))
        ->toBe(EventRegistrationStatus::Accepted)
        ->and($event->registrations()->whereBelongsTo($refused)->value('status'))
        ->toBe(EventRegistrationStatus::Refused);

    $page->click('Retirer')
        ->assertSee('La personne perdra immédiatement l’accès')
        ->click('[data-test="event-confirm-submit"]')
        ->assertDontSee('Retirer');
    expect($event->registrations()->whereBelongsTo($accepted)->value('status'))
        ->toBe(EventRegistrationStatus::Removed);
});

test('event creation preserves its description after a validation error', function () {
    $member = eventBrowserMember('Alice');
    $this->actingAs($member);

    visit('/events/create')->resize(320, 700)
        ->assertScript("(() => { const field = document.querySelector('#starts_at'); const bounds = field.getBoundingClientRect(); return field.value.length > 0 && bounds.right <= field.parentElement.getBoundingClientRect().right + 1; })()", true)
        ->fill('title', 'Une journée entre amis')
        ->fill('description', 'Description à préserver après validation.')
        ->fill('general_location', 'Disneyland Park')
        ->fill('detailed_location', 'Sous l’horloge de Main Street')
        ->fill('starts_at', now('Europe/Paris')->subDay()->format('Y-m-d\TH:i'))
        ->fill('capacity', '4')
        ->click('[data-test="event-submit"]')
        ->assertValue('description', 'Description à préserver après validation.')
        ->assertSee('doit être une date postérieure')
        ->assertNoJavaScriptErrors();
});

test('date and location changes notify a member and cancellation remains in history', function () {
    $organizer = eventBrowserMember('Alice');
    $member = eventBrowserMember('Basile');
    $event = Event::factory()->for($organizer, 'organizer')->create([
        'title' => 'Rencontre du soir',
        'starts_at' => now()->addDays(5),
    ]);
    EventRegistration::factory()->for($event)->for($member)->accepted()->create();
    $this->actingAs($organizer);

    visit("/events/{$event->id}?origin=mine")
        ->on()->mobile()
        ->click('[data-test="event-edit"]')
        ->assertPresent('[data-test="mine-events"]')
        ->assertPresent('[data-test="event-panel"]')
        ->assertScript(<<<'JS'
            (() => {
                const panel = document.querySelector('[data-test="event-panel"]');
                const content = panel.querySelector('form').parentElement;
                const dateInput = panel.querySelector('input[type="datetime-local"]');
                return panel.scrollWidth <= panel.clientWidth
                    && content.scrollWidth <= content.clientWidth
                    && document.documentElement.scrollWidth <= document.documentElement.clientWidth
                    && getComputedStyle(dateInput).minWidth === '0px'
                    && getComputedStyle(dateInput).maxWidth === '100%';
            })()
            JS, true)
        ->fill('general_location', 'Walt Disney Studios')
        ->fill('detailed_location', 'Devant Studio 1')
        ->fill('starts_at', now('Europe/Paris')->addDays(6)->format('Y-m-d\TH:i'))
        ->click('[data-test="event-submit"]')
        ->assertPresent('[data-test="mine-events"]')
        ->assertPresent('[data-test="event-detail"]')
        ->assertSee('Walt Disney Studios')
        ->assertSee('Devant Studio 1');

    $this->actingAs($member);
    $notificationId = $member->notifications()->latest()->value('id');
    visit('/notifications')
        ->assertSee('Rencontre du soir')
        ->click("[data-test=\"notification-{$notificationId}\"]")
        ->assertPathIs("/events/{$event->id}")
        ->assertSee('Walt Disney Studios')
        ->assertNoJavaScriptErrors();

    $this->actingAs($organizer);
    $page = visit("/events/{$event->id}");
    $page->click('Annuler l’événement')
        ->assertSee('Les membres inscrits seront prévenus')
        ->click('[data-test="event-confirm-submit"]')
        ->assertSee('Annulé')
        ->assertMissing('[data-test="event-edit"]')
        ->assertMissing('[data-test="event-registrations"]')
        ->assertDontSee('Annuler l’événement');

    $this->actingAs($member);
    visit("/events/{$event->id}?origin=mine")
        ->assertSee('Annulé')
        ->assertMissing('[data-test="event-withdraw"]')
        ->assertMissing('[data-test="event-register"]')
        ->assertNoJavaScriptErrors();

    $this->actingAs($organizer);
    visit('/events/mine')
        ->assertSee('Rencontre du soir')
        ->assertSee('Annulé')
        ->assertNoJavaScriptErrors();
});

function eventBrowserMember(string $displayName): User
{
    $user = User::factory()->withProfile()->create();
    $user->profile?->update(['display_name' => $displayName]);
    Storage::disk('local')->put($user->profile->avatar->image_path, base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIHWP4z8DwHwAFgAI/ScL8WQAAAABJRU5ErkJggg==',
    ));

    return $user;
}

test('group history loads while scrolling upward without leaving the chat or losing recent messages', function (string $origin) {
    $organizer = eventBrowserMember('Alice');
    $event = Event::factory()->for($organizer, 'organizer')->create();
    $chat = GroupChat::factory()->for($event)->create();
    foreach (range(1, 25) as $number) {
        GroupChatMessage::factory()->for($chat)->for($organizer, 'author')->create([
            'content' => sprintf("Historique du groupe [%02d]\n", $number).str_repeat('Un souvenir à partager ensemble. ', 10),
        ]);
    }
    $this->actingAs($organizer);

    $page = visit("/events/{$event->id}/chat?origin={$origin}")->resize(390, 700)
        ->assertSee('Historique du groupe [25]')
        ->assertDontSee('Historique du groupe [01]');
    $page->script(<<<'JS'
        const scroll = document.querySelector('[data-test=message-scroll]');
        scroll.scrollTop = 160;
        const anchor = [...scroll.querySelectorAll('[data-test=message-bubble]')]
            .find(message => message.getBoundingClientRect().bottom > scroll.getBoundingClientRect().top);
        window.historyAnchor = { id: anchor.closest('[data-message-id]').dataset.messageId, top: anchor.getBoundingClientRect().top };
    JS);
    $page->assertSee('Historique du groupe [15]')
        ->assertSee('Historique du groupe [25]')
        ->wait(0.5)
        ->assertScript("Math.abs(document.querySelector('[data-message-id=\"' + window.historyAnchor.id + '\"] [data-test=message-bubble]').getBoundingClientRect().top - window.historyAnchor.top) < 3", true)
        ->assertPathIs("/events/{$event->id}/chat")
        ->assertScript("document.querySelectorAll('[data-test=message-bubble]').length", 20)
        ->assertScript('document.querySelector(\'[data-test="event-chat"] [role="log"]\').scrollTop > 0', true);
    $page->page()->evaluate('document.querySelector(\'[data-test="event-chat"] [role="log"]\').scrollTop = 0');
    $page->assertSee('Historique du groupe [01]')
        ->assertSee('Historique du groupe [25]')
        ->assertScript("document.querySelectorAll('[data-test=message-bubble]').length", 25)
        ->assertNoJavaScriptErrors();
})->with(['event' => 'mine', 'messaging' => 'conversations']);

test('event registration mode stays locked after a request and the organizer can correct the form', function () {
    $organizer = eventBrowserMember('Alice');
    $event = Event::factory()->for($organizer, 'organizer')->create(['registration_mode' => 'manual']);
    EventRegistration::factory()->for($event)->create(['status' => 'pending']);
    $this->actingAs($organizer);

    $page = visit("/events/{$event->id}/edit")->select('#registration_mode', 'automatic')
        ->fill('#title', 'Titre conservé')->click('@event-submit')
        ->assertSee('Le mode d’inscription ne peut plus être modifié après la première demande.')
        ->assertValue('#title', 'Titre conservé');
    expect($event->fresh()->registration_mode->value)->toBe('manual')
        ->and($event->fresh()->title)->not->toBe('Titre conservé');
    $page->select('#registration_mode', 'manual')->click('@event-submit')->assertSee('Titre conservé')->assertMissing('@event-submit')->assertNoJavaScriptErrors();
    expect($event->fresh()->title)->toBe('Titre conservé');
});

test('event capacity cannot fall below the organizer and accepted participants', function () {
    $organizer = eventBrowserMember('Alice');
    $event = Event::factory()->for($organizer, 'organizer')->create(['capacity' => 4]);
    EventRegistration::factory()->for($event)->accepted()->count(2)->create();
    $this->actingAs($organizer);

    $page = visit("/events/{$event->id}/edit")->fill('#capacity', '2')->click('@event-submit')
        ->assertSee('La capacité ne peut pas être inférieure au nombre de places occupées.');
    expect($event->fresh()->capacity)->toBe(4);
    $page->fill('#capacity', '3')->click('@event-submit')->assertMissing('@event-submit')->assertNoJavaScriptErrors();
    expect($event->fresh()->capacity)->toBe(3)->and($event->fresh()->occupiedPlaces())->toBe(3);
});

test('within twenty four hours an event keeps its location but still allows descriptive edits', function () {
    $organizer = eventBrowserMember('Alice');
    $event = Event::factory()->for($organizer, 'organizer')->create(['starts_at' => now()->addHours(18)]);
    $this->actingAs($organizer);

    $page = visit("/events/{$event->id}/edit")->fill('#general_location', 'Nouveau lieu')
        ->fill('#description', 'Précisions utiles pour les participants')->click('@event-submit')
        ->assertSee('La date, le lieu et la capacité ne sont modifiables que jusqu’à 24 heures avant le début.');
    expect($event->fresh()->general_location)->toBe($event->general_location)
        ->and($event->fresh()->description)->toBe($event->description);
    $page->fill('#general_location', $event->general_location)->click('@event-submit')
        ->assertSee('Précisions utiles pour les participants')->assertMissing('@event-submit')->assertNoJavaScriptErrors();
    expect($event->fresh()->description)->toBe('Précisions utiles pour les participants');
});

test('event private routes deny non accepted members even through direct browser requests', function (?string $status) {
    $member = eventBrowserMember('Basile');
    $event = Event::factory()->create(['registration_mode' => 'manual']);
    $event->chat()->create();
    if ($status !== null) {
        EventRegistration::factory()->for($event)->for($member)->create(['status' => $status]);
    }
    $this->actingAs($member);
    $page = visit("/events/{$event->id}")->assertDontSee($event->detailed_location)->assertMissing('@event-chat-link');
    foreach (['chat', 'participants', 'requests', 'edit'] as $path) {
        $page->assertScript("async () => (await fetch('/events/{$event->id}/{$path}')).status", 403);
    }
    $page->assertNoJavaScriptErrors();
})->with([null, 'pending', 'refused', 'withdrawn', 'removed']);

test('event date and text filters survive panels reload history and workspace changes on mobile', function () {
    $organizer = eventBrowserMember('Alice');
    $day = now('Europe/Paris')->addDays(3)->toDateString();
    $event = Event::factory()->for($organizer, 'organizer')->create([
        'title' => 'Rencontre filtrée',
        'starts_at' => CarbonImmutable::parse($day, 'Europe/Paris')->addHours(12)->utc(),
    ]);
    $other = Event::factory()->for($organizer, 'organizer')->create([
        'title' => 'Autre rencontre',
        'starts_at' => now()->addWeek(),
    ]);
    $this->actingAs($organizer);

    $page = visit('/events')->on()->mobile()
        ->fill('#event-search', 'Rencontre filtrée')
        ->fill('#event-from', $day)
        ->fill('#event-to', $day)
        ->click('[data-test="event-filter-apply"]')
        ->assertPresent("[data-test=\"event-link-{$event->id}\"]")
        ->assertMissing("[data-test=\"event-link-{$other->id}\"]")
        ->assertQueryStringHas('search', 'Rencontre filtrée')
        ->click("[data-test=\"event-link-{$event->id}\"]")
        ->assertPresent('[data-test="event-detail"]')
        ->assertQueryStringHas('from', $day)
        ->click('[data-slot="drawer-overlay"]')
        ->assertMissing('[data-test="event-panel"]')
        ->assertValue('#event-search', 'Rencontre filtrée')
        ->refresh()
        ->assertValue('#event-from', $day)
        ->assertValue('#event-to', $day)
        ->click('[data-test="events-nav-mine"]')
        ->assertPathIs('/events/mine')
        ->assertQueryStringHas('search', 'Rencontre filtrée')
        ->assertPresent("[data-test=\"event-link-{$event->id}\"]")
        ->assertMissing("[data-test=\"event-link-{$other->id}\"]")
        ->click("[data-test=\"event-link-{$event->id}\"]")
        ->assertQueryStringHas('origin', 'mine')
        ->back()
        ->assertPathIs('/events/mine')
        ->assertValue('#event-search', 'Rencontre filtrée')
        ->click('[data-test="event-filter-clear"]')
        ->assertValue('#event-search', '')
        ->assertValue('#event-from', '')
        ->assertPresent("[data-test=\"event-link-{$other->id}\"]")
        ->back()
        ->assertValue('#event-search', 'Rencontre filtrée')
        ->assertMissing("[data-test=\"event-link-{$other->id}\"]")
        ->assertNoJavaScriptErrors();

    $page->fill('#event-search', 'Aucun résultat possible')
        ->click('[data-test="event-filter-apply"]')
        ->assertSee('Aucun événement ne correspond à ces filtres.')
        ->click('[data-test="event-filter-clear"]')
        ->assertPresent("[data-test=\"event-link-{$other->id}\"]");
});
