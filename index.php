<?php
/**
 * ============================================================================
 * index.php
 * Coursera Clone Homepage — 7-Photo Hero Slideshow & Full Coursera Experience
 * ============================================================================
 * Sections included (100% real online photography, zero external libraries):
 *   1. 7-Slide Photographic Hero Carousel with minimal punchy headings (no video)
 *   2. 350+ University & Industry Collaborators Marquee
 *   3. Launch a New Career — Role-Based Career Academies (Real workplace photos)
 *   4. Explore Courses & Professional Certificates (AJAX Search, Wishlist, Skeletons, Pagination)
 *   5. Earn a Recognized University Degree (Real university campus photos)
 *   6. Coursera Plus & Subscription Plans (Interactive Monthly/Annual toggle -> Payment Gateway)
 *   7. Learner Outcomes Split Showcase (High-contrast stats + campus photography)
 *   8. From the Coursera Community — Real Learner Stories (Portrait photography)
 *   9. Coursera for Business & Campus Enterprise Split Banner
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

// Fetch user's wishlisted course IDs (if logged in)
$wishlisted_ids = [];
if (is_logged_in()) {
    $w_stmt = $pdo->prepare('SELECT course_id FROM wishlists WHERE user_id = ?');
    $w_stmt->execute([(int) $_SESSION['user_id']]);
    $wishlisted_ids = array_map('intval', $w_stmt->fetchAll(PDO::FETCH_COLUMN));
}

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
$total_courses    = (int) $count_stmt->fetchColumn();
$total_pages      = max(1, (int) ceil($total_courses / $per_page));
$current_page_num = min($current_page_num, $total_pages);
$offset           = ($current_page_num - 1) * $per_page;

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

// 7 Real Online Photographs for the Hero Slideshow (Minimal, crisp heading text per slide)
$hero_slides = [
    [
        'tag'      => 'COURSERA GLOBAL LEARNING',
        'heading'  => 'Learn without limits',
        'sub'      => 'World-class courses from top universities.',
        'cta_text' => is_logged_in() ? 'Continue Learning' : 'Join for Free',
        'cta_link' => is_logged_in() ? 'my_learning.php' : 'signup.php',
        'photo'    => 'https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=1600&q=85',
    ],
    [
        'tag'      => 'COURSERA PLUS',
        'heading'  => 'Unlimited access. One plan.',
        'sub'      => '7,000+ courses and certificates unlocked.',
        'cta_text' => 'Start Coursera Plus',
        'cta_link' => 'pricing.php',
        'photo'    => 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=1600&q=85',
    ],
    [
        'tag'      => 'ARTIFICIAL INTELLIGENCE',
        'heading'  => 'Lead the AI revolution',
        'sub'      => 'Specializations by Stanford & DeepLearning.AI.',
        'cta_text' => 'Explore AI Courses',
        'cta_link' => 'index.php?category=Artificial+Intelligence#catalogSection',
        'photo'    => 'https://images.unsplash.com/photo-1531482615713-2afd69097998?auto=format&fit=crop&w=1600&q=85',
    ],
    [
        'tag'      => 'PROFESSIONAL CERTIFICATES',
        'heading'  => 'Job-ready in 6 months',
        'sub'      => 'Career credentials from Google, Meta & IBM.',
        'cta_text' => 'View Career Paths',
        'cta_link' => '#careerSection',
        'photo'    => 'https://images.unsplash.com/photo-1573164713988-8665fc963095?auto=format&fit=crop&w=1600&q=85',
    ],
    [
        'tag'      => 'ONLINE DEGREES',
        'heading'  => 'Earn a top university degree',
        'sub'      => '100% online Master’s & Bachelor’s programs.',
        'cta_text' => 'Discover Degrees',
        'cta_link' => '#degreesSection',
        'photo'    => 'https://images.unsplash.com/photo-1541339907198-e08756dedf3f?auto=format&fit=crop&w=1600&q=85',
    ],
    [
        'tag'      => 'DATA & CLOUD',
        'heading'  => 'Master data & cloud systems',
        'sub'      => 'Hands-on labs in SQL, AWS & analytics.',
        'cta_text' => 'Browse Data Science',
        'cta_link' => 'index.php?category=Data+Science#catalogSection',
        'photo'    => 'https://images.unsplash.com/photo-1504384308090-c894fdcc538d?auto=format&fit=crop&w=1600&q=85',
    ],
    [
        'tag'      => 'COURSERA FOR TEAMS',
        'heading'  => 'Transform your workforce',
        'sub'      => 'Upskill teams with verified skill academies.',
        'cta_text' => 'Coursera for Teams',
        'cta_link' => 'checkout.php?plan=teams_annual',
        'photo'    => 'https://images.unsplash.com/photo-1552664730-d307ca884978?auto=format&fit=crop&w=1600&q=85',
    ],
];

// Collaborators with custom typographic styles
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

// Role-Based Career Academies (Real Workplace Photography)
$career_roles = [
    [
        'role'     => 'Front-End Developer',
        'partner'  => 'Meta Professional Certificate',
        'salary'   => '$92,400',
        'openings' => '34,200+ jobs open',
        'skills'   => 'HTML5, CSS3, JavaScript, Responsive UI',
        'category' => 'Web Development',
        'photo'    => 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?auto=format&fit=crop&w=700&q=80',
    ],
    [
        'role'     => 'Data Analyst',
        'partner'  => 'Google Professional Certificate',
        'salary'   => '$86,900',
        'openings' => '48,500+ jobs open',
        'skills'   => 'SQL, Data Cleaning, Dashboards, Analytics',
        'category' => 'Data Science',
        'photo'    => 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&w=700&q=80',
    ],
    [
        'role'     => 'AI & ML Engineer',
        'partner'  => 'Stanford & DeepLearning.AI',
        'salary'   => '$138,000',
        'openings' => '29,800+ jobs open',
        'skills'   => 'Supervised AI, Neural Networks, LLMs',
        'category' => 'Artificial Intelligence',
        'photo'    => 'https://images.unsplash.com/photo-1581091226825-a6a2a5aee158?auto=format&fit=crop&w=700&q=80',
    ],
    [
        'role'     => 'Cybersecurity Analyst',
        'partner'  => 'IBM Professional Certificate',
        'salary'   => '$104,500',
        'openings' => '41,100+ jobs open',
        'skills'   => 'Threat Defense, Auth Security, OWASP',
        'category' => 'Cybersecurity',
        'photo'    => 'https://images.unsplash.com/photo-1563986768609-322da13575f3?auto=format&fit=crop&w=700&q=80',
    ],
];

// Accredited Online University Degrees (Real University Campus Photography)
$degree_programs = [
    [
        'university' => 'Stanford University',
        'degree'     => 'Master of Science in Artificial Intelligence',
        'tuition'    => '100% Online · 24 Months',
        'deadline'   => 'Applications open for Fall Cohort',
        'photo'      => 'https://images.unsplash.com/photo-1562774053-701939374585?auto=format&fit=crop&w=700&q=80',
        'course_id'  => 3,
    ],
    [
        'university' => 'University of Michigan',
        'degree'     => 'Master of Applied Data & Web Engineering',
        'tuition'    => '100% Online · 18–24 Months',
        'deadline'   => 'No GRE required · Financial aid eligible',
        'photo'      => 'https://images.unsplash.com/photo-1541339907198-e08756dedf3f?auto=format&fit=crop&w=700&q=80',
        'course_id'  => 5,
    ],
    [
        'university' => 'Yale University',
        'degree'     => 'Executive Master of Global Financial Strategy',
        'tuition'    => '100% Online · 20 Months',
        'deadline'   => 'Live faculty seminars included',
        'photo'      => 'https://images.unsplash.com/photo-1498243691581-b145c3f54a5a?auto=format&fit=crop&w=700&q=80',
        'course_id'  => 6,
    ],
    [
        'university' => 'University of Illinois',
        'degree'     => 'Master of Computer Science in Cloud Systems',
        'tuition'    => '100% Online · 12–36 Months',
        'deadline'   => 'Pay-per-credit flexible tuition',
        'photo'      => 'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&w=700&q=80',
        'course_id'  => 8,
    ],
];

// Real Learner Community Testimonials (Real Portrait Photography)
$community_stories = [
    [
        'name'     => 'Elena Rodriguez',
        'location' => 'Madrid, Spain',
        'role'     => 'Software Engineer at Fintech Lab',
        'quote'    => 'Earning my Meta Front-End Professional Certificate on Coursera gave me a portfolio of real projects. Within two months of finishing, I landed my first full-time engineering role.',
        'photo'    => 'https://images.unsplash.com/photo-1580489944761-15a19d654956?auto=format&fit=crop&w=260&q=80',
    ],
    [
        'name'     => 'Marcus Vance',
        'location' => 'Chicago, United States',
        'role'     => 'Senior Data Analyst',
        'quote'    => 'Coursera Plus let me stack Google Data Analytics with Stanford Machine Learning under one subscription. The structured video milestones kept me consistent every evening after work.',
        'photo'    => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=260&q=80',
    ],
    [
        'name'     => 'Amina Al-Mansoor',
        'location' => 'Dubai, UAE',
        'role'     => 'Cloud Security Lead',
        'quote'    => 'From IBM Cybersecurity fundamentals to AWS Cloud Architecture, having verified certificates directly shareable with recruiters completely transformed my career trajectory.',
        'photo'    => 'https://images.unsplash.com/photo-1573497019940-1c28c88b4f3e?auto=format&fit=crop&w=260&q=80',
    ],
];

$page_title = 'Coursera | Degrees, Certificates, & Free Online Courses';
require_once __DIR__ . '/includes/header.php';
?>

<main>
  <!-- ========================================================================
       1. 7-PHOTO FULL-WIDTH HERO SLIDESHOW (Minimal Text, Zero Video in Hero)
       ======================================================================== -->
  <section class="hero-slideshow" id="heroSlideshow" aria-label="Featured programs slideshow">
    <div class="hero-slides-track">
      <?php foreach ($hero_slides as $idx => $slide): ?>
        <div
          class="hero-slide <?php echo $idx === 0 ? 'active' : ''; ?>"
          data-slide-index="<?php echo $idx; ?>"
          aria-hidden="<?php echo $idx === 0 ? 'false' : 'true'; ?>"
        >
          <img
            src="<?php echo clean_output($slide['photo']); ?>"
            alt="<?php echo clean_output($slide['heading']); ?>"
            class="hero-slide-img"
            <?php echo $idx === 0 ? 'fetchpriority="high"' : 'loading="lazy"'; ?>
          >
          <div class="hero-slide-overlay"></div>
          <div class="container hero-slide-content">
            <div class="hero-caption-box">
              <span class="hero-slide-tag"><?php echo clean_output($slide['tag']); ?></span>
              <h1 class="hero-slide-heading"><?php echo clean_output($slide['heading']); ?></h1>
              <p class="hero-slide-sub"><?php echo clean_output($slide['sub']); ?></p>
              <div class="hero-slide-actions">
                <a href="<?php echo clean_output($slide['cta_link']); ?>" class="btn btn-primary hero-cta-btn">
                  <?php echo clean_output($slide['cta_text']); ?>
                </a>
                <a href="pricing.php" class="btn hero-ghost-btn">Try Coursera Plus</a>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Previous / Next Carousel Arrows -->
    <button type="button" class="hero-nav-btn hero-prev" id="heroPrevBtn" aria-label="Previous slide">&#10094;</button>
    <button type="button" class="hero-nav-btn hero-next" id="heroNextBtn" aria-label="Next slide">&#10095;</button>

    <!-- 7 Interactive Slide Indicator Bars -->
    <div class="hero-dots" id="heroDots" role="tablist" aria-label="Slideshow navigation">
      <?php foreach ($hero_slides as $idx => $slide): ?>
        <button
          type="button"
          class="hero-dot <?php echo $idx === 0 ? 'active' : ''; ?>"
          data-slide-to="<?php echo $idx; ?>"
          aria-label="Go to slide <?php echo $idx + 1; ?>"
        ></button>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- ========================================================================
       2. 350+ UNIVERSITY & INDUSTRY COLLABORATORS MARQUEE
       ======================================================================== -->
  <section class="partners-marquee-section" aria-label="Partner Universities and Companies">
    <div class="container partners-header">
      <h2 class="partners-heading">We collaborate with <span>350+ leading universities and companies</span></h2>
      <p class="partners-subtext">Earn industry-recognized credentials from the world&apos;s most respected institutions.</p>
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

  <!-- ========================================================================
       3. LAUNCH A NEW CAREER — ROLE-BASED CAREER ACADEMIES (Real Photography)
       ======================================================================== -->
  <section class="section" id="careerSection">
    <div class="container">
      <div class="section-header">
        <div>
          <span class="section-kicker">CAREER ACADEMIES</span>
          <h2 class="section-title">Choose your role and launch a new career</h2>
          <p class="section-subtitle">Gain the in-demand skills employers are hiring for right now — no prior experience required.</p>
        </div>
        <a href="#catalogSection" class="btn btn-outline btn-sm">Explore All Roles</a>
      </div>

      <div class="role-grid">
        <?php foreach ($career_roles as $cr): ?>
          <article class="role-card">
            <div class="img-skeleton-wrap role-photo-wrap">
              <img
                src="<?php echo clean_output($cr['photo']); ?>"
                alt="<?php echo clean_output($cr['role']); ?>"
                class="role-photo lazy-fade-img"
                loading="lazy"
                decoding="async"
              >
            </div>
            <div class="role-card-body">
              <div class="role-partner-tag"><?php echo clean_output($cr['partner']); ?></div>
              <h3><?php echo clean_output($cr['role']); ?></h3>
              <p class="role-skills"><?php echo clean_output($cr['skills']); ?></p>
              <div class="role-salary-box">
                <div>
                  <span class="role-stat-label">Median Salary</span>
                  <strong><?php echo clean_output($cr['salary']); ?></strong>
                </div>
                <div>
                  <span class="role-stat-label">Demand</span>
                  <strong><?php echo clean_output($cr['openings']); ?></strong>
                </div>
              </div>
              <a href="index.php?category=<?php echo urlencode($cr['category']); ?>#catalogSection" class="btn btn-outline btn-sm btn-block">
                Explore <?php echo clean_output($cr['role']); ?> Path &rarr;
              </a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ========================================================================
       4. EXPLORE COURSES & PROFESSIONAL CERTIFICATES CATALOG (AJAX + Wishlist)
       ======================================================================== -->
  <section class="section-muted" id="catalogSection">
    <div class="container">
      <div class="section-header">
        <div>
          <span class="section-kicker">7,000+ LEARNING PROGRAMS</span>
          <h2 class="section-title">Most Popular Certificates &amp; Specializations</h2>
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

      <!-- Popular Search Quick Chips -->
      <div class="quick-searches" style="margin-top:0;margin-bottom:16px;">
        <span>Trending searches:</span>
        <button type="button" class="quick-chip" data-search="Google">Google</button>
        <button type="button" class="quick-chip" data-search="Meta">Meta</button>
        <button type="button" class="quick-chip" data-search="Generative AI">Generative AI</button>
        <button type="button" class="quick-chip" data-search="AWS">AWS Cloud</button>
        <button type="button" class="quick-chip" data-search="Cybersecurity">Cybersecurity</button>
        <button type="button" class="quick-chip" data-search="PHP">Full-Stack PHP</button>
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
            <?php
              $photo_url  = resolve_course_image($course['thumbnail']);
              $is_saved   = in_array((int) $course['id'], $wishlisted_ids, true);
              $cred_type  = ((float) $course['price'] >= 45) ? 'SPECIALIZATION' : 'PROFESSIONAL CERTIFICATE';
            ?>
            <article class="course-card">
              <div class="course-thumb-wrap img-skeleton-wrap">
                <a href="course.php?id=<?php echo (int) $course['id']; ?>" class="course-thumb-link">
                  <img
                    src="<?php echo clean_output($photo_url); ?>"
                    alt="<?php echo clean_output($course['title']); ?>"
                    class="course-thumb lazy-fade-img"
                    width="600"
                    height="340"
                    loading="lazy"
                    decoding="async"
                  >
                </a>
                <span class="course-price-badge"><?php echo clean_output(format_price($course['price'])); ?></span>
                <button
                  type="button"
                  class="wishlist-heart-btn <?php echo $is_saved ? 'saved' : ''; ?>"
                  data-course-id="<?php echo (int) $course['id']; ?>"
                  aria-label="Save course to wishlist"
                  title="<?php echo $is_saved ? 'Saved in Wishlist' : 'Save to Wishlist'; ?>"
                >
                  <?php echo $is_saved ? '&#9829;' : '&#9825;'; ?>
                </button>
              </div>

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
                <p style="font-size:13px;color:var(--text-muted);margin:0 0 8px;">
                  <?php echo clean_output($course['category']); ?> &middot;
                  <?php echo clean_output($course['level']); ?> &middot;
                  <?php echo clean_output($course['duration']); ?>
                </p>
                <div class="course-cred-label"><?php echo clean_output($cred_type); ?></div>

                <div class="course-meta">
                  <span class="rating-stars">
                    &#9733; <?php echo $course['review_count'] > 0 ? number_format((float) $course['avg_rating'], 1) : '4.8'; ?>
                    <small style="color:var(--text-muted);font-weight:400;">(<?php echo max(1, (int) $course['review_count']); ?>)</small>
                  </span>
                  <a href="course.php?id=<?php echo (int) $course['id']; ?>" class="btn btn-outline btn-sm">View Program</a>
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

  <!-- ========================================================================
       5. EARN A RECOGNIZED UNIVERSITY DEGREE (Real Campus Photography)
       ======================================================================== -->
  <section class="section" id="degreesSection">
    <div class="container">
      <div class="section-header">
        <div>
          <span class="section-kicker">100% ONLINE DEGREES</span>
          <h2 class="section-title">Get a head start on an accredited university degree</h2>
          <p class="section-subtitle">Breakthrough pricing on 100% online Bachelor&apos;s and Master&apos;s degrees designed for working adults.</p>
        </div>
        <a href="pricing.php" class="btn btn-outline btn-sm">Compare Tuition &amp; Plans</a>
      </div>

      <div class="role-grid">
        <?php foreach ($degree_programs as $deg): ?>
          <article class="degree-card">
            <div class="img-skeleton-wrap degree-photo-wrap">
              <img
                src="<?php echo clean_output($deg['photo']); ?>"
                alt="<?php echo clean_output($deg['university']); ?>"
                class="degree-photo lazy-fade-img"
                loading="lazy"
                decoding="async"
              >
              <span class="degree-online-pill">100% ONLINE</span>
            </div>
            <div class="degree-card-body">
              <div class="degree-univ"><?php echo clean_output($deg['university']); ?></div>
              <h3><?php echo clean_output($deg['degree']); ?></h3>
              <p class="degree-meta"><?php echo clean_output($deg['tuition']); ?></p>
              <p class="degree-deadline">&#10004; <?php echo clean_output($deg['deadline']); ?></p>
              <a href="course.php?id=<?php echo (int) $deg['course_id']; ?>" class="degree-link">View Curriculum &amp; Admissions &rarr;</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ========================================================================
       6. COURSERA PLUS & SUBSCRIPTION PLANS (Interactive Billing Toggle)
       ======================================================================== -->
  <section class="section-muted" id="plansSection">
    <div class="container">
      <div style="text-align:center;max-width:680px;margin:0 auto 28px;">
        <span class="section-kicker">FLEXIBLE PRICING &amp; SUBSCRIPTIONS</span>
        <h2 class="section-title">Choose the plan that fits your career goals</h2>
        <p class="section-subtitle">Pay for a single certificate program or unlock unlimited access to 7,000+ courses with Coursera Plus.</p>

        <!-- Monthly / Annual Interactive Switch -->
        <div class="billing-toggle-wrap" id="homeBillingToggle">
          <button type="button" class="billing-tab active" data-cycle="monthly">Monthly Billing</button>
          <button type="button" class="billing-tab" data-cycle="annual">Annual Billing <span class="save-pill">Save $309</span></button>
        </div>
      </div>

      <div class="pricing-grid">
        <!-- Tier 1: Single Learning Program -->
        <article class="pricing-card">
          <div class="pricing-tier-name">Single Learning Program</div>
          <p class="pricing-tier-desc">Learn a single topic or skill and earn a shareable course credential.</p>
          <div class="pricing-amount">$29 &ndash; $59 <small>/ course</small></div>
          <p class="pricing-subnote">One-time payment via Card, PayPal, or Mobile Wallet</p>
          <a href="#catalogSection" class="btn btn-outline btn-block">Browse Individual Courses</a>
          <ul class="pricing-features">
            <li>&#10004; Lifetime access to purchased course lectures</li>
            <li>&#10004; Verified shareable completion certificate</li>
            <li>&#10004; Timestamped personal lecture notes</li>
            <li>&#10004; Promo &amp; financial aid codes accepted</li>
          </ul>
        </article>

        <!-- Tier 2: Coursera Plus (Highlighted) -->
        <article class="pricing-card featured">
          <div class="pricing-popular-ribbon">MOST POPULAR &middot; COURSERA PLUS</div>
          <div class="pricing-tier-name" id="plusCardTitle">Coursera Plus Monthly</div>
          <p class="pricing-tier-desc">Complete multiple courses and earn credentials across 170+ leading partners.</p>
          <div class="pricing-amount">
            <span id="plusCardPrice">$59</span>
            <small id="plusCardCycle">/ month</small>
          </div>
          <p class="pricing-subnote" id="plusCardSubnote">Cancel anytime &middot; Instant unlimited catalog unlock</p>
          <a href="checkout.php?plan=plus_monthly" id="plusCardCta" class="btn btn-primary btn-block">
            Start Coursera Plus
          </a>
          <ul class="pricing-features">
            <li>&#10004; Unlimited access to 7,000+ paid courses &amp; certificates</li>
            <li>&#10004; 1-click $0 enrollment on every paid catalog course</li>
            <li>&#10004; Earn unlimited verified completion certificates</li>
            <li>&#10004; Includes Google, Meta, IBM &amp; DeepLearning.AI programs</li>
          </ul>
        </article>

        <!-- Tier 3: Coursera for Teams -->
        <article class="pricing-card">
          <div class="pricing-tier-name">Coursera for Teams</div>
          <p class="pricing-tier-desc">For organizations upskilling 5 to 125 employees in AI, Data, Tech &amp; Leadership.</p>
          <div class="pricing-amount">$319 <small>/ user / year</small></div>
          <p class="pricing-subnote">Includes Enterprise Invoice &amp; Analytics Receipt</p>
          <a href="checkout.php?plan=teams_annual" class="btn btn-outline btn-block">Get Coursera for Teams</a>
          <ul class="pricing-features">
            <li>&#10004; Everything in Coursera Plus Annual included</li>
            <li>&#10004; Role-based Data, Tech &amp; Finance Academies</li>
            <li>&#10004; Official corporate payment gateway receipt</li>
            <li>&#10004; 14-day money-back enterprise guarantee</li>
          </ul>
        </article>
      </div>
    </div>
  </section>

  <!-- ========================================================================
       7. LEARNER OUTCOMES SPLIT SHOWCASE (Dark Contrast + Real Campus Photo)
       ======================================================================== -->
  <section class="section-contrast">
    <div class="container outcomes-split-grid">
      <div class="outcomes-photo-collage img-skeleton-wrap">
        <img
          src="https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&w=950&q=85"
          alt="University learners collaborating on laptops"
          class="outcomes-main-photo lazy-fade-img"
          loading="lazy"
          decoding="async"
        >
      </div>

      <div>
        <span class="section-kicker" style="color:#60A5FA;">PROVEN CAREER IMPACT</span>
        <h2 class="section-title" style="margin-bottom:14px;">Learner outcomes on Coursera</h2>
        <p class="section-subtitle" style="margin-bottom:26px;">
          <strong>87% of people learning</strong> for professional development report career benefits including getting a promotion, a raise, or starting a new career.
        </p>

        <div class="stats-grid-2x2">
          <div class="stat-card">
            <div class="stat-number">148M+</div>
            <p class="stat-label">Registered global learners building job-ready skills</p>
          </div>
          <div class="stat-card">
            <div class="stat-number">350+</div>
            <p class="stat-label">Top university and Fortune 500 industry partners</p>
          </div>
          <div class="stat-card">
            <div class="stat-number">7,000+</div>
            <p class="stat-label">Guided courses, specializations &amp; degrees</p>
          </div>
          <div class="stat-card">
            <div class="stat-number">87%</div>
            <p class="stat-label">Report measurable career advancement within 6 months</p>
          </div>
        </div>

        <div style="margin-top:24px;display:flex;gap:12px;flex-wrap:wrap;">
          <a href="signup.php" class="btn btn-primary">Join for Free</a>
          <a href="pricing.php" class="btn hero-ghost-btn">Compare Plans</a>
        </div>
      </div>
    </div>
  </section>

  <!-- ========================================================================
       8. FROM THE COURSERA COMMUNITY — REAL LEARNER STORIES (Portrait Photos)
       ======================================================================== -->
  <section class="section">
    <div class="container">
      <div style="text-align:center;max-width:660px;margin:0 auto 32px;">
        <span class="section-kicker">148+ MILLION LEARNERS</span>
        <h2 class="section-title">From the Coursera community</h2>
        <p class="section-subtitle">Real learners around the world who advanced their careers with online credentials.</p>
      </div>

      <div class="features-grid">
        <?php foreach ($community_stories as $story): ?>
          <article class="story-card">
            <div class="story-author">
              <img
                src="<?php echo clean_output($story['photo']); ?>"
                alt="<?php echo clean_output($story['name']); ?>"
                class="story-avatar lazy-fade-img"
                loading="lazy"
                decoding="async"
              >
              <div>
                <strong><?php echo clean_output($story['name']); ?></strong>
                <div class="story-role"><?php echo clean_output($story['role']); ?></div>
                <div class="story-loc"><?php echo clean_output($story['location']); ?></div>
              </div>
            </div>
            <p class="story-quote">&ldquo;<?php echo clean_output($story['quote']); ?>&rdquo;</p>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ========================================================================
       9. COURSERA FOR BUSINESS & CAMPUS ENTERPRISE BANNER (Real Team Photo)
       ======================================================================== -->
  <section class="section-muted" id="enterpriseSection">
    <div class="container">
      <div class="enterprise-banner-card">
        <div class="enterprise-copy">
          <span class="section-kicker">COURSERA FOR BUSINESS &amp; CAMPUS</span>
          <h2>Drive innovation across your organization</h2>
          <p>
            Empower teams and university campuses with curated Generative AI, Data Science, Cloud, and Cybersecurity Academies — backed by verified skill tracking and instant team checkout.
          </p>
          <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:20px;">
            <a href="checkout.php?plan=teams_annual" class="btn btn-primary">Enroll Your Team</a>
            <a href="pricing.php" class="btn btn-outline">View All Plans</a>
          </div>
        </div>
        <div class="enterprise-photo-box img-skeleton-wrap">
          <img
            src="https://images.unsplash.com/photo-1522071820081-009f0129c71c?auto=format&fit=crop&w=950&q=85"
            alt="Enterprise engineering team collaborating"
            class="enterprise-photo lazy-fade-img"
            loading="lazy"
            decoding="async"
          >
        </div>
      </div>
    </div>
  </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
