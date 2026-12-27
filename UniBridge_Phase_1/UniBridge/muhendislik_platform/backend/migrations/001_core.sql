-- Additive core schema; all foreign key ID types match the legacy signed INT.
CREATE TABLE IF NOT EXISTS user_roles (
    user_id INT NOT NULL,
    role ENUM('alumni_mentor','professional_mentor','company_representative') NOT NULL,
    granted_by INT NULL,
    granted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, role),
    FOREIGN KEY (user_id) REFERENCES kullanicilar(id) ON DELETE CASCADE,
    FOREIGN KEY (granted_by) REFERENCES kullanicilar(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS student_profiles (
    user_id INT PRIMARY KEY,
    department_id INT NOT NULL,
    academic_year TINYINT UNSIGNED NOT NULL,
    revision INT UNSIGNED NOT NULL DEFAULT 1,
    review_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    reviewed_by INT NULL,
    reviewed_at DATETIME NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES kullanicilar(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES bolumler(id) ON DELETE RESTRICT,
    FOREIGN KEY (reviewed_by) REFERENCES kullanicilar(id) ON DELETE SET NULL,
    INDEX idx_student_review (review_status),
    CHECK (academic_year BETWEEN 1 AND 8)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mentorship_eligibility (
    department_id INT PRIMARY KEY,
    enabled TINYINT(1) NOT NULL DEFAULT 0,
    updated_by INT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES bolumler(id) ON DELETE CASCADE,
    FOREIGN KEY (updated_by) REFERENCES kullanicilar(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mentor_profiles (
    user_id INT PRIMARY KEY,
    alumni TINYINT(1) NOT NULL DEFAULT 0,
    professional TINYINT(1) NOT NULL DEFAULT 0,
    alumni_department_id INT NULL,
    graduation_year SMALLINT UNSIGNED NULL,
    professional_title VARCHAR(150) NULL,
    employer VARCHAR(150) NULL,
    industry VARCHAR(100) NULL,
    expertise TEXT NOT NULL,
    languages VARCHAR(250) NOT NULL,
    interests TEXT NULL,
    availability VARCHAR(250) NOT NULL,
    verification_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES kullanicilar(id) ON DELETE CASCADE,
    FOREIGN KEY (alumni_department_id) REFERENCES bolumler(id) ON DELETE RESTRICT,
    CHECK (alumni = 1 OR professional = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mentor_verifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mentor_user_id INT NOT NULL,
    evidence_url VARCHAR(2000) NULL,
    evidence_description TEXT NOT NULL,
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    reviewed_by INT NULL,
    reviewed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (mentor_user_id) REFERENCES mentor_profiles(user_id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES kullanicilar(id) ON DELETE SET NULL,
    INDEX idx_mentor_verification (mentor_user_id,status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS companies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    industry VARCHAR(100) NOT NULL,
    description TEXT NULL,
    website VARCHAR(2000) NULL,
    contact_email VARCHAR(150) NULL,
    partnership_status ENUM('pending','approved','rejected','suspended') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS company_users (
    company_id INT NOT NULL,
    user_id INT NOT NULL,
    PRIMARY KEY (company_id,user_id),
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES kullanicilar(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS company_mentors (
    company_id INT NOT NULL,
    mentor_user_id INT NOT NULL,
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    PRIMARY KEY (company_id,mentor_user_id),
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
    FOREIGN KEY (mentor_user_id) REFERENCES mentor_profiles(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    event_type VARCHAR(80) NOT NULL,
    payload JSON NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at DATETIME NULL,
    FOREIGN KEY (user_id) REFERENCES kullanicilar(id) ON DELETE CASCADE,
    INDEX idx_notification (user_id,read_at,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auth_rate_limits (
    scope_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    window_start BIGINT NOT NULL,
    attempts INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (scope_key,window_start),
    INDEX idx_rate_cleanup (window_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
