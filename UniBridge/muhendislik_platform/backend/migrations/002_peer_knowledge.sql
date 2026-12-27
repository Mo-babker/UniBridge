-- Additive extension. Legacy course IDs, descriptions, resources and votes remain intact.
CREATE TABLE IF NOT EXISTS course_levels (
    course_id INT PRIMARY KEY,
    academic_level TINYINT UNSIGNED NOT NULL,
    FOREIGN KEY (course_id) REFERENCES kurslar(id) ON DELETE CASCADE,
    CHECK (academic_level BETWEEN 1 AND 8)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS instructors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    university_id INT NOT NULL,
    name VARCHAR(200) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (university_id) REFERENCES universiteler(id) ON DELETE RESTRICT,
    INDEX idx_instructor_name (university_id,name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS course_offerings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    instructor_id INT NOT NULL,
    academic_year SMALLINT UNSIGNED NOT NULL,
    semester ENUM('fall','spring','summer') NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES kurslar(id) ON DELETE RESTRICT,
    FOREIGN KEY (instructor_id) REFERENCES instructors(id) ON DELETE RESTRICT,
    UNIQUE KEY uq_course_offering (course_id,instructor_id,academic_year,semester),
    INDEX idx_offering_term (academic_year,semester),
    CHECK (academic_year BETWEEN 1900 AND 2100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS course_experiences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    offering_id INT NOT NULL,
    author_id INT NOT NULL,
    difficulty TINYINT UNSIGNED NOT NULL,
    general_experience TEXT NOT NULL,
    exam_experience TEXT NOT NULL,
    recommended_resources TEXT NOT NULL,
    advice TEXT NOT NULL,
    topics TEXT NULL,
    common_mistakes TEXT NULL,
    preparation_hours SMALLINT UNSIGNED NULL,
    additional_comments TEXT NULL,
    completion_verified TINYINT(1) NOT NULL DEFAULT 0,
    verified_by INT NULL,
    status ENUM('pending','approved','rejected','hidden') NOT NULL DEFAULT 'pending',
    revision INT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (offering_id) REFERENCES course_offerings(id) ON DELETE RESTRICT,
    FOREIGN KEY (author_id) REFERENCES kullanicilar(id) ON DELETE RESTRICT,
    FOREIGN KEY (verified_by) REFERENCES kullanicilar(id) ON DELETE SET NULL,
    UNIQUE KEY uq_experience_author (offering_id,author_id),
    INDEX idx_experience_moderation (status,created_at),
    CHECK (difficulty BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS peer_resource_details (
    resource_id INT PRIMARY KEY,
    kind ENUM('video','article','website','document','exercise','other') NOT NULL,
    title VARCHAR(200) NOT NULL,
    status ENUM('pending','approved','rejected','hidden') NOT NULL DEFAULT 'pending',
    revision INT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (resource_id) REFERENCES kaynaklar(id) ON DELETE CASCADE,
    INDEX idx_resource_moderation (status,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Preserve legacy free-form student descriptions while moderating new submissions.
CREATE TABLE IF NOT EXISTS peer_description_reviews (
    description_id INT PRIMARY KEY,
    status ENUM('pending','approved','rejected','hidden') NOT NULL DEFAULT 'pending',
    revision INT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (description_id) REFERENCES ders_aciklamalari(id) ON DELETE CASCADE,
    INDEX idx_description_moderation (status,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS course_questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    author_id INT NOT NULL,
    title VARCHAR(180) NOT NULL,
    body TEXT NOT NULL,
    status ENUM('pending','approved','rejected','hidden') NOT NULL DEFAULT 'pending',
    revision INT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES kurslar(id) ON DELETE RESTRICT,
    FOREIGN KEY (author_id) REFERENCES kullanicilar(id) ON DELETE RESTRICT,
    INDEX idx_question_course (course_id,status,created_at),
    INDEX idx_question_moderation (status,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS course_answers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question_id INT NOT NULL,
    author_id INT NOT NULL,
    body TEXT NOT NULL,
    status ENUM('pending','approved','rejected','hidden') NOT NULL DEFAULT 'pending',
    revision INT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (question_id) REFERENCES course_questions(id) ON DELETE RESTRICT,
    FOREIGN KEY (author_id) REFERENCES kullanicilar(id) ON DELETE RESTRICT,
    UNIQUE KEY uq_answer_author (question_id,author_id),
    INDEX idx_answer_moderation (status,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS course_answer_votes (
    answer_id INT NOT NULL,
    user_id INT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (answer_id,user_id),
    FOREIGN KEY (answer_id) REFERENCES course_answers(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS post_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(60) NOT NULL UNIQUE,
    label_en VARCHAR(100) NOT NULL,
    label_tr VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO post_categories (slug,label_en,label_tr) VALUES
('academic-experience','Academic experience','Akademik deneyim'),
('learning-resources','Learning resources','Öğrenme kaynakları'),
('exam-preparation','Exam preparation','Sınav hazırlığı'),
('university-life','University life','Üniversite yaşamı'),
('study-strategies','Study strategies','Çalışma stratejileri'),
('student-opportunities','Student opportunities','Öğrenci fırsatları');

CREATE TABLE IF NOT EXISTS community_posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    author_id INT NOT NULL,
    category_id INT NOT NULL,
    university_id INT NOT NULL,
    department_id INT NULL,
    title VARCHAR(180) NOT NULL,
    body TEXT NOT NULL,
    link VARCHAR(2000) NULL,
    status ENUM('pending','approved','rejected','hidden') NOT NULL DEFAULT 'pending',
    revision INT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (author_id) REFERENCES kullanicilar(id) ON DELETE RESTRICT,
    FOREIGN KEY (category_id) REFERENCES post_categories(id) ON DELETE RESTRICT,
    FOREIGN KEY (university_id) REFERENCES universiteler(id) ON DELETE RESTRICT,
    FOREIGN KEY (department_id) REFERENCES bolumler(id) ON DELETE RESTRICT,
    INDEX idx_post_feed (university_id,status,created_at),
    INDEX idx_post_moderation (status,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS post_tags (
    post_id INT NOT NULL,
    tag VARCHAR(50) NOT NULL,
    PRIMARY KEY (post_id,tag),
    FOREIGN KEY (post_id) REFERENCES community_posts(id) ON DELETE CASCADE,
    INDEX idx_tag (tag)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS post_comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    author_id INT NOT NULL,
    body TEXT NOT NULL,
    status ENUM('pending','approved','rejected','hidden') NOT NULL DEFAULT 'pending',
    revision INT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES community_posts(id) ON DELETE RESTRICT,
    FOREIGN KEY (author_id) REFERENCES kullanicilar(id) ON DELETE RESTRICT,
    INDEX idx_comment_moderation (status,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS post_reactions (
    post_id INT NOT NULL,
    user_id INT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (post_id,user_id),
    FOREIGN KEY (post_id) REFERENCES community_posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Polymorphic reports deliberately retain the reviewed target ID for audit history.
-- The application validates target type, existence and visible parent before insertion.
CREATE TABLE IF NOT EXISTS content_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reporter_id INT NOT NULL,
    target_type ENUM('experience','resource','description','question','answer','post','comment') NOT NULL,
    target_id INT NOT NULL,
    reason ENUM('abuse','misinformation','broken_link','privacy','spam','other') NOT NULL,
    details VARCHAR(1000) NULL,
    status ENUM('pending','dismissed','actioned') NOT NULL DEFAULT 'pending',
    reviewed_by INT NULL,
    reviewed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reporter_id) REFERENCES kullanicilar(id) ON DELETE RESTRICT,
    FOREIGN KEY (reviewed_by) REFERENCES kullanicilar(id) ON DELETE SET NULL,
    UNIQUE KEY uq_report (reporter_id,target_type,target_id),
    INDEX idx_report_queue (status,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
