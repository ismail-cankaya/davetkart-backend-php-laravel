# Faz 31 — v2.2 Davetiye özellikleri (backend payı)

> **Tarih:** 2 Aralık 2026 · **Dal:** `faz-31-v2.2-features` (`main`'den) · **Kararlar:** K279–K283 (docs
> `decisions/addenda/PHP-LARAVEL-SETUP-EK-FAZ-31.md`) · **Takip:** docs `phases/faz-31/`

## Ne kuruldu

| Adım | Parçalar | Not |
|---|---|---|
| 31.1 | Migration `2026_12_02_100000_add_v22_content_to_invitations_table`, `Invitation` (fillable, cast, `$attributes`), `InvitationRequest::sectionRules()`, `InvitationResource::PENDING_FIELDS`, `InvitationPayloadResource`, `PublicInvitationResource` | Salon/düğün özellikleri, menü, etkinlikler, SSS, iletişim, konaklama. Misafir yanıtında kapalı bölüm yok (C4); `menuOptions` LCV açıkken. Taslak katmanı ve imzalı önizleme değişmeden çalışır (sütun düzeyinde) |
| 31.7 | `contracts/text-slots.json` (frontend kopyası) | Yeni misafir metin anahtarları |
| 31.8 | Migration `2026_12_03_100000_add_venue_location_to_invitations_table`, `Invitation` (`venue_lat/lng` float cast), `InvitationRequest` (konum kuralları), üç resource, `InvitationVenueLocationTest`, nginx CSP (rapor kipi) + `geolocation=(self)`, duman testi | Google Haritalar konum seçici (K283); `map_url` yol tarifi için sürer |

## Kapılar

| Adım | Sonuç |
|---|---|
| 31.1 | `composer test:parallel` **1436/1436** · `InvitationSectionsTest` 21/21 · PHPStan 0 hata (`storage/phpstan` bayat önbelleği silindikten sonra) · Pint geçti |
| 31.8 | `test --parallel` **1448/1448** · `InvitationVenueLocationTest` 12/12 · PHPStan 0 hata (`storage/phpstan` silinerek) · Pint geçti |
