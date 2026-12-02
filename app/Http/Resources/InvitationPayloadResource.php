<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Invitation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Davetiyenin TASARIM verisi — types.ts -> Invitation ile birebir.
 * Sunucu ustverisi (id, status, updatedAt) burada DEGIL, InvitationResource'ta.
 * Ayrıntı: docs/rehber/app/Http/Resources/InvitationPayloadResource.md §K18-1
 *
 * @mixin Invitation
 */
final class InvitationPayloadResource extends JsonResource
{
    /** Faz 10 (10.66b): imza kararı ResolveBrandingAction'dan gelir; varsayılan göster. */
    private bool $showBranding = true;

    /** Önizlemede "DavetKart ile hazırlandı" imzası gösterilsin mi? */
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
            'title' => $this->title ?? '',
            'subtitle' => $this->subtitle ?? '',
            'names' => $this->names ?? '',

            // Frontend <input type="datetime-local"> okuyor: 'Y-m-d\TH:i'.
            // ISO-8601 (saat dilimli) gonderirsek input degeri REDDEDER.
            'date' => $this->event_at?->format('Y-m-d\TH:i') ?? '',

            // K63: duvar saatinin HANGI saat diliminde oldugu. Bos string,
            // "sahip henuz secmedi" demektir; editor o zaman tarayicinin
            // dilimini onerebilir.
            'timezone' => $this->timezone ?? '',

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

            'showEnvelope' => $this->show_envelope,
            'showTimer' => $this->show_timer,
            'showTimeline' => $this->show_timeline,
            'showGallery' => $this->show_gallery,
            'showGift' => $this->show_gift,
            'showRSVP' => $this->show_rsvp,

            // Faz 10 (10.66b): sunucunun kararı, kullanıcı yazmaz. Sahibin
            // önizlemesi misafirin göreceği imzayı göstersin (K102).
            'showBranding' => $this->showBranding,

            'bankName' => $this->bank_name ?? '',
            'accountHolder' => $this->account_holder ?? '',
            'iban' => $this->iban ?? '',
            'giftOptions' => $this->gift_options ?? [],

            'rsvpDeadline' => $this->rsvp_deadline?->format('Y-m-d') ?? '',
            'askMenuPreference' => $this->ask_menu_preference,

            // Faz 24 (K302, K303): dil ve degistirilen sabit metinler. Bos koleksiyon nesne
            // olarak gider ({}), dizi olarak degil: frontend anahtar -> metin haritasi bekler.
            'locale' => $this->locale,
            'textOverrides' => (object) $this->text_overrides,

            // Faz 31 (K280): v2.2 bölümleri. Nesneler yoksa null, listeler yoksa [].
            'showVenueFeatures' => $this->show_venue_features,
            'showEventFeatures' => $this->show_event_features,
            'showMenu' => $this->show_menu,
            'showEvents' => $this->show_events,
            'showFaq' => $this->show_faq,
            'showContacts' => $this->show_contacts,
            'showAccommodation' => $this->show_accommodation,
            'venueFeatures' => $this->venue_features,
            'eventFeatures' => $this->event_features,
            'menu' => $this->menu,
            'events' => $this->events ?? [],
            'faq' => $this->faq ?? [],
            'contacts' => $this->contacts ?? [],
            'accommodation' => $this->accommodation ?? [],

            // whenLoaded KULLANILMIYOR: sozlesme bu anahtari ZORUNLU kilar.
            // Iliski yuklenmemisse yerelde LazyLoadingViolation firlar — sessiz
            // yanlis veri yerine gurultulu hata. Gerekcesi kilavuz §5'te.
            'timelineEvents' => TimelineEventResource::collection($this->timelineEvents),

            // Galeri, KULLANICININ SIRASIYLA (`gallery_media_ids`). Sahip
            // kimlikleri de gorur: silme ucu dosyayi kimligiyle ister. Misafir
            // Ayrıntı: docs/rehber/app/Http/Resources/InvitationPayloadResource.md §K18-2
            'galleryImages' => MediaResource::collection($this->orderedGalleryMedia()),
        ];
    }
}
