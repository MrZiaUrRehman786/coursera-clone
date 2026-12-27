<?php
/**
 * ============================================================================
 * instructor.php
 * Instructor Studio - Complete Course & Lesson CRUD with File Uploads
 * ============================================================================
 * Demonstrates full MySQL CRUD using PDO prepared statements:
 *   - CREATE: Add new courses (with thumbnail image & MP4 video upload) + lessons
 *   - READ:   List all courses created by the instructor + lessons for a course
 *   - UPDATE: Edit any existing course details, thumbnail, or video
 *   - DELETE: Delete courses via AJAX (api/courses.php) or delete individual lessons
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

start_secure_session();
require_instructor();

$pdo           = get_db_connection();
$instructor_id = (int) $_SESSION['user_id'];
$errors        = [];

// Check if we are editing an existing course (?edit_id=...)
$edit_course = null;
$edit_id     = isset($_GET['edit_id']) ? (int) $_GET['edit_id'] : 0;
if ($edit_id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM courses WHERE id = ? AND instructor_id = ? LIMIT 1');
    $stmt->execute([$edit_id, $instructor_id]);
    $edit_course = $stmt->fetch();
}

// Check if we are managing lessons for a course (?lessons_for=...)
$lessons_course = null;
$course_lessons = [];
$lessons_for_id = isset($_GET['lessons_for']) ? (int) $_GET['lessons_for'] : 0;
if ($lessons_for_id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM courses WHERE id = ? AND instructor_id = ? LIMIT 1');
    $stmt->execute([$lessons_for_id, $instructor_id]);
    $lessons_course = $stmt->fetch();
}

// ----------------------------------------------------------------------------
// HANDLE POST ACTIONS (CREATE COURSE, UPDATE COURSE, ADD LESSON, DELETE LESSON)
// ----------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form token. Please refresh and try again.';
    } else {
        $form_action = $_POST['form_action'] ?? '';

        // 1. CREATE OR UPDATE COURSE
        if ($form_action === 'save_course') {
            $course_id      = (int) ($_POST['course_id'] ?? 0);
            $title          = trim($_POST['title'] ?? '');
            $partner_name   = trim($_POST['partner_name'] ?? '');
            $category       = trim($_POST['category'] ?? 'Web Development');
            $level          = $_POST['level'] ?? 'Beginner';
            $duration       = trim($_POST['duration'] ?? '4 Weeks');
            $price          = trim($_POST['price'] ?? '0');
            $description    = trim($_POST['description'] ?? '');
            $what_you_learn = trim($_POST['what_you_learn'] ?? '');

            // Server-side validation
            if (strlen($title) < 5) {
                $errors[] = 'Course title must be at least 5 characters.';
            }
            if (strlen($partner_name) < 2) {
                $errors[] = 'Partner / Institution name is required.';
            }
            if (!in_array($level, ['Beginner', 'Intermediate', 'Advanced'], true)) {
                $level = 'Beginner';
            }
            if (!is_numeric($price) || (float) $price < 0) {
                $errors[] = 'Price must be a valid non-negative number.';
            }
            if (strlen($description) < 20) {
                $errors[] = 'Course description must be at least 20 characters.';
            }

            // Default to a real online coding photograph (never an SVG illustration)
            $thumbnail_path = 'https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=800&q=80';
            $video_path     = 'assets/media/sample-lecture.mp4';
            $image_url_in   = trim($_POST['thumbnail_url'] ?? '');

            if ($course_id > 0) {
                $check = $pdo->prepare('SELECT thumbnail, video_file FROM courses WHERE id = ? AND instructor_id = ? LIMIT 1');
                $check->execute([$course_id, $instructor_id]);
                $existing = $check->fetch();
                if (!$existing) {
                    $errors[] = 'Course not found or you do not have permission to edit it.';
                } else {
                    $thumbnail_path = resolve_course_image($existing['thumbnail']);
                    $video_path     = $existing['video_file'];
                }
            }

            if ($image_url_in !== '' && filter_var($image_url_in, FILTER_VALIDATE_URL)) {
                $thumbnail_path = $image_url_in;
            }

            // Optional thumbnail image upload
            if (empty($errors) && isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] !== UPLOAD_ERR_NO_FILE) {
                $up = handle_file_upload($_FILES['thumbnail'], UPLOAD_THUMBNAIL_DIR, ALLOWED_IMAGE_EXTS, MAX_IMAGE_SIZE, 'image');
                if (!$up['success']) {
                    $errors[] = 'Thumbnail: ' . $up['error'];
                } else {
                    $thumbnail_path = $up['path'];
                }
            }

            // Optional course lecture video upload
            if (empty($errors) && isset($_FILES['video_file']) && $_FILES['video_file']['error'] !== UPLOAD_ERR_NO_FILE) {
                $up = handle_file_upload($_FILES['video_file'], UPLOAD_VIDEO_DIR, ALLOWED_VIDEO_EXTS, MAX_VIDEO_SIZE, 'video');
                if (!$up['success']) {
                    $errors[] = 'Video: ' . $up['error'];
                } else {
                    $video_path = $up['path'];
                }
            }

            if (empty($errors)) {
                if ($course_id > 0) {
                    // UPDATE existing course
                    $upd = $pdo->prepare(
                        'UPDATE courses
                         SET title = ?, partner_name = ?, category = ?, level = ?, duration = ?, price = ?,
                             description = ?, what_you_learn = ?, thumbnail = ?, video_file = ?
                         WHERE id = ? AND instructor_id = ?'
                    );
                    $upd->execute([
                        $title, $partner_name, $category, $level, $duration, (float) $price,
                        $description, $what_you_learn, $thumbnail_path, $video_path,
                        $course_id, $instructor_id,
                    ]);
                    set_flash('success', 'Course updated successfully!');
                } else {
                    // INSERT new course + default Lesson 1 atomically inside a PDO transaction (auto-rollback on failure)
                    try {
                        $pdo->beginTransaction();

                        $ins = $pdo->prepare(
                            'INSERT INTO courses (instructor_id, title, partner_name, category, level, duration, price, description, what_you_learn, thumbnail, video_file)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                        );
                        $ins->execute([
                            $instructor_id, $title, $partner_name, $category, $level, $duration,
                            (float) $price, $description, $what_you_learn, $thumbnail_path, $video_path,
                        ]);
                        $new_course_id = (int) $pdo->lastInsertId();

                        $ins_lesson = $pdo->prepare(
                            'INSERT INTO lessons (course_id, lesson_order, title, duration, video_file, summary)
                             VALUES (?, 1, ?, ?, ?, ?)'
                        );
                        $ins_lesson->execute([
                            $new_course_id,
                            'Introduction to ' . $title,
                            '10 min',
                            $video_path,
                            'Welcome lecture introducing the course syllabus and learning goals.',
                        ]);

                        $pdo->commit();
                        set_flash('success', 'New course created and published to the catalog!');
                    } catch (Throwable $e) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        $errors[] = 'Could not create course cleanly. All changes were rolled back.';
                    }
                }

                header('Location: instructor.php');
                exit;
            }
        }

        // 2. ADD LESSON TO A COURSE
        if ($form_action === 'add_lesson') {
            $target_course_id = (int) ($_POST['course_id'] ?? 0);
            $lesson_title     = trim($_POST['lesson_title'] ?? '');
            $lesson_duration  = trim($_POST['lesson_duration'] ?? '10 min');
            $lesson_summary   = trim($_POST['lesson_summary'] ?? '');

            // Verify ownership
            $own = $pdo->prepare('SELECT id, video_file FROM courses WHERE id = ? AND instructor_id = ? LIMIT 1');
            $own->execute([$target_course_id, $instructor_id]);
            $owned_course = $own->fetch();

            if (!$owned_course) {
                $errors[] = 'You do not have permission to modify lessons for this course.';
            } elseif (strlen($lesson_title) < 3) {
                $errors[] = 'Lesson title must be at least 3 characters.';
            } else {
                $lesson_video = $owned_course['video_file'];
                if (isset($_FILES['lesson_video']) && $_FILES['lesson_video']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $up = handle_file_upload($_FILES['lesson_video'], UPLOAD_VIDEO_DIR, ALLOWED_VIDEO_EXTS, MAX_VIDEO_SIZE, 'video');
                    if (!$up['success']) {
                        $errors[] = 'Lesson Video: ' . $up['error'];
                    } else {
                        $lesson_video = $up['path'];
                    }
                }

                if (empty($errors)) {
                    $count_stmt = $pdo->prepare('SELECT COUNT(*) FROM lessons WHERE course_id = ?');
                    $count_stmt->execute([$target_course_id]);
                    $next_order = (int) $count_stmt->fetchColumn() + 1;

                    $ins = $pdo->prepare(
                        'INSERT INTO lessons (course_id, lesson_order, title, duration, video_file, summary)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    );
                    $ins->execute([$target_course_id, $next_order, $lesson_title, $lesson_duration, $lesson_video, $lesson_summary]);

                    set_flash('success', 'Lesson added to course!');
                    header('Location: instructor.php?lessons_for=' . $target_course_id);
                    exit;
                }
            }
        }

        // 3. DELETE LESSON
        if ($form_action === 'delete_lesson') {
            $lesson_id        = (int) ($_POST['lesson_id'] ?? 0);
            $target_course_id = (int) ($_POST['course_id'] ?? 0);

            $del = $pdo->prepare(
                'DELETE l FROM lessons l
                 JOIN courses c ON c.id = l.course_id
                 WHERE l.id = ? AND c.instructor_id = ?'
            );
            $del->execute([$lesson_id, $instructor_id]);

            set_flash('info', 'Lesson removed.');
            header('Location: instructor.php?lessons_for=' . $target_course_id);
            exit;
        }
    }
}

// Fetch instructor's courses using a single JOIN query (avoids N+1 queries)
$list_stmt = $pdo->prepare(
    'SELECT c.*,
            COUNT(DISTINCT e.id) AS student_count,
            COUNT(DISTINCT l.id) AS lesson_count
     FROM courses c
     LEFT JOIN enrollments e ON e.course_id = c.id
     LEFT JOIN lessons l ON l.course_id = c.id
     WHERE c.instructor_id = ?
     GROUP BY c.id
     ORDER BY c.created_at DESC'
);
$list_stmt->execute([$instructor_id]);
$my_courses = $list_stmt->fetchAll();

if ($lessons_course) {
    $l_stmt = $pdo->prepare('SELECT * FROM lessons WHERE course_id = ? ORDER BY lesson_order ASC, id ASC');
    $l_stmt->execute([$lessons_course['id']]);
    $course_lessons = $l_stmt->fetchAll();
}

$page_title = 'Instructor Studio | Coursera';
require_once __DIR__ . '/includes/header.php';
?>

<main class="container section">
  <div class="section-header">
    <div>
      <h1 class="section-title">Instructor Studio</h1>
      <p class="section-subtitle">Create, update, and manage your courses, video lectures, and thumbnails.</p>
    </div>
    <?php if ($edit_course || $lessons_course): ?>
      <a href="instructor.php" class="btn btn-outline btn-sm">+ Create New Course</a>
    <?php endif; ?>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-error">
      <div>
        <?php foreach ($errors as $err): ?>
          <div>&bull; <?php echo clean_output($err); ?></div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <!-- MANAGE LESSONS PANEL (when ?lessons_for=ID is active) -->
  <?php if ($lessons_course): ?>
    <section class="card">
      <h2 style="margin-top:0;">Manage Lessons: <?php echo clean_output($lessons_course['title']); ?></h2>

      <?php if (!empty($course_lessons)): ?>
        <div class="data-table-wrap" style="margin-bottom:20px;">
          <table class="data-table">
            <thead>
              <tr>
                <th>#</th>
                <th>Lesson Title</th>
                <th>Duration</th>
                <th>Video File</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($course_lessons as $idx => $lesson): ?>
                <tr>
                  <td><?php echo $idx + 1; ?></td>
                  <td><strong><?php echo clean_output($lesson['title']); ?></strong></td>
                  <td><?php echo clean_output($lesson['duration']); ?></td>
                  <td><code><?php echo clean_output(basename($lesson['video_file'])); ?></code></td>
                  <td>
                    <form method="POST" action="instructor.php?lessons_for=<?php echo (int) $lessons_course['id']; ?>" style="display:inline;">
                      <input type="hidden" name="csrf_token" value="<?php echo clean_output(get_csrf_token()); ?>">
                      <input type="hidden" name="form_action" value="delete_lesson">
                      <input type="hidden" name="course_id" value="<?php echo (int) $lessons_course['id']; ?>">
                      <input type="hidden" name="lesson_id" value="<?php echo (int) $lesson['id']; ?>">
                      <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Delete this lesson?')">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>

      <form method="POST" action="instructor.php?lessons_for=<?php echo (int) $lessons_course['id']; ?>" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo clean_output(get_csrf_token()); ?>">
        <input type="hidden" name="form_action" value="add_lesson">
        <input type="hidden" name="course_id" value="<?php echo (int) $lessons_course['id']; ?>">

        <h3 style="margin-top:0;">Add New Lesson</h3>
        <div class="form-row">
          <div class="form-group">
            <label for="lesson_title">Lesson Title</label>
            <input type="text" id="lesson_title" name="lesson_title" class="form-control" placeholder="e.g., Week 2: PDO Prepared Statements" required>
          </div>
          <div class="form-group">
            <label for="lesson_duration">Duration</label>
            <input type="text" id="lesson_duration" name="lesson_duration" class="form-control" value="15 min" required>
          </div>
        </div>

        <div class="form-group">
          <label for="lesson_summary">Lesson Summary</label>
          <textarea id="lesson_summary" name="lesson_summary" rows="2" class="form-control" placeholder="Brief overview of what this lecture covers..."></textarea>
        </div>

        <div class="form-group">
          <label for="lesson_video">Upload Lesson Video (MP4/WebM - optional, max 50 MB)</label>
          <input type="file" id="lesson_video" name="lesson_video" class="form-control" accept="video/mp4,video/webm,video/ogg">
        </div>

        <button type="submit" class="btn btn-primary btn-sm">Add Lesson</button>
      </form>
    </section>
  <?php endif; ?>

  <!-- CREATE / UPDATE COURSE FORM -->
  <section class="card">
    <h2 style="margin-top:0;">
      <?php echo $edit_course ? 'Edit Course: ' . clean_output($edit_course['title']) : 'Create a New Course'; ?>
    </h2>

    <form method="POST" action="instructor.php" enctype="multipart/form-data" id="courseForm" novalidate>
      <input type="hidden" name="csrf_token" value="<?php echo clean_output(get_csrf_token()); ?>">
      <input type="hidden" name="form_action" value="save_course">
      <input type="hidden" name="course_id" value="<?php echo $edit_course ? (int) $edit_course['id'] : 0; ?>">

      <div class="form-row">
        <div class="form-group">
          <label for="title">Course Title</label>
          <input
            type="text"
            id="title"
            name="title"
            class="form-control"
            placeholder="e.g., Applied Web Development with PHP"
            value="<?php echo clean_output($edit_course['title'] ?? ''); ?>"
            required
          >
          <span class="field-error"></span>
        </div>

        <div class="form-group">
          <label for="partner_name">Partner University / Company</label>
          <input
            type="text"
            id="partner_name"
            name="partner_name"
            class="form-control"
            placeholder="e.g., Google, Stanford University"
            value="<?php echo clean_output($edit_course['partner_name'] ?? ''); ?>"
            required
          >
          <span class="field-error"></span>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="category">Category</label>
          <select id="category" name="category" class="form-control">
            <?php
            $cats = ['Web Development', 'Data Science', 'Artificial Intelligence', 'Cybersecurity', 'Business', 'Cloud Computing'];
            $selected_cat = $edit_course['category'] ?? 'Web Development';
            foreach ($cats as $cat):
            ?>
              <option value="<?php echo clean_output($cat); ?>" <?php echo $selected_cat === $cat ? 'selected' : ''; ?>>
                <?php echo clean_output($cat); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="level">Difficulty Level</label>
          <select id="level" name="level" class="form-control">
            <?php
            $levels = ['Beginner', 'Intermediate', 'Advanced'];
            $selected_lvl = $edit_course['level'] ?? 'Beginner';
            foreach ($levels as $lvl):
            ?>
              <option value="<?php echo clean_output($lvl); ?>" <?php echo $selected_lvl === $lvl ? 'selected' : ''; ?>>
                <?php echo clean_output($lvl); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="duration">Estimated Duration</label>
          <input
            type="text"
            id="duration"
            name="duration"
            class="form-control"
            placeholder="e.g., 6 Weeks"
            value="<?php echo clean_output($edit_course['duration'] ?? '6 Weeks'); ?>"
            required
          >
          <span class="field-error"></span>
        </div>

        <div class="form-group">
          <label for="price">Price in USD (0 for Free)</label>
          <input
            type="text"
            id="price"
            name="price"
            class="form-control"
            placeholder="0.00"
            value="<?php echo clean_output($edit_course['price'] ?? '0.00'); ?>"
            required
          >
          <span class="field-error"></span>
        </div>
      </div>

      <div class="form-group">
        <label for="description">Course Description</label>
        <textarea id="description" name="description" rows="3" class="form-control" placeholder="Describe what students will build and master..." required><?php echo clean_output($edit_course['description'] ?? ''); ?></textarea>
        <span class="field-error"></span>
      </div>

      <div class="form-group">
        <label for="what_you_learn">Key Learning Outcomes (separate each point with | )</label>
        <input
          type="text"
          id="what_you_learn"
          name="what_you_learn"
          class="form-control"
          placeholder="Build responsive HTML5 pages|Write secure PDO queries|Deploy a full-stack app"
          value="<?php echo clean_output($edit_course['what_you_learn'] ?? ''); ?>"
        >
      </div>

      <div class="form-group">
        <label for="thumbnail_url">Online Course Cover Photo URL (Optional — or upload a photo file below)</label>
        <input
          type="url"
          id="thumbnail_url"
          name="thumbnail_url"
          class="form-control"
          placeholder="https://images.unsplash.com/photo-..."
          value="<?php echo (isset($edit_course['thumbnail']) && strpos($edit_course['thumbnail'], 'http') === 0) ? clean_output($edit_course['thumbnail']) : ''; ?>"
        >
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="thumbnail">Or Upload Course Cover Photo (JPG/PNG/WebP - max 5 MB)</label>
          <input type="file" id="thumbnail" name="thumbnail" class="form-control" accept="image/*">
        </div>

        <div class="form-group">
          <label for="video_file">Intro / Lecture Video (MP4/WebM - max 50 MB)</label>
          <input type="file" id="video_file" name="video_file" class="form-control" accept="video/mp4,video/webm,video/ogg">
        </div>
      </div>

      <button type="submit" class="btn btn-primary">
        <?php echo $edit_course ? 'Update Course' : 'Publish Course'; ?>
      </button>
      <?php if ($edit_course): ?>
        <a href="instructor.php" class="btn btn-secondary">Cancel Edit</a>
      <?php endif; ?>
    </form>
  </section>

  <!-- INSTRUCTOR COURSES TABLE (READ + UPDATE + DELETE) -->
  <section class="card">
    <h2 style="margin-top:0;">Your Published Courses (<?php echo count($my_courses); ?>)</h2>

    <?php if (empty($my_courses)): ?>
      <p style="color:var(--text-muted);">You haven't created any courses yet. Use the form above to publish your first course!</p>
    <?php else: ?>
      <div class="data-table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Cover</th>
              <th>Course Title</th>
              <th>Category</th>
              <th>Price</th>
              <th>Lessons</th>
              <th>Students</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($my_courses as $c): ?>
              <tr>
                <td><img src="<?php echo clean_output(resolve_course_image($c['thumbnail'])); ?>" alt="" class="table-thumb"></td>
                <td>
                  <a href="course.php?id=<?php echo (int) $c['id']; ?>"><strong><?php echo clean_output($c['title']); ?></strong></a>
                  <div style="font-size:12px;color:var(--text-muted);"><?php echo clean_output($c['partner_name']); ?> &middot; <?php echo clean_output($c['level']); ?></div>
                </td>
                <td><?php echo clean_output($c['category']); ?></td>
                <td><?php echo clean_output(format_price($c['price'])); ?></td>
                <td><?php echo (int) $c['lesson_count']; ?></td>
                <td><?php echo (int) $c['student_count']; ?></td>
                <td style="white-space:nowrap;">
                  <a href="instructor.php?edit_id=<?php echo (int) $c['id']; ?>" class="btn btn-secondary btn-sm">Edit</a>
                  <a href="instructor.php?lessons_for=<?php echo (int) $c['id']; ?>" class="btn btn-outline btn-sm">Lessons</a>
                  <button
                    type="button"
                    class="btn btn-danger btn-sm ajax-delete-course"
                    data-course-id="<?php echo (int) $c['id']; ?>"
                    data-course-title="<?php echo clean_output($c['title']); ?>"
                  >
                    Delete
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
