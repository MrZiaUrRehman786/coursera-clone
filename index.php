<?php
/**
 * ============================================================================
 * index.php
 * Coursera Clone Home Page & Dynamic Course Catalog
 * ============================================================================
 * Features:
 *   - Hero banner with an HTML5 <video controls> platform preview player
 *   - High-contrast dark CSS3 Marquee collaborators strip (Google, Meta, etc.)
 *   - Live AJAX course search, category pills, and difficulty level filter
 *   - Alternating high-contrast sections (White / Cool Gray / Dark Charcoal)
 *   - Learner Outcomes stats band & Platform Highlights
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

start_secure_session();
$pdo = get_db_connection();

// Read initial filter & pagination parameters
$initial_q        = trim($_GET['q'] ?? '');
$initial_category = trim($_GET['category'] ?? 'All');
$initial_level    = trim($_GET['level'] ?? 'All');
$current_page_num = max(1, (int) ($_GET['page'] ?? 1));
$per_page         = 6;

// Fetch distinct categories from the database for filter pills
$cat_stmt   = $pdo->query('SELECT DISTINCT category FROM courses ORDER BY category ASC');
$categories = $cat_stmt->fetchAll(PDO::FETCH_COLUMN);

// Build parameterized SQL query for initial server-rendered course list
$where  = ' WHERE 1=1';
$params = [];

if ($initial_q !== '') {
    $where   .= ' AND (c.title LIKE ? OR c.partner_name LIKE ? OR c.description LIKE ?)';
    $like     = '%' . $initial_q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($initial_category !== '' && $initial_category !== 'All') {
    $where   .= ' AND c.category = ?';
    $params[] = $initial_category;
}

if ($initial_level !== '' && $initial_level !== 'All') {
    $where   .= ' AND c.level = ?';
    $params[] = $initial_level;
}

$count_stmt = $pdo->prepare('SELECT COUNT(*) FROM courses c' . $where);
$count_stmt->execute($params);
$total_courses = (int) $count_stmt->fetchColumn();
$total_pages   = max(1, (int) ceil($total_courses / $per_page));
$current_page_num = min($current_page_num, $total_pages);
$offset        = ($current_page_num - 1) * $per_page;

$sql = 'SELECT c.*,
               COALESCE(AVG(r.rating), 0) AS avg_rating,
               COUNT(DISTINCT r.id) AS review_count
        FROM courses c
        LEFT JOIN reviews r ON r.course_id = c.id'
        . $where
        . ' GROUP BY c.id ORDER BY c.created_at DESC LIMIT ' . (int) $per_page . ' OFFSET ' . (int) $offset;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$courses = $stmt->fetchAll();

// Collaborators with custom typographic styles for authentic brand look
$collaborators = [
    ['name' => 'Google',                 'style' => 'font-brand-google'],
    ['name' => 'Meta',                   'style' => 'font-brand-meta'],
    ['name' => 'Stanford University',    'style' => 'font-brand-serif'],
    ['name' => 'IBM',                    'style' => 'font-brand-ibm'],
    ['name' => 'University of Michigan', 'style' => 'font-brand-academic'],
    ['name' => 'Yale University',        'style' => 'font-brand-serif'],
    ['name' => 'DeepLearning.AI',        'style' => 'font-brand-tech'],
    ['name' => 'Duke University',        'style' => 'font-brand-academic'],
    ['name' => 'Microsoft',              'style' => 'font-brand-meta'],
    ['name' => 'AWS',                    'style' => 'font-brand-ibm'],
];

$page_title = 'Coursera | Degrees, Certificates, & Free Online Courses';
require_once __DIR__ . '/includes/header.php';
?>

<main>
  <!-- 1. HERO SECTION (WHITE / SOFT BLUE SURFACE) -->
  <section class="hero-section">
    <div class="container hero-grid">
      <div>
        <span class="hero-eyebrow">World-Class Universities &amp; Industry Leaders</span>
        <h1 class="hero-title">Learn without limits</h1>
        <p class="hero-subtitle">
          Start, switch, or advance your career with online courses, Professional Certificates,
          and guided specializations from top universities and companies worldwide.
        </p>
        <div class="hero-actions">
          <?php if (is_logged_in()): ?>
            <a href="my_learning.php" class="btn btn-primary">Go to My Learning</a>
            <?php if (is_instructor()): ?>
              <a href="instructor.php" class="btn btn-outline">Open Instructor Studio</a>
            <?php endif; ?>
          <?php else: ?>
            <a href="signup.php" class="btn btn-primary">Join for Free</a>
            <a href="#catalogSection" class="btn btn-outline">Explore Courses</a>
          <?php endif; ?>
        </div>
        <div class="hero-trust-row">
          <span>&#10004; Flexible online schedules</span>
          <span>&#10004; Guided video lessons</span>
          <span>&#10004; Shareable certificates</span>
        </div>

        <!-- Popular Searches Quick Chips (Coursera Detail) -->
        <div class="quick-searches">
          <span>Popular:</span>
          <button type="button" class="quick-chip" data-search="Meta">Meta</button>
          <button type="button" class="quick-chip" data-search="Google">Google</button>
          <button type="button" class="quick-chip" data-search="Machine Learning">Machine Learning</button>
          <button type="button" class="quick-chip" data-search="Cybersecurity">Cybersecurity</button>
          <button type="button" class="quick-chip" data-search="PHP">PHP &amp; MySQL</button>
        </div>
      </div>

      <!-- HTML5 Multimedia Feature (<video> with native controls) -->
      <div class="hero-video-card">
        <video controls preload="metadata" poster="assets/images/course-web.svg">
          <source src="assets/media/sample-lecture.mp4" type="video/mp4">
          Your browser does not support HTML5 video playback.
        </video>
        <p class="hero-video-caption">
          <strong>Course Preview:</strong> Experience guided video lessons and real-time progress tracking.
        </p>
      </div>
    </div>
  </section>

  <!-- 2. EXTENDED COLLABORATORS MARQUEE SECTION WITH FANCY BRAND TYPOGRAPHY -->
  <section class="partners-marquee-section" aria-label="Partner Universities and Companies">
    <div class="container partners-header">
      <h2 class="partners-heading">We collaborate with <span>350+ leading universities and companies</span></h2>
      <p class="partners-subtext">Learn job-relevant skills directly from the world&apos;s most respected institutions.</p>
    </div>
    <div class="marquee-wrapper">
      <div class="marquee-track">
        <?php for ($loop = 0; $loop < 2; $loop++): ?>
          <?php foreach ($collaborators as $partner): ?>
            <span class="partner-chip <?php echo clean_output($partner['style']); ?>">
              <?php echo clean_output($partner['name']); ?>
            </span>
          <?php endforeach; ?>
        <?php endfor; ?>
      </div>
    </div>
  </section>

  <!-- 3. EXPLORE COURSE CATALOG (COOL GRAY SURFACE WITH CRISP CARDS) -->
  <section class="section-muted" id="catalogSection">
    <div class="container">
      <div class="section-header">
        <div>
          <h2 class="section-title">Explore Courses</h2>
          <p class="section-subtitle" id="courseCountLabel">
            <?php echo $total_courses . ($total_courses === 1 ? ' course found' : ' courses found'); ?>
          </p>
        </div>

        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
          <div class="input-with-icon" style="width:270px;">
            <span class="input-icon-left" aria-hidden="true">
              <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            </span>
            <input
              type="search"
              id="catalogSearchInput"
              class="form-control"
              placeholder="Search courses or partners..."
              value="<?php echo clean_output($initial_q); ?>"
              aria-label="Filter courses live"
            >
          </div>
          <select id="levelFilter" class="filter-select" aria-label="Filter by difficulty level">
            <option value="All" <?php echo $initial_level === 'All' ? 'selected' : ''; ?>>All Levels</option>
            <option value="Beginner" <?php echo $initial_level === 'Beginner' ? 'selected' : ''; ?>>Beginner</option>
            <option value="Intermediate" <?php echo $initial_level === 'Intermediate' ? 'selected' : ''; ?>>Intermediate</option>
            <option value="Advanced" <?php echo $initial_level === 'Advanced' ? 'selected' : ''; ?>>Advanced</option>
          </select>
        </div>
      </div>

      <!-- Category Filter Pills -->
      <div class="filter-bar">
        <div class="category-pills" role="group" aria-label="Course Categories">
          <button
            type="button"
            class="pill category-pill <?php echo $initial_category === 'All' ? 'active' : ''; ?>"
            data-category="All"
          >
            All Categories
          </button>
          <?php foreach ($categories as $cat): ?>
            <button
              type="button"
              class="pill category-pill <?php echo $initial_category === $cat ? 'active' : ''; ?>"
              data-category="<?php echo clean_output($cat); ?>"
            >
              <?php echo clean_output($cat); ?>
            </button>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Dynamic Course Cards Grid -->
      <div
        class="course-grid"
        id="courseGrid"
        data-initial-category="<?php echo clean_output($initial_category); ?>"
      >
        <?php if (empty($courses)): ?>
          <div class="empty-state">
            <h3>No courses found</h3>
            <p>Try clearing your filters or create a new course in the Instructor Studio.</p>
          </div>
        <?php else: ?>
          <?php foreach ($courses as $course): ?>
            <article class="course-card">
              <a href="course.php?id=<?php echo (int) $course['id']; ?>" class="course-thumb-wrap">
                <img
                  src="<?php echo clean_output($course['thumbnail']); ?>?v=2"
                  alt="<?php echo clean_output($course['title']); ?>"
                  class="course-thumb"
                  width="600"
                  height="340"
                  loading="lazy"
                  decoding="async"
                >
                <span class="course-price-badge"><?php echo clean_output(format_price($course['price'])); ?></span>
              </a>

              <div class="course-body">
                <div class="partner-row">
                  <span class="partner-monogram"><?php echo clean_output(strtoupper(substr(trim($course['partner_name']), 0, 1))); ?></span>
                  <div class="course-partner" style="margin-bottom:0;"><?php echo clean_output($course['partner_name']); ?></div>
                </div>
                <h3 class="course-title">
                  <a href="course.php?id=<?php echo (int) $course['id']; ?>">
                    <?php echo clean_output($course['title']); ?>
                  </a>
                </h3>
                <p style="font-size:13px;color:var(--text-muted);margin:0 0 12px;">
                  <?php echo clean_output($course['category']); ?> &middot;
                  <?php echo clean_output($course['level']); ?> &middot;
                  <?php echo clean_output($course['duration']); ?>
                </p>

                <div class="course-meta">
                  <span class="rating-stars">
                    &#9733; <?php echo $course['review_count'] > 0 ? number_format((float) $course['avg_rating'], 1) : 'New'; ?>
                    <small style="color:var(--text-muted);font-weight:400;">(<?php echo (int) $course['review_count']; ?>)</small>
                  </span>
                  <a href="course.php?id=<?php echo (int) $course['id']; ?>" class="btn btn-outline btn-sm">View Course</a>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- Dynamic Pagination Controls -->
      <nav class="pagination-bar" id="coursePagination" aria-label="Course catalog pages">
        <?php if ($total_pages > 1): ?>
          <?php for ($p = 1; $p <= $total_pages; $p++): ?>
            <button
              type="button"
              class="page-btn <?php echo $p === $current_page_num ? 'active' : ''; ?>"
              data-page="<?php echo $p; ?>"
            >
              <?php echo $p; ?>
            </button>
          <?php endfor; ?>
        <?php endif; ?>
      </nav>
    </div>
  </section>

  <!-- 4. LEARNER OUTCOMES BAND (HIGH CONTRAST DARK GRAY / BLACK) -->
  <section class="section-contrast">
    <div class="container">
      <div style="text-align:center;max-width:680px;margin:0 auto;">
        <h2 class="section-title">Learner outcomes on Coursera</h2>
        <p class="section-subtitle">
          Built for real skill mastery with structured video lessons, automated progress tracking, and instructor-led courses.
        </p>
      </div>

      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-number">87%</div>
          <p class="stat-label">Learners report career benefits like promotions, raises, or new roles</p>
        </div>
        <div class="stat-card">
          <div class="stat-number">350+</div>
          <p class="stat-label">World-class university and industry partners</p>
        </div>
        <div class="stat-card">
          <div class="stat-number">100%</div>
          <p class="stat-label">Online, self-paced courses with guided video milestones</p>
        </div>
        <div class="stat-card">
          <div class="stat-number">24/7</div>
          <p class="stat-label">Learn anywhere, anytime with verified certificates</p>
        </div>
      </div>
    </div>
  </section>

  <!-- 5. INVEST IN YOUR CAREER (COURSERA HIGHLIGHTS SECTION) -->
  <section class="section">
    <div class="container">
      <div style="text-align:center;max-width:660px;margin:0 auto;">
        <h2 class="section-title">Invest in your career</h2>
        <p class="section-subtitle">
          Build practical skills with guided lectures, real projects, and credentials from industry leaders.
        </p>
      </div>

      <div class="features-grid">
        <article class="feature-card">
          <div class="feature-icon" aria-hidden="true">
            <svg class="icon-md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="23 7 16 12 23 17 23 7"></polygon><rect x="1" y="5" width="15" height="14" rx="2" ry="2"></rect></svg>
          </div>
          <h3>Learn at your own pace</h3>
          <p>Enjoy flexible schedules with structured video lessons that automatically track your progress toward completion.</p>
        </article>

        <article class="feature-card">
          <div class="feature-icon" aria-hidden="true">
            <svg class="icon-md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><polyline points="9 12 11 14 15 10"></polyline></svg>
          </div>
          <h3>Earn valuable credentials</h3>
          <p>Complete courses to unlock verified completion certificates and showcase new skills to employers.</p>
        </article>

        <article class="feature-card">
          <div class="feature-icon" aria-hidden="true">
            <svg class="icon-md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"></path><path d="M6 12v5c3 3 9 3 12 0v-5"></path></svg>
          </div>
          <h3>Learn from the best</h3>
          <p>Take courses crafted by top university professors and leading instructors from Google, Meta, IBM, and Stanford.</p>
        </article>
      </div>
    </div>
  </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
