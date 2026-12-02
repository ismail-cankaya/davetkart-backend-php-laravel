# `database/migrations/2026_12_02_100000_add_v22_content_to_invitations_table.php`

Faz 31 (K280). Yedi bayrak (`show_venue_features`, `show_event_features`, `show_menu`, `show_events`, `show_faq`,
`show_contacts`, `show_accommodation`; `boolean default false`, K6) ve yedi `jsonb null` içerik sütunu
(`venue_features`, `event_features`, `menu`, `events`, `faq`, `contacts`, `accommodation`). Biçimler:
`app/Http/Requests/Invitation/InvitationRequest.md` §Faz 31.

Sütunlar döngüyle değil tek tek yazılı: Larastan şemayı migration'lardan statik okur, döngüdeki sütunları görmez.
Modelde aynı bayrakların bellekteki varsayılanı (`$attributes`) var: `CreateInvitationAction` kaydı tazelemeden döndürür,
ilk yanıt `null` yerine `false` taşısın diye.
