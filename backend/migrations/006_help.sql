CREATE TABLE IF NOT EXISTS help_questions (
 id INT AUTO_INCREMENT PRIMARY KEY,
 author_id INT NOT NULL,
 category VARCHAR(20) NOT NULL,
 question VARCHAR(1200) NOT NULL,
 answer VARCHAR(3000) NULL,
 answered_by INT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 answered_at DATETIME NULL,
 INDEX help_person(author_id,id),
 INDEX help_open(answered_at,id),
 FOREIGN KEY(author_id) REFERENCES kullanicilar(id) ON DELETE CASCADE,
 FOREIGN KEY(answered_by) REFERENCES kullanicilar(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS help_articles (
 id INT AUTO_INCREMENT PRIMARY KEY,
 source_id INT NULL UNIQUE,
 category VARCHAR(20) NOT NULL,
 q_tr VARCHAR(300) NOT NULL,
 q_en VARCHAR(300) NOT NULL,
 a_tr VARCHAR(3000) NOT NULL,
 a_en VARCHAR(3000) NOT NULL,
 link VARCHAR(512) NULL,
 FOREIGN KEY(source_id) REFERENCES help_questions(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS help_votes (
 article_id INT NOT NULL,
 user_id INT NOT NULL,
 useful TINYINT NOT NULL,
 PRIMARY KEY(article_id,user_id),
 FOREIGN KEY(article_id) REFERENCES help_articles(id) ON DELETE CASCADE,
 FOREIGN KEY(user_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO help_articles(id,category,q_tr,q_en,a_tr,a_en,link) VALUES
(1,'campus','Yemekhane bilgilerini nerede bulabilirim?','Where can I find dining hall information?','Üniversitenin yemekhane ve kafeteryalar sayfasını açın. Ödeme yapmadan önce güncel duyuruları kontrol edin.','Visit the university’s dining and cafeteria page. Check the latest announcements before making a payment.','https://atauni.edu.tr/yemekhane-ve-kafeteryalar/'),
(2,'campus','Kütüphanede bir kitabı nasıl ararım?','How do I find a library book?','Kütüphane sayfasındaki katalog taramasında kitap adını veya yazarını arayın. Kitabı bulmak için yer numarasını not edin.','Use the catalogue on the library website to search by title or author. Note the call number to locate the book.','https://atauni.edu.tr/kutuphane-ve-dokumantasyon-daire-baskanligi/'),
(3,'campus','Bir öğrenci kulübüne nasıl katılırım?','How do I join a student club?','Kulüp dizininde ilgi alanınıza göre arama yapın. Seçtiğiniz kulübün sayfasından katılım ve iletişim bilgilerini kontrol edin.','Search the club directory by interest. Open a club’s page to check its contact and membership information.','https://kulupler.atauni.edu.tr/kulupler'),
(4,'campus','Kampüsteki etkinlikleri nereden takip ederim?','Where can I find campus events?','Üniversitenin etkinlik takviminde ilgilendiğiniz etkinliği açın. Tarih, yer ve varsa kayıt koşullarını kontrol edin.','Open the university events calendar. Check the event date, location and any registration requirements.','https://atauni.edu.tr/tum-etkinlikler/'),
(5,'academic','Ders kaydımı nasıl yaparım?','How do I register for courses?','Öğrenci İşleri Daire Başkanlığının ders kayıt rehberini açın. Döneminize ait adımları izleyin ve danışman onayını kontrol edin. UniVerse üzerinden ders eklemek resmi kayıt oluşturmaz.','Follow the Student Affairs registration guide for your term and check adviser approval. Adding a course to UniVerse does not enrol you at the university.','https://atauni.edu.tr/ogrenci-isleri-daire-baskanligi/ders-kayitlari/'),
(6,'academic','Öğrenci belgemi nasıl alırım?','How do I get a student certificate?','e-Devlet üzerinden YÖK Öğrenci Belgesi Sorgulama hizmetine giriş yapın. Bilgileriniz eksikse öğrenci işleriyle görüşün.','Sign in to the YÖK student certificate service on e-Devlet. Contact Student Affairs if your details are missing.','https://www.turkiye.gov.tr/yok-ogrenci-belgesi-sorgulama'),
(7,'academic','Akademik profilimi nasıl düzeltirim?','How do I correct my academic profile?','Profilinizde üniversite, fakülte, bölüm ve sınıf bilgilerini kontrol edin. Değişiklikleri kaydedin ve inceleme durumunu takip edin.','Check your university, faculty, department and year in your academic profile. Save your changes and follow the review status.','profile.html'),
(8,'academic','Üniversitenin dijital hizmetleri için nereden destek alırım?','Where can I get support for university systems?','Üniversitenin destek merkezinde hizmetin adını arayın. Şifrenizi veya doğrulama kodunuzu bir soruya eklemeyin.','Search the university support centre for the service by name. Never include a password or verification code in your question.','https://destek.atauni.edu.tr/'),
(9,'voice','Şikâyet veya öneri nasıl gönderilir?','How do I submit a complaint or suggestion?','Kampüs Sesi bölümünde yeni talep açın. Türü ve konumu seçip sorunu ve beklediğiniz çözümü açıklayın. Acil durumları bu formdan bildirmeyin.','Open a new request in Campus Voice. Choose a type and location, explain the issue and suggest a solution. Do not use this form for emergencies.','campus.html?view=new'),
(10,'voice','Aynı talebe birden fazla oy verebilir miyim?','Can I support a request more than once?','Her hesap bir talebe tek oy verebilir. Benzer bir talep varsa yeni kayıt açmak yerine mevcut talebi destekleyin.','Each account can contribute one vote per request. If someone has reported the same issue, support that request.','campus.html'),
(11,'voice','Talebimin durumunu nasıl takip ederim?','How do I track my request?','Talebin ayrıntılarını açarak güncel durumunu kontrol edin. Durum değişikliklerini bildirim kutunuzdan da takip edebilirsiniz.','Open the request details to check its current status. Check your inbox for updates.','notifications.html'),
(12,'voice','Bir kampüs hizmetini nasıl değerlendiririm?','How do I rate a campus service?','Hizmetler bölümünden bir hizmet seçin. Puanınızı verin ve deneyiminizi kısa bir yorumla paylaşın. Kişisel bilgileri paylaşmayın.','Choose a service, give it a rating and describe your experience in a short comment. Leave out personal information.','campus.html?view=services'),
(13,'peer','Nasıl ders veya kaynak eklerim?','How do I add a course or resource?','Ders Yönetimim sayfasında ders bilgilerini girin. Bağlantı paylaşıyorsanız içerik türünü seçin. Göndermeden önce ders kodunu kontrol edin.','Enter the course details in My Courses. Select a content type if you include a link. Check the course code before submitting.','ogrenci.html'),
(14,'peer','Ders onaylandı ama bağlantım neden görünmüyor?','Why is my link missing after course approval?','Ders ve kaynak ayrı incelenebilir. Katkılarım bölümünden kaynağın durumunu kontrol edin. Bekleyen bir bağlantıyı tekrar göndermeyin.','A course and its resources can be reviewed separately. Check the resource status in My Contributions. Avoid resubmitting a pending link.','peer-my.html'),
(15,'peer','Ders deneyimimi nasıl paylaşırım?','How can I share my course experience?','Dersi bulun, deneyimler sekmesini açın ve ilgili dönemi seçin. Hazırlık sürecinizi ve yararlı bulduğunuz kaynakları anlatın.','Find the course, open Experiences and select the relevant term. Describe how you prepared and which resources helped.','peer.html'),
(16,'peer','Bir ders hakkında nasıl soru sorarım?','How can I ask about a course?','Dersin Soru ve Cevap bölümünü açın. Önce mevcut sorulara bakın. Sorunuz yeniyse başlık ve ayrıntıları girin.','Open Questions & Answers on the course page. Check existing questions first, then add a title and details if yours is new.','peer.html'),
(17,'mentor','Mentorluk programına nasıl başvururum?','How do I apply for mentorship?','Mesleki profilinizi kaydedin. Açık bir programda başvuru gerekçenizi yazıp Başvur düğmesine basın. Programlarım bölümünde başvurunuzu kontrol edin.','Save your professional profile. Enter your motivation under an open program and press Apply. Check My programs to confirm submission.','mentorship.html'),
(18,'mentor','Başvurum kabul edildi. Mentorum neden görünmüyor?','My application is accepted. Where is my mentor?','Kabul, başvurunuzun onaylandığı anlamına gelir. Yönetici sizi bir kohorta atadığında mentorunuz Programlarım bölümünde görünür.','Accepted means your application passed review. After an administrator assigns you to a cohort, your mentor appears under My programs.','mentorship.html'),
(19,'mentor','Mentoruma ne zaman soru sorabilirim?','When can I ask my mentor a question?','Eşleşme sonrası program aktif olduğunda ve soru hakkınız varsa Programlarım bölümündeki formu kullanın. Soru aralığı programa göre değişir.','Once matched, use the form under My programs when the program is active and you have a question available. Each program sets its own interval.','mentorship.html'),
(20,'mentor','Mentorluk sorumu kimler görebilir?','Who can see my mentorship question?','Özel soruları siz ve atanmış mentorunuz görürsünüz. Kohort ile paylaşmayı seçerseniz grup üyeleri soruyu ve yanıtları görebilir.','Private questions are visible to you and your assigned mentor. If you share with the cohort, members can see the question and replies.','mentorship.html')
ON DUPLICATE KEY UPDATE id=id;
