<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ErrorCode;
use App\Enums\SubscriptionTier;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Faz 31 (K280–K282): v2.2 bölümleri — salon/düğün özellikleri, menü, etkinlikler, SSS, iletişim, konaklama.
 * Ayrıntı: docs/rehber/tests/Feature/InvitationSectionsTest.md
 */
final class InvitationSectionsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_owner_saves_and_reads_back_every_section(): void
    {
        [$user, $invitation] = $this->owned();

        $this->withToken($this->tokenFor($user))
            ->putJson(route('invitations.update', $invitation), ['invitation' => $this->sections()])
            ->assertOk()
            ->assertJsonPath('data.invitation.showVenueFeatures', true)
            ->assertJsonPath('data.invitation.venueFeatures.items.0.key', 'parking')
            ->assertJsonPath('data.invitation.venueFeatures.items.1.label', 'Bahçede nargile alanı')
            ->assertJsonPath('data.invitation.eventFeatures.items.0.key', 'alcohol_free')
            ->assertJsonPath('data.invitation.menu.courses.0.items.1', 'Mercimek çorbası')
            ->assertJsonPath('data.invitation.menu.options', ['Et', 'Balık'])
            ->assertJsonPath('data.invitation.events.0.startsAt', '2027-06-12T14:00')
            ->assertJsonPath('data.invitation.faq.0.q', 'Çocuklar gelebilir mi?')
            ->assertJsonPath('data.invitation.contacts.0.whatsapp', true)
            ->assertJsonPath('data.invitation.accommodation.0.name', 'Otel Deniz');

        $fresh = $invitation->refresh();
        $this->assertTrue($fresh->show_menu);
        $this->assertSame(['Et', 'Balık'], $fresh->menu['options'] ?? null);
    }

    #[Test]
    public function a_new_invitation_starts_with_the_sections_off_and_empty(): void
    {
        $user = User::factory()->create();

        $this->withToken($this->tokenFor($user))
            ->postJson(route('invitations.store'), ['invitation' => [
                'categoryId' => 'dugun', 'imageTheme' => 'moda-gece', 'palette' => 'midnight',
            ]])
            ->assertCreated()
            ->assertJsonPath('data.invitation.showMenu', false)
            ->assertJsonPath('data.invitation.showFaq', false)
            ->assertJsonPath('data.invitation.menu', null)
            ->assertJsonPath('data.invitation.faq', [])
            ->assertJsonPath('data.invitation.events', []);
    }

    #[Test]
    public function unknown_keys_inside_a_section_are_not_stored(): void
    {
        [$user, $invitation] = $this->owned();

        $this->withToken($this->tokenFor($user))
            ->putJson(route('invitations.update', $invitation), ['invitation' => [
                'faq' => [['q' => 'Soru', 'a' => 'Cevap', 'html' => '<script>']],
            ]])
            ->assertOk();

        $this->assertEquals([['q' => 'Soru', 'a' => 'Cevap']], $invitation->refresh()->faq);
    }

    /** @param  array<string, mixed>  $invalid */
    #[Test]
    #[DataProvider('invalidSections')]
    public function malformed_sections_are_refused(array $invalid, string $errorKey): void
    {
        [$user, $invitation] = $this->owned();

        $response = $this->withToken($this->tokenFor($user))
            ->putJson(route('invitations.update', $invitation), ['invitation' => $invalid])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', ErrorCode::ValidationFailed->value);

        $this->assertArrayHasKey($errorKey, (array) $response->json('error.fields'));
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function invalidSections(): array
    {
        return [
            'feature with neither key nor label' => [['venueFeatures' => ['items' => [['note' => 'x']]]], 'invitation.venueFeatures.items.0.key'],
            'feature key with spaces' => [['eventFeatures' => ['items' => [['key' => 'Alkol yok']]]], 'invitation.eventFeatures.items.0.key'],
            'too many features' => [['venueFeatures' => ['items' => array_fill(0, 21, ['key' => 'parking'])]], 'invitation.venueFeatures.items'],
            'course without title' => [['menu' => ['courses' => [['items' => ['Pilav']]]]], 'invitation.menu.courses.0.title'],
            'menu option longer than the rsvp column' => [['menu' => ['options' => [str_repeat('a', 61)]]], 'invitation.menu.options.0'],
            'duplicate menu option' => [['menu' => ['options' => ['Et', 'Et']]], 'invitation.menu.options.0'],
            'event time with offset' => [['events' => [['title' => 'Kına', 'startsAt' => '2027-06-11T20:00+03:00']]], 'invitation.events.0.startsAt'],
            'event map link that is not a web page' => [['events' => [['title' => 'Kına', 'mapUrl' => 'javascript:alert(1)']]], 'invitation.events.0.mapUrl'],
            'too many events' => [['events' => array_fill(0, 7, ['title' => 'Kına'])], 'invitation.events'],
            'phone with letters' => [['contacts' => [['name' => 'Ayşe', 'phone' => 'call me']]], 'invitation.contacts.0.phone'],
            'too many contacts' => [['contacts' => array_fill(0, 5, ['name' => 'Ayşe', 'phone' => '+90 555 000 00 00'])], 'invitation.contacts'],
            'hotel link that is not a web page' => [['accommodation' => [['name' => 'Otel', 'url' => 'ftp://otel']]], 'invitation.accommodation.0.url'],
            'faq without question' => [['faq' => [['a' => 'Cevap']]], 'invitation.faq.0.q'],
        ];
    }

    #[Test]
    public function guests_get_a_section_only_while_it_is_switched_on(): void
    {
        [, $invitation] = $this->published([
            'show_faq' => true,
            'faq' => [['q' => 'Otopark var mı?', 'a' => 'Evet']],
            'show_contacts' => false,
            'contacts' => [['name' => 'Ayşe', 'phone' => '+905550000000', 'whatsapp' => true]],
        ]);

        $this->getJson(route('public.invitations.show', $invitation))
            ->assertOk()
            ->assertJsonPath('data.invitation.showFaq', true)
            ->assertJsonPath('data.invitation.faq.0.q', 'Otopark var mı?')
            ->assertJsonPath('data.invitation.showContacts', false)
            ->assertJsonMissingPath('data.invitation.contacts')
            ->assertJsonMissingPath('data.invitation.menu');
    }

    #[Test]
    public function the_rsvp_form_gets_the_hosts_menu_options_even_with_the_menu_section_off(): void
    {
        [, $invitation] = $this->published([
            'show_rsvp' => true,
            'ask_menu_preference' => true,
            'show_menu' => false,
            'menu' => ['courses' => [], 'options' => ['Et', 'Vegan']],
        ]);

        $this->getJson(route('public.invitations.show', $invitation))
            ->assertOk()
            ->assertJsonPath('data.invitation.menuOptions', ['Et', 'Vegan'])
            ->assertJsonMissingPath('data.invitation.menu');
    }

    #[Test]
    public function the_sections_are_free_on_every_package(): void
    {
        [$user, $invitation] = $this->published([], SubscriptionTier::Standart);

        $this->withToken($this->tokenFor($user))
            ->putJson(route('invitations.update', $invitation), ['invitation' => $this->sections()])
            ->assertOk();

        $this->assertTrue($invitation->refresh()->show_accommodation);
    }

    #[Test]
    public function reordering_a_list_in_the_studio_is_a_pending_change_and_publishes(): void
    {
        $faq = [['q' => 'Birinci', 'a' => ''], ['q' => 'İkinci', 'a' => '']];
        [$user, $invitation] = $this->published(['show_faq' => true, 'faq' => $faq]);
        $token = $this->tokenFor($user);

        $this->withToken($token)
            ->putJson(route('invitations.pending.update', $invitation), ['invitation' => ['faq' => array_reverse($faq)]])
            ->assertOk()
            ->assertJsonPath('data.hasPendingChanges', true)
            ->assertJsonPath('data.pendingChanges.invitation.faq.0.q', 'İkinci');

        $this->assertSame('Birinci', $invitation->refresh()->faq[0]['q'] ?? null);

        $this->withToken($token)
            ->postJson(route('invitations.pending.publish', $invitation))
            ->assertOk();

        $this->assertSame('İkinci', $invitation->refresh()->faq[0]['q'] ?? null);
    }

    #[Test]
    public function the_signed_preview_shows_pending_sections(): void
    {
        [$user, $invitation] = $this->published(['show_menu' => false]);
        $token = $this->tokenFor($user);

        $this->withToken($token)->putJson(route('invitations.pending.update', $invitation), ['invitation' => [
            'showMenu' => true,
            'menu' => ['courses' => [['title' => 'Tatlı', 'items' => ['Baklava']]], 'options' => []],
        ]])->assertOk();

        $url = (string) $this->withToken($token)
            ->postJson(route('invitations.preview-link.store', $invitation))
            ->json('data.url');
        $this->forgetAuthState();

        $this->getJson("/api/public/invitations/{$invitation->id}/preview?".parse_url($url, PHP_URL_QUERY))
            ->assertOk()
            ->assertJsonPath('data.invitation.menu.courses.0.items.0', 'Baklava');

        $this->getJson(route('public.invitations.show', $invitation))
            ->assertJsonMissingPath('data.invitation.menu');
    }

    /** @return array<string, mixed> */
    private function sections(): array
    {
        return [
            'showVenueFeatures' => true,
            'venueFeatures' => [
                'items' => [['key' => 'parking', 'note' => 'Vale var'], ['label' => 'Bahçede nargile alanı']],
                'note' => 'Salon girişi arka kapıdan.',
            ],
            'showEventFeatures' => true,
            'eventFeatures' => ['items' => [['key' => 'alcohol_free'], ['key' => 'family_wedding']]],
            'showMenu' => true,
            'menu' => [
                'courses' => [['title' => 'Başlangıç', 'items' => ['Humus', 'Mercimek çorbası']]],
                'options' => ['Et', 'Balık'],
                'note' => 'Vejetaryen seçeneğimiz var.',
            ],
            'showEvents' => true,
            'events' => [['title' => 'Nikah', 'startsAt' => '2027-06-12T14:00', 'venue' => 'Belediye', 'mapUrl' => 'https://maps.google.com/?q=1,2']],
            'showFaq' => true,
            'faq' => [['q' => 'Çocuklar gelebilir mi?', 'a' => 'Evet']],
            'showContacts' => true,
            'contacts' => [['name' => 'Ayşe', 'role' => 'Gelinin annesi', 'phone' => '+90 (555) 000-00-00', 'whatsapp' => true]],
            'showAccommodation' => true,
            'accommodation' => [['name' => 'Otel Deniz', 'url' => 'https://otel.example', 'distance' => '2 km']],
        ];
    }

    /** @return array{User, Invitation} */
    private function owned(): array
    {
        $user = User::factory()->create();

        return [$user, Invitation::factory()->create(['user_id' => $user->id])];
    }

    /**
     * @param  array<string, mixed>  $attributes
     *
     * @return array{User, Invitation}
     */
    private function published(array $attributes = [], SubscriptionTier $tier = SubscriptionTier::Elit): array
    {
        $user = User::factory()->create();
        /** @var array<string, mixed> $merged */
        $merged = array_merge(['user_id' => $user->id], $attributes);
        $invitation = Invitation::factory()->published()->create($merged);
        Order::factory()->paid()->tier($tier)->forInvitation($invitation)->create();

        return [$user, $invitation];
    }

    private function tokenFor(User $user): string
    {
        return $user->createToken('test')->plainTextToken;
    }
}
