<p align="center"><img src="frontend/assets/universe.svg" width="92" alt="UniVerse"></p>

# UniVerse

**Kampüsünü geliştir. Bilgini paylaş. Geleceğini şekillendir.**

UniVerse, Atatürk Üniversitesi öğrencilerinin kampüs hizmetlerine ilişkin taleplerini takip edebildiği, ders deneyimlerini birbirine aktarabildiği ve sektör profesyonellerinden mentorluk alabildiği Türkçe ve İngilizce bir web uygulamasıdır.

Erzurum'daki üniversite yaşamı için geliştirilen bu yarışma projesi, üniversitenin resmî hizmeti değildir. Yerel sunumda kullanılan örnek kişiler, talepler, değerlendirmeler ve iş birlikleri kurgusaldır.

## İçindekiler

- [Özellikler](#özellikler)
- [Roller](#roller)
- [Kurulum](#kurulum)
- [Mimari](#mimari)
- [Veri yönetimi](#veri-yönetimi)
- [Testler](#testler)
- [Canlı sunum](#canlı-sunum)
- [Sorun giderme](#sorun-giderme)
- [Geliştiriciler](#geliştiriciler)

## Özellikler

### 1. Kampüs Sesi

[Öğrenci ekranı](frontend/pages/campus.html) üzerinden öğrenciler konum belirterek sorun bildirebilir veya öneri oluşturabilir. Aynı sorunu yaşayan öğrenciler mevcut kaydı destekleyebilir. Her hesap aynı talebe bir kez destek verebilir.

- Destek sayısı, sorunun kaç kişiyi etkilediğini anlamaya yardımcı olur. Aciliyet ayrıca değerlendirilir.
- Yetkili ekip talebi inceler, işlem durumunu günceller ve sonucu bildirir. Talep sahibi ve destekçiler değişiklikleri takip eder.
- Talep kapatıldığında ilgili öğrenciler çözümü doğrulayabilir veya sorunun devam ettiğini bildirebilir.
- Öğrenciler kütüphane, yemekhane ve ulaşım gibi hizmetlere beş üzerinden puan verip yorum yazabilir.

### 2. Akademik Bilgi Ağı

[Ders kataloğu](frontend/pages/peer.html), [akademik topluluk](frontend/pages/peer-community.html) ve [katkılarım](frontend/pages/peer-my.html) ekranları öğrencilerin önceki dönemlerden kalan bilgiye erişmesini sağlar.

1. Üniversite, fakülte ve bölüm üzerinden dersi bulun. Aynı adlı derslerde ders kodunu da kontrol edin.
2. Ders sayfasında deneyimleri, kaynakları ve soruları ayrı sekmelerde inceleyin.
3. Deneyiminizi paylaşın veya kaynak türünü seçerek bağlantı önerin. Aynı bağlantıyı tekrar eklemeyin.
4. Katkının inceleme durumunu **Katkılarım** ekranından takip edin. Aynı derste onaylı deneyimi bulunan öğrenciler soruları yanıtlayabilir.

**Ders ve kaynak onayları ayrıdır.** Yönetici ders onayı sırasında yayımlanacak bağlantıları işaretleyebilir. Bekleyen bağlantılar daha sonra [kaynak inceleme kuyruğundan](frontend/pages/peer-admin.html?queue=resource) değerlendirilebilir. Bir dersin katalogda görünmesi bütün kaynaklarının yayımlandığı anlamına gelmez.

### 3. Mentorluk ve sektör bağlantıları

[Öğrenci](frontend/pages/mentorship.html) ilgi alanlarını, becerilerini, hedeflerini, dil tercihini ve uygun olduğu zamanları kaydeder. Profil kaydı başvuru oluşturmaz. Öğrencinin açık programı seçip ayrıca başvurması gerekir. Akademik profil onayı ve bölüm uygunluğu başvuru koşulları arasındadır.

| Durum | Anlamı ve sonraki adım |
|---|---|
| `applied` | Başvuru alındı. Yönetici ilgili program dönemini seçerek başvuruyu inceler. |
| `accepted` | Öğrenci kabul edildi. Yönetici öğrenciye bir grup ve mentor atar. |
| `matched` | Eşleştirme yapıldı. Programın etkinleştirilmesi beklenir. |
| `active` | Öğrenci programın soru aralığına göre mentora özel veya gruba açık soru sorabilir. |
| `completed` | Mentorluk süreci tamamlandı. |

[Yönetici](frontend/pages/mentorship-admin.html) dönemi etkinleştirdiğinde yeni başvuru alımı kapanır. Etkin bir döneme yapılan uygun atamalar doğrudan etkin duruma geçebilir. [Mentor](frontend/pages/mentor-dashboard.html) kendisine atanan öğrencilerle çalışır. Soru sıklığı ve hedef yanıt süresi programa göre değişir.

[Şirket temsilcileri](frontend/pages/company-dashboard.html) mentor adayı önerebilir ve program gruplarını destekleyebilir. Mentorun onayı ve [yönetici incelemesi](frontend/pages/industry-admin.html) sonrasında doğrulanan bağlantılar [sektör ortakları](frontend/pages/industry.html) ekranında incelenebilir. Program katılımı staj veya istihdam garantisi vermez.

### Ortak araçlar

- [Yardım Merkezi ve SSS](frontend/pages/help.html) beş konuda 20 çift dilli başlangıç sorusu, arama ve faydalılık oylaması sunar. Özel sorular yönetici tarafından yanıtlanabilir. Yayın izni verilen sorular anonimleştirilerek yayımlanabilir.
- [Bildirimler](frontend/pages/notifications.html) ekranında okunmamış bildirimler filtrelenebilir ve okundu olarak işaretlenebilir.
- Arayüzde Türkçe ve İngilizce dil seçenekleri ile açık ve koyu tema bulunur.
- [İletişim](frontend/pages/iletisim.html) formu seçilen geliştiriciye yazmak için cihazın e-posta uygulamasını açar. Gönderme işlemini kullanıcı bu uygulamada tamamlar.

## Roller

| Kullanıcı | Temel işlemler |
|---|---|
| Ziyaretçi | Herkese açık içerikleri inceler, kayıt olur veya giriş yapar. |
| Öğrenci | Profilini düzenler, talep açar, ders katkısı gönderir ve mentorluğa başvurur. |
| Kampüs görevlisi | Yetkisi kapsamındaki talepleri inceler ve durumlarını günceller. |
| Mentor | Atanan öğrencilerin sorularını yanıtlar. |
| Şirket temsilcisi | Kurum profilini, mentor bağlantılarını ve grup desteğini yönetir. |
| Yönetici | Akademik kayıtları, içerikleri, uygunluğu, programları ve ortaklıkları inceler. |

## Kurulum

Windows ve XAMPP için aşağıdaki komutları **Komut İstemi (CMD)** içinde çalıştırın. PHP 8.1 veya üzeri, PDO MySQL eklentisi, Apache ve MySQL/MariaDB gerekir. Arayüz için npm kurulumu veya derleme gerekmez.

1. Proje klasörünü `C:\xampp\htdocs\ata_sunum` konumuna yerleştirin. Bu dizinin doğrudan altında `frontend` ve `backend` bulunmalıdır.
2. XAMPP Control Panel üzerinden Apache ve MySQL hizmetlerini başlatın.
3. Aşağıdaki kontrolleri yapın. Eklenti listesinde `pdo_mysql` görünmelidir.

```bat
cd /d C:\xampp\htdocs\ata_sunum\backend
C:\xampp\php\php.exe -v
C:\xampp\php\php.exe -m | findstr /I pdo_mysql
```

**Aşağıdaki üç yoldan yalnızca size uygun olanı seçin.** Tüm komutlar `backend` dizininden çalıştırılır.

### A. Mevcut verileri koruyarak güncelleme

Hesaplarınız, dersleriniz veya başvurularınız varsa bu yolu kullanın.

1. [phpMyAdmin](http://localhost/phpmyadmin/) üzerinden `backend/.env` içindeki `DB_NAME` ile aynı veritabanını seçin. **Dışa aktar / Export → SQL** ile yedek alın. Yedeği ayrı bir veritabanında geri yükleyerek doğrulayın.
2. Mevcut proje klasörünü, özellikle `backend/.env` dosyasını ve kişisel görselleri güvenli bir yere yedekleyin. Yeni dosyaları birleştirirken bu dosyaları koruyun.
3. Şema güncellemelerini uygulayın ve kontrolleri çalıştırın.

```bat
C:\xampp\php\php.exe cli\migrate.php
C:\xampp\php\php.exe cli\preflight.php
```

Önceki beş geçiş kuruluysa `006_help.sql` uygulanır. `Already applied` daha önce tamamlanan geçişi belirtir. `Migration complete.` sonrasında ön kontrol çıktısındaki uyarıları inceleyin. Mevcut hesaplarınızla giriş yapın. Güncelleme için `database.sql` dosyasını içe aktarmayın ve `sunum.php` çalıştırmayın.

### B. Ayrı bir yerel sunum kurulumu

Yeni bir proje kopyasında `backend/.env` bulunmadığını ve sistemde `DB_NAME` tanımlı olmadığını kontrol edin. Kurucu yerel MySQL yönetici hesabıyla veritabanı ve kullanıcı oluşturabilmelidir. Varsayılan yerel ayar parolasız `root` hesabıdır. Farklı ayarlar için `UB_INSTALL_PASSWORD` ve `UB_PORT` ortam değişkenlerini kullanın.

```bat
C:\xampp\php\php.exe cli\sunum.php
```

Kurucu `ata_sunum_` önekli benzersiz bir veritabanı, uygulama kullanıcısı ve `backend/.env` oluşturur. Geçişleri uygular ve sunum verilerini ekler. **İlk çalıştırmada gösterilen parolaları güvenli bir yerde saklayın.** Kurucuyu tekrar çalıştırmak mevcut parolaları göstermez. Kullanıcı veya üniversite kayıtları varsa veri ekleme aşaması atlanır.

| Sunum hesabı | Giriş adresi |
|---|---|
| Derya Aksoy | `reader@unibridge.example.test` |
| Zeynep Aydın | `contributor@unibridge.example.test` |
| Can Yıldız | `engineer@unibridge.example.test` |
| Kampüs Yönetimi | `admin@unibridge.example.test` |
| Elif Karaca | `mentor@unibridge.example.test` |
| Bora Kaya | `partner@unibridge.example.test` |

Adresler kurucunun teknik hesap adlarıdır. Düzenlenmiş bir kurulumda kendi güncel giriş adreslerinizi kullanın.

### C. Örnek kayıt olmadan temiz kurulum

MySQL'de yetkili bir hesapla aşağıdaki SQL'i çalıştırın. Parola yer tutucusunu önce benzersiz, güçlü bir parolayla değiştirin.

```sql
CREATE DATABASE universe_local CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'universe_app'@'127.0.0.1' IDENTIFIED BY 'BURAYA_GUCLU_PAROLA';
GRANT ALL PRIVILEGES ON universe_local.* TO 'universe_app'@'127.0.0.1';
```

`backend/.env` dosyasını oluşturun. `DB_PASS` için yukarıdaki gerçek parolayı kullanın. Dosya adının `.env.txt` olmadığını kontrol edin.

```dotenv
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=universe_local
DB_USER=universe_app
DB_PASS=BURAYA_GUCLU_PAROLA
APP_ENV=local
```

Aynı adlı sistem ortam değişkenleri dosyadaki değerlerden önceliklidir. Ayrı bir arayüz adresi gerekiyorsa `APP_ALLOWED_ORIGIN` değerini izin verilen adresle sınırlandırın.

```bat
C:\xampp\php\php.exe cli\migrate.php
C:\xampp\php\php.exe cli\create-admin.php admin@example.org "Ad Soyad"
C:\xampp\php\php.exe cli\preflight.php
```

Yönetici komutunda kendi e-posta adresinizi ve adınızı kullanın. Oluşan parolayı saklayın. Yönetici panelinden üniversite, fakülte ve bölümleri bu sırayla ekleyin. Öğrenciler [kayıt sayfasından](frontend/pages/kayit.html) hesap oluşturup [akademik profillerini](frontend/pages/profile.html) tamamlayabilir.

### İlk giriş

- [Ana sayfa](http://localhost/ata_sunum/frontend/index.html)
- [Giriş](http://localhost/ata_sunum/frontend/pages/giris.html)
- [Kontrol paneli](http://localhost/ata_sunum/frontend/pages/dashboard.html)

HTML dosyalarını doğrudan diskten açmayın. Klasörü yeniden adlandırdıysanız URL'deki `ata_sunum` bölümünü de değiştirin. Aynı bilgisayardaki farklı proje kopyaları farklı veritabanlarına bağlanabilir.

## Mimari

```mermaid
flowchart TD
  UI["HTML, CSS ve JavaScript"] -->|HTTP ve JSON| API["Apache ve PHP API"]
  API --> AUTH["Oturum ve yetki kontrolleri"]
  AUTH --> C["Kampüs Sesi"]
  AUTH --> P["Akademik Bilgi Ağı"]
  AUTH --> M["Mentorluk ve şirketler"]
  AUTH --> H["Yardım ve bildirimler"]
  C --> DB["PDO üzerinden MySQL veya MariaDB"]
  P --> DB
  M --> DB
  H --> DB
```

| Dizin veya dosya | Görevi |
|---|---|
| [frontend/index.html](frontend/index.html) ve [pages](frontend/pages/) | Ana sayfa ve role göre erişilen sayfalar |
| [css](frontend/css/) ve [assets](frontend/assets/) | Stiller, logo ve görseller |
| [js](frontend/js/) | Sayfa davranışları, dil, tema ve ortak gezinme |
| [api.js](frontend/js/api.js) | Tarayıcıdaki API çağrıları ve kimlik doğrulama bilgisi |
| [backend/api](backend/api/) | PHP istek işleyicileri |
| [middleware](backend/middleware/) ve [services](backend/services/) | Erişim denetimleri ve iş kuralları |
| [veritabani.php](backend/config/veritabani.php) | Bağlantı ayarları ve PDO |
| [cli](backend/cli/) ve [migrations](backend/migrations/) | Kurulum, bakım ve sürümlü SQL değişiklikleri |
| [tests](backend/tests/) | Birim, arayüz ve entegrasyon kontrolleri |

### İstek ve yetkilendirme akışı

1. Tarayıcı [auth.php](backend/api/auth.php) üzerinden oturum açar. PHP parolaları `password_hash` ve `password_verify` ile işler.
2. İstemci `auth_token` değerini `sessionStorage` içinde tutar ve korumalı isteklere `Authorization: Bearer` başlığı ekler. Sunucu oturum anahtarının özetini saklar.
3. İlgili uç nokta oturumu, rolü ve kayıt üzerindeki yetkiyi denetler. Veritabanı işlemlerinde PDO ve parametreli sorgular kullanılır.
4. Arayüz JSON yanıtındaki `basari`, `mesaj`, `veri` ve gerektiğinde `error` alanlarını işler.

Ortak kullanıcı ve profil kayıtları modüller arasında kimliği taşır. Örneğin öğrencinin akademik bölümü program uygunluğunu etkiler. Ders katkısı ve mentorluk başvurusu ayrı inceleme süreçlerinden geçer.

### Veritabanı haritası

| Geçiş | İlgili kayıtlar |
|---|---|
| [001_core.sql](backend/migrations/001_core.sql) | `kullanicilar`, `oturumlar`, `student_profiles`, `notifications` |
| [002_peer_knowledge.sql](backend/migrations/002_peer_knowledge.sql) | `kurslar`, `kaynaklar`, `peer_resource_details`, `course_experiences`, `course_questions`, `course_answers` |
| [003_mentorship.sql](backend/migrations/003_mentorship.sql) | `mentorship_cycles`, `mentorship_cohorts`, `mentorship_applications`, `mentorship_assignments` |
| [004_industry_partnerships.sql](backend/migrations/004_industry_partnerships.sql) | `company_partnerships`, `company_cohort_sponsorships` |
| [005_campus.sql](backend/migrations/005_campus.sql) | `campus_requests`, `campus_actions`, `campus_events`, `campus_reviews` |
| [006_help.sql](backend/migrations/006_help.sql) | `help_articles`, `help_questions`, `help_votes` |

Temel tabloların bir bölümü [database.sql](backend/database.sql) dosyasından gelir. Geçiş aracı boş veritabanında temel şemayı örnek veri eklemeden kurar. `schema_migrations` uygulanan dosyaları ve sağlama toplamlarını izler. Uygulanmış SQL dosyalarını değiştirmeyin. Yeni değişiklikleri `007_` ile başlayan ayrı bir dosyaya ekleyin.

## Veri yönetimi

- Panelden kaydedilen üniversiteler, dersler ve başvurular MySQL'de kalır. Bilgisayarı kapatmak bu kayıtları silmez. Yeniden başlattığınızda Apache ve MySQL'i açın. Tarayıcı oturumu sona ermişse tekrar giriş yapın.
- Panel düzenlemeleri kaynak kodunu değiştirmez. Logo, geliştirici fotoğrafları ve sabit iletişim bilgileri dosyalarda tutulur. [İletişim sayfası](frontend/pages/iletisim.html) `frontend/assets/ahmed.jpg` ve `frontend/assets/mohamed.jpg` yollarını kullanır.
- Başka bilgisayara taşırken proje dosyalarını ve SQL yedeğini birlikte aktarın. Hedefte veritabanını oluşturup yedeği içe aktarın, yerel bağlantı bilgilerini güncelleyin ve A yolundaki kontrolleri çalıştırın.
- `cli\cleanup.php` süresi dolmuş oturumları ve eski hız sınırı kayıtlarını temizler. `cli\mentorship-reminders.php` mentorluk hatırlatmalarını işler. Bu görevleri gerektiğinde CMD üzerinden PHP ile çalıştırın.
- `cli\create-admin.php` içindeki `--rotate-existing-admin` seçeneği mevcut yönetici parolasını yeniler ve ilgili oturumları geçersiz kılar. Yalnızca yetkili hesap kurtarma işlemlerinde kullanın.

### Güvenli paylaşım

`backend/.env`, gerçek SQL yedekleri, oturum anahtarları ve kurucunun parola çıktısını Git deposuna eklemeyin. Ekran paylaşımından önce bu dosyaları kapatın. Kişisel fotoğrafları ve iletişim bilgilerini izinle yayımlayın.

İnternete açmadan önce HTTPS, sunucuda hassas dosyalara erişim engeli, sınırlı veritabanı yetkileri, izin verilen kaynak adresleri ve geri yükleme prosedürünü doğrulayın. Yerel sunum kurulumu bu kontrollerin yerine geçmez.

## Testler

Aşağıdaki komutlar `backend` dizininden çalıştırılır. Test araçları için PHP CLI, Python 3 ve Node.js gerekir.

```bat
python tests\static_check.py
C:\xampp\php\php.exe tests\mentorship_unit.php
C:\xampp\php\php.exe tests\industry_unit.php
node --test tests\frontend.test.cjs tests\peer_unit.test.cjs tests\mentorship_ui.test.cjs tests\industry_ui.test.cjs tests\phase5_ui.test.cjs
```

### HTTP entegrasyon testleri

**Bu testler veri değiştirebilir.** `ata_test` adında ayrı bir uygulama kopyası oluşturun. Kopyalanan `.env` dosyasını kullanmayın. C yolunu farklı bir veritabanı adı ve test yöneticisiyle uygulayın. API adresinin gerçekten bu geçici veritabanına bağlı olduğunu doğrulayın.

`UNIBRIDGE_TEST_ADMIN_EMAIL` ve `UNIBRIDGE_TEST_ADMIN_PASSWORD` ortam değişkenlerini geçici yönetici bilgileriyle yerel olarak tanımlayın. Ardından test kopyasının `backend` dizininde çalıştırın.

```bat
set "UNIBRIDGE_TEST_API=http://127.0.0.1/ata_test/backend/api"
set "UNIBRIDGE_TEST_CONFIRM=disposable"
python tests\integration.py
python tests\peer_integration.py
python tests\course_integration.py
python tests\mentorship_integration.py
python tests\industry_integration.py
python tests\campus_integration.py
```

Tarayıcıyla ders akışını sınamak için Playwright ve Chromium kurulumundan sonra `CHROMIUM_PATH` ve `RUN_COURSE_BROWSER=1` ayarlarını kullanın. Bu komutlar test yönergesidir. Sonuçları kullandığınız sürümde ayrıca doğrulayın.

## Canlı sunum

Öğrenci, yönetici ve mentor için ayrı tarayıcı profilleri hazırlayın. Başlamadan önce doğru veritabanını, program dönemini ve oturumları kontrol edin.

| Süre | İşlem | Beklenen sonuç |
|---|---|---|
| 0–1 dk | Öğrencinin kampüs, ders ve kariyer ihtiyaçlarını ana sayfada tanıtın. | Üç sisteme aynı hesaptan erişim gösterilir. |
| 1–3 dk | Kampüs talebi açın. İkinci öğrenci destek versin. Yetkili durumu güncellesin. | Destek sayısı, işlem geçmişi ve bildirim görülür. |
| 3–5 dk | Bir öğrenci ders kaynağı eklesin. Yönetici kaynağı onaylasın. Diğer öğrenci aynı dersin Kaynaklar sekmesini açsın. | Bağlantının öğrenciler arasında nasıl paylaşıldığı görülür. |
| 5–8 dk | Profesyonel profili ve şirket bağlantılı mentoru gösterin. Başvuruyu kabul edip gruba atayın. Etkin programda soru gönderin. | Mentor soruyu görür ve yanıtlar. Öğrenci yanıtı geçmişinde açar. |
| 8–9 dk | Yardım Merkezi'nde arama yapın ve bildirim filtresini gösterin. | Öğrenci ilgili yardıma ve güncellemelere ulaşır. |
| 9–10 dk | Mimariyi ve veri akışını özetleyin. | Jüri, kullanıcı işlemi ile kayıt ve onay süreci arasındaki ilişkiyi görür. |

**Mentorluk provası** sırasında açık döneme önceden başvuru yapın. Örneğin öğrenci *Veri Bilimi ve Staj Hazırlığı* programına başvurduysa yönetici panelinde de aynı dönemi seçin. Uygun gruba atama yaptıktan sonra dönemi etkinleştirin. Yeni soru için bekleme süresi varsa önceden hazırlanmış bir soru ve yanıtı gösterin.

## Sorun giderme

| Belirti | Kontrol ve çözüm |
|---|---|
| `Could not open input file` | CMD'de `backend` dizinine geçin. `dir cli` ile dosyayı kontrol edin. |
| `1045 Access denied` | `DB_USER`, `DB_PASS`, sunucu ve kullanıcı yetkilerini kontrol edin. `using password: NO` istemcinin parola göndermediğini belirtir. |
| `1046 No database selected` | phpMyAdmin'de SQL sekmesini açmadan önce soldan doğru veritabanını seçin. |
| `Already installed or not empty` | Mevcut kayıtlar korunmuştur. İlk kurulumdaki hesap bilgilerini kullanın. |
| Giriş bilgileri kabul edilmiyor | URL'nin doğru proje klasörüne ve o klasörün doğru veritabanına işaret ettiğini doğrulayın. |
| Ders var ama kaynak sayısı sıfır | `kurslar.durum` ve `peer_resource_details.status` farklı alanlardır. Bekleyen kaynağı ayrıca inceleyin. |
| Başvuru yöneticide görünmüyor | Doğru program dönemini ve öğrenci başvuruları listesini açın. Mentor doğrulama listesi öğrenci başvurularını göstermez. |
| Kabul edildim ama soru soramıyorum | Grup atamasını, etkin dönemi ve son sorudan beri geçen süreyi kontrol edin. |
| Güncellemeden sonra eski arayüz görünüyor | Doğru klasörü açtığınızdan emin olun ve Ctrl+F5 ile yenileyin. |
| Geçiş yarıda kaldı | Hata veren SQL'i ve geçiş geçmişini inceleyin. MySQL şema değişikliklerini ayrı ayrı kalıcılaştırabilir. Gerekirse doğrulanmış yedeği geri yükleyin. |

## Geliştiriciler

| Ad Soyad | İletişim |
|---|---|
| Ahmed Abdelfattah ELOKBY | [ahmedelokpy46@gmail.com](mailto:ahmedelokpy46@gmail.com) |
| Mohamed Babker Ahmed | [bdaljlylm23@gmail.com](mailto:bdaljlylm23@gmail.com) |

Hata bildirirken sayfa adresini, kullanıcı rolünü, izlenen adımları ve beklenen sonucu ekleyin. Parola, oturum anahtarı veya kişisel kayıt paylaşmayın.
