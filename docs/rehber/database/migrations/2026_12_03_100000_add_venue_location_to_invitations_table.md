# `database/migrations/2026_12_03_100000_add_venue_location_to_invitations_table.php`

Faz 31.8 (K283). Mekânın haritadaki yeri: `venue_address` (255), `venue_lat` / `venue_lng` (`decimal(9,6)`, ~11 cm),
`venue_place_id` (255, Google yer kimliği). Hepsi `null`.

`map_url` kalır: misafirin "Yol Tarifi Al" bağlantısı ve sütunlardan önceki kayıtlar onu kullanır; frontend seçimden
ikisini birlikte üretir. Modelde `venue_lat` / `venue_lng` `float` cast'li: PostgreSQL `decimal`'i metin döndürür,
istemciye sayı gitmeli. Kurallar: `app/Http/Requests/Invitation/InvitationRequest.md` §Faz 31.8.
