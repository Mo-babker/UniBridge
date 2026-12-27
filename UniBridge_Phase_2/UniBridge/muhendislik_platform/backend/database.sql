-- Mühendislik Eğitim Platformu - Veritabanı Şeması
-- Tüm tablolar ve başlangıç verileri

SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;
SET collation_connection = utf8mb4_unicode_ci;

CREATE DATABASE IF NOT EXISTS muhendislik_platform
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE muhendislik_platform;

-- --------------------------------------------------------
-- Kullanıcılar tablosu
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS kullanicilar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ad_soyad VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    sifre VARCHAR(255) NOT NULL,         -- bcrypt ile hashlenmiş şifre
    rol ENUM('admin', 'ogrenci') NOT NULL DEFAULT 'ogrenci',
    ogrenci_no VARCHAR(50) NULL UNIQUE,
    olusturma_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Oturumlar tablosu (JWT yerine server-side session token)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS oturumlar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kullanici_id INT NOT NULL,
    token VARCHAR(255) NOT NULL UNIQUE,
    son_kullanim DATETIME NOT NULL,
    olusturma_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id) ON DELETE CASCADE,
    INDEX idx_token (token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Üniversiteler tablosu
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS universiteler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ad VARCHAR(200) NOT NULL,
    sehir VARCHAR(100) NOT NULL,
    olusturma_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Fakülteler tablosu
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS fakulteler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ad VARCHAR(200) NOT NULL,
    universite_id INT NOT NULL,
    olusturma_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (universite_id) REFERENCES universiteler(id) ON DELETE CASCADE,
    INDEX idx_universite (universite_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Bölümler tablosu
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS bolumler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ad VARCHAR(200) NOT NULL,
    fakulte_id INT NOT NULL,
    olusturma_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (fakulte_id) REFERENCES fakulteler(id) ON DELETE CASCADE,
    INDEX idx_fakulte (fakulte_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Kurslar tablosu
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS kurslar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    universite_id INT NOT NULL,
    fakulte_id INT NOT NULL,
    bolum_id INT NOT NULL,
    ders_adi VARCHAR(200) NOT NULL,
    ders_kodu VARCHAR(50) NOT NULL,
    sinif TINYINT NOT NULL CHECK (sinif BETWEEN 1 AND 4),
    tur ENUM('zorunlu', 'secmeli') NOT NULL DEFAULT 'zorunlu',
    ders_aciklamasi TEXT NULL,
    durum ENUM('beklemede', 'onaylandi', 'reddedildi') NOT NULL DEFAULT 'beklemede',
    ekleyen_id INT NULL,                 -- Kursu ekleyen kullanıcı
    olusturma_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP,
    guncelleme_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (universite_id) REFERENCES universiteler(id) ON DELETE CASCADE,
    FOREIGN KEY (fakulte_id) REFERENCES fakulteler(id) ON DELETE CASCADE,
    FOREIGN KEY (bolum_id) REFERENCES bolumler(id) ON DELETE CASCADE,
    FOREIGN KEY (ekleyen_id) REFERENCES kullanicilar(id) ON DELETE SET NULL,
    INDEX idx_durum (durum),
    INDEX idx_bolum (bolum_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Öğrenci ders açıklamaları (birden fazla öğrenci açıklama ekleyebilir)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS ders_aciklamalari (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kurs_id INT NOT NULL,
    ogrenci_id INT NOT NULL,
    aciklama TEXT NOT NULL,
    olusturma_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kurs_id) REFERENCES kurslar(id) ON DELETE CASCADE,
    FOREIGN KEY (ogrenci_id) REFERENCES kullanicilar(id) ON DELETE CASCADE,
    INDEX idx_kurs (kurs_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Kaynaklar tablosu (video, makale, PDF vs.)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS kaynaklar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kurs_id INT NOT NULL,
    tur ENUM('Media', 'Article') NOT NULL,
    link VARCHAR(2000) NOT NULL,
    aciklama TEXT NULL,
    ekleyen_id INT NULL,
    begeni INT NOT NULL DEFAULT 0,
    begenmeme INT NOT NULL DEFAULT 0,
    olusturma_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kurs_id) REFERENCES kurslar(id) ON DELETE CASCADE,
    FOREIGN KEY (ekleyen_id) REFERENCES kullanicilar(id) ON DELETE SET NULL,
    INDEX idx_kurs (kurs_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Kaynak oyları tablosu (her kullanıcı bir kaynağa bir kez oy verebilir)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS kaynak_oylari (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kaynak_id INT NOT NULL,
    oylayan_kimlik VARCHAR(100) NOT NULL,  -- user_ID veya guest_XXXXX formatı
    oy_turu ENUM('like', 'dislike') NOT NULL,
    olusturma_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kaynak_id) REFERENCES kaynaklar(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_oy (kaynak_id, oylayan_kimlik),
    INDEX idx_kaynak (kaynak_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Kullanıcı yorumları tablosu (site değerlendirmeleri)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS yorumlar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kullanici_adi VARCHAR(100) NOT NULL,
    puan TINYINT NOT NULL CHECK (puan BETWEEN 1 AND 5),
    yorum TEXT NOT NULL,
    olusturma_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Site ayarları tablosu
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS site_ayarlari (
    anahtar VARCHAR(100) PRIMARY KEY,
    deger VARCHAR(500) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================================
-- BAŞLANGIÇ VERİLERİ
-- ========================================================

-- Admin kullanıcısı (şifre: admin123)
INSERT INTO kullanicilar (ad_soyad, email, sifre, rol, ogrenci_no) VALUES
('Admin Kullanıcı', 'admin@platform.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NULL),
('Ahmet Yılmaz', 'ahmet@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ogrenci', '2021001');
-- NOT: Her iki kullanıcı için şifre 'password' olarak ayarlandı (test için)
-- Gerçek şifreler için kayıt formunu kullanın

-- Üniversiteler
INSERT INTO universiteler (ad, sehir) VALUES
('Atatürk Üniversitesi', 'Erzurum'),
('İstanbul Teknik Üniversitesi', 'İstanbul'),
('Orta Doğu Teknik Üniversitesi', 'Ankara'),
('Boğaziçi Üniversitesi', 'İstanbul'),
('Ankara Üniversitesi', 'Ankara');

-- Fakülteler
INSERT INTO fakulteler (ad, universite_id) VALUES
('Mühendislik Fakültesi', 1),
('Mühendislik Fakültesi', 2),
('Mühendislik Fakültesi', 3),
('Mühendislik Fakültesi', 4),
('Mühendislik Fakültesi', 5);

-- Bölümler
INSERT INTO bolumler (ad, fakulte_id) VALUES
('Bilgisayar Mühendisliği', 1),
('Elektrik-Elektronik Mühendisliği', 1),
('Makine Mühendisliği', 1),
('İnşaat Mühendisliği', 1),
('Endüstri Mühendisliği', 2),
('Bilgisayar Mühendisliği', 2),
('Elektrik Mühendisliği', 2),
('Makine Mühendisliği', 2);

-- Örnek kurslar
INSERT INTO kurslar (universite_id, fakulte_id, bolum_id, ders_adi, ders_kodu, sinif, tur, ders_aciklamasi, durum, ekleyen_id) VALUES
(1, 1, 1, 'Veri Yapıları ve Algoritmalar', 'BM101', 1, 'zorunlu', 'Bu ders, temel veri yapıları (diziler, bağlı listeler, ağaçlar, grafikler) ve algoritma analizini kapsar.', 'onaylandi', 2),
(1, 1, 2, 'Devre Teorisi', 'EE201', 2, 'zorunlu', 'Elektrik devrelerinin analizi ve tasarımı için temel kavramlar. Kirchhoff kanunları, Thevenin ve Norton eşdeğer devreleri.', 'onaylandi', 2),
(1, 1, 3, 'Termodinamik', 'ME101', 1, 'zorunlu', 'Enerji dönüşümleri ve ısı transferi konularını kapsar. Termodinamik yasaları, entropi, buhar çevrimleri.', 'onaylandi', 2),
(2, 2, 6, 'Nesne Yönelimli Programlama', 'BM102', 1, 'zorunlu', 'Java ve C++ dillerinde nesne yönelimli programlama teknikleri. Sınıflar, kalıtım, polimorfizm.', 'onaylandi', 2),
(2, 2, 7, 'Sinyaller ve Sistemler', 'EE301', 3, 'zorunlu', 'Sinyal işleme ve sistem analizi temelleri. Fourier dönüşümü, Laplace dönüşümü.', 'onaylandi', 2);

-- Örnek kaynaklar
INSERT INTO kaynaklar (kurs_id, tur, link, aciklama, ekleyen_id, begeni, begenmeme) VALUES
(1, 'Media', 'https://www.youtube.com/watch?v=example1', 'Veri Yapıları Giriş - Bağlı Listeler', 2, 150, 5),
(1, 'Media', 'https://www.youtube.com/watch?v=example2', 'Ağaçlar ve Grafik Algoritmaları', 2, 89, 3),
(1, 'Article', 'https://example.com/big-o', 'Big O Notation Açıklaması', 2, 200, 10);

-- Örnek yorumlar
INSERT INTO yorumlar (kullanici_adi, puan, yorum) VALUES
('Mehmet Demir', 5, 'Harika bir platform! Mühendislik öğrencileri için çok faydalı kaynaklar bulunuyor.'),
('Ayşe Kaya', 4, 'Genel olarak iyi bir platform. Kurs ekleme özelliği çok işime yarıyor.'),
('Ali Çelik', 5, 'Üniversite seçiminde bana çok yardımcı oldu. Teşekkürler!');

-- Site ayarları
INSERT INTO site_ayarlari (anahtar, deger) VALUES
('site_puani', '4.5'),
('site_adi', 'Mühendislik Eğitim Platformu');
