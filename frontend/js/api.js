// ============================================================
// Mühendislik Eğitim Platformu - API Bağlantı Katmanı
// localStorage mantığını PHP backend API'si ile değiştirir
// ============================================================

// API temel URL'si - kendi sunucunuza göre değiştirin
const API_URL = new URL('../../backend/api/', document.currentScript.src).href.replace(/\/$/, '');

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
}
function safeHttpUrl(value) {
    try { const url = new URL(value); return ['http:', 'https:'].includes(url.protocol) && !url.username && !url.password ? url.href : ''; } catch { return ''; }
}
// ============================================================
// YARDIMCI FONKSİYONLAR
// ============================================================

// Token'ı localStorage'dan al
function tokenGetir() {
    const current = sessionStorage.getItem('auth_token');
    const legacy = localStorage.getItem('auth_token');
    if (legacy) { localStorage.removeItem('auth_token'); if (!current) sessionStorage.setItem('auth_token', legacy); }
    return current || legacy;
}

// Token'ı localStorage'a kaydet
function tokenKaydet(token) {
    sessionStorage.setItem('auth_token', token);
    localStorage.removeItem('auth_token');
}

// Token'ı sil (çıkış)
function tokenSil() {
    sessionStorage.removeItem('auth_token');
    sessionStorage.removeItem('currentUser');
    localStorage.removeItem('auth_token');
    localStorage.removeItem('currentUser');
}

// Genel API isteği gönder
async function apiIstegi(endpoint, yontem = 'GET', veri = null, tokenGerekli = false) {
    const basliklar = {
        'Content-Type': 'application/json',
    };

    const token = tokenGetir();
    if (token) {
        basliklar['Authorization'] = 'Bearer ' + token;
    }

    const ayarlar = {
        method: yontem,
        headers: basliklar,
    };

    if (veri && yontem !== 'GET') {
        ayarlar.body = JSON.stringify(veri);
    }

    try {
        const yanit = await fetch(API_URL + endpoint, ayarlar);
        const json = await yanit.json();
        if (Array.isArray(json.veri)) for (const item of json.veri) {
            if (item?.program_years) ubDurations.set(String(item.id), Number(item.program_years));
        }
        if (yanit.status === 401 && token && tokenGetir()===token) tokenSil();
        return json;
    } catch (hata) {
        console.error('API isteği hatası:', hata);
        return { basari: false, mesaj: localStorage.getItem('language')==='en'?'Unable to connect to the server. Please retry.':'Sunucuya bağlanılamadı. Lütfen tekrar deneyin.' };
    }
}

// ============================================================
// KİMLİK DOĞRULAMA FONKSİYONLARI
// ============================================================

// Kullanıcı giriş yap
async function loginUser(email, sifre) {
    const sonuc = await apiIstegi('/auth.php?islem=giris', 'POST', { email, sifre });

    if (sonuc.basari && sonuc.veri) {
        tokenKaydet(sonuc.veri.token);
        // Cache display-only user information in the current tab.
        const kullanici = {
            ...sonuc.veri.kullanici,
            id: sonuc.veri.kullanici.id,
            name: sonuc.veri.kullanici.ad_soyad,
            role: sonuc.veri.kullanici.rol,
            studentId: sonuc.veri.kullanici.ogrenci_no,
        };
        sessionStorage.setItem('currentUser', JSON.stringify(kullanici));
        localStorage.removeItem('currentUser');
        return kullanici;
    }

    return null;
}

// Kullanıcı kaydı
async function registerUser(adSoyad, ogrenciNo, email, sifre) {
    const sonuc = await apiIstegi('/auth.php?islem=kayit', 'POST', {
        ad_soyad: adSoyad,
        ogrenci_no: ogrenciNo || null,
        email,
        sifre,
    });

    if (sonuc.basari && sonuc.veri) {
        tokenKaydet(sonuc.veri.token);
        const kullanici = {
            ...sonuc.veri.kullanici,
            id: sonuc.veri.kullanici.id,
            name: sonuc.veri.kullanici.ad_soyad,
            role: sonuc.veri.kullanici.rol,
            studentId: sonuc.veri.kullanici.ogrenci_no,
        };
        sessionStorage.setItem('currentUser', JSON.stringify(kullanici));
        localStorage.removeItem('currentUser');
        return { success: true, user: kullanici };
    }

    return { success: false, message: sonuc.mesaj || 'Kayıt başarısız.' };
}

// Çıkış yap
async function logoutUser() {
    await apiIstegi('/auth.php?islem=cikis', 'POST');
    tokenSil();
    window.location.href = getBasePath() + 'pages/giris.html';
}

// Sayfa kökünü bul (pages/ içinden çağrılırsa ../ ekle)
function getBasePath() {
    const yol = window.location.pathname;
    return yol.includes('/pages/') ? '../' : '';
}

// ============================================================
// ÜNİVERSİTE / FAKÜLTE / BÖLÜM FONKSİYONLARI
// ============================================================

// Tüm üniversiteleri getir
async function getUniversities() {
    const sonuc = await apiIstegi('/universiteler.php?islem=universiteler');
    if (!sonuc.basari) return [];

    // Frontend uyumluluğu için alanları dönüştür
    return (sonuc.veri || []).map(u => ({
        id: parseInt(u.id),
        name: u.ad,
        city: u.sehir,
        kurs_sayisi: parseInt(u.kurs_sayisi || 0),
    }));
}

// Fakülteleri üniversiteye göre getir
async function getFacultiesByUniversity(universiteId) {
    const sonuc = await apiIstegi(`/universiteler.php?islem=fakulteler&universite_id=${universiteId}`);
    if (!sonuc.basari) return [];

    return (sonuc.veri || []).map(f => ({
        id: parseInt(f.id),
        name: f.ad,
        universityId: parseInt(f.universite_id),
    }));
}

// Tüm fakülteleri getir
async function getAllFaculties() {
    const sonuc = await apiIstegi('/universiteler.php?islem=fakulteler');
    if (!sonuc.basari) return [];
    return (sonuc.veri || []).map(f => ({
        id: parseInt(f.id),
        name: f.ad,
        universityId: parseInt(f.universite_id),
        universite_adi: f.universite_adi,
    }));
}

// Bölümleri fakülteye göre getir
async function getDepartmentsByFaculty(fakulteId) {
    const sonuc = await apiIstegi(`/universiteler.php?islem=bolumler&fakulte_id=${fakulteId}`);
    if (!sonuc.basari) return [];

    return (sonuc.veri || []).map(b => ({
        id: parseInt(b.id),
        name: b.ad,
        facultyId: parseInt(b.fakulte_id),
    }));
}

// Tüm bölümleri getir
async function getAllDepartments() {
    const sonuc = await apiIstegi('/universiteler.php?islem=bolumler');
    if (!sonuc.basari) return [];
    return (sonuc.veri || []).map(b => ({
        id: parseInt(b.id),
        name: b.ad,
        facultyId: parseInt(b.fakulte_id),
        fakulte_adi: b.fakulte_adi,
        universite_adi: b.universite_adi,
    }));
}

// ============================================================
// KURS FONKSİYONLARI
// ============================================================

// Onaylı kursları filtreli getir
async function filterCourses(filtreler = {}) {
    let params = new URLSearchParams();

    if (filtreler.universityId) params.append('universite_id', filtreler.universityId);
    if (filtreler.facultyId)    params.append('fakulte_id', filtreler.facultyId);
    if (filtreler.departmentId) params.append('bolum_id', filtreler.departmentId);
    if (filtreler.year)         params.append('sinif', filtreler.year);
    if (filtreler.type)         params.append('tur', filtreler.type);
    if (filtreler.search)       params.append('ara', filtreler.search);

    const sorguStr = params.toString() ? '?' + params.toString() : '';
    const sonuc = await apiIstegi('/kurslar.php' + sorguStr);

    if (!sonuc.basari) return [];

    // Frontend uyumluluğu için dönüştür
    return (sonuc.veri || []).map(k => ({
        id: parseInt(k.id),
        universityId: parseInt(k.universite_id),
        facultyId: parseInt(k.fakulte_id),
        departmentId: parseInt(k.bolum_id),
        courseName: k.ders_adi,
        courseCode: k.ders_kodu,
        year: parseInt(k.sinif),
        type: k.tur,
        status: 'onaylandi',
        universite_adi: k.universite_adi,
        fakulte_adi: k.fakulte_adi,
        bolum_adi: k.bolum_adi,
        kaynak_sayisi: parseInt(k.kaynak_sayisi || 0),
        pendingCount: Number(k.pending_count || 0),
    }));
}

// Onaylı kursları getir (filterCourses takma adı)
async function getApprovedCourses() {
    return filterCourses();
}

// Kurs detayı getir
async function getCourseDetails(kursId) {
    const sonuc = await apiIstegi(`/kurslar.php?id=${kursId}`);
    if (!sonuc.basari || !sonuc.veri) return null;

    const k = sonuc.veri;
    if(k.program_years) ubDurations.set(String(k.bolum_id),Number(k.program_years));
    return {
        id: parseInt(k.id),
        universityId: parseInt(k.universite_id),
        facultyId: parseInt(k.fakulte_id),
        departmentId: parseInt(k.bolum_id),
        courseName: k.ders_adi,
        courseCode: k.ders_kodu,
        year: parseInt(k.sinif),
        type: k.tur,
        courseDescription: k.ders_aciklamasi || '',
        status: k.durum,
        universite_adi: k.universite_adi,
        fakulte_adi: k.fakulte_adi,
        bolum_adi: k.bolum_adi,
        // Kaynaklar: API formatından frontend formatına dönüştür
        resources: (k.kaynaklar || []).map(r => ({
            id: parseInt(r.id),
            type: r.tur,
            link: r.link,
            description: r.aciklama || '',
            submittedBy: r.ekleyen_id ? parseInt(r.ekleyen_id) : null,
            likes: parseInt(r.begeni || 0),
            dislikes: parseInt(r.begenmeme || 0),
            revision: Number(r.revision), authorName: r.author_name,
            moderationStatus: r.moderation_status || 'approved',
            userVote: k.kullanici_oylari ? (k.kullanici_oylari[r.id] || null) : null,
        })),
        courseDescriptions: (k.ogrenci_aciklamalari || []).map(a => ({
            id: Number(a.id),
            moderationStatus: a.moderation_status || 'approved',
            studentId: a.ogrenci_id,
            studentName: a.ad_soyad,
            text: a.aciklama,
            date: a.olusturma_tarihi,
        })),
    };
}

// Onay bekleyen kurslar (admin)
async function getPendingCourses() {
    const sonuc = await apiIstegi('/kurslar.php?islem=bekleyen');
    if (!sonuc.basari) return [];

    return (sonuc.veri || []).map(k => ({
        id: parseInt(k.id),
        universityId: parseInt(k.universite_id),
        facultyId: parseInt(k.fakulte_id),
        departmentId: parseInt(k.bolum_id),
        courseName: k.ders_adi,
        courseCode: k.ders_kodu,
        year: parseInt(k.sinif),
        type: k.tur,
        status: k.durum,
        universite_adi: k.universite_adi,
        fakulte_adi: k.fakulte_adi,
        bolum_adi: k.bolum_adi,
        ekleyen_adi: k.ekleyen_adi,
        kaynak_sayisi: parseInt(k.kaynak_sayisi || 0),
        pendingCount: Number(k.pending_count || 0),
    }));
}

// Tüm kurslar (admin)
async function getAllCoursesAdmin(durum = '') {
    const param = durum ? `&durum=${durum}` : '';
    const sonuc = await apiIstegi('/kurslar.php?islem=tumu' + param);
    if (!sonuc.basari) return [];

    return (sonuc.veri || []).map(k => ({
        id: parseInt(k.id),
        universityId: parseInt(k.universite_id),
        facultyId: parseInt(k.fakulte_id),
        departmentId: parseInt(k.bolum_id),
        courseName: k.ders_adi,
        courseCode: k.ders_kodu,
        year: parseInt(k.sinif),
        type: k.tur,
        status: k.durum,
        universite_adi: k.universite_adi,
        fakulte_adi: k.fakulte_adi,
        bolum_adi: k.bolum_adi,
        ekleyen_adi: k.ekleyen_adi,
        kaynak_sayisi: parseInt(k.kaynak_sayisi || 0),
        pendingCount: Number(k.pending_count || 0),
    }));
}

// Kullanıcının kendi kursları
async function getUserCourses() {
    const sonuc = await apiIstegi('/kurslar.php?islem=benim');
    if (!sonuc.basari) return [];

    return (sonuc.veri || []).map(k => ({
        id: parseInt(k.id),
        courseName: k.ders_adi,
        courseCode: k.ders_kodu,
        year: parseInt(k.sinif),
        type: k.tur,
        status: k.durum,
        universite_adi: k.universite_adi,
        fakulte_adi: k.fakulte_adi,
        bolum_adi: k.bolum_adi,
        benim_kaynak_sayisi: parseInt(k.benim_kaynak_sayisi || 0),
        ownerId: Number(k.ekleyen_id),
    }));
}

// Yeni kurs gönder
async function addCourse(kursVerisi, onError) {
    // Frontend formatından API formatına dönüştür
    const apiVerisi = {
        universite_id:    kursVerisi.universityId,
        fakulte_id:       kursVerisi.facultyId,
        bolum_id:         kursVerisi.departmentId,
        ders_adi:         kursVerisi.name || kursVerisi.courseName,
        ders_kodu:        kursVerisi.code || kursVerisi.courseCode,
        sinif:            kursVerisi.year,
        tur:              kursVerisi.type,
        ders_aciklamasi:  kursVerisi.courseDescription || kursVerisi.description || '',
        kaynak_turu:      kursVerisi.contentType === 'medya' ? 'Media' : (kursVerisi.contentType === 'diger' ? 'Article' : ''),
        kaynak_link:      kursVerisi.sourceLink || '',
        kaynak_aciklamasi: kursVerisi.resourceDescription || '',
    };

    const sonuc = await apiIstegi('/kurslar.php', 'POST', apiVerisi);

    if (sonuc.basari) {
        return {
            course: { id: sonuc.veri?.kurs_id },
            merged: sonuc.veri?.birlestirildi || false,
        };
    }

    if(onError) onError(sonuc);
    return null;
}

// submitCourse takma adı
async function submitCourse(kursVerisi) {
    return addCourse(kursVerisi);
}

// Kurs durumu güncelle (admin)
async function updateCourseStatus(kursId, durum) {
    const durumMap = {
        'onaylandi': 'onaylandi',
        'reddedildi': 'reddedildi',
        'beklemede': 'beklemede',
        'approved': 'onaylandi',
        'rejected': 'reddedildi',
    };

    const sonuc = await apiIstegi(
        `/kurslar.php?id=${kursId}&islem=durum`,
        'PUT',
        { durum: durumMap[durum] || durum }
    );
    return sonuc.basari;
}

// Kurs bilgilerini güncelle (admin)
async function updateCourse(kursId, guncelVeri, own = false, detailed = false) {
    // Frontend formatından API formatına dönüştür
    const apiVerisi = {};
    if (guncelVeri.courseName || guncelVeri.ders_adi) apiVerisi.ders_adi = guncelVeri.courseName || guncelVeri.ders_adi;
    if (guncelVeri.courseCode || guncelVeri.ders_kodu) apiVerisi.ders_kodu = guncelVeri.courseCode || guncelVeri.ders_kodu;
    if (guncelVeri.year || guncelVeri.sinif) apiVerisi.sinif = guncelVeri.year || guncelVeri.sinif;
    if (guncelVeri.type || guncelVeri.tur) apiVerisi.tur = guncelVeri.type || guncelVeri.tur;
    if (guncelVeri.courseDescription !== undefined) apiVerisi.ders_aciklamasi = guncelVeri.courseDescription;
    if (guncelVeri.universityId) apiVerisi.universite_id = guncelVeri.universityId;
    if (guncelVeri.facultyId)    apiVerisi.fakulte_id = guncelVeri.facultyId;
    if (guncelVeri.departmentId) apiVerisi.bolum_id = guncelVeri.departmentId;

    const sonuc = await apiIstegi(`/kurslar.php?id=${kursId}${own ? "&islem=own" : ""}`, 'PUT', apiVerisi);
    return detailed ? sonuc : sonuc.basari;
}

// ============================================================
// KAYNAK FONKSİYONLARI
// ============================================================

// Medya kaynaklarını getir (beğeni sıralı)
async function getMediaResources(kursId) {
    const sonuc = await apiIstegi(`/kaynaklar.php?kurs_id=${kursId}`);
    if (!sonuc.basari) return [];

    return (sonuc.veri || [])
        .filter(r => r.tur === 'Media')
        .map(r => ({
            id: parseInt(r.id),
            type: r.tur,
            link: r.link,
            description: r.aciklama || '',
            likes: parseInt(r.begeni || 0),
            dislikes: parseInt(r.begenmeme || 0),
            userVote: r.kullanici_oyu || null,
        }));
}

// Makale kaynaklarını getir
async function getArticleResources(kursId) {
    const sonuc = await apiIstegi(`/kaynaklar.php?kurs_id=${kursId}`);
    if (!sonuc.basari) return [];

    return (sonuc.veri || [])
        .filter(r => r.tur === 'Article')
        .map(r => ({
            id: parseInt(r.id),
            type: r.tur,
            link: r.link,
            description: r.aciklama || '',
            likes: parseInt(r.begeni || 0),
            dislikes: parseInt(r.begenmeme || 0),
            userVote: r.kullanici_oyu || null,
        }));
}

// Kaynağa oy ver
async function updateResourceLike(kursId, kaynakId, begeniMi) {
    const sonuc = await apiIstegi(
        `/kaynaklar.php?islem=oy&id=${kaynakId}`,
        'POST',
        {
            oy_turu: begeniMi ? 'like' : 'dislike',
        }
    );

    if (sonuc.basari && sonuc.veri) {
        return {
            id: kaynakId,
            likes: sonuc.veri.begeni,
            dislikes: sonuc.veri.begenmeme,
            userVotes: [], // uyumluluk
            kullanici_oyu: sonuc.veri.kullanici_oyu
        };
    }
    showAlert(sonuc.mesaj || 'Vote failed', 'error');
    return null;
}

// Kullanıcının kaynağa oyu nedir?
async function getUserVote(kursId, kaynakId) {
    const response=await apiIstegi('/kaynaklar.php?kurs_id='+Number(kursId));
    if(!response.basari) return null;
    return response.veri.find(r=>Number(r.id)===Number(kaynakId))?.kullanici_oyu ?? null;
}

// ============================================================
// YORUM FONKSİYONLARI
// ============================================================

// Yorumları getir
async function getReviews() {
    const sonuc = await apiIstegi('/yorumlar.php');
    if (!sonuc.basari) return [];

    return (sonuc.veri || []).map(y => ({
        id: parseInt(y.id),
        userName: y.kullanici_adi,
        rating: parseInt(y.puan),
        comment: y.yorum,
        date: y.olusturma_tarihi?.split('T')[0] || y.olusturma_tarihi,
    }));
}

// Yorum ekle
async function addReview(kullaniciAdi, puan, yorum) {
    const sonuc = await apiIstegi('/yorumlar.php', 'POST', {
        kullanici_adi: kullaniciAdi,
        puan: puan,
        yorum: yorum,
    });

    if (sonuc.basari && sonuc.veri) {
        return {
            id: sonuc.veri.id,
            userName: sonuc.veri.kullanici_adi,
            rating: sonuc.veri.puan,
            comment: sonuc.veri.yorum,
            date: new Date().toISOString().split('T')[0],
        };
    }
    return null;
}

// ============================================================
// İSTATİSTİK FONKSİYONLARI
// ============================================================

// Sayfa istatistiklerini güncelle
async function updateStatistics() {
    const sonuc = await apiIstegi('/yorumlar.php?islem=istatistik');
    if (!sonuc.basari || !sonuc.veri) return;

    const s = sonuc.veri;
    const totalCoursesEl    = document.getElementById('totalCourses');
    const totalDepartmentsEl = document.getElementById('totalDepartments');
    const totalUniversitiesEl = document.getElementById('totalUniversities');
    const siteRatingEl      = document.getElementById('siteRating');

    if (totalCoursesEl)     totalCoursesEl.textContent = s.kurs_sayisi;
    if (totalDepartmentsEl)  totalDepartmentsEl.textContent = s.bolum_sayisi;
    if (totalUniversitiesEl) totalUniversitiesEl.textContent = s.universite_sayisi;
    if (siteRatingEl)       siteRatingEl.textContent = s.site_puani;
    const reviews=document.getElementById('totalReviews');if(reviews)reviews.textContent=s.yorum_sayisi??'—';
}

// ============================================================
// ÜNİVERSİTE KARTI GÖSTER (Ana sayfa)
// ============================================================
async function displayFeaturedUniversities() {
    const container = document.getElementById('featuredUniversities');
    if (!container) return;

    const result=await apiIstegi('/universiteler.php?islem=universiteler');
    container.replaceChildren();
    if(!result.basari||!Array.isArray(result.veri)||!result.veri.length){
        const message=document.createElement('p');
        message.textContent=result.basari?UBT('Henüz üniversite eklenmedi.','No universities added yet.'):UBT('Üniversiteler yüklenemedi.','Unable to load universities.');
        container.append(message);return;
    }
    for(const uni of result.veri.slice(0,4)){
        const id=ubSafeId(uni.id);if(!id)continue;
        const a=ubLink('', 'universiteler','ub-card','?university='+id);
        a.append(ubNode('h3','',uni.ad),ubNode('p','',uni.sehir));container.append(a);
    }

}

// ============================================================
// ADMIN YÖNETİM FONKSİYONLARI
// ============================================================

// Üniversite ekle (admin)
async function addUniversity(ad, sehir) {
    const sonuc = await apiIstegi('/universiteler.php?islem=universiteler', 'POST', { ad, sehir });
    return sonuc;
}

// Fakülte ekle (admin)
async function addFaculty(ad, universiteId) {
    const sonuc = await apiIstegi('/universiteler.php?islem=fakulteler', 'POST', {
        ad,
        universite_id: universiteId
    });
    return sonuc;
}

// Bölüm ekle (admin)
async function addDepartment(ad, fakulteId) {
    const sonuc = await apiIstegi('/universiteler.php?islem=bolumler', 'POST', {
        ad,
        fakulte_id: fakulteId
    });
    return sonuc;
}

// Üniversite sil (admin)
async function deleteUniversity(id) {
    return await apiIstegi(`/universiteler.php?islem=universiteler&id=${id}`, 'DELETE');
}

// Fakülte sil (admin)
async function deleteFaculty(id) {
    return await apiIstegi(`/universiteler.php?islem=fakulteler&id=${id}`, 'DELETE');
}

// Bölüm sil (admin)
async function deleteDepartment(id) {
    return await apiIstegi(`/universiteler.php?islem=bolumler&id=${id}`, 'DELETE');
}

// Kurs sil (admin)
async function deleteCourse(id) {
    return await apiIstegi(`/kurslar.php?id=${id}`, 'DELETE');
}

// Yorum sil (admin)
async function deleteReview(id) {
    return await apiIstegi(`/yorumlar.php?id=${id}`, 'DELETE');
}

// ============================================================
// KULLANICI OTURUMu KONTROL ET
// ============================================================
function getCachedUser() {
    try { return JSON.parse(sessionStorage.getItem('currentUser') || 'null'); } catch { return null; }
}
let currentUserRequest=null;
async function refreshCurrentUser() {
    const token=tokenGetir();if(!token)return null;
    if(currentUserRequest?.token===token)return currentUserRequest.promise;
    const promise=(async()=>{
        const result=await apiIstegi('/auth.php?islem=profil');
        if(!result.basari||!result.veri||tokenGetir()!==token)return null;
        const raw=result.veri,user={...raw,name:raw.ad_soyad,role:raw.rol,studentId:raw.ogrenci_no};
        sessionStorage.setItem('currentUser',JSON.stringify(user));return user;
    })();
    currentUserRequest={token,promise};
    try{return await promise;}finally{if(currentUserRequest?.promise===promise)currentUserRequest=null;}
}
async function checkUserSession() {
    const currentUser = await refreshCurrentUser();
    if (currentUser) updateLoginButton(currentUser);
}

// Login butonunu güncelle
function updateLoginButton(user) {
    const loginBtn = document.querySelector('.header-right a.btn-primary');
    if (!loginBtn) return;
    if (loginBtn.tagName === 'BUTTON') return;

    if (user) {
        const basePath = getBasePath();
        if (user.role === 'admin') {
            loginBtn.href = basePath + 'pages/admin.html';
            loginBtn.textContent = 'Yönetici Paneli';
        } else {
            loginBtn.href = basePath + 'pages/ogrenci.html';
            loginBtn.textContent = 'Öğrenci Paneli';
        }
    }
}

// ============================================================
// YARDIMCI UI FONKSİYONLARI (Ana main.js ile uyumluluk)
// ============================================================

// Uyarı mesajı göster
function showAlert(mesaj, tur = 'success') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${tur}`;
    alertDiv.textContent = mesaj;

    const container = document.querySelector('.main-content') || document.querySelector('.dashboard-content');
    if (container) {
        container.insertBefore(alertDiv, container.firstChild);
        setTimeout(() => alertDiv.remove(), 3500);
    }
}

// Yıldız oluştur
function createStars(puan) {
    let yildizlar = '';
    for (let i = 1; i <= 5; i++) {
        yildizlar += i <= puan ? '★' : '☆';
    }
    return yildizlar;
}

// Tarih formatla
function formatDate(tarihMetni) {
    const tarih = new Date(tarihMetni);
    return tarih.toLocaleDateString('tr-TR');
}

// Üniversite seç (filtre için)
function selectUniversity(universiteId) {
    window.location.href = getBasePath() + 'pages/universiteler.html?university=' + universiteId;
}

// Fakülte değişimi - seçimleri güncelle
async function handleUniversityChange(universiteId) {
    const fakulteSelect = document.getElementById('filterFaculty') || document.getElementById('faculty');
    const departmentSelect = document.getElementById('filterDepartment') || document.getElementById('department');

    if (fakulteSelect) {
        fakulteSelect.innerHTML = '<option value="">Fakülte seçin</option>';
        if (universiteId) {
            const fakulteler = await getFacultiesByUniversity(universiteId);
            fakulteler.forEach(f => {
                const opt = document.createElement('option');
                opt.value = f.id;
                opt.textContent = f.name;
                fakulteSelect.appendChild(opt);
            });
        }
    }

    if (departmentSelect) {
        departmentSelect.innerHTML = '<option value="">Bölüm seçin</option>';
    }
}

// Bölümleri fakülteye göre güncelle
async function handleFacultyChange(fakulteId) {
    const departmentSelect = document.getElementById('filterDepartment') || document.getElementById('department');

    if (departmentSelect) {
        departmentSelect.innerHTML = '<option value="">Bölüm seçin</option>';
        if (fakulteId) {
            const bolumler = await getDepartmentsByFaculty(fakulteId);
            bolumler.forEach(b => {
                const opt = document.createElement('option');
                opt.value = b.id;
                opt.textContent = b.name;
                departmentSelect.appendChild(opt);
            });
        }
    }
}

// Benzersiz kaynak ID oluştur (uyumluluk için)
function generateResourceId() {
    return Date.now() + Math.floor(Math.random() * 1000);
}

// Kaynakları beğeni sayısına göre sırala (uyumluluk)
function sortResourcesByLikes(resources) {
    return [...resources].sort((a, b) => b.likes - a.likes);
}

// ============================================================
// UYGULAMA BAŞLATMA
// ============================================================
async function initApp() {
    if(['totalCourses','totalDepartments','totalUniversities','siteRating','totalReviews'].some(id=>document.getElementById(id)))await updateStatistics();
    if(document.getElementById('featuredUniversities'))await displayFeaturedUniversities();
}

// Sayfa yüklendiğinde çalıştır
document.addEventListener('DOMContentLoaded', function () {
    initApp();
});

const ubDurations = new Map();
