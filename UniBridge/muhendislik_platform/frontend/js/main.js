// Mühendislik Eğitim Platformu - Ana JavaScript Dosyası
// Bu dosya, uygulamanın tüm ana işlevlerini içerir

// Sayfa yüklendiğinde çalışacak fonksiyonlar
document.addEventListener('DOMContentLoaded', function() {
    initApp();
});

// Uygulama başlangıç fonksiyonu
function initApp() {
    // Veritabanı başlangıç verilerini yükle
    initDatabase();

    // İstatistikleri güncelle
    updateStatistics();

    // Öne çıkan üniversiteleri göster
    displayFeaturedUniversities();

    // Kullanıcı oturumunu kontrol et
    checkUserSession();
}

// Yerel depolama başlangıç verileri
function initDatabase() {
    // Üniversiteler için yerel depolama kontrolü
    if (!localStorage.getItem('universities')) {
        const universities = [
            { id: 1, name: 'Atatürk Üniversitesi', city: 'Erzurum' },
            { id: 2, name: 'İstanbul Teknik Üniversitesi', city: 'İstanbul' },
            { id: 3, name: 'Orta Doğu Teknik Üniversitesi', city: 'Ankara' },
            { id: 4, name: 'Boğaziçi Üniversitesi', city: 'İstanbul' },
            { id: 5, name: 'Ankara Üniversitesi', city: 'Ankara' }
        ];
        localStorage.setItem('universities', JSON.stringify(universities));
    }

    // Fakülteler için yerel depolama kontrolü
    if (!localStorage.getItem('faculties')) {
        const faculties = [
            { id: 1, name: 'Mühendislik Fakültesi', universityId: 1 },
            { id: 2, name: 'Mühendislik Fakültesi', universityId: 2 },
            { id: 3, name: 'Mühendislik Fakültesi', universityId: 3 },
            { id: 4, name: 'Mühendislik Fakültesi', universityId: 4 },
            { id: 5, name: 'Mühendislik Fakültesi', universityId: 5 }
        ];
        localStorage.setItem('faculties', JSON.stringify(faculties));
    }

    // Bölümler için yerel depolama kontrolü
    if (!localStorage.getItem('departments')) {
        const departments = [
            { id: 1, name: 'Bilgisayar Mühendisliği', facultyId: 1 },
            { id: 2, name: 'Elektrik-Elektronik Mühendisliği', facultyId: 1 },
            { id: 3, name: 'Makine Mühendisliği', facultyId: 1 },
            { id: 4, name: 'İnşaat Mühendisliği', facultyId: 1 },
            { id: 5, name: 'Endüstri Mühendisliği', facultyId: 2 },
            { id: 6, name: 'Bilgisayar Mühendisliği', facultyId: 2 },
            { id: 7, name: 'Elektrik Mühendisliği', facultyId: 2 },
            { id: 8, name: 'Makine Mühendisliği', facultyId: 2 }
        ];
        localStorage.setItem('departments', JSON.stringify(departments));
    }

    // Kurslar için yerel depolama kontrolü - yeni resources yapısı ile
    if (!localStorage.getItem('courses')) {
        const courses = [
            {
                id: 1,
                universityId: 1,
                facultyId: 1,
                departmentId: 1,
                courseName: 'Veri Yapıları ve Algoritmalar',
                courseCode: 'BM101',
                year: 1,
                type: 'zorunlu',
                courseDescription: 'Bu ders, temel veri yapıları (diziler, bağlı listeler, ağaçlar, grafikler) ve algoritma analizini kapsar. Öğrenciler karmaşıklık analizi, sıralama algoritmaları ve veri yapılarının uygulamalarını öğrenir.',
                courseDescriptions: [],
                status: 'onaylandi',
                resources: [
                    {
                        id: 1,
                        type: 'Media',
                        link: '#',
                        description: 'Veri yapıları Giriş - Bağlı Listeler',
                        submittedBy: 2,
                        likes: 150,
                        dislikes: 5
                    },
                    {
                        id: 2,
                        type: 'Media',
                        link: '#',
                        description: 'Ağaçlar ve Grafik Algoritmaları',
                        submittedBy: 2,
                        likes: 89,
                        dislikes: 3
                    },
                    {
                        id: 3,
                        type: 'Article',
                        link: '#',
                        description: 'Big O Notation Açıklaması',
                        submittedBy: 2,
                        likes: 200,
                        dislikes: 10
                    }
                ]
            },
            {
                id: 2,
                universityId: 1,
                facultyId: 1,
                departmentId: 2,
                courseName: 'Devre Teorisi',
                courseCode: 'EE201',
                year: 2,
                type: 'zorunlu',
                courseDescription: 'Elektrik devrelerinin analizi ve tasarımı için temel kavramlar. Kirchhoff kanunları, Thevenin ve Norton eşdeğer devreleri, AC/DC devre analizi.',
                courseDescriptions: [],
                status: 'onaylandi',
                resources: []
            },
            {
                id: 3,
                universityId: 1,
                facultyId: 1,
                departmentId: 3,
                courseName: 'Termodinamik',
                courseCode: 'ME101',
                year: 1,
                type: 'zorunlu',
                courseDescription: 'Enerji dönüşümleri ve ısı transferi konularını kapsar. Termodinamik yasaları, entropi, buhar çevrimleri.',
                courseDescriptions: [],
                status: 'onaylandi',
                resources: []
            },
            {
                id: 4,
                universityId: 2,
                facultyId: 2,
                departmentId: 6,
                courseName: 'Nesne Yönelimli Programlama',
                courseCode: 'BM102',
                year: 1,
                type: 'zorunlu',
                courseDescription: 'Java ve C++ dillerinde nesne yönelimli programlama teknikleri. Sınıflar, kalıtım, polimorfizm, arayüzler.',
                courseDescriptions: [],
                status: 'onaylandi',
                resources: []
            },
            {
                id: 5,
                universityId: 2,
                facultyId: 2,
                departmentId: 7,
                courseName: 'Sinyaller ve Sistemler',
                courseCode: 'EE301',
                year: 3,
                type: 'zorunlu',
                courseDescription: 'Sinyal işleme ve sistem analizi temelleri. Fourier dönüşümü, Laplace dönüşümü, frekans analizi.',
                courseDescriptions: [],
                status: 'onaylandi',
                resources: []
            }
        ];
        localStorage.setItem('courses', JSON.stringify(courses));
    }

    // Eski veri yapısını yeni yapıya dönüştür (geriye dönük uyumluluk)
    migrateCourseData();

    // Kullanıcılar için yerel depolama kontrolü
    if (!localStorage.getItem('users')) {
        const users = [
            {
                id: 1,
                name: 'Admin Kullanıcı',
                email: 'admin@platform.com',
                password: 'admin123',
                role: 'admin',
                studentId: null
            },
            {
                id: 2,
                name: 'Ahmet Yılmaz',
                email: 'ahmet@example.com',
                password: 'sifre123',
                role: 'student',
                studentId: '2021001'
            }
        ];
        localStorage.setItem('users', JSON.stringify(users));
    }

    // Kullanıcı yorumları için yerel depolama kontrolü
    if (!localStorage.getItem('reviews')) {
        const reviews = [
            {
                id: 1,
                userName: 'Mehmet Demir',
                date: '2026-01-15',
                rating: 5,
                comment: 'Harika bir platform! Mühendislik öğrencileri için çok faydalı kaynaklar bulunuyor.'
            },
            {
                id: 2,
                userName: 'Ayşe Kaya',
                date: '2026-02-20',
                rating: 4,
                comment: 'Genel olarak iyi bir platform. Kurs ekleme özelliği çok işime yarıyor.'
            },
            {
                id: 3,
                userName: 'Ali Çelik',
                date: '2026-03-10',
                rating: 5,
                comment: 'Üniversite seçiminde bana çok yardımcı oldu. Teşekkürler!'
            }
        ];
        localStorage.setItem('reviews', JSON.stringify(reviews));
    }

    // Site puanı için yerel depolama kontrolü
    if (!localStorage.getItem('siteRating')) {
        localStorage.setItem('siteRating', '4.5');
    }
}

// Eski kurs verilerini yeni resources yapısına dönüştür
function migrateCourseData() {
    let courses = JSON.parse(localStorage.getItem('courses')) || [];
    let migrated = false;

    courses = courses.map(course => {
        let needsSave = false;

        // Eğer resources alanı yoksa eski yapıdan dönüştür
        if (!course.resources) {
            migrated = true;
            const resources = [];

            // Eski contentType ve sourceLink alanlarından resource oluştur
            if (course.sourceLink) {
                const resType = course.contentType === 'medya' ? 'Media' : (course.contentType === 'diger' ? 'Article' : 'Article');
                resources.push({
                    id: generateResourceId(),
                    type: resType,
                    link: course.sourceLink,
                    description: course.resourceDescription || course.description || '',
                    submittedBy: course.addedBy || null,
                    likes: 0,
                    dislikes: 0
                });
            }

            // name -> courseName, code -> courseCode olarak dönüştür
            // description -> courseDescription olarak taşı
            course = {
                ...course,
                courseName: course.courseName || course.name || '',
                courseCode: course.courseCode || course.code || '',
                courseDescription: course.courseDescription || course.description || '',
                resources: resources
            };
        }

        // resources var ama courseDescription yoksa eski description'dan al
        if (!course.courseDescription && course.description) {
            migrated = true;
            course.courseDescription = course.description;
        }

        // Eski courseDescription'ı courseDescriptions dizisine taşı
        if (course.courseDescription && !course.courseDescriptions) {
            course.courseDescriptions = [];
            needsSave = true;
        }

        if (needsSave) {
            migrated = true;
        }

        return course;
    });

    if (migrated) {
        localStorage.setItem('courses', JSON.stringify(courses));
    }
}

// İstatistikleri güncelle
function updateStatistics() {
    const courses = JSON.parse(localStorage.getItem('courses')) || [];
    const departments = JSON.parse(localStorage.getItem('departments')) || [];
    const universities = JSON.parse(localStorage.getItem('universities')) || [];
    const siteRating = localStorage.getItem('siteRating') || '0';

    // Sayfa içeriğinde elementler varsa güncelle
    const totalCoursesEl = document.getElementById('totalCourses');
    const totalDepartmentsEl = document.getElementById('totalDepartments');
    const totalUniversitiesEl = document.getElementById('totalUniversities');
    const siteRatingEl = document.getElementById('siteRating');

    if (totalCoursesEl) totalCoursesEl.textContent = courses.length;
    if (totalDepartmentsEl) totalDepartmentsEl.textContent = departments.length;
    if (totalUniversitiesEl) totalUniversitiesEl.textContent = universities.length;
    if (siteRatingEl) siteRatingEl.textContent = siteRating;
}

// Öne çıkan üniversiteleri göster
function displayFeaturedUniversities() {
    const container = document.getElementById('featuredUniversities');
    if (!container) return;

    const universities = JSON.parse(localStorage.getItem('universities')) || [];

    // İlk 4 üniversiteyi göster
    const featured = universities.slice(0, 4);

    container.innerHTML = featured.map(uni => `
        <div class="university-card" onclick="selectUniversity(${uni.id})">
            <div class="university-name">${uni.name}</div>
            <div class="university-location">${uni.city}</div>
        </div>
    `).join('');
}

// Üniversite seçimi (filtreleme için)
function selectUniversity(universityId) {
    window.location.href = 'pages/universiteler.html?university=' + universityId;
}

// Kullanıcı oturumunu kontrol et
function checkUserSession() {
    const currentUser = localStorage.getItem('currentUser');
    if (currentUser) {
        const user = JSON.parse(currentUser);
        updateLoginButton(user);
    }
}

// Giriş yap button durumunu güncelle - sadece <a> etiketlerini hedefle
function updateLoginButton(user) {
    // Sadece ana sayfadaki giriş linkini güncelle, dashboardlardaki çıkış butonuna dokunma
    const loginBtn = document.querySelector('.header-right a.btn-primary');
    if (!loginBtn) return;

    // Çıkış butonu olarak kullanılan button'ları değiştirme
    if (loginBtn.tagName === 'BUTTON') return;

    if (user) {
        if (user.role === 'admin') {
            loginBtn.href = 'admin.html';
            loginBtn.textContent = 'Yönetici Paneli';
        } else {
            loginBtn.href = 'ogrenci.html';
            loginBtn.textContent = 'Öğrenci Paneli';
        }
    }
}

// Kullanıcı girişi - döndürme urlsi desteği ile
function loginUser(email, password) {
    const users = JSON.parse(localStorage.getItem('users')) || [];

    const user = users.find(u => u.email === email && u.password === password);

    if (user) {
        localStorage.setItem('currentUser', JSON.stringify(user));
        return user;
    }

    return null;
}

// Kullanıcı kaydı oluştur
function registerUser(name, studentId, email, password) {
    const users = JSON.parse(localStorage.getItem('users')) || [];

    // E-posta kontrolü
    if (users.find(u => u.email === email)) {
        return { success: false, message: 'Bu e-posta adresi zaten kayıtlı.' };
    }

    // Öğrenci no kontrolü
    if (studentId && users.find(u => u.studentId === studentId)) {
        return { success: false, message: 'Bu öğrenci numarası zaten kayıtlı.' };
    }

    const newUser = {
        id: users.length > 0 ? Math.max(...users.map(u => u.id)) + 1 : 1,
        name: name,
        email: email,
        password: password,
        role: 'student',
        studentId: studentId || null
    };

    users.push(newUser);
    localStorage.setItem('users', JSON.stringify(users));

    localStorage.setItem('currentUser', JSON.stringify(newUser));

    return { success: true, user: newUser };
}

// GÖREV 1: Çıkış yap - HER ZAMAN giriş sayfasına yönlendir
function logoutUser() {
    localStorage.removeItem('currentUser');
    window.location.href = 'giris.html';
}

// GÖREV 6 & 8: Kurs ekleme - birleştirme mantığı ile
function addCourse(courseData) {
    const courses = JSON.parse(localStorage.getItem('courses')) || [];
    const currentUser = JSON.parse(localStorage.getItem('currentUser'));

    // Aynı üniversite/bölüm/sınıf içinde aynı isim veya koda sahip kurs var mı kontrol et
    const existingCourseIndex = courses.findIndex(c =>
        c.universityId === courseData.universityId &&
        c.departmentId === courseData.departmentId &&
        c.year === courseData.year &&
        (c.courseName === courseData.name || c.courseCode === courseData.code)
    );

    if (existingCourseIndex !== -1) {
        // Mevcut kursa yeni kaynak ekle
        const existingCourse = courses[existingCourseIndex];

        // Yeni kaynak oluştur
        const newResource = {
            id: generateResourceId(),
            type: courseData.contentType === 'medya' ? 'Media' : 'Article',
            link: courseData.sourceLink || '',
            description: courseData.resourceDescription || courseData.description || '',
            submittedBy: currentUser ? currentUser.id : null,
            likes: 0,
            dislikes: 0
        };

        // Kaynaklar dizisini başlat (yoksa)
        if (!existingCourse.resources) {
            existingCourse.resources = [];
        }

        existingCourse.resources.push(newResource);

        // Kurs açıklaması - her öğrencinin açıklamasını ayrı sakla
        if (courseData.courseDescription) {
            if (!existingCourse.courseDescriptions) {
                existingCourse.courseDescriptions = [];
            }
            existingCourse.courseDescriptions.push({
                studentId: currentUser ? currentUser.id : null,
                studentName: currentUser ? currentUser.name : 'Bilinmeyen',
                text: courseData.courseDescription,
                date: new Date().toISOString().split('T')[0]
            });
        }

        // Durum beklemede ise onaylıya çevirme, mevcut durumu koru
        // Eğer mevcut kurs reddedildiyse tekrar bekleme al
        if (existingCourse.status === 'reddedildi') {
            existingCourse.status = 'beklemede';
        }

        courses[existingCourseIndex] = existingCourse;
        localStorage.setItem('courses', JSON.stringify(courses));

        return { course: existingCourse, merged: true, resource: newResource };
    }

    // Yeni kurs oluştur - resources dizisi ile
    const newCourse = {
        id: courses.length > 0 ? Math.max(...courses.map(c => c.id)) + 1 : 1,
        universityId: courseData.universityId,
        facultyId: courseData.facultyId,
        departmentId: courseData.departmentId,
        courseName: courseData.name,
        courseCode: courseData.code,
        year: courseData.year,
        type: courseData.type,
        courseDescription: courseData.courseDescription || '',
        courseDescriptions: courseData.courseDescription ? [{
            studentId: currentUser ? currentUser.id : null,
            studentName: currentUser ? currentUser.name : 'Bilinmeyen',
            text: courseData.courseDescription,
            date: new Date().toISOString().split('T')[0]
        }] : [],
        status: 'beklemede',
        resources: []
    };

    // Eğer kaynak bilgisi varsa ilk kaynağı ekle
    if (courseData.sourceLink || courseData.resourceDescription || courseData.description) {
        newCourse.resources.push({
            id: generateResourceId(),
            type: courseData.contentType === 'medya' ? 'Media' : 'Article',
            link: courseData.sourceLink || '',
            description: courseData.resourceDescription || courseData.description || '',
            submittedBy: currentUser ? currentUser.id : null,
            likes: 0,
            dislikes: 0
        });
    }

    courses.push(newCourse);
    localStorage.setItem('courses', JSON.stringify(courses));

    return { course: newCourse, merged: false };
}

// Onay bekleyen kursları getir
function getPendingCourses() {
    const courses = JSON.parse(localStorage.getItem('courses')) || [];
    return courses.filter(c => c.status === 'beklemede');
}

// Tüm onaylı kursları getir
function getApprovedCourses() {
    const courses = JSON.parse(localStorage.getItem('courses')) || [];
    return courses.filter(c => c.status === 'onaylandi');
}

// Kurs durumunu güncelle
function updateCourseStatus(courseId, status) {
    const courses = JSON.parse(localStorage.getItem('courses')) || [];

    const courseIndex = courses.findIndex(c => c.id === courseId);
    if (courseIndex !== -1) {
        courses[courseIndex].status = status;
        localStorage.setItem('courses', JSON.stringify(courses));
        return true;
    }

    return false;
}

// Benzersiz kaynak ID oluştur
function generateResourceId() {
    return Date.now() + Math.floor(Math.random() * 1000);
}

// Kurs bilgilerini güncelle (admin düzenleme için)
function updateCourse(courseId, updatedData) {
    const courses = JSON.parse(localStorage.getItem('courses')) || [];

    const courseIndex = courses.findIndex(c => c.id === courseId);
    if (courseIndex !== -1) {
        courses[courseIndex] = { ...courses[courseIndex], ...updatedData };
        localStorage.setItem('courses', JSON.stringify(courses));
        return courses[courseIndex];
    }

    return null;
}

// Kaynağı güncelle
function updateResource(courseId, resourceId, updatedData) {
    const courses = JSON.parse(localStorage.getItem('courses')) || [];

    const courseIndex = courses.findIndex(c => c.id === courseId);
    if (courseIndex !== -1) {
        const resourceIndex = courses[courseIndex].resources.findIndex(r => r.id === resourceId);
        if (resourceIndex !== -1) {
            courses[courseIndex].resources[resourceIndex] = {
                ...courses[courseIndex].resources[resourceIndex],
                ...updatedData
            };
            localStorage.setItem('courses', JSON.stringify(courses));
            return courses[courseIndex].resources[resourceIndex];
        }
    }

    return null;
}

// Kullanıcının kurslarını getir
function getUserCourses() {
    const currentUser = JSON.parse(localStorage.getItem('currentUser'));
    if (!currentUser) return [];

    const courses = JSON.parse(localStorage.getItem('courses')) || [];
    // Kullanıcının eklediği kaynakları içeren kursları getir
    return courses.filter(c =>
        c.resources && c.resources.some(r => r.submittedBy === currentUser.id)
    );
}

// Yorum ekle
function addReview(name, rating, comment) {
    const reviews = JSON.parse(localStorage.getItem('reviews')) || [];

    const newReview = {
        id: reviews.length > 0 ? Math.max(...reviews.map(r => r.id)) + 1 : 1,
        userName: name,
        date: new Date().toISOString().split('T')[0],
        rating: rating,
        comment: comment
    };

    reviews.unshift(newReview);
    localStorage.setItem('reviews', JSON.stringify(reviews));

    return newReview;
}

// Tüm yorumları getir
function getReviews() {
    return JSON.parse(localStorage.getItem('reviews')) || [];
}

// Kaynak beğeni güncelle - her kullanıcı sadece bir kez oy verebilir
function updateResourceLike(courseId, resourceId, isLike) {
    const courses = JSON.parse(localStorage.getItem('courses')) || [];
    const currentUser = JSON.parse(localStorage.getItem('currentUser'));

    const courseIndex = courses.findIndex(c => c.id === parseInt(courseId));
    if (courseIndex !== -1) {
        const resourceIdNum = typeof resourceId === 'string' ? parseFloat(resourceId) : resourceId;
        const resourceIndex = courses[courseIndex].resources.findIndex(r => r.id === resourceIdNum);
        if (resourceIndex !== -1) {
            const resource = courses[courseIndex].resources[resourceIndex];

            // userVotes dizisini başlat (yoksa)
            if (!resource.userVotes) {
                resource.userVotes = [];
            }

            // Giriş yapmamış kullanıcılar da oy verebilsin (localStorage ile)
            let voterId;
            if (currentUser) {
                voterId = 'user_' + currentUser.id;
            } else {
                // Misafir kullanıcı için tarayıcı bazlı ID
                voterId = localStorage.getItem('guestId');
                if (!voterId) {
                    voterId = 'guest_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
                    localStorage.setItem('guestId', voterId);
                }
            }

            // Kullanıcı daha önce oy vermiş mi kontrol et
            const existingVote = resource.userVotes.find(v => v.userId === voterId);

            if (existingVote) {
                // Aynı tür oya tekrar basarsa oyu kaldır
                if (existingVote.type === (isLike ? 'like' : 'dislike')) {
                    if (isLike) {
                        resource.likes = Math.max(0, resource.likes - 1);
                    } else {
                        resource.dislikes = Math.max(0, resource.dislikes - 1);
                    }
                    resource.userVotes = resource.userVotes.filter(v => v.userId !== voterId);
                } else {
                    // Farklı tür oya basarsa öncekini kaldır, yenisini ekle
                    if (existingVote.type === 'like') {
                        resource.likes = Math.max(0, resource.likes - 1);
                    } else {
                        resource.dislikes = Math.max(0, resource.dislikes - 1);
                    }
                    existingVote.type = isLike ? 'like' : 'dislike';
                    if (isLike) {
                        resource.likes += 1;
                    } else {
                        resource.dislikes += 1;
                    }
                }
            } else {
                // İlk kez oy veriyor
                resource.userVotes.push({ userId: voterId, type: isLike ? 'like' : 'dislike' });
                if (isLike) {
                    resource.likes += 1;
                } else {
                    resource.dislikes += 1;
                }
            }

            localStorage.setItem('courses', JSON.stringify(courses));
            return resource;
        }
    }

    return null;
}

// Kullanıcının oyu var mı kontrol et
function getUserVote(courseId, resourceId) {
    const course = getCourseDetails(courseId);
    if (!course || !course.resources) return null;

    const resourceIdNum = typeof resourceId === 'string' ? parseFloat(resourceId) : resourceId;
    const resource = course.resources.find(r => r.id === resourceIdNum);
    if (!resource || !resource.userVotes) return null;

    const currentUser = JSON.parse(localStorage.getItem('currentUser'));
    let voterId;
    if (currentUser) {
        voterId = 'user_' + currentUser.id;
    } else {
        voterId = localStorage.getItem('guestId');
    }

    if (!voterId) return null;

    const vote = resource.userVotes.find(v => v.userId === voterId);
    return vote ? vote.type : null;
}

// Kaynakları beğeni sayısına göre sırala
function sortResourcesByLikes(resources) {
    return [...resources].sort((a, b) => b.likes - a.likes);
}

// Kurs detaylarını getir
function getCourseDetails(courseId) {
    const courses = JSON.parse(localStorage.getItem('courses')) || [];
    return courses.find(c => c.id === parseInt(courseId));
}

// GÖREV 7: Kursa ait medya kaynaklarını getir
function getMediaResources(courseId) {
    const course = getCourseDetails(courseId);
    if (!course || !course.resources) return [];

    return sortResourcesByLikes(
        course.resources.filter(r => r.type === 'Media')
    );
}

// GÖREV 7: Kursa ait makale/diğer kaynakları getir
function getArticleResources(courseId) {
    const course = getCourseDetails(courseId);
    if (!course || !course.resources) return [];

    return sortResourcesByLikes(
        course.resources.filter(r => r.type === 'Article')
    );
}

// Filtreleme fonksiyonları
function filterCourses(filters) {
    let courses = getApprovedCourses();

    if (filters.universityId) {
        courses = courses.filter(c => c.universityId === filters.universityId);
    }

    if (filters.facultyId) {
        courses = courses.filter(c => c.facultyId === filters.facultyId);
    }

    if (filters.departmentId) {
        courses = courses.filter(c => c.departmentId === filters.departmentId);
    }

    if (filters.year) {
        courses = courses.filter(c => c.year === filters.year);
    }

    if (filters.type) {
        courses = courses.filter(c => c.type === filters.type);
    }

    if (filters.search) {
        const searchLower = filters.search.toLowerCase();
        courses = courses.filter(c =>
            (c.courseName && c.courseName.toLowerCase().includes(searchLower)) ||
            (c.courseCode && c.courseCode.toLowerCase().includes(searchLower)) ||
            (c.name && c.name.toLowerCase().includes(searchLower)) ||
            (c.code && c.code.toLowerCase().includes(searchLower))
        );
    }

    return courses;
}

// Yardımcı fonksiyon: Element ID ile element getir
function getElement(id) {
    return document.getElementById(id);
}

// Yardımcı fonksiyon: Form verilerini al
function getFormData(formId) {
    const form = document.getElementById(formId);
    if (!form) return {};

    const formData = new FormData(form);
    const data = {};

    for (let [key, value] of formData.entries()) {
        data[key] = value;
    }

    return data;
}

// Yardımcı fonksiyon: Form sıfırla
function resetForm(formId) {
    const form = document.getElementById(formId);
    if (form) {
        form.reset();
    }
}

// Uyarı mesajı göster
function showAlert(message, type = 'success') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.textContent = message;

    const container = document.querySelector('.main-content') || document.querySelector('.dashboard-content');
    if (container) {
        container.insertBefore(alertDiv, container.firstChild);

        // 3 saniye sonra kaldır
        setTimeout(() => {
            alertDiv.remove();
        }, 3000);
    }
}

// Yıldız derecelendirmesi oluştur
function createStars(rating, interactive = false) {
    let stars = '';
    for (let i = 1; i <= 5; i++) {
        if (i <= rating) {
            stars += '★';
        } else {
            stars += '☆';
        }
    }
    return stars;
}

// Tarih formatla
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('tr-TR');
}

// Arama çubuğu sıfırlama ve filtreleme fonksiyonu
function handleSearch(searchValue) {
    if (!searchValue || searchValue.trim() === '') {
        applyFilters();
        return;
    }
    applyFilters();
}

// Üniversite değişiminde fakülte ve bölüm sıfırlama fonksiyonu
function handleUniversityChange(universityId) {
    const faculties = JSON.parse(localStorage.getItem('faculties')) || [];
    const departments = JSON.parse(localStorage.getItem('departments')) || [];

    const facultySelect = document.getElementById('filterFaculty') || document.getElementById('faculty');
    const departmentSelect = document.getElementById('filterDepartment') || document.getElementById('department');

    if (facultySelect) {
        facultySelect.innerHTML = '<option value="">Fakülte seçin</option>';
        if (universityId) {
            const filteredFaculties = faculties.filter(f => f.universityId === parseInt(universityId));
            filteredFaculties.forEach(fac => {
                const option = document.createElement('option');
                option.value = fac.id;
                option.textContent = fac.name;
                facultySelect.appendChild(option);
            });
        }
    }

    if (departmentSelect) {
        departmentSelect.innerHTML = '<option value="">Bölüm seçin</option>';
    }
}

// GÖREV 8: Kurs gönderme fonksiyonu - resources yapısı ile
function submitCourse(courseData) {
    return addCourse(courseData);
}
