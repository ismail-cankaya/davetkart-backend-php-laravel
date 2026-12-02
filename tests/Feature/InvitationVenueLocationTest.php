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
 * Faz 31.8 (K283): mekânın haritadaki yeri — adres, enlem/boylam, Google yer kimliği.
 * Ayrıntı: docs/rehber/tests/Feature/InvitationVenueLocationTest.md
 */
final class InvitationVenueLocationTest extends TestCase
{
    use RefreshDatabase;

    private const PLACE_ID = 'ChIJ8eUZ3Ce3yhQR8D2qQ4kR3_A';

    #[Test]
    public function the_owner_saves_the_picked_place_and_reads_it_back_as_numbers(): void
    {
        $user = User::factory()->create();
        $invitation = Invitation::factory()->create(['user_id' => $user->id]);

        $this->withToken($this->tokenFor($user))
            ->putJson(route('invitations.update', $invitation), ['invitation' => $this->location()])
            ->assertOk()
            ->assertJsonPath('data.invitation.venueAddress', 'Çırağan Cd. No:32, Beşiktaş/İstanbul')
            ->assertJsonPath('data.invitation.venueLat', 41.043115)
            ->assertJsonPath('data.invitation.venueLng', 29.015412)
            ->assertJsonPath('data.invitation.venuePlaceId', self::PLACE_ID);

        $this->assertSame(41.043115, $invitation->refresh()->venue_lat);
    }

    #[Test]
    public function an_invitation_without_a_picked_place_reads_empty(): void
    {
        $user = User::factory()->create();
        $invitation = Invitation::factory()->create(['user_id' => $user->id]);

        $this->withToken($this->tokenFor($user))
            ->getJson(route('invitations.show', $invitation))
            ->assertOk()
            ->assertJsonPath('data.invitation.venueAddress', '')
            ->assertJsonPath('data.invitation.venueLat', null)
            ->assertJsonPath('data.invitation.venuePlaceId', '');
    }

    #[Test]
    public function clearing_the_location_stores_nulls(): void
    {
        $user = User::factory()->create();
        $invitation = Invitation::factory()->create(['user_id' => $user->id, 'venue_lat' => 41.0, 'venue_lng' => 29.0]);

        $this->withToken($this->tokenFor($user))
            ->putJson(route('invitations.update', $invitation), ['invitation' => [
                'venueLat' => null, 'venueLng' => null, 'venueAddress' => '', 'venuePlaceId' => '',
            ]])
            ->assertOk();

        $fresh = $invitation->refresh();
        $this->assertNull($fresh->venue_lat);
        $this->assertNull($fresh->venue_lng);
    }

    /** @param  array<string, mixed>  $invalid */
    #[Test]
    #[DataProvider('invalidLocations')]
    public function malformed_locations_are_refused(array $invalid, string $errorKey): void
    {
        $user = User::factory()->create();
        $invitation = Invitation::factory()->create(['user_id' => $user->id]);

        $response = $this->withToken($this->tokenFor($user))
            ->putJson(route('invitations.update', $invitation), ['invitation' => $invalid])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', ErrorCode::ValidationFailed->value);

        $this->assertArrayHasKey($errorKey, (array) $response->json('error.fields'));
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function invalidLocations(): array
    {
        return [
            'latitude out of range' => [['venueLat' => 91, 'venueLng' => 29], 'invitation.venueLat'],
            'longitude out of range' => [['venueLat' => 41, 'venueLng' => -181], 'invitation.venueLng'],
            'latitude without longitude' => [['venueLat' => 41], 'invitation.venueLng'],
            'longitude without latitude' => [['venueLng' => 29], 'invitation.venueLat'],
            'latitude as text' => [['venueLat' => 'kuzey', 'venueLng' => 29], 'invitation.venueLat'],
            'place id with markup' => [['venuePlaceId' => '<b>x</b>'], 'invitation.venuePlaceId'],
            'address too long' => [['venueAddress' => str_repeat('a', 256)], 'invitation.venueAddress'],
        ];
    }

    #[Test]
    public function guests_get_the_location_with_the_venue(): void
    {
        $user = User::factory()->create();
        $invitation = Invitation::factory()->published()->create([
            'user_id' => $user->id,
            'venue_address' => 'Çırağan Cd. No:32',
            'venue_lat' => 41.043115,
            'venue_lng' => 29.015412,
            'venue_place_id' => self::PLACE_ID,
        ]);
        Order::factory()->paid()->tier(SubscriptionTier::Standart)->forInvitation($invitation)->create();

        $this->getJson(route('public.invitations.show', $invitation))
            ->assertOk()
            ->assertJsonPath('data.invitation.venueAddress', 'Çırağan Cd. No:32')
            ->assertJsonPath('data.invitation.venueLat', 41.043115)
            ->assertJsonPath('data.invitation.venuePlaceId', self::PLACE_ID);
    }

    #[Test]
    public function moving_the_pin_on_a_published_invitation_is_a_pending_change(): void
    {
        $user = User::factory()->create();
        $invitation = Invitation::factory()->published()->create(['user_id' => $user->id, 'venue_lat' => 41.0, 'venue_lng' => 29.0]);
        Order::factory()->paid()->tier(SubscriptionTier::Elit)->forInvitation($invitation)->create();
        $token = $this->tokenFor($user);

        // Aynı nokta değişiklik sayılmaz: sütun decimal, istek sayı.
        $this->withToken($token)
            ->putJson(route('invitations.pending.update', $invitation), ['invitation' => ['venueLat' => 41.0, 'venueLng' => 29.0]])
            ->assertOk()
            ->assertJsonPath('data.hasPendingChanges', false);

        $this->withToken($token)
            ->putJson(route('invitations.pending.update', $invitation), ['invitation' => ['venueLat' => 41.05, 'venueLng' => 29.02]])
            ->assertOk()
            ->assertJsonPath('data.hasPendingChanges', true);

        $this->assertSame(41.0, $invitation->refresh()->venue_lat);

        $this->withToken($token)->postJson(route('invitations.pending.publish', $invitation))->assertOk();

        $this->assertSame(41.05, $invitation->refresh()->venue_lat);
    }

    /** @return array<string, mixed> */
    private function location(): array
    {
        return [
            'venue' => 'Çırağan Sarayı',
            'venueAddress' => 'Çırağan Cd. No:32, Beşiktaş/İstanbul',
            'venueLat' => 41.043115,
            'venueLng' => 29.015412,
            'venuePlaceId' => self::PLACE_ID,
            'mapUrl' => 'https://www.google.com/maps/dir/?api=1&destination=41.043115,29.015412&destination_place_id='.self::PLACE_ID,
        ];
    }

    private function tokenFor(User $user): string
    {
        return $user->createToken('test')->plainTextToken;
    }
}
