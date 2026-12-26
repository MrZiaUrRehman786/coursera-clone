# Coursera Clone — Dynamic Full-Stack Web Application

A clean, production-ready **Coursera Clone** built strictly with core web technologies — **pure HTML5, CSS3, Vanilla JavaScript, PHP 8, and MySQL (PDO)** — with **zero frameworks and zero external libraries**.

---

## Features & Project Requirements Covered

- **HTML5**: Semantic page layout (`<header>`, `<nav>`, `<main>`, `<section>`, `<article>`, `<aside>`, `<footer>`), user-friendly forms, and built-in **HTML5 `<video controls>`** lecture player.
- **CSS3**: Hand-written external stylesheet (`css/style.css`) with authentic Coursera styling (`#0056D2`), responsive grids, cards, progress bars, and toast notifications.
- **JavaScript**:
  - **Asynchronous Communication (`fetch()`)**: Live course search & category/level filtering, AJAX course enrollment/unenrollment, live lesson completion progress bar, AJAX course reviews CRUD, AJAX OTP resend with 60s timer, and AJAX course deletion (`js/app.js`).
  - **Client-Side RegExp Validation**: Validates names, emails, strong passwords, 6-digit OTPs, course titles, prices, and durations before submission (`js/validation.js`).
- **PHP & File Uploads**: Server-side validation, secure image uploads (course thumbnails & profile avatars), and video uploads (`.mp4`/`.webm` course lectures) with extension, size, and MIME checks (`includes/helpers.php`).
- **MySQL (Full CRUD via PDO)**:
  - **Courses & Lessons**: Create, Read, Update, Delete (`instructor.php`, `api/courses.php`)
  - **Enrollments & Progress**: Create, Read, Update, Delete (`course.php`, `my_learning.php`, `api/enroll.php`)
  - **Course Reviews**: Create, Read, Update, Delete (`course.php`, `api/reviews.php`)
  - **Users & Profiles**: Register, Verify OTP, Login, Reset Password, Update Profile (`signup.php`, `verify_otp.php`, `login.php`, `forgot_password.php`, `profile.php`)
- **Security**:
  - Every SQL query involving user input uses **PDO prepared statements** (`PDO::ATTR_EMULATE_PREPARES => false`).
  - Every user-generated output is escaped with **`htmlspecialchars()`** via `clean_output()`.
  - CSRF tokens on HTML forms.
- **Bonus Authentication & Session Management**:
  - Registration with **bcrypt `password_hash()`** and real **6-digit Email OTP** sent via **pure native PHP SMTP (STARTTLS)** (`includes/mailer.php` — no PHPMailer or Composer!).
  - Login with `password_verify()`, Password Reset via Email OTP, clean Logout, and automatic **Session Inactivity Timeout** (configurable in `config/config.php` via `SESSION_TIMEOUT`, with a live countdown badge in the header).

---

## Quick Setup Guide (XAMPP / Local PHP + MySQL)

1. **Import the Database**:
   - Open phpMyAdmin (`http://localhost/phpmyadmin`) → **Import** → select `database.sql` → click **Go**.
   - *(Or run `mysql -u root -p < database.sql` in terminal.)*
2. **Check Configuration**:
   - Open `config/config.php` to verify `DB_USER` / `DB_PASS` (default XAMPP is `root` with empty password `''`).
   - Gmail SMTP credentials are already configured in `config/config.php`.
   - To demo **session timeout** quickly to your instructor, change `SESSION_TIMEOUT` in `config/config.php` (default `1800` seconds = 30 minutes) to e.g. `60`.
3. **Run the Application**:
   - **Option A (XAMPP)**: Copy the `coursera-clone` folder into `C:\xampp\htdocs\coursera-clone` and visit `http://localhost/coursera-clone/`.
   - **Option B (Built-in PHP Server)**: Run from inside `coursera-clone/`:
     ```powershell
     C:\xampp\php\php.exe -S localhost:8000
     ```
     Then open `http://localhost:8000` in your browser.

---

## Demo Accounts (Pre-Seeded)

| Role | Email | Password |
| :--- | :--- | :--- |
| **Instructor** | `instructor@coursera.demo` | `password` |
| **Student** | `student@coursera.demo` | `password` |

You can also click **Join for Free** (`signup.php`) with any real email address to test live **Gmail SMTP 6-digit OTP verification**!
