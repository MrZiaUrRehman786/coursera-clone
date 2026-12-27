<?php
/**
 * ============================================================================
 * config/db.php
 * Database Connection (PDO) & Automatic Non-Destructive Schema Upgrade
 * ============================================================================
 * Connects to MySQL using real prepared statements and automatically ensures
 * the extended tables (subscriptions, payments, wishlists, lesson_notes) and
 * real online course photographs exist on both local XAMPP and Railway DBs.
 */

require_once __DIR__ . '/config.php';

/**
 * Ensures new tables and real online photograph URLs exist on already-imported
 * databases without dropping or losing any existing user data.
 *
 * @param PDO $pdo Active PDO instance
 * @return void
 */
function ensure_extended_schema(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    try {
        // 1. Create subscriptions table if missing
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `subscriptions` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );

        // 2. Create payments table if missing
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `payments` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );

        // 3. Create wishlists table if missing
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `wishlists` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );

        // 4. Create lesson_notes table if missing
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `lesson_notes` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );

        // 5. Upgrade legacy .svg thumbnails/avatars in existing DB rows to real online photographs
        $svg_map = [
            'assets/images/course-web.svg'      => 'https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=800&q=80',
            'assets/images/course-data.svg'     => 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?auto=format&fit=crop&w=800&q=80',
            'assets/images/course-ai.svg'       => 'https://images.unsplash.com/photo-1620712943543-bcc4688e7485?auto=format&fit=crop&w=800&q=80',
            'assets/images/course-cyber.svg'    => 'https://images.unsplash.com/photo-1550751827-4bd374c3f58b?auto=format&fit=crop&w=800&q=80',
            'assets/images/course-php.svg'      => 'https://images.unsplash.com/photo-1555066931-4365d14bab8c?auto=format&fit=crop&w=800&q=80',
            'assets/images/course-business.svg' => 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&w=800&q=80',
        ];
        $upd_course = $pdo->prepare('UPDATE courses SET thumbnail = ? WHERE thumbnail = ?');
        foreach ($svg_map as $old_svg => $photo_url) {
            $upd_course->execute([$photo_url, $old_svg]);
        }

        $upd_avatar = $pdo->prepare('UPDATE users SET avatar = ? WHERE avatar = ? OR avatar IS NULL OR avatar = ""');
        $upd_avatar->execute([
            'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=240&q=80',
            'assets/images/default-avatar.svg',
        ]);

        // 6. Seed additional catalog courses (7, 8, 9) if existing DB only had the original 6
        $course_count = (int) $pdo->query('SELECT COUNT(*) FROM courses')->fetchColumn();
        if ($course_count >= 1 && $course_count <= 6) {
            $first_instructor = (int) $pdo->query("SELECT id FROM users ORDER BY (role = 'instructor') DESC, id ASC LIMIT 1")->fetchColumn();
            if ($first_instructor > 0) {
                $extra_courses = [
                    [
                        'Generative AI with Large Language Models', 'DeepLearning.AI', 'Artificial Intelligence', 'Advanced', '4 Weeks', 59.00,
                        'Gain practical engineering intuition into how transformer architectures, prompt engineering, fine-tuning, and retrieval-augmented systems work in production.',
                        'Understand transformer attention architectures|Design high-reliability prompt pipelines|Fine-tune foundation models|Deploy responsible AI guardrails',
                        'https://images.unsplash.com/photo-1677442136019-21780ecad995?auto=format&fit=crop&w=800&q=80',
                    ],
                    [
                        'AWS Cloud Solutions Architect Specialization', 'Amazon Web Services', 'Cloud Computing', 'Intermediate', '5 Months', 49.00,
                        'Master resilient cloud infrastructure design, containerized deployments, high-availability databases, and automated CI/CD pipelines on AWS.',
                        'Architect multi-tier VPC networks|Deploy containerized web services|Design fault-tolerant database replicas|Optimize cloud security and cost',
                        'https://images.unsplash.com/photo-1451187580459-43490279c0fa?auto=format&fit=crop&w=800&q=80',
                    ],
                    [
                        'Google UX Design Professional Certificate', 'Google', 'Web Development', 'Beginner', '6 Months', 39.00,
                        'Create user-centered digital products from wireframe to interactive prototype. Master usability testing, visual hierarchy, accessibility, and design systems.',
                        'Conduct user research and journey mapping|Craft responsive wireframes|Apply WCAG contrast standards|Run usability studies',
                        'https://images.unsplash.com/photo-1561070791-2526d30994b5?auto=format&fit=crop&w=800&q=80',
                    ],
                ];
                $ins_c = $pdo->prepare(
                    'INSERT INTO courses (instructor_id, title, partner_name, category, level, duration, price, description, what_you_learn, thumbnail, video_file)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "assets/media/sample-lecture.mp4")'
                );
                $ins_l = $pdo->prepare(
                    'INSERT INTO lessons (course_id, lesson_order, title, duration, video_file, summary)
                     VALUES (?, ?, ?, ?, "assets/media/sample-lecture.mp4", ?)'
                );
                foreach ($extra_courses as $ec) {
                    $ins_c->execute(array_merge([$first_instructor], $ec));
                    $cid = (int) $pdo->lastInsertId();
                    $ins_l->execute([$cid, 1, 'Module 1: Core Foundations of ' . $ec[0], '14 min', 'Comprehensive introduction to core concepts, workflows, and real-world case studies.']);
                    $ins_l->execute([$cid, 2, 'Module 2: Hands-On Architecture & Practice', '19 min', 'Guided walkthrough applying industry best practices to a production scenario.']);
                }
            }
        }
    } catch (Throwable $e) {
        // Non-fatal: main queries still operate safely
    }
}

/**
 * Creates (or reuses) a secure PDO connection to the MySQL database.
 *
 * @return PDO Active PDO database connection
 */
function get_db_connection(): PDO
{
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        ensure_extended_schema($pdo);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        die(
            '<div style="font-family:Arial,sans-serif;max-width:600px;margin:40px auto;padding:24px;border:1px solid #d93025;border-radius:8px;background:#fff5f5;">'
            . '<h2 style="color:#d93025;margin-top:0;">Database Connection Failed</h2>'
            . '<p>Could not connect to the MySQL database <strong>' . htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') . '</strong>.</p>'
            . '<p>Please make sure MySQL is running and that you imported <code>database.sql</code>, and verify credentials in <code>config/config.php</code>.</p>'
            . '</div>'
        );
    }
}
