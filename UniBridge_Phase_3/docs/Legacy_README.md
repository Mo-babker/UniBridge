# 🎓 Engineering Education Platform

### Educational and Resource Platform for Engineering Students

Engineering Education Platform is a web-based learning and resource platform designed to help engineering students access courses, academic resources, university information, and community-driven content from a single system.

The project combines a PHP/MySQL backend with a responsive HTML, CSS, and JavaScript frontend.

---

## 🚀 Project Overview

The platform provides tools for both students and administrators.

### Main Features

* Student registration and authentication
* University, faculty, and department management
* Course publishing and approval workflows
* Educational resource sharing
* Resource voting
* Student comments and feedback
* Administrative course moderation
* User-specific course management
* Site statistics
* Token-based authentication
* Multilingual-ready frontend structure
* PHP REST-style API
* MySQL database integration

---

## 🛠️ Core Technologies

`PHP` · `MySQL` · `HTML` · `CSS` · `JavaScript` · `Apache` · `PDO` · `Git` · `GitHub`

---

## 📁 Project Structure

```text
muhendislik_platform/
├── backend/
│   ├── api/
│   │   ├── auth.php
│   │   ├── universiteler.php
│   │   ├── kurslar.php
│   │   ├── kaynaklar.php
│   │   └── yorumlar.php
│   ├── config/
│   │   └── veritabani.php
│   ├── middleware/
│   │   └── yardimci.php
│   ├── api.js
│   ├── database.sql
│   └── .htaccess
│
└── frontend/
    ├── index.html
    ├── css/
    │   └── style.css
    ├── js/
    │   ├── api.js
    │   ├── language.js
    │   └── theme.js
    └── pages/
        ├── giris.html
        ├── kayit.html
        ├── admin.html
        ├── ogrenci.html
        ├── universiteler.html
        ├── ders-detay.html
        ├── yorumlar.html
        └── iletisim.html
```

---

## ⚙️ Requirements

The project requires:

* PHP 7.4 or later
* MySQL 5.7 or later
* Apache
* XAMPP, WAMP, or another compatible local server environment
* A modern web browser

---

## 🚀 Local Installation

### 1. Start the Local Server

If you are using XAMPP:

1. Start Apache.
2. Start MySQL.
3. Copy the project folder into:

```text
htdocs/
```

The resulting project path should look similar to:

```text
htdocs/muhendislik_platform/
```

---

### 2. Create the Database

Open phpMyAdmin:

```text
http://localhost/phpmyadmin
```

Import:

```text
backend/database.sql
```

You can use the **Import** tab in phpMyAdmin or execute the SQL file manually.

---

### 3. Configure the Database Connection

Open:

```text
backend/config/veritabani.php
```

Configure your local database values:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'muhendislik_platform');
define('DB_USER', 'root');
define('DB_PASS', '');
```

Update these values according to your local or production environment.

Never commit real production database credentials to the repository.

---

### 4. Configure the API URL

Open:

```text
frontend/js/api.js
```

or the corresponding API configuration file.

Set the API base URL:

```javascript
const API_URL = 'http://localhost/muhendislik_platform/backend/api';
```

Example configurations:

### Local Development

```text
http://localhost/muhendislik_platform/backend/api
```

### Standard Production Domain

```text
https://example.com/backend/api
```

### API Subdomain

```text
https://api.example.com
```

---

### 5. Open the Application

For local development, open:

```text
http://localhost/muhendislik_platform/frontend/
```

---

## 👤 Authentication

The project includes student and administrator authentication.

Authentication operations are handled through:

```text
backend/api/auth.php
```

The system supports:

* User registration
* User login
* User logout
* Authenticated profile access
* Token-based protected operations

Development seed data may be included in:

```text
backend/database.sql
```

Any default or development credentials must be changed before deploying the project to a public environment.

---

## 📡 API Endpoints

### Authentication

| Method | Endpoint                 | Description                                 |
| ------ | ------------------------ | ------------------------------------------- |
| POST   | `/auth.php?islem=giris`  | Sign in and receive an authentication token |
| POST   | `/auth.php?islem=kayit`  | Register a new user                         |
| POST   | `/auth.php?islem=cikis`  | Sign out                                    |
| GET    | `/auth.php?islem=profil` | Get the current user's profile              |

---

## 🏫 Universities, Faculties and Departments

| Method | Endpoint                                              | Description                          |
| ------ | ----------------------------------------------------- | ------------------------------------ |
| GET    | `/universiteler.php?islem=universiteler`              | List all universities                |
| POST   | `/universiteler.php?islem=universiteler`              | Add a university as an administrator |
| GET    | `/universiteler.php?islem=fakulteler&universite_id=X` | List faculties for a university      |
| GET    | `/universiteler.php?islem=bolumler&fakulte_id=X`      | List departments for a faculty       |

---

## 📚 Courses

| Method | Endpoint                        | Description                         |
| ------ | ------------------------------- | ----------------------------------- |
| GET    | `/kurslar.php`                  | List approved courses               |
| GET    | `/kurslar.php?id=X`             | Get course details and resources    |
| POST   | `/kurslar.php`                  | Submit a new course                 |
| GET    | `/kurslar.php?islem=bekleyen`   | List courses awaiting approval      |
| GET    | `/kurslar.php?islem=tumu`       | List all courses for administrators |
| GET    | `/kurslar.php?islem=benim`      | List the current user's courses     |
| PUT    | `/kurslar.php?id=X&islem=durum` | Update course status                |
| DELETE | `/kurslar.php?id=X`             | Delete a course                     |

---

## 📖 Resources and Voting

| Method | Endpoint                       | Description                           |
| ------ | ------------------------------ | ------------------------------------- |
| GET    | `/kaynaklar.php?kurs_id=X`     | List resources for a course           |
| POST   | `/kaynaklar.php?islem=oy&id=X` | Vote for a resource                   |
| DELETE | `/kaynaklar.php?id=X`          | Delete a resource as an administrator |

---

## 💬 Comments and Statistics

| Method | Endpoint                         | Description                          |
| ------ | -------------------------------- | ------------------------------------ |
| GET    | `/yorumlar.php`                  | List comments                        |
| POST   | `/yorumlar.php`                  | Add a comment                        |
| GET    | `/yorumlar.php?islem=istatistik` | Get platform statistics              |
| DELETE | `/yorumlar.php?id=X`             | Delete a comment as an administrator |

---

## 🔐 Security

The project includes several backend security measures.

### Password Protection

Passwords are stored using:

```text
bcrypt
```

rather than plain-text passwords.

### Protected Operations

Administrator and authenticated user operations use:

```text
Bearer Token
```

authentication.

### SQL Injection Protection

Database operations use:

```text
PDO Prepared Statements
```

to reduce SQL injection risks.

### Production Configuration

Before deploying to production:

* Change all development credentials.
* Configure a strong database password.
* Restrict allowed origins and domains.
* Disable or remove unused development accounts.
* Use HTTPS.
* Protect environment-specific configuration.
* Review administrative permissions.
* Never expose database credentials in frontend code.

---

## ✅ Current Implementation Status

| Component                  | Status      |
| -------------------------- | ----------- |
| MySQL database schema      | ✅ Completed |
| PHP API                    | ✅ Completed |
| Frontend-to-API connection | ✅ Completed |
| University API integration | ✅ Completed |
| Course detail integration  | ✅ Completed |
| Admin page integration     | ✅ Completed |
| Student page integration   | ✅ Completed |
| Comments integration       | ✅ Completed |
| Login integration          | ✅ Completed |
| Registration integration   | ✅ Completed |

---

## 🎯 Project Goals

The project aims to create a centralized educational environment where engineering students can:

* Discover useful academic resources
* Access course-related materials
* Explore university information
* Share educational resources
* Participate in a student learning community
* Contribute courses and content
* Evaluate useful resources
* Access engineering-focused educational tools

---

## 📌 Project Direction

Future development can focus on:

* Improved user interface and responsive design
* Advanced search and filtering
* Better course recommendation systems
* Resource quality scoring
* Expanded student profiles
* Notifications
* Analytics dashboards
* Improved administrative workflows
* Deployment and production hardening
* Additional automated testing

---

## 🤝 Contributions

Contributions, suggestions, and improvements are welcome.

Before submitting major changes, review the current project structure and make sure new functionality remains compatible with the existing API and database architecture.

---

## 📄 License

No open-source license has been added yet.

Until a license is selected, all rights remain with the repository owner.
