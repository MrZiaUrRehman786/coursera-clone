-- ============================================================================
-- Coursera Clone - Complete MySQL Database Schema & Seed Data
-- ============================================================================
-- Includes 9 tables:
--   1. users          (accounts, Argon2id/bcrypt hashes, email OTP, roles)
--   2. courses        (catalog with real online Unsplash photographs)
--   3. lessons        (HTML5 video lectures per course)
--   4. enrollments    (student progress & completed lesson tracking)
--   5. reviews        (1-5 star ratings & student feedback CRUD)
--   6. subscriptions  (Coursera Plus & Teams subscription plans)
--   7. payments       (custom payment gateway transactions & masked receipts)
--   8. wishlists      (saved / bookmarked courses per user)
--   9. lesson_notes   (timestamped student lecture notes CRUD)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `coursera_clone`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `coursera_clone`;

DROP TABLE IF EXISTS `lesson_notes`;
DROP TABLE IF EXISTS `wishlists`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `subscriptions`;
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `enrollments`;
DROP TABLE IF EXISTS `lessons`;
DROP TABLE IF EXISTS `courses`;
DROP TABLE IF EXISTS `users`;

-- 1. USERS TABLE
CREATE TABLE `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('student', 'instructor') NOT NULL DEFAULT 'student',
  `avatar` VARCHAR(500) DEFAULT 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=240&q=80',
  `bio` TEXT DEFAULT NULL,
  `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `otp_code` VARCHAR(10) DEFAULT NULL,
  `otp_expires_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. COURSES TABLE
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
  `thumbnail` VARCHAR(500) NOT NULL DEFAULT 'https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=800&q=80',
  `video_file` VARCHAR(255) NOT NULL DEFAULT 'assets/media/sample-lecture.mp4',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_courses_instructor`
    FOREIGN KEY (`instructor_id`) REFERENCES `users`(`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. LESSONS TABLE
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

-- 4. ENROLLMENTS TABLE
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

-- 5. REVIEWS TABLE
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

-- 6. SUBSCRIPTIONS TABLE (Coursera Plus Monthly, Annual, Teams)
CREATE TABLE `subscriptions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `plan_code` VARCHAR(40) NOT NULL,
  `plan_name` VARCHAR(100) NOT NULL,
  `amount` DECIMAL(8, 2) NOT NULL DEFAULT 0.00,
  `status` ENUM('active', 'cancelled') NOT NULL DEFAULT 'active',
  `started_at` DATETIME NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_subscriptions_user`
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. PAYMENTS TABLE (Stores masked transaction records - never raw card numbers)
CREATE TABLE `payments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `transaction_ref` VARCHAR(40) NOT NULL UNIQUE,
  `user_id` INT UNSIGNED NOT NULL,
  `payment_type` ENUM('course', 'subscription') NOT NULL,
  `course_id` INT UNSIGNED DEFAULT NULL,
  `plan_code` VARCHAR(40) DEFAULT NULL,
  `item_title` VARCHAR(180) NOT NULL,
  `gateway_method` VARCHAR(30) NOT NULL DEFAULT 'card',
  `card_brand` VARCHAR(30) DEFAULT NULL,
  `card_last4` VARCHAR(4) DEFAULT NULL,
  `coupon_code` VARCHAR(30) DEFAULT NULL,
  `subtotal` DECIMAL(8, 2) NOT NULL DEFAULT 0.00,
  `discount` DECIMAL(8, 2) NOT NULL DEFAULT 0.00,
  `amount_paid` DECIMAL(8, 2) NOT NULL DEFAULT 0.00,
  `status` VARCHAR(20) NOT NULL DEFAULT 'succeeded',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_payments_user`
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. WISHLISTS TABLE (Saved / Bookmarked Courses)
CREATE TABLE `wishlists` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_wishlist_user_course` (`user_id`, `course_id`),
  CONSTRAINT `fk_wishlists_user`
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
    ON DELETE CASCADE,
  CONSTRAINT `fk_wishlists_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. LESSON NOTES TABLE (Timestamped Personal Video Notes)
CREATE TABLE `lesson_notes` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `lesson_id` INT UNSIGNED NOT NULL,
  `video_timestamp` INT UNSIGNED NOT NULL DEFAULT 0,
  `note_text` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_notes_user`
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
    ON DELETE CASCADE,
  CONSTRAINT `fk_notes_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================================
-- SEED DATA (Demo Accounts & 9 Real-Photography Coursera Courses)
-- Default password for both demo accounts below is: password
-- ============================================================================

INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `role`, `avatar`, `bio`, `is_verified`) VALUES
(1, 'Dr. Sarah Jenkins', 'instructor@coursera.demo', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'instructor',
 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&w=240&q=80',
 'Senior Computer Science Professor and Curriculum Architect specializing in Software Engineering and Applied AI.', 1),
(2, 'Ali Hassan', 'student@coursera.demo', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student',
 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=240&q=80',
 'Computer Science undergraduate passionate about full-stack engineering, cloud systems, and data science.', 1);

INSERT INTO `courses` (`id`, `instructor_id`, `title`, `partner_name`, `category`, `level`, `duration`, `price`, `description`, `what_you_learn`, `thumbnail`, `video_file`) VALUES
(1, 1, 'Meta Front-End Developer Professional Certificate', 'Meta', 'Web Development', 'Beginner', '7 Months', 0.00,
 'Launch your career as a front-end engineer. Build job-ready skills for an in-demand role with semantic HTML5, modern CSS3 architectures, interactive JavaScript, and responsive UI engineering.',
 'Architect responsive web applications with semantic HTML5 and CSS3|Build dynamic user interfaces with modern JavaScript|Validate forms accurately with Regular Expressions|Connect front-end views asynchronously to RESTful JSON endpoints',
 'https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=800&q=80', 'assets/media/sample-lecture.mp4'),

(2, 1, 'Google Data Analytics Professional Certificate', 'Google', 'Data Science', 'Beginner', '6 Months', 39.00,
 'Prepare for a high-growth career in data analytics. Learn how to clean, organize, query, analyze, and visualize complex datasets to drive strategic decisions.',
 'Master data cleaning and wrangling workflows|Write analytical SQL queries for relational databases|Design executive dashboards and visual reports|Apply statistical reasoning to real business problems',
 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?auto=format&fit=crop&w=800&q=80', 'assets/media/sample-lecture.mp4'),

(3, 1, 'Machine Learning Specialization', 'Stanford University', 'Artificial Intelligence', 'Intermediate', '3 Months', 49.00,
 'Break into Artificial Intelligence with a foundational specialization taught by pioneering researchers. Master supervised learning, neural networks, decision trees, and recommender systems.',
 'Build linear and logistic regression models from first principles|Optimize models with gradient descent and regularization|Train multi-layer neural networks for classification|Evaluate model generalization, precision, and bias',
 'https://images.unsplash.com/photo-1620712943543-bcc4688e7485?auto=format&fit=crop&w=800&q=80', 'assets/media/sample-lecture.mp4'),

(4, 1, 'IBM Cybersecurity Analyst Professional Certificate', 'IBM', 'Cybersecurity', 'Beginner', '4 Months', 0.00,
 'Develop job-ready expertise in application security, network defense, database protection, incident response, and secure authentication workflows.',
 'Eliminate SQL injection risks with parameterized queries|Mitigate Cross-Site Scripting (XSS) and CSRF attacks|Deploy Argon2id password hashing and session timeout controls|Conduct vulnerability assessments and threat analysis',
 'https://images.unsplash.com/photo-1550751827-4bd374c3f58b?auto=format&fit=crop&w=800&q=80', 'assets/media/sample-lecture.mp4'),

(5, 1, 'Full-Stack PHP & MySQL Web Applications', 'University of Michigan', 'Web Development', 'Intermediate', '6 Weeks', 29.00,
 'Design and deploy production database-driven web applications using PHP 8, PDO transactions, MySQL relational schemas, and custom payment workflows.',
 'Model normalized MySQL relational schemas|Implement transactional CRUD workflows with PHP PDO|Process secure media uploads with MIME verification|Integrate multi-step authentication and email OTP verification',
 'https://images.unsplash.com/photo-1555066931-4365d14bab8c?auto=format&fit=crop&w=800&q=80', 'assets/media/sample-lecture.mp4'),

(6, 1, 'Financial Markets & Global Business Strategy', 'Yale University', 'Business', 'Advanced', '7 Weeks', 45.00,
 'Explore the institutions, quantitative frameworks, and strategic principles that govern global capital markets, corporate valuation, and enterprise risk.',
 'Analyze risk distribution across global capital markets|Evaluate corporate governance and behavioral finance|Interpret macroeconomic indicators and asset pricing|Formulate long-term competitive business strategies',
 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&w=800&q=80', 'assets/media/sample-lecture.mp4'),

(7, 1, 'Generative AI with Large Language Models', 'DeepLearning.AI', 'Artificial Intelligence', 'Advanced', '4 Weeks', 59.00,
 'Gain practical engineering intuition into how transformer architectures, prompt engineering, fine-tuning, and retrieval-augmented systems work in production.',
 'Understand transformer attention architectures|Design high-reliability prompt and evaluation pipelines|Fine-tune domain-specific foundation models|Deploy responsible AI guardrails in enterprise apps',
 'https://images.unsplash.com/photo-1677442136019-21780ecad995?auto=format&fit=crop&w=800&q=80', 'assets/media/sample-lecture.mp4'),

(8, 1, 'AWS Cloud Solutions Architect Specialization', 'Amazon Web Services', 'Cloud Computing', 'Intermediate', '5 Months', 49.00,
 'Master resilient cloud infrastructure design, containerized deployments, high-availability databases, and automated CI/CD pipelines on AWS.',
 'Architect multi-tier VPC networks and compute clusters|Deploy containerized web services with automated scaling|Design fault-tolerant relational database replicas|Optimize cloud security posture and cost governance',
 'https://images.unsplash.com/photo-1451187580459-43490279c0fa?auto=format&fit=crop&w=800&q=80', 'assets/media/sample-lecture.mp4'),

(9, 1, 'Google UX Design Professional Certificate', 'Google', 'Web Development', 'Beginner', '6 Months', 39.00,
 'Create user-centered digital products from wireframe to interactive prototype. Master usability testing, visual hierarchy, accessibility, and design systems.',
 'Conduct user research, personas, and journey mapping|Craft high-clarity wireframes and responsive layouts|Apply WCAG accessibility and contrast standards|Run usability studies and iterate on product designs',
 'https://images.unsplash.com/photo-1561070791-2526d30994b5?auto=format&fit=crop&w=800&q=80', 'assets/media/sample-lecture.mp4');

INSERT INTO `lessons` (`course_id`, `lesson_order`, `title`, `duration`, `video_file`, `summary`) VALUES
(1, 1, 'Welcome to Front-End Engineering', '8 min', 'assets/media/sample-lecture.mp4', 'Overview of modern web architecture, HTTP lifecycle, browsers, and the front-end developer roadmap.'),
(1, 2, 'Semantic HTML5 Structure & Accessible Forms', '14 min', 'assets/media/sample-lecture.mp4', 'Master semantic HTML5 landmarks, form controls, and clean document outlines.'),
(1, 3, 'Modern CSS3 Grid, Flexbox & Design Tokens', '18 min', 'assets/media/sample-lecture.mp4', 'Build adaptive, dark-mode-ready interfaces using CSS3 custom properties, Grid, and Flexbox.'),
(1, 4, 'Asynchronous JavaScript & Dynamic DOM Updates', '22 min', 'assets/media/sample-lecture.mp4', 'Use Fetch API and AbortController timeouts to communicate seamlessly with JSON endpoints.'),

(2, 1, 'Foundations: Data, Data, Everywhere', '10 min', 'assets/media/sample-lecture.mp4', 'Introduction to the data analytics lifecycle and structured analytical thinking.'),
(2, 2, 'Framing Business Questions with Data', '15 min', 'assets/media/sample-lecture.mp4', 'How to define measurable KPIs and align stakeholder expectations.'),
(2, 3, 'Analytical SQL Essentials', '20 min', 'assets/media/sample-lecture.mp4', 'Filter, aggregate, and join multi-table relational datasets cleanly.'),

(3, 1, 'Supervised Machine Learning Foundations', '12 min', 'assets/media/sample-lecture.mp4', 'Regression vs. classification and real-world predictive modeling workflows.'),
(3, 2, 'Cost Functions & Gradient Descent', '19 min', 'assets/media/sample-lecture.mp4', 'Mathematical intuition behind parameter optimization and convergence.'),
(3, 3, 'Neural Networks & Representation Learning', '16 min', 'assets/media/sample-lecture.mp4', 'Forward propagation, activation functions, and multi-class classification.'),

(4, 1, 'Modern Web Threat Landscape & CIA Triad', '11 min', 'assets/media/sample-lecture.mp4', 'Explore core security principles and OWASP Top 10 web vulnerabilities.'),
(4, 2, 'Defending Against SQL Injection, XSS & CSRF', '17 min', 'assets/media/sample-lecture.mp4', 'Hands-on defense using prepared statements, output escaping, and anti-CSRF tokens.'),

(5, 1, 'Connecting PHP 8 to MySQL with Secure PDO', '13 min', 'assets/media/sample-lecture.mp4', 'Configure real prepared statements, strict error modes, and connection pooling.'),
(5, 2, 'Transactional CRUD & Atomic Rollbacks', '21 min', 'assets/media/sample-lecture.mp4', 'Guarantee data integrity across related tables with PDO transactions.'),
(5, 3, 'Argon2id Authentication, OTP & Session Controls', '18 min', 'assets/media/sample-lecture.mp4', 'Protect accounts with Argon2id hashing, email OTP verification, and idle timeouts.'),

(6, 1, 'Capital Markets & Risk Architecture', '14 min', 'assets/media/sample-lecture.mp4', 'How global financial institutions price and distribute risk.'),
(6, 2, 'Behavioral Finance & Market Valuation', '16 min', 'assets/media/sample-lecture.mp4', 'Understand cognitive biases and long-horizon valuation models.'),

(7, 1, 'Transformer Architecture & Self-Attention', '15 min', 'assets/media/sample-lecture.mp4', 'How modern foundation models represent context and generate tokens.'),
(7, 2, 'Prompt Engineering & Evaluation Benchmarks', '18 min', 'assets/media/sample-lecture.mp4', 'Systematic techniques for reliable model outputs and automated evaluation.'),

(8, 1, 'Global Cloud Infrastructure & VPC Design', '14 min', 'assets/media/sample-lecture.mp4', 'Regions, availability zones, subnets, and secure routing.'),
(8, 2, 'High-Availability Containers & Managed Databases', '19 min', 'assets/media/sample-lecture.mp4', 'Zero-downtime deployments and automated failover strategies.'),

(9, 1, 'Foundations of User Experience (UX) Design', '12 min', 'assets/media/sample-lecture.mp4', 'Empathy-driven design processes, usability heuristics, and user research.'),
(9, 2, 'Wireframing, Prototyping & Visual Hierarchy', '17 min', 'assets/media/sample-lecture.mp4', 'Turn low-fidelity sketches into polished responsive interfaces.');

INSERT INTO `enrollments` (`user_id`, `course_id`, `progress_percent`, `completed_lessons`) VALUES
(2, 1, 50, '1,2'),
(2, 5, 33, '13');

INSERT INTO `reviews` (`course_id`, `user_id`, `rating`, `comment`) VALUES
(1, 2, 5, 'Incredibly practical curriculum! Building responsive interfaces from scratch gave me real confidence in interviews.'),
(5, 2, 5, 'Best hands-on PHP and MySQL course. The PDO transactions, security practices, and payment workflows are crystal clear.');
