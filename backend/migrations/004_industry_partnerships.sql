-- Extend the Phase 1 company skeleton without changing its existing tables.
CREATE TABLE IF NOT EXISTS company_profiles (
 company_id INT PRIMARY KEY, owner_user_id INT NOT NULL, logo_url VARCHAR(2000) NULL,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE RESTRICT,
 FOREIGN KEY(owner_user_id) REFERENCES kullanicilar(id) ON DELETE RESTRICT,
 INDEX(owner_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS company_partnerships (
 id INT AUTO_INCREMENT PRIMARY KEY, company_id INT NOT NULL, submitted_by INT NOT NULL,
 evidence_description TEXT NOT NULL, evidence_url VARCHAR(2000) NULL,
 status ENUM('pending','approved','rejected','suspended') NOT NULL DEFAULT 'pending',
 reviewed_by INT NULL, reviewed_at DATETIME NULL, review_note VARCHAR(1000) NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE RESTRICT,
 FOREIGN KEY(submitted_by) REFERENCES kullanicilar(id) ON DELETE RESTRICT,
 FOREIGN KEY(reviewed_by) REFERENCES kullanicilar(id) ON DELETE SET NULL,
 INDEX(company_id,status), INDEX(status,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS company_rep_invites (
 company_id INT NOT NULL, user_id INT NOT NULL, invited_by INT NOT NULL,
 status ENUM('pending','accepted','declined','revoked') NOT NULL DEFAULT 'pending',
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY(company_id,user_id),
 FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE RESTRICT,
 FOREIGN KEY(user_id) REFERENCES kullanicilar(id) ON DELETE RESTRICT,
 FOREIGN KEY(invited_by) REFERENCES kullanicilar(id) ON DELETE RESTRICT,
 INDEX(user_id,status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS company_mentor_details (
 company_id INT NOT NULL, mentor_user_id INT NOT NULL, invited_by INT NOT NULL,
 consent ENUM('pending','accepted','declined','withdrawn') NOT NULL DEFAULT 'pending',
 offered_capacity SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 evidence_description TEXT NOT NULL, evidence_url VARCHAR(2000) NULL,
 revision INT UNSIGNED NOT NULL DEFAULT 1, reviewed_by INT NULL, reviewed_at DATETIME NULL,
 review_note VARCHAR(1000) NULL, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY(company_id,mentor_user_id),
 FOREIGN KEY(company_id,mentor_user_id) REFERENCES company_mentors(company_id,mentor_user_id) ON DELETE RESTRICT,
 FOREIGN KEY(invited_by) REFERENCES kullanicilar(id) ON DELETE RESTRICT,
 FOREIGN KEY(reviewed_by) REFERENCES kullanicilar(id) ON DELETE SET NULL,
 CHECK(offered_capacity <= 100), INDEX(mentor_user_id,consent)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS company_cohort_sponsorships (
 cohort_id INT PRIMARY KEY, company_id INT NOT NULL, mentor_user_id INT NOT NULL,
 company_name_at_assignment VARCHAR(200) NOT NULL, created_by INT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(cohort_id) REFERENCES mentorship_cohorts(id) ON DELETE RESTRICT,
 FOREIGN KEY(company_id,mentor_user_id) REFERENCES company_mentors(company_id,mentor_user_id) ON DELETE RESTRICT,
 FOREIGN KEY(created_by) REFERENCES kullanicilar(id) ON DELETE RESTRICT,
 INDEX(company_id,mentor_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS company_audit_events (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, company_id INT NOT NULL, actor_id INT NOT NULL,
 event_type VARCHAR(60) NOT NULL, target_user_id INT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE RESTRICT,
 FOREIGN KEY(actor_id) REFERENCES kullanicilar(id) ON DELETE RESTRICT,
 FOREIGN KEY(target_user_id) REFERENCES kullanicilar(id) ON DELETE SET NULL,
 INDEX(company_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
