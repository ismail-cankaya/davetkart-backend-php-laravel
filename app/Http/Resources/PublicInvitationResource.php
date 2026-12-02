<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Invitation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Config;

/**
 * Davetiyenin MISAFIRE acik surumu — types.ts -> Invitation.
 * 🔴 C4: sahibin surumu (InvitationResource) her alani her zaman doner; bu
 * Ayrıntı: docs/rehber/app/Http/Resources/PublicInvitationResource.md §K18-1
 *
 * @mixin Invitation
 */
final class PublicInvitationResource extends JsonResource
{
    /** Faz 10 (10.66): imza kararı ResolveBrandingAction'dan gelir; varsayılan göster. */
    private bool $showBranding = true;

    /** "DavetKart ile hazırlandı" imzası gösterilsin mi? */
    public function withBranding(bool $show): self
    {
        $this->showBranding = $show;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'invitation' => $this->design($request),
        ];
    }

    /**
     * Misafirin gordugu tasarim verisi.
     *
     * @return array<string, mixed>
     */
    private function design(Request $request): array
    {
        $design = [
            'title' => $this->title ?? '',
            'subtitle' => $this->subtitle ?? '',
            'names' => $this->names ?? '',

            // Duvar saati: '2026-08-21T19:00'.
            'date' => $this->event_at?->format('Y-m-d\TH:i') ?? '',

            // 🔴 K63 (Faz 7): duvar saatinin hangi dilimde okunacagi.
            // Faz 4'te acik soru olarak birakilmisti — sayac, misafirin KENDI
            // Ayrıntı: docs/rehber/app/Http/Resources/PublicInvitationResource.md §K18-2
            'timezone' => $this->timezone ?? Config::string('davetkart.default_timezone'),

            'venue' => $this->venue ?? '',
            'mapUrl' => $this->map_url ?? '',
            'venueAddress' => $this->venue_address ?? '',
            'venueLat' => $this->venue_lat,
            'venueLng' => $this->venue_lng,
            'venuePlaceId' => $this->venue_place_id ?? '',

            // K41: kolonu yok, preset_id'den turetilir.
            'phoneBackground' => $this->preset_id,
            'imageTheme' => $this->preset_id,

            'categoryId' => $this->category_id,
            'palette' => $this->palette,

            // Bayraklar HER ZAMAN gider: sablon neyi cizecegine bunlara bakarak
            // karar veriyor (InvitationComposition.tsx:128-138).
            'showEnvelope' => $this->show_envelope,
            'showTimer' => $this->show_timer,
            'showTimeline' => $this->show_timeline,
            'showGallery' => $this->show_gallery,
            'showGift' => $this->show_gift,
            'showRSVP' => $this->show_rsvp,
            'showVenueFeatures' => $this->show_venue_features,
            'showEventFeatures' => $this->show_event_features,
            'showMenu' => $this->show_menu,
            'showEvents' => $this->show_events,
            'showFaq' => $this->show_faq,
            'showContacts' => $this->show_contacts,
            'showAccommodation' => $this->show_accommodation,

            // Faz 10 (10.66 · K102): Elit'te "DavetKart ile hazırlandı" yok.
            'showBranding' => $this->showBranding,

            // Faz 24 (K302, K303): misafir de kullanicinin metinlerini gorur; yoksa {} (varsayilanlar).
            'locale' => $this->locale,
            'textOverrides' => (object) $this->text_overrides,
        ];

        // 🔴 C4: kapali modulun VERISI govdeye hic girmez — bos string olarak
        // degil, anahtar olarak da yok. Gerekce ve tehdit modeli: kilavuz §3.
        if ($this->show_timeline) {
            // ->resolve(): koleksiyonu DUZ DIZIYE cevirir. Cevrilmezse cache'e
            // Resource nesnesi (ve icindeki Eloquent modelleri) yazilirdi — 4.3.
            $design['timelineEvents'] = PublicTimelineEventResource::collection($this->timelineEvents)
                ->resolve($request);
        }

        if ($this->show_gallery) {
            // Kullanicinin sirasiyla, KIMLIKSIZ (C5). ->resolve() ayni sebeple:
            // cache'e Eloquent modeli degil duz dizi yazilir (4.3).
            $design['galleryImages'] = PublicGalleryImageResource::collection($this->orderedGalleryMedia())
                ->resolve($request);
        }

        if ($this->show_gift) {
            $design += [
                'bankName' => $this->bank_name ?? '',
                'accountHolder' => $this->account_holder ?? '',
                'iban' => $this->iban ?? '',
                'giftOptions' => $this->gift_options ?? [],
            ];
        }

        if ($this->show_rsvp) {
            $design += [
                'rsvpDeadline' => $this->rsvp_deadline?->format('Y-m-d') ?? '',
                'askMenuPreference' => $this->ask_menu_preference,
                // Faz 31: LCV'nin menü seçenekleri, menü bölümü kapalı olsa da (boşsa frontend varsayılanı).
                'menuOptions' => $this->ask_menu_preference ? ($this->menu['options'] ?? []) : [],
                // K189 (FE-51): arayüz yükleme alanını bu bayrağa göre çizer.
                'guestUploads' => Config::boolean('davetkart.guest_uploads.enabled'),
            ];
        }

        // Faz 31 (K280): aynı C4 kuralı — kapalı bölümün verisi gövdeye girmez.
        $sections = [
            'venueFeatures' => [$this->show_venue_features, $this->venue_features],
            'eventFeatures' => [$this->show_event_features, $this->event_features],
            'menu' => [$this->show_menu, $this->menu],
            'events' => [$this->show_events, $this->events ?? []],
            'faq' => [$this->show_faq, $this->faq ?? []],
            'contacts' => [$this->show_contacts, $this->contacts ?? []],
            'accommodation' => [$this->show_accommodation, $this->accommodation ?? []],
        ];
        foreach ($sections as $field => [$shown, $value]) {
            if ($shown) {
                $design[$field] = $value;
            }
        }

        return $design;
    }
}
