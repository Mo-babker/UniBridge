-- Phase 3. Reuse core mentor profiles, verifications, roles and eligibility.
CREATE TABLE IF NOT EXISTS student_professional_profiles (
 user_id INT PRIMARY KEY,
 interests TEXT NOT NULL, skills TEXT NOT NULL, career_field VARCHAR(150) NOT NULL,
 goals TEXT NOT NULL, language VARCHAR(80) NOT NULL, availability VARCHAR(250) NOT NULL,
 linkedin VARCHAR(2000) NULL, github VARCHAR(2000) NULL,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES student_profiles(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS mentor_experience (
 mentor_user_id INT PRIMARY KEY, experience TEXT NOT NULL,
 FOREIGN KEY(mentor_user_id) REFERENCES mentor_profiles(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS mentorship_cycles (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(180) NOT NULL, specialization VARCHAR(150) NOT NULL,
 start_date DATE NOT NULL, end_date DATE NOT NULL,
 question_days SMALLINT UNSIGNED NOT NULL DEFAULT 14, cohort_capacity SMALLINT UNSIGNED NOT NULL DEFAULT 6,
 response_business_days SMALLINT UNSIGNED NOT NULL DEFAULT 5, shared_enabled TINYINT(1) NOT NULL DEFAULT 1,
 status ENUM('open','active','completed','suspended') NOT NULL DEFAULT 'open',
 created_by INT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(created_by) REFERENCES kullanicilar(id) ON DELETE RESTRICT,
 CHECK(end_date>start_date), CHECK(question_days BETWEEN 1 AND 90), CHECK(cohort_capacity BETWEEN 1 AND 30),
 CHECK(response_business_days BETWEEN 1 AND 30), INDEX(status,start_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS mentorship_applications (
 id INT AUTO_INCREMENT PRIMARY KEY, cycle_id INT NOT NULL, student_id INT NOT NULL,
 motivation TEXT NOT NULL, status ENUM('applied','accepted','matched','active','completed','suspended','rejected') NOT NULL DEFAULT 'applied',
 reviewed_by INT NULL, reviewed_at DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(cycle_id) REFERENCES mentorship_cycles(id) ON DELETE RESTRICT,
 FOREIGN KEY(student_id) REFERENCES student_professional_profiles(user_id) ON DELETE RESTRICT,
 FOREIGN KEY(reviewed_by) REFERENCES kullanicilar(id) ON DELETE SET NULL,
 UNIQUE(cycle_id,student_id), INDEX(student_id,status), INDEX(cycle_id,status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS mentorship_cohorts (
 id INT AUTO_INCREMENT PRIMARY KEY, cycle_id INT NOT NULL, mentor_id INT NOT NULL,
 name VARCHAR(150) NOT NULL, specialization VARCHAR(150) NOT NULL,
 capacity SMALLINT UNSIGNED NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(cycle_id) REFERENCES mentorship_cycles(id) ON DELETE RESTRICT,
 FOREIGN KEY(mentor_id) REFERENCES mentor_profiles(user_id) ON DELETE RESTRICT,
 CHECK(capacity BETWEEN 1 AND 30), INDEX(cycle_id,mentor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Membership is the mentor assignment record. A single application has a single stable assignment.
CREATE TABLE IF NOT EXISTS mentorship_assignments (
 application_id INT PRIMARY KEY, cohort_id INT NOT NULL, assigned_by INT NOT NULL,
 assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(application_id) REFERENCES mentorship_applications(id) ON DELETE RESTRICT,
 FOREIGN KEY(cohort_id) REFERENCES mentorship_cohorts(id) ON DELETE RESTRICT,
 FOREIGN KEY(assigned_by) REFERENCES kullanicilar(id) ON DELETE RESTRICT, INDEX(cohort_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS mentorship_questions (
 id INT AUTO_INCREMENT PRIMARY KEY, application_id INT NOT NULL,
 period_number INT UNSIGNED NOT NULL, category ENUM('career','skills','project','internship','industry','development') NOT NULL,
 visibility ENUM('private','shared') NOT NULL, title VARCHAR(180) NOT NULL, body TEXT NOT NULL, project_url VARCHAR(2000) NULL,
 status ENUM('submitted','under_review','clarification_requested','answered','closed') NOT NULL DEFAULT 'submitted',
 submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, due_at DATETIME NOT NULL,
 answered_at DATETIME NULL,
 FOREIGN KEY(application_id) REFERENCES mentorship_assignments(application_id) ON DELETE RESTRICT,
 UNIQUE(application_id,period_number), INDEX(status,due_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS mentorship_responses (
 id INT AUTO_INCREMENT PRIMARY KEY, question_id INT NOT NULL, author_id INT NOT NULL,
 kind ENUM('clarification_request','student_clarification','answer') NOT NULL,
 body TEXT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(question_id) REFERENCES mentorship_questions(id) ON DELETE RESTRICT,
 FOREIGN KEY(author_id) REFERENCES kullanicilar(id) ON DELETE RESTRICT, INDEX(question_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS mentorship_reviews (
 question_id INT PRIMARY KEY, rating TINYINT UNSIGNED NOT NULL, feedback TEXT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(question_id) REFERENCES mentorship_questions(id) ON DELETE RESTRICT,
 CHECK(rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS mentorship_reminders (
 application_id INT NOT NULL, kind ENUM('question_available','cycle_ending') NOT NULL,
 period_number INT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(application_id,kind,period_number),
 FOREIGN KEY(application_id) REFERENCES mentorship_applications(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
