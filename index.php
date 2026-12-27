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
require_once __DIR__ . '/includes/search_engine.php';

start_secure_session();
$pdo = get_db_connection();

// Read initial filter, sort & pagination parameters
$initial_q          = trim($_GET['q'] ?? '');
$initial_category   = trim($_GET['category'] ?? 'All');
$initial_level      = trim($_GET['level'] ?? 'All');
$initial_price_type = trim($_GET['price_type'] ?? 'all');
$initial_sort       = trim($_GET['sort'] ?? 'relevance');
$initial_exact      = !empty($_GET['exact']);
$current_page_num   = max(1, (int) ($_GET['page'] ?? 1));
$per_page           = 6;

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

// Run smart fuzzy search (supports typos, sorting, price filters & no-match fallbacks)
$search_result      = search_courses_smart($pdo, [
    'q'          => $initial_q,
    'category'   => $initial_category,
    'level'      => $initial_level,
    'price_type' => $initial_price_type,
    'sort'       => $initial_sort,
    'page'       => $current_page_num,
    'per_page'   => $per_page,
    'exact_only' => $initial_exact,
]);
$courses            = $search_result['courses'];
$total_courses      = $search_result['total_count'];
$total_pages        = $search_result['total_pages'];
$current_page_num   = $search_result['page'];
$suggested_courses  = $search_result['suggested_courses'];
$suggested_keywords = $search_result['suggested_keywords'];

// 7 Real Online Photographs for the Hero Slideshow (Stylish Tech/Course Taglines Overlaid Directly on Photo)
$hero_slides = [
    [
        'tag'      => 'GLOBAL TECH & UNIVERSITY LEARNING',
        'heading'  => 'Learn without limits.',
        'sub'      => 'Master AI, Cloud, Data & Software Engineering from Stanford, Google, and Meta.',
        'meta'     => '7,000+ Guided Programs · Shareable Verified Certificates',
        'cta_text' => is_logged_in() ? 'Continue Learning' : 'Join for Free',
        'cta_link' => is_logged_in() ? 'my_learning.php' : 'signup.php',
        'photo'    => 'https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=1600&q=85',
    ],
    [
        'tag'      => 'GENERATIVE AI & MACHINE LEARNING',
        'heading'  => 'Build the future with Applied AI.',
        'sub'      => 'Hands-on Neural Networks, LLMs & Deep Learning taught by Stanford pioneers.',
        'meta'     => 'Stanford University · DeepLearning.AI Specialization',
        'cta_text' => 'Explore AI Programs',
        'cta_link' => 'index.php?category=Artificial+Intelligence#catalogSection',
        'photo'    => 'https://images.unsplash.com/photo-1531482615713-2afd69097998?auto=format&fit=crop&w=1600&q=85',
    ],
    [
        'tag'      => 'COURSERA PLUS ALL-ACCESS',
        'heading'  => 'One subscription. Unlimited skills.',
        'sub'      => 'Unlock 7,000+ paid courses, specializations & career certificates with zero limits.',
        'meta'     => 'Save $309 on Annual · Cancel Anytime',
        'cta_text' => 'Unlock Coursera Plus',
        'cta_link' => 'pricing.php',
        'photo'    => 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=1600&q=85',
    ],
    [
        'tag'      => 'FULL-STACK SOFTWARE ENGINEERING',
        'heading'  => 'Launch your developer career.',
        'sub'      => 'Go from beginner to job-ready in modern Front-End, PHP, SQL & Cloud Architecture.',
        'meta'     => 'Meta & University of Michigan Professional Tracks',
        'cta_text' => 'View Coding Tracks',
        'cta_link' => 'index.php?category=Web+Development#catalogSection',
        'photo'    => 'https://images.unsplash.com/photo-1573164713988-8665fc963095?auto=format&fit=crop&w=1600&q=85',
    ],
    [
        'tag'      => 'ACCREDITED ONLINE DEGREES',
        'heading'  => 'Earn an elite university degree.',
        'sub'      => '100% online Master’s & Executive programs designed for ambitious working professionals.',
        'meta'     => 'Stanford · Michigan · Yale · Illinois',
        'cta_text' => 'Explore Degrees',
        'cta_link' => '#degreesSection',
        'photo'    => 'https://images.unsplash.com/photo-1541339907198-e08756dedf3f?auto=format&fit=crop&w=1600&q=85',
    ],
    [
        'tag'      => 'DATA SCIENCE & CLOUD COMPUTING',
        'heading'  => 'Turn complex data into impact.',
        'sub'      => 'Master SQL analytics, executive dashboards, and resilient AWS cloud infrastructure.',
        'meta'     => 'Google Data Analytics · AWS Solutions Architect',
        'cta_text' => 'Browse Data & Cloud',
        'cta_link' => 'index.php?category=Data+Science#catalogSection',
        'photo'    => 'https://images.unsplash.com/photo-1504384308090-c894fdcc538d?auto=format&fit=crop&w=1600&q=85',
    ],
    [
        'tag'      => 'CYBERSECURITY & ENTERPRISE TEAMS',
        'heading'  => 'Defend systems. Empower teams.',
        'sub'      => 'Upskill engineers in cybersecurity defense, secure authentication, and cloud governance.',
        'meta'     => 'IBM Security Academy · Coursera for Teams',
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

// Role-Based Career Academies — 3 Wide Coursera Cards (Matching Certificates & Degrees Grid)
$career_roles = [
    [
        'role'       => 'Full-Stack & Front-End Engineer',
        'partner'    => 'Meta & University of Michigan',
        'credential' => 'PROFESSIONAL CERTIFICATE TRACK',
        'salary'     => '$98,400',
        'openings'   => '42,600+ openings',
        'duration'   => '6 Months · Beginner Friendly',
        'skills'     => 'HTML5 · CSS3 · JavaScript · PHP 8 · MySQL',
        'desc'       => 'Architect responsive web applications, interactive UIs, and secure database-backed backends.',
        'category'   => 'Web Development',
        'photo'      => 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?auto=format&fit=crop&w=900&q=80',
    ],
    [
        'role'       => 'Data Scientist & Business Analyst',
        'partner'    => 'Google & AWS Cloud Academy',
        'credential' => 'INDUSTRY CREDENTIAL TRACK',
        'salary'     => '$94,800',
        'openings'   => '51,200+ openings',
        'duration'   => '5 Months · Hands-On Labs',
        'skills'     => 'SQL · Data Wrangling · BI Dashboards · Cloud',
        'desc'       => 'Transform raw datasets into executive visualizations, SQL pipelines, and strategic forecasts.',
        'category'   => 'Data Science',
        'photo'      => 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?auto=format&fit=crop&w=900&q=80',
    ],
    [
        'role'       => 'AI, Machine Learning & Security Specialist',
        'partner'    => 'Stanford, DeepLearning.AI & IBM',
        'credential' => 'SPECIALIZATION TRACK',
        'salary'     => '$138,500',
        'openings'   => '36,900+ openings',
        'duration'   => '4 Months · Applied Projects',
        'skills'     => 'Neural Nets · Generative AI · Cyber Defense',
        'desc'       => 'Train predictive machine learning models, deploy LLM workflows, and harden enterprise security.',
        'category'   => 'Artificial Intelligence',
        'photo'      => 'https://images.unsplash.com/photo-1581091226825-a6a2a5aee158?auto=format&fit=crop&w=900&q=80',
    ],
];

// Accredited Online University Degrees — 3 Wide Coursera Degree Cards
$degree_programs = [
    [
        'university' => 'Stanford University',
        'degree'     => 'Master of Science in Artificial Intelligence & Machine Learning',
        'tuition'    => '100% Online · 24 Months · Accredited M.S.',
        'deadline'   => 'Fall Cohort Applications Open · Financial Aid Available',
        'photo'      => 'https://images.unsplash.com/photo-1562774053-701939374585?auto=format&fit=crop&w=900&q=80',
        'course_id'  => 3,
    ],
    [
        'university' => 'University of Michigan',
        'degree'     => 'Master of Applied Data Science & Software Systems',
        'tuition'    => '100% Online · 18–24 Months · Accredited M.S.',
        'deadline'   => 'No GRE Required · Direct Admission Pathway',
        'photo'      => 'https://images.unsplash.com/photo-1541339907198-e08756dedf3f?auto=format&fit=crop&w=900&q=80',
        'course_id'  => 5,
    ],
    [
        'university' => 'Yale University',
        'degree'     => 'Executive Master of Global Business & Financial Markets',
        'tuition'    => '100% Online · 20 Months · Executive Degree',
        'deadline'   => 'Live Faculty Seminars · Employer Tuition Support',
        'photo'      => 'https://images.unsplash.com/photo-1498243691581-b145c3f54a5a?auto=format&fit=crop&w=900&q=80',
        'course_id'  => 6,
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
          <div class="hero-slide-content">
            <div class="container">
              <div class="hero-caption-box">
                <span class="hero-slide-tag"><?php echo clean_output($slide['tag']); ?></span>
                <h1 class="hero-slide-heading"><?php echo clean_output($slide['heading']); ?></h1>
                <p class="hero-slide-sub"><?php echo clean_output($slide['sub']); ?></p>
                <div class="hero-slide-meta"><?php echo clean_output($slide['meta']); ?></div>
                <div class="hero-slide-actions">
                  <a href="<?php echo clean_output($slide['cta_link']); ?>" class="btn btn-primary hero-cta-btn">
                    <?php echo clean_output($slide['cta_text']); ?> &rarr;
                  </a>
                  <a href="pricing.php" class="btn hero-ghost-btn btn-pill">Coursera Plus</a>
                </div>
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

      <div class="wide-three-grid">
        <?php foreach ($career_roles as $cr): ?>
          <article class="course-card academic-wide-card">
            <div class="course-thumb-wrap img-skeleton-wrap">
              <img
                src="<?php echo clean_output($cr['photo']); ?>"
                alt="<?php echo clean_output($cr['role']); ?>"
                class="course-thumb lazy-fade-img"
                loading="lazy"
                decoding="async"
              >
              <span class="degree-online-pill"><?php echo clean_output($cr['duration']); ?></span>
              <span class="course-price-badge"><?php echo clean_output($cr['salary']); ?> median</span>
            </div>
            <div class="course-body">
              <div class="partner-row">
                <span class="partner-monogram"><?php echo clean_output(strtoupper(substr($cr['partner'], 0, 1))); ?></span>
                <div class="course-partner" style="margin-bottom:0;"><?php echo clean_output($cr['partner']); ?></div>
              </div>
              <h3 class="course-title">
                <a href="index.php?category=<?php echo urlencode($cr['category']); ?>#catalogSection">
                  <?php echo clean_output($cr['role']); ?>
                </a>
              </h3>
              <p style="font-size:13.5px;color:var(--text-muted);margin:0 0 10px;">
                <?php echo clean_output($cr['desc']); ?>
              </p>
              <div class="academic-skills-line"><?php echo clean_output($cr['skills']); ?></div>
              <div class="course-cred-label"><?php echo clean_output($cr['credential']); ?></div>
              <div class="course-meta">
                <span style="font-size:12.5px;font-weight:700;color:var(--success);">&#9679; <?php echo clean_output($cr['openings']); ?></span>
                <a href="index.php?category=<?php echo urlencode($cr['category']); ?>#catalogSection" class="btn btn-outline btn-sm">
                  Explore Track
                </a>
              </div>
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

        <div class="catalog-filter-controls">
          <div class="search-autocomplete-wrap catalog-search-wrap" id="catalogSearchWrap">
            <div class="input-with-icon has-right-btn">
              <span class="input-icon-left" aria-hidden="true">
                <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
              </span>
              <input
                type="text"
                id="catalogSearchInput"
                class="form-control"
                placeholder="Search courses, skills, or typos..."
                value="<?php echo clean_output($initial_q); ?>"
                aria-label="Filter courses live"
                aria-autocomplete="list"
                aria-controls="catalogSearchDropdown"
                aria-expanded="false"
                autocomplete="off"
              >
              <button type="button" class="search-clear-btn catalog-clear-btn" id="catalogSearchClear" aria-label="Clear search" title="Clear search" style="<?php echo $initial_q !== '' ? '' : 'display:none;'; ?>">&times;</button>
            </div>
            <div class="search-dropdown" id="catalogSearchDropdown" role="listbox" aria-label="Catalog search suggestions"></div>
          </div>

          <select id="levelFilter" class="filter-select" aria-label="Filter by difficulty level">
            <option value="All" <?php echo $initial_level === 'All' ? 'selected' : ''; ?>>All Levels</option>
            <option value="Beginner" <?php echo $initial_level === 'Beginner' ? 'selected' : ''; ?>>Beginner</option>
            <option value="Intermediate" <?php echo $initial_level === 'Intermediate' ? 'selected' : ''; ?>>Intermediate</option>
            <option value="Advanced" <?php echo $initial_level === 'Advanced' ? 'selected' : ''; ?>>Advanced</option>
          </select>

          <select id="priceFilter" class="filter-select" aria-label="Filter by price">
            <option value="all" <?php echo $initial_price_type === 'all' ? 'selected' : ''; ?>>All Prices</option>
            <option value="free" <?php echo $initial_price_type === 'free' ? 'selected' : ''; ?>>Free Courses</option>
            <option value="paid" <?php echo $initial_price_type === 'paid' ? 'selected' : ''; ?>>Paid Programs</option>
          </select>

          <select id="sortFilter" class="filter-select" aria-label="Sort courses">
            <option value="relevance" <?php echo $initial_sort === 'relevance' ? 'selected' : ''; ?>>Sort: Most Relevant</option>
            <option value="rating" <?php echo $initial_sort === 'rating' ? 'selected' : ''; ?>>Highest Rated</option>
            <option value="price_asc" <?php echo $initial_sort === 'price_asc' ? 'selected' : ''; ?>>Price: Low to High</option>
            <option value="price_desc" <?php echo $initial_sort === 'price_desc' ? 'selected' : ''; ?>>Price: High to Low</option>
            <option value="newest" <?php echo $initial_sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
          </select>
        </div>
      </div>

      <!-- Dynamic Spell Correction / Fuzzy Match Banner -->
      <div id="searchSpellBanner" class="search-spell-banner <?php echo $search_result['was_corrected'] ? 'visible' : ''; ?>" aria-live="polite">
        <?php if ($search_result['was_corrected']): ?>
          <span>
            Showing results for <strong>&ldquo;<?php echo clean_output($search_result['corrected_query']); ?>&rdquo;</strong>
            (auto-corrected from <em>&ldquo;<?php echo clean_output($search_result['original_query']); ?>&rdquo;</em>).
          </span>
          <button type="button" class="spell-link-btn" id="searchExactInsteadBtn" data-raw="<?php echo clean_output($search_result['original_query']); ?>">
            Search exact &ldquo;<?php echo clean_output($search_result['original_query']); ?>&rdquo; instead
          </button>
        <?php endif; ?>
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
            <h3>No exact matches found<?php echo $initial_q !== '' ? ' for &ldquo;' . clean_output($initial_q) . '&rdquo;' : ''; ?></h3>
            <p>Check your spelling, try broader keywords, or reset your active filters.</p>
            <div class="empty-state-chips">
              <?php foreach ($suggested_keywords as $sk): ?>
                <button type="button" class="quick-chip" data-search="<?php echo clean_output($sk); ?>"><?php echo clean_output($sk); ?></button>
              <?php endforeach; ?>
              <button type="button" class="btn btn-outline btn-sm" id="resetCatalogFiltersBtn">Reset All Filters</button>
            </div>
          </div>

          <?php if (!empty($suggested_courses)): ?>
            <div class="suggested-courses-header">
              <h3>Recommended Courses You May Like</h3>
              <p>Popular top-rated programs picked from our catalog</p>
            </div>
            <?php foreach ($suggested_courses as $sc): ?>
              <?php
                $sc_photo = resolve_course_image($sc['thumbnail']);
                $sc_saved = in_array((int) $sc['id'], $wishlisted_ids, true);
              ?>
              <article class="course-card suggested-card">
                <div class="course-thumb-wrap img-skeleton-wrap">
                  <a href="course.php?id=<?php echo (int) $sc['id']; ?>" class="course-thumb-link">
                    <img src="<?php echo clean_output($sc_photo); ?>" alt="<?php echo clean_output($sc['title']); ?>" class="course-thumb lazy-fade-img" width="600" height="340" loading="lazy" decoding="async">
                  </a>
                  <span class="degree-online-pill">RECOMMENDED</span>
                  <span class="course-price-badge"><?php echo clean_output(format_price($sc['price'])); ?></span>
                  <button type="button" class="wishlist-heart-btn <?php echo $sc_saved ? 'saved' : ''; ?>" data-course-id="<?php echo (int) $sc['id']; ?>" aria-label="Save course to wishlist">
                    <?php echo $sc_saved ? '&#9829;' : '&#9825;'; ?>
                  </button>
                </div>
                <div class="course-body">
                  <div class="partner-row">
                    <span class="partner-monogram"><?php echo clean_output(strtoupper(substr(trim($sc['partner_name']), 0, 1))); ?></span>
                    <div class="course-partner" style="margin-bottom:0;"><?php echo clean_output($sc['partner_name']); ?></div>
                  </div>
                  <h3 class="course-title"><a href="course.php?id=<?php echo (int) $sc['id']; ?>"><?php echo clean_output($sc['title']); ?></a></h3>
                  <p style="font-size:13px;color:var(--text-muted);margin:0 0 8px;">
                    <?php echo clean_output($sc['category']); ?> &middot; <?php echo clean_output($sc['level']); ?> &middot; <?php echo clean_output($sc['duration']); ?>
                  </p>
                  <div class="course-meta">
                    <span class="rating-stars">&#9733; <?php echo $sc['review_count'] > 0 ? number_format((float) $sc['avg_rating'], 1) : '4.8'; ?></span>
                    <a href="course.php?id=<?php echo (int) $sc['id']; ?>" class="btn btn-outline btn-sm">View Program</a>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          <?php endif; ?>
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

      <div class="wide-three-grid">
        <?php foreach ($degree_programs as $deg): ?>
          <article class="course-card academic-wide-card">
            <div class="course-thumb-wrap img-skeleton-wrap">
              <img
                src="<?php echo clean_output($deg['photo']); ?>"
                alt="<?php echo clean_output($deg['university']); ?>"
                class="course-thumb lazy-fade-img"
                loading="lazy"
                decoding="async"
              >
              <span class="degree-online-pill">100% ONLINE DEGREE</span>
            </div>
            <div class="course-body">
              <div class="partner-row">
                <span class="partner-monogram"><?php echo clean_output(strtoupper(substr($deg['university'], 0, 1))); ?></span>
                <div class="course-partner" style="margin-bottom:0;"><?php echo clean_output($deg['university']); ?></div>
              </div>
              <h3 class="course-title">
                <a href="course.php?id=<?php echo (int) $deg['course_id']; ?>">
                  <?php echo clean_output($deg['degree']); ?>
                </a>
              </h3>
              <p style="font-size:13.5px;color:var(--text-muted);margin:0 0 8px;">
                <?php echo clean_output($deg['tuition']); ?>
              </p>
              <p class="degree-deadline" style="margin-bottom:12px;">&#10004; <?php echo clean_output($deg['deadline']); ?></p>
              <div class="course-meta">
                <span class="course-cred-label" style="margin:0;">ACCREDITED MASTER&apos;S</span>
                <a href="course.php?id=<?php echo (int) $deg['course_id']; ?>" class="btn btn-outline btn-sm">View Program</a>
              </div>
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
