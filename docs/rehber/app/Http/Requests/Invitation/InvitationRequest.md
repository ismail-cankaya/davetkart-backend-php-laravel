# `app/Http/Requests/Invitation/InvitationRequest.php`

> **Kod dosyası:** `app/Http/Requests/Invitation/InvitationRequest.php` (abstract)
> **Faz:** 3 — Invitation dilimi, dosya 3.8 (1/3) · 🆕 Faz 7 (`timezone`) · 🆕 **Faz 10, adım 10.19** (`mapUrl`, `giftOptions`: dosyanın sonu)
> **Alt sınıflar:** [`StoreInvitationRequest.md`](StoreInvitationRequest.md) ·
> [`UpdateInvitationRequest.md`](UpdateInvitationRequest.md)
> **Bağlantılı:** [`RegisterRequest.md`](../Auth/RegisterRequest.md) — FormRequest temelleri orada

---

## 1. Katmandaki yeri

```
Route → Middleware → [FormRequest] → Controller → Action → Model → Resource
                          ↑
                     bu dosya
```

FormRequest iki iş yapar:

1. **Doğrular** — geçersiz veri Action'a hiç ulaşmaz
2. **Çevirir** — camelCase istek alanlarını snake_case kolonlara eşler

İkincisi bu katmanın işidir çünkü **HTTP alan adlarını bilmek Action'ın işi
değildir** (D4). Action saf veri alır; yarın alan adı değişirse yalnızca burası
değişir.

---

## 2. 🔴 Gövde neden `{ invitation: {...} }` diye sarılı?

Frontend zaten böyle gönderiyor (`services/invitations.ts`), ama biz onu
kolaylık olsun diye korumuyoruz. Bu sarmalın **yapısal bir güvenlik anlamı** var.

Kayıt iki farklı veri sınıfı taşır:

| Sınıf | Örnek | Sahibi |
|---|---|---|
| **Sunucu üstverisi** | `id`, `status`, `updatedAt`, `publishedAt` | Backend |
| **Tasarım verisi** | `title`, `showGift`, `timelineEvents`… | Kullanıcı |

Düz bir gövde kullansaydık ikisi aynı düzlemde olurdu ve `status` göndermeye
çalışan bir istek "yanlışlıkla geçebilir mi?" sorusunu her katmanda yeniden
sormamız gerekirdi.

Sarmalla birlikte cevap yapısal: **`status` diye bir alan `invitation` içinde
tanımlı değil**, dolayısıyla `validated()` onu hiç görmez. `#[Fillable]` (3.4)
zaten ikinci savunma hattıydı; bu üçüncüsü değil, **birincisi**.

Yanıt tarafı da simetrik olacak (3.9):

```json
{ "data": { "id": "01K3...", "status": "saved", "updatedAt": "...",
            "invitation": { "title": "...", "showGift": false } } }
```

---

## 3. Kurallar neden camelCase yazılıyor? (D1)

```php
'invitation.categoryId' => ['required', 'string', 'max:32'],
```

`category_id` değil `categoryId`. Sebep: **doğrulama gelen veriye bakar.**
İstek `categoryId` gönderiyorsa kural da onu aramalıdır.

İkinci bir sonucu daha var — hata yanıtındaki alan adları da bu adları taşır:

```json
{ "error": { "code": "VALIDATION_FAILED",
             "fields": { "invitation.categoryId": [ { "rule": "required" } ] } } }
```

Frontend `categoryId` alanını biliyor, `category_id`'yi bilmiyor. Hata mesajını
doğru input'un altına yazabilmesi için anahtarın **gönderdiği adla** dönmesi
gerekir.

### Noktalı gösterim (`dot notation`)

`'invitation.timelineEvents.*.time'` üç katmanı ifade eder:

```
invitation          → nesne
  timelineEvents    → dizi
    *               → dizinin HER elemani
      time          → o elemanin alani
```

`*` joker karakterdir: kural dizideki tüm elemanlara ayrı ayrı uygulanır ve hata
anahtarları gerçek indeksle döner (`invitation.timelineEvents.2.time`) — yani
frontend hangi satırın hatalı olduğunu bilir.

---

## 4. 🔴 Neredeyse hiçbir alan `required` değil

```php
'invitation.title' => ['sometimes', 'nullable', 'string', 'max:120'],
```

Davetiyenin başlığı zorunlu olmalı gibi görünüyor. Değil — ve sebebi 3.2'de
kolonları `nullable` yapmamızla aynı: **autosave.**

Kullanıcı başlığı silip yenisini yazmak için duraklarsa, o boş hâl 1,5 saniye
sonra sunucuya gider. `required` olsaydı editör "kaydedilemedi" derdi.

| An | Beklenti |
|---|---|
| Kaydetme (autosave) | Hiçbir şey — yarım veri normaldir |
| Yayınlama (Faz 7) | Eksiksizlik aranır |

Bu, Faz 2'nin **D3** kuralının biçimidir: *kalite kuralı yalnızca üretim anında
uygulanır.*

### `sometimes` ile `nullable` farkı

Sık karıştırılır:

| Kural | Anlamı |
|---|---|
| `sometimes` | Alan **istekte yoksa** kalan kuralları hiç uygulama |
| `nullable` | Alan var ama değeri `null` ise kalan kuralları uygulama |

İkisi birlikte üç durumu da kapsar:

```
alan hic yok        → sometimes devreye girer, sorun yok
alan var, null      → nullable devreye girer, sorun yok
alan var, dolu      → string, max:120 calisir
```

Boş string (`""`) hangi duruma girer? Laravel'in `ConvertEmptyStringsToNull`
global middleware'i onu `null`'a çevirir, yani ikinci duruma. Frontend
`mapUrl: ''` gönderiyor ve bu sayede sorunsuz geçiyor — Faz 2'nin **20. dersi**:
*savunma kodu yazmadan önce framework'ün ne yaptığını oku.*

---

## 5. Katalog anahtarlarında içerik doğrulaması yok

```php
'invitation.categoryId' => ['required', 'string', 'max:32'],
```

`Rule::in(['dugun', 'kina', 'nisan', ...])` yazmadık. 3.2 §4'teki sahiplik
ölçütünün doğrudan sonucu:

> `categoryId`, `imageTheme` ve `palette` **frontend kataloğunun anahtarlarıdır.**

Geçerli listeyi backend'e yazsaydık, tasarımcının eklediği her yeni tema bir
backend deploy'u gerektirirdi. Sunum katmanındaki değişikliğin backend'i
kilitlemesi yanlış bir bağımlılıktır.

Koruma yine de var: `max:32` bir sınırdır, ve kolon `VARCHAR(32)`. Geçersiz bir
tema anahtarı gelirse sonuç, frontend'in o temayı bulamayıp varsayılana
düşmesidir — veri bozulmaz, güvenlik açığı doğmaz.

⚠️ Faz 7'de bu değişebilir: paywall "hangi temanın hangi planı gerektirdiğini"
bilmek zorunda kalırsa, liste `config/davetkart.php`'ye taşınır — deploy değil,
config değişikliği olur.

---

## 6. K44'ün sözleşmesi: `timelineEvents.*.id`

```php
'invitation.timelineEvents.*.id' => ['nullable', 'string', 'max:64'],
```

Üç karar var burada.

**1. `string`, `integer` değil.** Veritabanında `bigint` ama API sözleşmesinde
tüm id'ler metindir (3.3 §6). Resource `(string) $this->id` döndürdüğü için
gidiş-dönüş her zaman metin olur.

**2. `nullable` — K44'ün kalbi.** `id: null` "bu yeni bir adım" demektir; backend
kimliği kendisi üretir.

**3. `exists` kuralı BİLEREK yok.** Yazabilirdik:

```php
Rule::exists('timeline_events', 'id')->where('invitation_id', $id)   // ❌
```

İki sebeple yazmadık:

- **Bayat id 422 üretmemeli.** Kullanıcı bir adımı iki sekmede birden silmişse,
  ikinci sekmenin autosave'i artık var olmayan bir id gönderir. Doğru davranış
  "hata" değil, "o satır zaten yok, yenisini oluştur"dur. `exists` bunu 422'ye
  çevirip **autosave'i kilitlerdi.**
- **Güvenlik zaten başka yerde.** 3.10 eşleştirmeyi `$invitation->timelineEvents()
  ->find($id)` ile yapacak; ilişki sorguya `WHERE invitation_id = ?` ekler.
  Eşleşmeyen id yeni satır olur — **hiçbir durumda başkasının satırına
  yazılmaz.**

> **İlke:** Doğrulama katmanı **biçimi** denetler, **aidiyeti** değil. Aidiyet
> veriyi okuyan sorgunun kendi sorumluluğudur; oraya taşınırsa unutulamaz.

Bunun yan faydası: frontend henüz `tl-1` gibi eski id'ler gönderiyorken de
autosave çalışmaya devam eder (K44 geçiş dönemi).

---

## 7. 🔴 `array_key_exists`, `isset` değil

```php
foreach (self::COLUMN_MAP as $field => $column) {
    if (array_key_exists($field, $data)) {
        $attributes[$column] = $data[$field];
    }
}
```

PHP'de bu ikisi **aynı şey değildir**:

```php
$data = ['title' => null];

isset($data['title']);              // false  ← deger null diye "yok" sayar
array_key_exists('title', $data);   // true   ← anahtar VAR
```

`isset` yazsaydık somut sonucu şu olurdu: **kullanıcı bir alanı temizleyemezdi.**
Başlığı silip kaydeder, istek `title: null` taşır, `isset` onu atlar, eski başlık
veritabanında kalır. Kullanıcı sayfayı yenileyince sildiği metin geri gelir.

Sessiz, açıklanması zor ve gerçek bir hata. `array_key_exists` "gönderildi mi?"
sorusunu doğru sorar.

### Neden döngü, neden doğrudan `$data` değil?

Eşleme aynı zamanda bir **beyaz listedir** (C1). `phoneBackground` ve
`galleryImages` haritada yok:

| Alan | Neden dışarıda |
|---|---|
| `phoneBackground` | K41 — `preset_id`'den türetilir, kolonu yok |
| `galleryImages` | Faz 6'nın konusu, `media` tablosuna gidecek |

İkisi de istekte gelmeye devam ediyor, hata üretmiyor, ama Action'a **hiç
ulaşmıyor.**

---

## 8. `showRSVP` — sihirli dönüşümün neden olmadığının kanıtı

`CLAUDE.md` §1: *"Dönüşümler sihirli fonksiyonlarla değil, açıkça yazılmalıdır."*

Bunun somut kanıtı bu alanda:

```php
Str::snake('showEnvelope');   // => 'show_envelope'   ✅
Str::snake('showRSVP');       // => 'show_r_s_v_p'    ❌ boyle bir kolon yok
```

Otomatik dönüşüm 20 alanın 19'unda çalışır, birinde **sessizce** yanlış kolon
adı üretir. Sonuç: modül kaydedilmez, hiçbir hata çıkmaz, kullanıcı "işaretledim
ama kaydolmuyor" der.

Açık harita 21 satır yer kaplıyor. Karşılığında dönüşüm **denetlenebilir** —
okuduğunda ne olduğunu görürsün, tahmin etmezsin.

---

## 9. `timelineEvents()` — `null` ile `[]` neden farklı?

```php
public function timelineEvents(): ?array
{
    if (! array_key_exists('timelineEvents', $data)) {
        return null;
    }
    return $data['timelineEvents'];
}
```

| Dönen | İstekte ne vardı | 3.10 ne yapacak |
|---|---|---|
| `null` | Alan hiç gönderilmemiş | **Dokunma** — program aynen kalsın |
| `[]` | Boş dizi gönderilmiş | **Hepsini sil** — kullanıcı tüm adımları kaldırdı |

İkisini birleştirseydik (örneğin ikisine de `[]` deseydik), kısmi bir güncelleme
kullanıcının programını sessizce silerdi.

Bu, `array_key_exists` kararının koleksiyon düzeyindeki karşılığıdır: **"yok" ile
"boş" farklı bilgilerdir.**

---

## 10. Neden abstract sınıf, neden kopyalama değil?

30 küsur kural iki istekte de aynı. Kopyalasaydık, yarın `max:120`'yi
`max:150` yapan biri iki dosyadan birini unuturdu — ve fark ancak birileri uzun
başlık yazınca ortaya çıkardı.

Faz 2'nin **C3** kuralı: *aynı sözleşmeyi üreten iki uç tek yerden üretir.*

Değişen tek şey, katalog anahtarlarının zorunluluğu:

| | Store | Update |
|---|---|---|
| `catalogPresence()` | `['required']` | `['sometimes', 'required']` |

Alt sınıflar **yalnızca** bu farkı taşıyor — dörder satır. Buna *Template
Method* deseni denir: iskelet üst sınıfta, değişen adım alt sınıfta.

---

## 11. `authorize()` neden `true`?

```php
public function authorize(): bool
{
    return true;
}
```

FormRequest yetki de kontrol edebilir. Etmiyoruz, çünkü yetki kararı 3.7'de
`InvitationPolicy`'ye verildi ve controller `authorizeResource` ile onu
çağıracak (3.11).

Buraya da yazsaydık kural **iki yerde** olurdu — Policy'yi yazma gerekçemizin
tam tersi. `true` demek "yetki kontrolü yok" değil, **"yetki kontrolü burada
değil"** demektir.

---

## 12. Sık yapılan hatalar

| # | Hata | Ne olur | Doğrusu |
|---|---|---|---|
| 1 | Kuralları snake_case yazmak | Doğrulama hiç çalışmaz, `fields` yanlış anahtar döner | camelCase (D1) |
| 2 | `isset` kullanmak | Kullanıcı alanı **temizleyemez** | `array_key_exists` |
| 3 | `Str::snake()` ile otomatik eşleme | `showRSVP` → `show_r_s_v_p` | Açık harita |
| 4 | İçerik alanlarına `required` | Autosave 422 alır | `sometimes` + `nullable` |
| 5 | `timelineEvents.*.id`'ye `exists` | Bayat id autosave'i kilitler | Aidiyet 3.10'da |
| 6 | `null` ile `[]`'i aynı saymak | Kısmi güncelleme programı siler | Ayır |
| 7 | Kuralları iki dosyaya kopyalamak | Biri güncellenir, diğeri unutulur | Ortak taban (C3) |
| 8 | `all()` kullanmak | Beklenmeyen alanlar geçer | `validated()` (D5) |
| 9 | Katalog anahtarlarına `Rule::in` | Her yeni tema backend deploy'u ister | Yalnızca uzunluk |

---

## 13. Kendin dene

Bu dosya HTTP olmadan denenemez; 3.11'de rotalar yazılınca tam turu göreceğiz.
Şimdilik kural mantığını `tinker`'da sınayabilirsin:

```php
use Illuminate\Support\Facades\Validator;

$kurallar = [
    'invitation.title' => ['sometimes', 'nullable', 'string', 'max:120'],
    'invitation.timelineEvents.*.time' => ['nullable', 'string', 'date_format:H:i'],
];

// Alan hic yok → gecer
Validator::make(['invitation' => []], $kurallar)->passes();                    // => true

// Alan var, null → gecer (kullanici temizledi)
Validator::make(['invitation' => ['title' => null]], $kurallar)->passes();     // => true

// Gecersiz saat → kalir
$v = Validator::make(
    ['invitation' => ['timelineEvents' => [['time' => '25:99']]]],
    $kurallar
);
$v->passes();            // => false
$v->failed();            // => ["invitation.timelineEvents.0.time" => ["DateFormat" => ["H:i"]]]
```

Son satır önemli: hata anahtarı **hangi satırın** hatalı olduğunu söylüyor
(`...0.time`). Frontend bu bilgiyle doğru input'u işaretleyebilir.

`isset` tuzağını da gör:

```php
$data = ['title' => null];
isset($data['title']);              // => false
array_key_exists('title', $data);   // => true
```

```powershell
composer check
```

---

## 14. Terim sözlüğü

| Terim | Anlamı |
|---|---|
| **FormRequest** | Doğrulama ve yetki kontrolünü taşıyan istek sınıfı |
| **`sometimes`** | Alan istekte yoksa kalan kuralları atla |
| **`nullable`** | Alan `null` ise kalan kuralları atla |
| **Noktalı gösterim** | İç içe yapıya `a.b.c` ile erişim |
| **Joker** (`*`) | Dizinin her elemanına kural uygulama |
| **Beyaz liste** | İzin verilenleri sayma; sayılmayan düşer |
| **Template Method** | İskeleti üst sınıfta, değişen adımı alt sınıfta tutan desen |
| **`validated()`** | Yalnızca kuralı olan alanları döndüren dizi |

---

## 15. Sırada ne var?

**3.9 — `InvitationResource` ailesi**

Yanıt tarafı. Orada:

- 🔴 **C1** sınavı: Resource bir beyaz listedir — `iban` kapalı modülde sızmamalı
- `phoneBackground` burada **türetilir** (K41)
- `id` alanları metne çevrilir
- `whenLoaded('timelineEvents')` ile N+1 önleme
- Üç sınıf: `InvitationResource` (üstveri) · `InvitationPayloadResource` (tasarım)
  · `TimelineEventResource`

---

## 🆕 Faz 7 eklemesi — `timezone` (K63)

İki satır eklendi:

```php
private const COLUMN_MAP = [
    …
    'timezone' => 'timezone',      // camelCase = snake_case, ama listede AÇIKÇA
];

'invitation.timezone' => ['sometimes', 'nullable', 'string', 'timezone', 'max:64'],
```

### 1. Adı aynı olsa bile haritaya yazılıyor

`'timezone' => 'timezone'` gereksiz görünüyor. Değil: **`COLUMN_MAP` bir beyaz
listedir** (C1). `invitationAttributes()` yalnızca bu haritadaki alanları
geçirir; listede olmayan alan (`phoneBackground`, `galleryImages`) **sessizce
düşer**.

Yazılmasaydı doğrulamadan geçen değer Action'a hiç ulaşmaz ve kullanıcı
"kaydettim ama kaydolmuyor" derdi — hata ayıklaması sinir bozucu bir sessiz
başarısızlık.

### 2. `'timezone'` doğrulama kuralı

Laravel'in `timezone` kuralı değeri PHP'nin **kayıtlı IANA listesine** karşı
doğrular:

```
'Europe/Istanbul'  ✅
'GMT+3'            ❌
'TR'               ❌
'europe/istanbul'  ❌ (büyük/küçük harf duyarlı)
```

Uydurma bir değer veritabanına **hiç ulaşmaz** — ve ulaşsaydı sayaç sessizce
bozulurdu, çünkü `CarbonImmutable::now('TR+3')` bir exception fırlatır ve LCV
ucu 500 verirdi.

**D6** kontrolü: bu bir **string kuraldır**, kural nesnesi değil. Hata zarfına
`{"rule": "timezone"}` diye çıkar; sınıf adı sızmaz.

> ⚠️ Faz 7'de aynı tuzağa `StoreCheckoutRequest`'te bir kez daha düşülmek
> üzereydi: `Rule::enum(SubscriptionTier::class)` yazılmıştı ve
> `{"rule":"illuminate\\validation\\rules\\enum"}` sızdıracaktı. Düz `'in:'`
> kuralına çevrildi (7.18).

### 3. `max:64` neden var?

Kolon `varchar(64)`. Doğrulama ile şema **aynı şeyi** söylemeli; yoksa uzun bir
değer veritabanı hatasına, o da bir **500**'e dönüşürdü. En uzun kayıtlı IANA
kimliği 32 karakterin altında, yani sınır rahat.

### 4. `nullable` — `null` bir bilgidir (N4)

`null` = *"sahip henüz saat dilimi seçmedi"*. `array_key_exists` kullanımı
sayesinde kullanıcı alanı **temizleyebiliyor** (`isset` kullanılsaydı `null`
gönderimi sessizce yok sayılırdı — bu kılavuzun ana bölümündeki aynı tuzak).

---

## 🆕 Faz 10 eklemesi — `mapUrl` ve `giftOptions` (10.19)

> **Kapattığı bulgular:** test denetimi **K-8** (`mapUrl`) ve **K-7** (`giftOptions`) ·
> gözden geçirme raporu §6.3 · **K92** (`integer:strict`)
> **Test:** [`InvitationTest.md`](../../../../tests/Feature/InvitationTest.md) §11

### 1. `mapUrl` → `url:http,https`

```php
'invitation.mapUrl' => ['sometimes', 'nullable', 'string', 'url:http,https', 'max:2048'],
```

Parametresiz `url` kuralı bir **protokol listesine** karşı doğrular ve o liste
onlarca şema içerir. Denetim (24 Eylül) şunları **200** ile kaydettirdi:

| Değer | Misafir tıklayınca |
|---|---|
| `smb://saldirgan.example/paylasim` | Windows dosya paylaşımına bağlanmaya çalışır; bazı yapılandırmalarda **kimlik bilgisi özetini** karşı sunucuya gönderir |
| `ms-settings://display` | Windows ayarlar uygulamasını açar |

`javascript:`, `file:` ve `data:` zaten reddediliyordu. Kalan açık, *"harita"*
alanının bir web sayfası dışında bir şey olabilmesiydi. Harita her zaman bir web
sayfasıdır (Google Maps, Yandex, Apple Maps paylaşım bağlantıları). Liste bu
yüzden iki protokole indi.

**Hata zarfına etkisi (bilinçli):** `url` kuralının parametreleri artık zarfta
görünüyor:

```json
{ "rule": "url", "params": { "values": ["http", "https"] } }
```

`ApiExceptionRenderer::RULE_PARAM_NAMES`'te `url` yok, bu yüzden parametreler
`values` altında toplanıyor. `integer:strict`'in `strict`'i bilerek gizleniyordu,
çünkü o bir uygulama ayarı. Protokol listesi ise istemcinin işine yarayan bir
bilgi (*"bağlantı http ya da https ile başlamalı"*). Sözleşmeye yalnızca
**ekleme**: frontend `rule`'a bakıyor, fazladan `params` hiçbir şeyi kırmaz.

### 2. `giftOptions.*` → `integer:strict` (K92)

```php
'invitation.giftOptions.*' => ['integer:strict', 'min:0', 'max:1000000'],
```

Laravel'in düz `integer` kuralı `filter_var(..., FILTER_VALIDATE_INT)` kullanır:
`true` → 1, `"500"` → 500 geçer. Ama değer **dönüştürülmeden** kaydedilir:

```
PUT giftOptions: [true, "500"]   →  200
GET /public/...                  →  "giftOptions": [true, "500"]
```

Frontend `number[]` bekliyor; `true + 250` gibi bir hesap sessizce `251` üretir.
`strict` yalnızca gerçek JSON tam sayılarını kabul eder. Aynı düzeltme
`ef7c692`'de LCV'nin `guestCount`'una yapılmıştı (K-7'nin ilk yarısı); bu adım
ikinci yarısı.

> `integer` kuralının `strict` parametresi hata zarfına **sızmaz**
> (`RULE_PARAM_NAMES['integer'] = []`, K-5). Test bunu da iddia ediyor.

---

## 🆕 Faz 10 (10.62 · K105) — `invitation.iban` → `iban` kuralı

```php
'invitation.iban' => ['sometimes', 'nullable', 'string', 'max:34', 'iban'],
```

Her kayıtta biçim + mod-97 (`Iban.md`). Boşluk ve küçük harf kabul ediliyor; değer yazıldığı gibi
saklanıyor. Boş (`null`) hâlâ geçerli: hediye modülü kapalıyken IBAN zorunlu değil.

## K18 taşıması (Faz 24, 2026-11-28)

`app/Http/Requests/Invitation/InvitationRequest.php` değiştiği için K18 cırcırı dosyanın tamamını denetledi; 3 satırı aşan yorum blokları kısaltıldı, tam metinleri aşağıda (değiştirilmeden).

### K18-1

Eski satır 10, şunun üstünde: `abstract class InvitationRequest extends FormRequest`.

> Store ve Update isteklerinin ortak kural tabani.
> D1: kurallar istegin GONDERDIGI adlarla (camelCase) yazilir.
> D4: camelCase -> snake_case eslemesi bu katmanda yapilir; Action HTTP alan
> adlarini bilmez.
> Ayrintili aciklama: docs/rehber/app/Http/Requests/Invitation/InvitationRequest.md

### K18-2

Eski satır 20, şunun üstünde: `private const COLUMN_MAP = [`.

> Istek alani -> veritabani kolonu. ACIKCA yazilir, turetilmez.
> `showRSVP` sihirli bir donusumle `show_rsvp` olmaz (Str::snake onu
> `show_r_s_v_p` yapar). Listede olmayan alan (phoneBackground,
> galleryImages) sessizce dusser — beyaz liste (C1).

### K18-3

Eski satır 90, şunun üstünde: `'invitation.timezone' => ['sometimes', 'nullable', 'string', 'timezone', 'max:64'],`.

> K63: IANA saat dilimi kimligi. 'timezone' kurali degeri PHP'nin
> kayitli listesine karsi dogrular — uydurma bir deger ('TR+3')
> veritabanina hic ulasmaz. Kural ADI sozlesmenin parcasidir (D6):
> hata zarfina {"rule":"timezone"} diye cikar, sinif adi sizmaz.

### K18-4

Eski satır 105, şunun üstünde: `'invitation.iban' => ['sometimes', 'nullable', 'string', 'max:34', 'iban'],`.

> Faz 10 (10.62 · K105): her kayitta bicim + mod-97. Bosluk ve kucuk
> harf kabul edilir; deger yazildigi gibi saklanir (Iban::isValid
> kendi icinde normalize eder). max:34 kolonun boyu: dortlu
> gruplanmis TR IBAN'i 32 karakter, sigar.

### Faz 31

`sectionRules()`: v2.2 bölümleri (K280–K282). Yedi `show*` bayrağı ve yedi içerik alanı:

| Alan | Biçim | Sınır |
|---|---|---|
| `venueFeatures`, `eventFeatures` | `{items: [{key?, label?, note?}], note?}` | ≤20 öğe; `key` `[a-z0-9_]{1,40}`, yoksa `label` (≤60) zorunlu; `note` ≤120, genel not ≤500 |
| `menu` | `{courses: [{title, items[]}], options[], note?}` | ≤10 kurs × ≤15 öğe (≤80); `options` ≤8, tekrarsız, ≤60 (`rsvps.menu_preference` sütunu kadar) |
| `events` | `[{title, startsAt?, venue?, address?, mapUrl?, note?}]` | ≤6; `startsAt` `date` gibi duvar saati `Y-m-d\TH:i` (davetiyenin saat dilimi); `mapUrl` yalnızca http/https (10.19 ile aynı gerekçe) |
| `faq` | `[{q, a?}]` | ≤20; soru ≤150, cevap ≤1000 |
| `contacts` | `[{name, role?, phone, whatsapp?}]` | ≤4; telefon `tel:` ve `wa.me` bağlantısına girdiği için yalnızca rakam, `+`, boşluk, tire, parantez |
| `accommodation` | `[{name, url?, distance?, note?}]` | ≤6; `url` http/https |

Hazır özellik anahtarlarının listesi frontend'in malı (K281): backend yalnızca biçimi bilir, yeni hazır seçenek backend
değişikliği istemez. `validated()` kuralı olmayan iç anahtarları atar; jsonb'ye yalnızca tanımlı alanlar yazılır.
Paket kuralı yok (K282).

## Faz 31.8 (K283) — mekân konumu

| Alan | Kural |
|---|---|
| `venueAddress` | metin ≤255 |
| `venueLat`, `venueLng` | sayı; −90…90 / −180…180; **birlikte** (`required_with`) |
| `venuePlaceId` | ≤255, yalnız `[A-Za-z0-9_-]` (Google yer kimliği biçimi) |

🔴 Enlem/boylam kurallarında `sometimes` yok: `sometimes` alan gelmeyince bütün kuralları atlar, yalnız biri gönderilince
öbürünün `required_with`'i hiç çalışmazdı (testte 200 döndü). İkisi de gelmeyince `required_with` tetiklenmez, kısmi
otomatik kayıt etkilenmez.
