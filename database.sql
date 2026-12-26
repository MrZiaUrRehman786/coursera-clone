-- ============================================================================
-- Coursera Clone - MySQL Database Schema & Seed Data
-- ============================================================================
-- How to import:
--   1. Open phpMyAdmin (http://localhost/phpmyadmin)
--   2. Click "Import" and select this database.sql file, then click "Go"
--   OR run via MySQL CLI:
--   mysql -u root -p < database.sql
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `coursera_clone`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `coursera_clone`;

-- ----------------------------------------------------------------------------
-- 1. USERS TABLE
-- Stores registered students and instructors, hashed passwords, OTP data,
-- and optional profile details.
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `enrollments`;
DROP TABLE IF EXISTS `lessons`;
DROP TABLE IF EXISTS `courses`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('student', 'instructor') NOT NULL DEFAULT 'student',
  `avatar` VARCHAR(255) DEFAULT 'assets/images/default-avatar.svg',
  `bio` TEXT DEFAULT NULL,
  `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `otp_code` VARCHAR(10) DEFAULT NULL,
  `otp_expires_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- 2. COURSES TABLE
-- Stores all courses displayed in the catalog and managed by instructors.
-- ----------------------------------------------------------------------------
CREATE TABLE `courses` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `instructor_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `partner_name` VARCHAR(120) NOT NULL DEFAULT 'Coursera Partner',
  `category` VARCHAR(80) NOT NULL,
  `level` ENUM('Beginner', 'Intermediate', 'Advanced') NOT NULL DEFAULT 'Beginner',
  `duration` VARCHAR(60) NOT NULL DEFAULT '4 Weeks',
  `price` DECIMAL(8, 2) NOT NULL DEFAULT 0.00,
  `description` TEXT NOT NULL,
  `what_you_learn` TEXT NOT NULL,
  `thumbnail` VARCHAR(255) NOT NULL DEFAULT 'assets/images/course-web.svg',
  `video_file` VARCHAR(255) NOT NULL DEFAULT 'assets/media/sample-lecture.mp4',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_courses_instructor`
    FOREIGN KEY (`instructor_id`) REFERENCES `users`(`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- 3. LESSONS TABLE
-- Stores individual video lessons belonging to each course.
-- ----------------------------------------------------------------------------
CREATE TABLE `lessons` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `course_id` INT UNSIGNED NOT NULL,
  `lesson_order` INT UNSIGNED NOT NULL DEFAULT 1,
  `title` VARCHAR(180) NOT NULL,
  `duration` VARCHAR(30) NOT NULL DEFAULT '10 min',
  `video_file` VARCHAR(255) NOT NULL DEFAULT 'assets/media/sample-lecture.mp4',
  `summary` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_lessons_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- 4. ENROLLMENTS TABLE
-- Tracks which users are enrolled in which courses and their lesson progress.
-- completed_lessons stores a comma-separated list of completed lesson IDs.
-- ----------------------------------------------------------------------------
CREATE TABLE `enrollments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `progress_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `completed_lessons` TEXT DEFAULT NULL,
  `enrolled_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_user_course` (`user_id`, `course_id`),
  CONSTRAINT `fk_enrollments_user`
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
    ON DELETE CASCADE,
  CONSTRAINT `fk_enrollments_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------------------
-- 5. REVIEWS TABLE
-- Stores student ratings (1-5 stars) and text reviews for each course.
-- ----------------------------------------------------------------------------
CREATE TABLE `reviews` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `course_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `comment` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_reviews_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`)
    ON DELETE CASCADE,
  CONSTRAINT `fk_reviews_user`
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================================
-- SEED DATA (Demo Accounts & Sample Coursera Courses)
-- Default password for both demo accounts below is: Password123!
-- ============================================================================

INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `role`, `bio`, `is_verified`) VALUES
(1, 'Dr. Sarah Jenkins', 'instructor@coursera.demo', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'instructor', 'Senior Computer Science Instructor and Curriculum Designer specializing in Full-Stack Web Technologies and AI.', 1),
(2, 'Ali Hassan', 'student@coursera.demo', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Computer Science undergraduate passionate about web development and data science.', 1);

-- Note: The bcrypt hash above corresponds to "password".
-- Let's also allow easy registration with real email OTP verification!

INSERT INTO `courses` (`id`, `instructor_id`, `title`, `partner_name`, `category`, `level`, `duration`, `price`, `description`, `what_you_learn`, `thumbnail`, `video_file`) VALUES
(1, 1, 'Meta Front-End Developer Professional Certificate', 'Meta', 'Web Development', 'Beginner', '7 Months', 0.00,
 'Launch your career as a front-end developer. Build job-ready skills for an in-demand career using HTML5, CSS3, JavaScript, and responsive design fundamentals.',
 'Create responsive websites with semantic HTML5 and CSS3|Build interactive user interfaces with vanilla JavaScript|Validate user forms with Regular Expressions|Communicate asynchronously with backend APIs using Fetch',
 'assets/images/course-web.svg', 'assets/media/sample-lecture.mp4'),

(2, 1, 'Google Data Analytics Professional Certificate', 'Google', 'Data Science', 'Beginner', '6 Months', 39.00,
 'Prepare for a new career in the high-growth field of data analytics. Learn how to clean, organize, analyze, and visualize data to drive business decisions.',
 'Master data cleaning and preparation techniques|Write efficient SQL queries for data extraction|Design clear dashboards and executive summaries|Apply statistical thinking to real-world datasets',
 'assets/images/course-data.svg', 'assets/media/sample-lecture.mp4'),

(3, 1, 'Machine Learning Specialization', 'Stanford University', 'Artificial Intelligence', 'Intermediate', '3 Months', 49.00,
 'Break into AI with a foundational program taught by leading researchers. Learn supervised learning, neural networks, decision trees, and recommender systems.',
 'Build linear and logistic regression models from scratch|Understand gradient descent and cost functions|Train neural networks for classification tasks|Apply best practices for model evaluation and bias reduction',
 'assets/images/course-ai.svg', 'assets/media/sample-lecture.mp4'),

(4, 1, 'IBM Cybersecurity Analyst Professional Certificate', 'IBM', 'Cybersecurity', 'Beginner', '4 Months', 0.00,
 'Develop job-ready skills in network security, database protection, incident response, and secure web application development.',
 'Prevent SQL injection using parameterized PDO queries|Mitigate Cross-Site Scripting (XSS) with output escaping|Implement secure password hashing and session timeouts|Analyze network threats and vulnerability reports',
 'assets/images/course-cyber.svg', 'assets/media/sample-lecture.mp4'),

(5, 1, 'Full-Stack PHP & MySQL Web Applications', 'University of Michigan', 'Web Development', 'Intermediate', '6 Weeks', 29.00,
 'Build dynamic, database-driven web applications from scratch using core PHP, PDO prepared statements, MySQL relational databases, and modern HTML5.',
 'Design normalized MySQL database schemas|Implement full CRUD operations with PHP PDO|Handle secure file uploads for images and videos|Build user authentication with email OTP verification',
 'assets/images/course-php.svg', 'assets/media/sample-lecture.mp4'),

(6, 1, 'Financial Markets & Business Strategy', 'Yale University', 'Business', 'Advanced', '7 Weeks', 45.00,
 'An overview of the ideas, methods, and institutions that permit human society to manage risks and foster enterprise in modern global markets.',
 'Analyze risk management principles in financial markets|Evaluate corporate governance and behavioral finance|Interpret macroeconomic trends and asset pricing|Design long-term strategic financial plans',
 'assets/images/course-business.svg', 'assets/media/sample-lecture.mp4');

INSERT INTO `lessons` (`course_id`, `lesson_order`, `title`, `duration`, `video_file`, `summary`) VALUES
(1, 1, 'Welcome to Front-End Development', '8 min', 'assets/media/sample-lecture.mp4', 'Overview of how the web works, HTTP requests, browsers, and the role of a front-end developer.'),
(1, 2, 'Semantic HTML5 Structure & Forms', '14 min', 'assets/media/sample-lecture.mp4', 'Learn semantic tags like header, main, section, article, and accessible HTML5 form controls.'),
(1, 3, 'Modern CSS3 Layouts & Responsive Grids', '18 min', 'assets/media/sample-lecture.mp4', 'Style clean, mobile-friendly interfaces using Flexbox and CSS Grid without external frameworks.'),
(1, 4, 'Asynchronous JavaScript & DOM Updates', '22 min', 'assets/media/sample-lecture.mp4', 'Use fetch() to load JSON data from PHP endpoints and dynamically update the webpage.'),

(2, 1, 'Foundations: Data, Data, Everywhere', '10 min', 'assets/media/sample-lecture.mp4', 'Introduction to the data analytics lifecycle and everyday analytical thinking.'),
(2, 2, 'Asking Questions to Make Data-Driven Decisions', '15 min', 'assets/media/sample-lecture.mp4', 'How to frame SMART questions and work with stakeholders effectively.'),
(2, 3, 'SQL Essentials for Data Analysts', '20 min', 'assets/media/sample-lecture.mp4', 'Filter, sort, aggregate, and join relational tables in MySQL.'),

(3, 1, 'Introduction to Supervised Machine Learning', '12 min', 'assets/media/sample-lecture.mp4', 'Understand regression vs. classification and real-world AI applications.'),
(3, 2, 'Linear Regression & Cost Functions', '19 min', 'assets/media/sample-lecture.mp4', 'Visualize how models fit data and minimize prediction error.'),
(3, 3, 'Gradient Descent in Practice', '16 min', 'assets/media/sample-lecture.mp4', 'Tune learning rates and converge efficiently on optimal parameters.'),

(4, 1, 'Introduction to Cybersecurity Tools & Attacks', '11 min', 'assets/media/sample-lecture.mp4', 'Explore the CIA triad and common web security vulnerabilities.'),
(4, 2, 'Defending Against SQL Injection & XSS', '17 min', 'assets/media/sample-lecture.mp4', 'Why prepared statements and htmlspecialchars() are essential in every web app.'),

(5, 1, 'Connecting PHP to MySQL with PDO', '13 min', 'assets/media/sample-lecture.mp4', 'Configure a clean, reusable PDO connection with exception error handling.'),
(5, 2, 'Building Complete CRUD Workflows', '21 min', 'assets/media/sample-lecture.mp4', 'Create, Read, Update, and Delete records safely with prepared statements.'),
(5, 3, 'Authentication, Password Hashing & Sessions', '18 min', 'assets/media/sample-lecture.mp4', 'Protect user accounts with bcrypt hashing and inactivity timeout controls.'),

(6, 1, 'Risk Management & Financial Institutions', '14 min', 'assets/media/sample-lecture.mp4', 'How financial institutions distribute risk across the global economy.'),
(6, 2, 'Behavioral Finance & Market Psychology', '16 min', 'assets/media/sample-lecture.mp4', 'Understand cognitive biases that influence investor decisions.');

INSERT INTO `enrollments` (`user_id`, `course_id`, `progress_percent`, `completed_lessons`) VALUES
(2, 1, 50, '1,2'),
(2, 5, 33, '13');

INSERT INTO `reviews` (`course_id`, `user_id`, `rating`, `comment`) VALUES
(1, 2, 5, 'Super clear explanations! Building everything with pure HTML5, CSS3, and JavaScript made me truly understand how the web works.'),
(5, 2, 5, 'Best hands-on PHP and MySQL course. The PDO prepared statements and authentication sections are very easy to follow.');
