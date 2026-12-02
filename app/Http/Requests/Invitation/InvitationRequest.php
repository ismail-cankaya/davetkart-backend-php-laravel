<?php

declare(strict_types=1);

namespace App\Http\Requests\Invitation;

use App\Support\TextSlots;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Store ve Update isteklerinin ortak kural tabani.
 * D1: kurallar istegin GONDERDIGI adlarla (camelCase) yazilir.
 * Ayrıntı: docs/rehber/app/Http/Requests/Invitation/InvitationRequest.md §K18-1
 */
abstract class InvitationRequest extends FormRequest
{
    /**
     * Istek alani -> veritabani kolonu. ACIKCA yazilir, turetilmez.
     * `showRSVP` sihirli bir donusumle `show_rsvp` olmaz (Str::snake onu
     * Ayrıntı: docs/rehber/app/Http/Requests/Invitation/InvitationRequest.md §K18-2
     *
     * @var array<string, string>
     */
    private const COLUMN_MAP = [
        'categoryId' => 'category_id',
        'imageTheme' => 'preset_id',
        'palette' => 'palette',
        'title' => 'title',
        'subtitle' => 'subtitle',
        'names' => 'names',
        'venue' => 'venue',
        'mapUrl' => 'map_url',
        'venueAddress' => 'venue_address',
        'venueLat' => 'venue_lat',
        'venueLng' => 'venue_lng',
        'venuePlaceId' => 'venue_place_id',
        'date' => 'event_at',
        'timezone' => 'timezone',
        'showEnvelope' => 'show_envelope',
        'showTimer' => 'show_timer',
        'showTimeline' => 'show_timeline',
        'showGallery' => 'show_gallery',
        'showGift' => 'show_gift',
        'showRSVP' => 'show_rsvp',
        'bankName' => 'bank_name',
        'accountHolder' => 'account_holder',
        'iban' => 'iban',
        'giftOptions' => 'gift_options',
        'rsvpDeadline' => 'rsvp_deadline',
        'askMenuPreference' => 'ask_menu_preference',
        'locale' => 'locale',
        'textOverrides' => 'text_overrides',
        // Faz 31 (K280)
        'showVenueFeatures' => 'show_venue_features',
        'showEventFeatures' => 'show_event_features',
        'showMenu' => 'show_menu',
        'showEvents' => 'show_events',
        'showFaq' => 'show_faq',
        'showContacts' => 'show_contacts',
        'showAccommodation' => 'show_accommodation',
        'venueFeatures' => 'venue_features',
        'eventFeatures' => 'event_features',
        'menu' => 'menu',
        'events' => 'events',
        'faq' => 'faq',
        'contacts' => 'contacts',
        'accommodation' => 'accommodation',
    ];

    /** Yetki karari Policy'nin isi; controller authorizeResource ile cagirir. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $catalog = $this->catalogPresence();

        return [
            'invitation' => ['required', 'array'],

            // Katalog anahtarlari: icerik dogrulamasi YOK, yalnizca uzunluk.
            // Gecerli deger listesi frontend'in malidir (3.2 §4).
            'invitation.categoryId' => [...$catalog, 'string', 'max:32'],
            'invitation.imageTheme' => [...$catalog, 'string', 'max:48'],
            'invitation.palette' => [...$catalog, 'string', 'max:16'],

            // Icerik: autosave yarim veri gonderir — hicbiri zorunlu degil.
            // Eksiksizlik yayin aninda aranir (Faz 7).
            'invitation.title' => ['sometimes', 'nullable', 'string', 'max:120'],
            'invitation.subtitle' => ['sometimes', 'nullable', 'string', 'max:255'],
            'invitation.names' => ['sometimes', 'nullable', 'string', 'max:120'],
            'invitation.venue' => ['sometimes', 'nullable', 'string', 'max:180'],
            // Faz 10 (10.19): yalnizca web adresi. Duz `url` kurali onlarca sema
            // kabul ediyor (smb://, ms-settings://…); misafir tiklayinca
            // tarayici isletim sistemine uygulama actirir. Harita bir web sayfasidir.
            'invitation.mapUrl' => ['sometimes', 'nullable', 'string', 'url:http,https', 'max:2048'],
            // Faz 31.8 (K283): haritadan seçilen yer. Enlem ve boylam birlikte gelir ya da hiç gelmez
            // (`sometimes` yok: biri eksikken `required_with` öbürünü yine sorsun).
            'invitation.venueAddress' => ['sometimes', 'nullable', 'string', 'max:255'],
            'invitation.venueLat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:invitation.venueLng'],
            'invitation.venueLng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:invitation.venueLat'],
            'invitation.venuePlaceId' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9_-]+$/'],
            'invitation.date' => ['sometimes', 'nullable', 'date'],

            // K63: IANA saat dilimi kimligi. 'timezone' kurali degeri PHP'nin
            // kayitli listesine karsi dogrular — uydurma bir deger ('TR+3')
            // Ayrıntı: docs/rehber/app/Http/Requests/Invitation/InvitationRequest.md §K18-3
            'invitation.timezone' => ['sometimes', 'nullable', 'string', 'timezone', 'max:64'],

            'invitation.showEnvelope' => ['sometimes', 'boolean'],
            'invitation.showTimer' => ['sometimes', 'boolean'],
            'invitation.showTimeline' => ['sometimes', 'boolean'],
            'invitation.showGallery' => ['sometimes', 'boolean'],
            'invitation.showGift' => ['sometimes', 'boolean'],
            'invitation.showRSVP' => ['sometimes', 'boolean'],

            'invitation.bankName' => ['sometimes', 'nullable', 'string', 'max:80'],
            'invitation.accountHolder' => ['sometimes', 'nullable', 'string', 'max:120'],
            // Faz 10 (10.62 · K105): her kayitta bicim + mod-97. Bosluk ve kucuk
            // harf kabul edilir; deger yazildigi gibi saklanir (Iban::isValid
            // Ayrıntı: docs/rehber/app/Http/Requests/Invitation/InvitationRequest.md §K18-4
            'invitation.iban' => ['sometimes', 'nullable', 'string', 'max:34', 'iban'],
            'invitation.giftOptions' => ['sometimes', 'nullable', 'array', 'max:10'],
            // Faz 10 (10.19, K92): `strict` — duz `integer` true'yu 1, "500"u 500
            // sayar ve degeri OLDUGU GIBI kaydeder; public yanit frontend'e
            // `number[]` yerine [true, "500"] doner.
            'invitation.giftOptions.*' => ['integer:strict', 'min:0', 'max:1000000'],

            'invitation.rsvpDeadline' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'invitation.askMenuPreference' => ['sometimes', 'boolean'],

            // Faz 24 (K302): davetiyenin dili; gecerli diller metin sozlesmesinden (v2.0: yalnizca tr).
            'invitation.locale' => ['sometimes', 'string', 'in:'.implode(',', TextSlots::locales())],
            // Faz 24 (K303, K304): degistirilen sabit metinler. Bilinmeyen anahtar, sinir asimi,
            // tek satirlikta satir sonu, eksik yer tutucu, desteklenmeyen dil -> 'text_overrides'.
            // Paket kurali burada DEGIL: yayinda ve yayindaki guncellemede TierResolver'da (K305).
            'invitation.textOverrides' => ['sometimes', 'nullable', 'array', TextSlots::RULE],

            // K44: id STRING'dir ve taninmayan deger hata degil, YENI satir demektir.
            // Aidiyet kontrolu senkronizasyonda, iliski uzerinden yapilir (3.10).
            'invitation.timelineEvents' => ['sometimes', 'array', 'max:50'],
            'invitation.timelineEvents.*.id' => ['nullable', 'string', 'max:64'],
            'invitation.timelineEvents.*.time' => ['nullable', 'string', 'date_format:H:i'],
            'invitation.timelineEvents.*.title' => ['nullable', 'string', 'max:120'],
            'invitation.timelineEvents.*.description' => ['nullable', 'string', 'max:1000'],

            ...$this->sectionRules(),
        ];
    }

    /**
     * Faz 31 (K280, K281): v2.2 bölümleri. Hazır özellik anahtarının listesi frontend'in malı; burada biçim ve sınır.
     * Ayrıntı: docs/rehber/app/Http/Requests/Invitation/InvitationRequest.md §Faz 31
     *
     * @return array<string, list<string>>
     */
    private function sectionRules(): array
    {
        $rules = [];
        foreach (['showVenueFeatures', 'showEventFeatures', 'showMenu', 'showEvents', 'showFaq', 'showContacts', 'showAccommodation'] as $flag) {
            $rules["invitation.{$flag}"] = ['sometimes', 'boolean'];
        }

        foreach (['venueFeatures', 'eventFeatures'] as $field) {
            $base = "invitation.{$field}";
            $rules += [
                $base => ['sometimes', 'nullable', 'array'],
                "{$base}.items" => ['sometimes', 'array', 'max:20'],
                "{$base}.items.*" => ['array'],
                "{$base}.items.*.key" => ['nullable', 'string', 'regex:/^[a-z0-9_]{1,40}$/', "required_without:{$base}.items.*.label"],
                "{$base}.items.*.label" => ['nullable', 'string', 'max:60'],
                "{$base}.items.*.note" => ['nullable', 'string', 'max:120'],
                "{$base}.note" => ['sometimes', 'nullable', 'string', 'max:500'],
            ];
        }

        return $rules + [
            'invitation.menu' => ['sometimes', 'nullable', 'array'],
            'invitation.menu.courses' => ['sometimes', 'array', 'max:10'],
            'invitation.menu.courses.*' => ['array'],
            'invitation.menu.courses.*.title' => ['required', 'string', 'max:60'],
            'invitation.menu.courses.*.items' => ['sometimes', 'array', 'max:15'],
            'invitation.menu.courses.*.items.*' => ['string', 'max:80'],
            // LCV'deki seçim listesi; rsvps.menu_preference string(60) ile aynı sınır.
            'invitation.menu.options' => ['sometimes', 'array', 'max:8'],
            'invitation.menu.options.*' => ['string', 'distinct', 'max:60'],
            'invitation.menu.note' => ['sometimes', 'nullable', 'string', 'max:300'],

            // Duvar saati, `date` ile aynı biçim ve davetiyenin saat dilimi.
            'invitation.events' => ['sometimes', 'nullable', 'array', 'max:6'],
            'invitation.events.*' => ['array'],
            'invitation.events.*.title' => ['required', 'string', 'max:80'],
            'invitation.events.*.startsAt' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'invitation.events.*.venue' => ['nullable', 'string', 'max:180'],
            'invitation.events.*.address' => ['nullable', 'string', 'max:255'],
            'invitation.events.*.mapUrl' => ['nullable', 'string', 'url:http,https', 'max:2048'],
            'invitation.events.*.note' => ['nullable', 'string', 'max:300'],

            'invitation.faq' => ['sometimes', 'nullable', 'array', 'max:20'],
            'invitation.faq.*' => ['array'],
            'invitation.faq.*.q' => ['required', 'string', 'max:150'],
            'invitation.faq.*.a' => ['nullable', 'string', 'max:1000'],

            'invitation.contacts' => ['sometimes', 'nullable', 'array', 'max:4'],
            'invitation.contacts.*' => ['array'],
            'invitation.contacts.*.name' => ['required', 'string', 'max:80'],
            'invitation.contacts.*.role' => ['nullable', 'string', 'max:60'],
            // tel: ve wa.me bağlantısına girer: yalnızca rakam, baştaki +, boşluk, tire, parantez.
            'invitation.contacts.*.phone' => ['required', 'string', 'regex:/^\+?[0-9 ()-]{7,20}$/'],
            'invitation.contacts.*.whatsapp' => ['sometimes', 'boolean'],

            'invitation.accommodation' => ['sometimes', 'nullable', 'array', 'max:6'],
            'invitation.accommodation.*' => ['array'],
            'invitation.accommodation.*.name' => ['required', 'string', 'max:120'],
            'invitation.accommodation.*.url' => ['nullable', 'string', 'url:http,https', 'max:2048'],
            'invitation.accommodation.*.distance' => ['nullable', 'string', 'max:40'],
            'invitation.accommodation.*.note' => ['nullable', 'string', 'max:300'],
        ];
    }

    /**
     * Dogrulanmis girdiyi Invitation kolonlarina esler.
     *
     * 🔴 array_key_exists kullaniliyor, isset DEGIL: isset(null) false doner ve
     * kullanici bir alani TEMIZLEYEMEZDI.
     *
     * @return array<string, mixed>
     */
    public function invitationAttributes(): array
    {
        $data = $this->validatedInvitation();
        $attributes = [];

        foreach (self::COLUMN_MAP as $field => $column) {
            if (array_key_exists($field, $data)) {
                $attributes[$column] = $data[$field];
            }
        }

        return $attributes;
    }

    /**
     * Program adimlari — istekte hic yoksa null doner.
     *
     * null ile bos dizi FARKLIDIR: null "dokunma", [] "hepsini sil" demektir.
     *
     * @return list<array<string, mixed>>|null
     */
    public function timelineEvents(): ?array
    {
        $data = $this->validatedInvitation();

        if (! array_key_exists('timelineEvents', $data)) {
            return null;
        }

        /** @var list<array<string, mixed>> $events */
        $events = $data['timelineEvents'];

        return $events;
    }

    /** Store 'required', Update 'sometimes','required' verir. */
    /** @return list<string> */
    abstract protected function catalogPresence(): array;

    /**
     * D5: Action'a giden veri validated()'ten gelir, all()'dan degil.
     *
     * @return array<string, mixed>
     */
    private function validatedInvitation(): array
    {
        /** @var array{invitation?: array<string, mixed>} $validated */
        $validated = $this->validated();

        return $validated['invitation'] ?? [];
    }
}
