CREATE TABLE IF NOT EXISTS campus_services (
 id INT AUTO_INCREMENT PRIMARY KEY, tr VARCHAR(100) NOT NULL UNIQUE, en VARCHAR(100) NOT NULL,
 criteria VARCHAR(500) NOT NULL, active TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO campus_services(tr,en,criteria) VALUES
('Yemekhane','Dining','Lezzet/Quality|Temizlik/Cleanliness|Çeşitlilik/Variety|Bekleme süresi/Waiting time'),
('Kütüphane','Library','Sessizlik/Quiet|Koltuklar/Seating|İnternet/Internet|Çalışma saatleri/Hours'),
('Ulaşım','Transport','Konfor/Comfort|Dakiklik/Punctuality|Sefer sıklığı/Frequency'),
('Yurtlar','Dormitories','Temizlik/Cleanliness|Isıtma/Heating|İnternet/Internet|Olanaklar/Facilities'),
('İnternet ve Teknoloji','Connectivity','Hız/Speed|Kararlılık/Stability|Kapsama/Coverage'),
('Spor Alanları','Sports','Temizlik/Cleanliness|Ekipman/Equipment|Erişim/Access'),
('Fakülteler','Faculties','Bakım/Maintenance|Isıtma/Heating|Derslikler/Classrooms|Olanaklar/Facilities'),
('Temizlik','Cleaning','Temizlik/Cleanliness|Sıklık/Frequency'),
('Erişilebilirlik','Accessibility','Erişim/Access|Destek/Support'),
('Kampüs ve Çevre','Campus grounds','Bakım/Maintenance|Güvenlik/Safety'),
('Diğer','Other','Genel/Overall');
CREATE TABLE IF NOT EXISTS campus_requests (
 id INT AUTO_INCREMENT PRIMARY KEY, owner_id INT NOT NULL, service_id INT NOT NULL,
 title VARCHAR(150) NOT NULL, place VARCHAR(120) NOT NULL, body TEXT NOT NULL, photo TEXT,
 kind ENUM('issue','idea') NOT NULL, anonymous TINYINT NOT NULL, stage VARCHAR(16) DEFAULT 'new',
 priority INT DEFAULT 1, unit VARCHAR(120), hidden TINYINT DEFAULT 0, revision INT DEFAULT 0,
 created DATETIME NOT NULL, updated DATETIME NOT NULL,
 FOREIGN KEY(service_id) REFERENCES campus_services(id), INDEX(stage,priority),INDEX(owner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS campus_actions (
 request_id INT NOT NULL,user_id INT NOT NULL, support TINYINT DEFAULT 0, following TINYINT DEFAULT 0,
 confirmed TINYINT NULL, PRIMARY KEY(request_id,user_id), FOREIGN KEY(request_id) REFERENCES campus_requests(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS campus_events (
 id INT AUTO_INCREMENT PRIMARY KEY,request_id INT NOT NULL,user_id INT NOT NULL,
 stage VARCHAR(16), body TEXT NOT NULL,hidden TINYINT DEFAULT 0, created DATETIME NOT NULL,
 FOREIGN KEY(request_id) REFERENCES campus_requests(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS campus_reviews (
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, service_id INT NOT NULL,
 period CHAR(7) NOT NULL,scores VARCHAR(100) NOT NULL, rating DECIMAL(4,2) NOT NULL,
 body VARCHAR(400),hidden TINYINT DEFAULT 0,
 UNIQUE KEY(service_id,period,user_id), FOREIGN KEY(service_id) REFERENCES campus_services(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS campus_reports (
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL,target VARCHAR(12) NOT NULL,
 item INT NOT NULL,reason VARCHAR(300) NOT NULL,done TINYINT DEFAULT 0, UNIQUE KEY(user_id,target,item)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS campus_staff (
 user_id INT PRIMARY KEY, service_id INT NULL, FOREIGN KEY(service_id) REFERENCES campus_services(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS program_durations (
 department_id INT PRIMARY KEY, years_count TINYINT NOT NULL,
 FOREIGN KEY(department_id) REFERENCES bolumler(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS campus_places (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL UNIQUE, active TINYINT DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
