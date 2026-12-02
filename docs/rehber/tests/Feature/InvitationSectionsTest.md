# `tests/Feature/InvitationSectionsTest.php`

Faz 31 (K280–K282). v2.2 bölümlerinin sözleşmesi:

- Sahip her bölümü kaydeder ve aynen geri okur; yeni davetiyede bayraklar `false`, listeler `[]`, nesneler `null`.
- Bilinmeyen iç anahtar saklanmaz (`validated()`).
- Biçim hataları (`malformed_sections_are_refused`, 13 veri kümesi) `VALIDATION_FAILED` ve alan yolu döner.
- Misafir yanıtı kapalı bölümün verisini taşımaz (C4); LCV'nin menü seçenekleri (`menuOptions`) menü bölümü kapalıyken de gelir.
- Bölümler Standart pakette de kaydedilir (K282).
- Taslak katmanı listelerin sırasını korur: SSS'nin sırasını değiştirmek bekleyen değişikliktir ve yayınlanır.
- İmzalı önizleme taslaktaki bölümü gösterir, misafir sayfası göstermez.
