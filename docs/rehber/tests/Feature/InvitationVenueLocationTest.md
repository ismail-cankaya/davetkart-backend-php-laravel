# `tests/Feature/InvitationVenueLocationTest.php`

Faz 31.8 (K283): mekân konumu sütunları.

| Test | Kanıtladığı |
|---|---|
| `the_owner_saves_the_picked_place_and_reads_it_back_as_numbers` | Dört alan yazılır; `venueLat` yanıtta sayı (cast) |
| `an_invitation_without_a_picked_place_reads_empty` | Seçilmemiş konum `''` / `null` |
| `clearing_the_location_stores_nulls` | Temizleme sütunları `null` yapar |
| `malformed_locations_are_refused` (7 durum) | Aralık dışı enlem/boylam, biri eksik, metin enlem, biçimsiz yer kimliği, uzun adres → 422 |
| `guests_get_the_location_with_the_venue` | Misafir yanıtında konum (bayrağa bağlı değil; mekân her zaman gider) |
| `moving_the_pin_on_a_published_invitation_is_a_pending_change` | Aynı nokta taslak değişikliği sayılmaz (decimal ↔ sayı); yeni nokta taslağa gider, yayınla ile geçer |
