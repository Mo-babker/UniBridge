// Dil değiştirme fonksiyonları
// Bu dosya, çok dilli arayüz işlevlerini içerir

let currentLanguage = localStorage.getItem('language') === 'en' ? 'en' : 'tr';
document.addEventListener('DOMContentLoaded', () => {
    applyLanguage(currentLanguage);
    updateLanguageButtons(currentLanguage);
});
document.querySelectorAll('.lang-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const lang=btn.dataset.lang;
        if (!['tr','en'].includes(lang) || lang===currentLanguage) return;
        localStorage.setItem('language',lang);
        location.reload();
    });
});
function updateLanguageButtons(lang) {
    document.querySelectorAll('.lang-btn').forEach(btn => {
        const active=btn.dataset.lang===lang;
        btn.classList.toggle('active',active);
        btn.setAttribute('aria-pressed',String(active));
    });
}

// Seçili dilde metinleri uygula
function applyLanguage(lang) {
    // HTML lang özelliğini güncelle
    document.documentElement.lang = lang;
    
    // Veri özniteliklerine göre metinleri güncelle
    document.querySelectorAll('[data-tr][data-en]').forEach(el => {
        const translatedText = el.getAttribute(`data-${lang}`);
        if (translatedText) {
            el.textContent = translatedText;
        }
    });
    
    // Veri özniteliklerine göre placeholders'ı güncelle
    document.querySelectorAll('[data-tr-placeholder][data-en-placeholder]').forEach(el => {
        const placeholder = el.getAttribute(`data-${lang}-placeholder`);
        if (placeholder) {
            el.placeholder = placeholder;
        }
    });
    
    // Başlıkları güncelle
    document.querySelectorAll('title').forEach(el => {
        const title=document.body?.dataset[lang==='en'?'titleEn':'titleTr'] || document.body?.dataset.pageTitle;
        if (title) el.textContent = 'UniVerse | '+title;
        else el.textContent = 'UniVerse';
    });
    
    // Form label'larını güncelle (varsa)
    updateFormLabels(lang);
}

// Form label'larını güncelle
function updateFormLabels(lang) {
    const labels = {
        'adSoyad': { tr: 'Ad Soyad', en: 'Full Name' },
        'email': { tr: 'E-posta', en: 'Email' },
        'sifre': { tr: 'Şifre', en: 'Password' },
        'sifreTekrar': { tr: 'Şifre Tekrar', en: 'Confirm Password' },
        'ogrenciNo': { tr: 'Öğrenci No', en: 'Student ID' },
        'uni': { tr: 'Üniversite', en: 'University' },
        'fakulte': { tr: 'Fakülte', en: 'Faculty' },
        'bolum': { tr: 'Bölüm', en: 'Department' },
        'sinif': { tr: 'Sınıf', en: 'Year' },
        'dersAdi': { tr: 'Ders Adı', en: 'Course Name' },
        'dersKodu': { tr: 'Ders Kodu', en: 'Course Code' },
        'dersTuru': { tr: 'Ders Türü', en: 'Course Type' },
        'kaynak': { tr: 'Kaynak Link', en: 'Source Link' },
        'aciklama': { tr: 'Açıklama', en: 'Description' },
        'yorum': { tr: 'Yorumunuz', en: 'Your Comment' },
        'puan': { tr: 'Puan', en: 'Rating' }
    };
    
    for (const [key, translations] of Object.entries(labels)) {
        const label = document.querySelector(`[for="${key}"]`);
        if (label && !label.hasAttribute("data-tr") && !label.children.length) {
            label.textContent = translations[lang];
        }
        
        const placeholder = document.querySelector(`[name="${key}"]`);
        if (placeholder && !placeholder.hasAttribute("data-tr-placeholder")) {
            placeholder.placeholder = translations[lang];
        }
    }
}

// Çeviri fonksiyonu (JS içinde kullanım için)
function t(key) {
    const translations = {
        // Genel
        'home': { tr: 'Ana Sayfa', en: 'Home' },
        'explore': { tr: 'Keşfet', en: 'Explore' },
        'reviews': { tr: 'Yorumlar', en: 'Reviews' },
        'contact': { tr: 'İletişim', en: 'Contact' },
        'login': { tr: 'Giriş Yap', en: 'Login' },
        'logout': { tr: 'Çıkış Yap', en: 'Logout' },
        'register': { tr: 'Kayıt Ol', en: 'Register' },
        
        // İller
        'totalCourses': { tr: 'Toplam Kurs Sayısı', en: 'Total Courses' },
        'totalDepartments': { tr: 'Toplam Bölüm Sayısı', en: 'Total Departments' },
        'totalUniversities': { tr: 'Toplam Üniversite Sayısı', en: 'Total Universities' },
        'siteRating': { tr: 'Site Puanı', en: 'Site Rating' },
        
        // Durumlar
        'pending': { tr: 'Beklemede', en: 'Pending' },
        'approved': { tr: 'Onaylandı', en: 'Approved' },
        'rejected': { tr: 'Reddedildi', en: 'Rejected' },
        
        // Ders türleri
        'required': { tr: 'Zorunlu', en: 'Required' },
        'elective': { tr: 'Seçmeli', en: 'Elective' },
        
        // Dashboard
        'myCourses': { tr: 'Kurslarım', en: 'My Courses' },
        'addCourse': { tr: 'Kurs Ekle', en: 'Add Course' },
        'approve': { tr: 'Onayla', en: 'Approve' },
        'reject': { tr: 'Reddet', en: 'Reject' },
        
        // Medya
        'like': { tr: 'Beğen', en: 'Like' },
        'dislike': { tr: 'Beğenme', en: 'Dislike' },
        'media': { tr: 'Medya', en: 'Media' },
        'articles': { tr: 'Makaleler', en: 'Articles' },
        'generalRating': { tr: 'Genel Değerlendirme', en: 'General Rating' },
        
        // Filtreler
        'faculty': { tr: 'Fakülte', en: 'Faculty' },
        'department': { tr: 'Bölüm', en: 'Department' },
        'year': { tr: 'Sınıf', en: 'Year' },
        'type': { tr: 'Tür', en: 'Type' },
        'search': { tr: 'Ara...', en: 'Search...' },
        
        // Tab içerikleri
        'description': { tr: 'Açıklama', en: 'Description' },
        'others': { tr: 'Diğer', en: 'Others' },
        'articles': { tr: 'Makaleler', en: 'Articles' }
    };
    
    return translations[key] ? translations[key][currentLanguage] : key;
}
// Read-only display labels. Keep source values intact for editing and submissions.
const ubDisplayLabels = new Map([
 ['Faculty of Engineering','Mühendislik Fakültesi'],['Software Engineering','Yazılım Mühendisliği'],
 ['Faculty of Literature','Edebiyat Fakültesi'],['English Literature','İngiliz Edebiyatı'],
 ['Mythology','Mitoloji'],['Data Structures','Veri Yapıları'],
]);
function ubDisplay(value){
    const text=String(value??'');
    if(currentLanguage!=='tr') return text;
    if(ubDisplayLabels.has(text)) return ubDisplayLabels.get(text);
    return text.split(/( · | \/ | — )/).map(part=>ubDisplayLabels.get(part)??part).join('');
}
document.addEventListener('DOMContentLoaded',()=>{
    if(currentLanguage!=='tr')return;
    const labels=new Map([['Main navigation','Ana menü'],['Menu','Menü'],['Search','Ara'],
      ['Notification filters','Bildirim filtreleri'],['Search categories','Arama kategorileri'],
      ['Section navigation','Bölüm menüsü'],['Footer navigation','Alt menü']]);
    document.querySelectorAll('[aria-label]').forEach(el=>{
        const label=labels.get(el.getAttribute('aria-label'));
        if(label)el.setAttribute('aria-label',label);
    });
});
