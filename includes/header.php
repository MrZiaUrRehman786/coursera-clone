<?php
/**
 * ============================================================================
 * includes/header.php
 * Coursera Institutional Top Ribbon, Compact Single-Row Navbar & Sidebar Drawer
 * ============================================================================
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers.php';
start_secure_session();

$page_title   = $page_title ?? 'Coursera | Degrees, Certificates, & Free Online Courses';
$current_page = basename($_SERVER['PHP_SELF']);
$flash        = get_flash();
$remaining    = get_session_remaining_seconds();
$csrf_token   = get_csrf_token();

// Check active Coursera Plus subscription for logged-in user badge
$active_sub = null;
if (is_logged_in()) {
    try {
        $active_sub = get_active_subscription(get_db_connection(), (int) $_SESSION['user_id']);
    } catch (Throwable $e) {
        $active_sub = null;
    }
}

// Extract compact first name so logged-in navbar never stretches or wraps
$full_user_name = trim((string) ($_SESSION['user_name'] ?? 'Account'));
$short_name     = explode(' ', $full_user_name)[0] ?: 'Account';
if ($short_name === 'Dr.' || $short_name === 'Mr.' || $short_name === 'Ms.') {
    $parts      = explode(' ', $full_user_name);
    $short_name = isset($parts[1]) ? ($parts[0] . ' ' . $parts[1]) : $full_user_name;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?php echo clean_output($csrf_token); ?>">
  <title><?php echo clean_output($page_title); ?></title>
  <!-- Apply saved Dark/Light theme before CSS renders to prevent flicker -->
  <script>
    (function () {
      var saved = localStorage.getItem('coursera_theme');
      if (saved === 'dark') {
        document.documentElement.setAttribute('data-theme', 'dark');
      }
    })();
  </script>
  <!-- External custom CSS3 stylesheet (cache-busted with filemtime) -->
  <link rel="stylesheet" href="css/style.css?v=<?php echo filemtime(BASE_PATH . '/css/style.css'); ?>">
</head>
<body data-session-remaining="<?php echo (int) $remaining; ?>" data-logged-in="<?php echo is_logged_in() ? '1' : '0'; ?>">

  <!-- Global Top Page Loading Progress Bar -->
  <div id="topLoadingBar" class="top-loading-bar" aria-hidden="true"></div>

  <!-- COURSERA INSTITUTIONAL TOP BAR -->
  <div class="coursera-top-ribbon">
    <div class="container top-ribbon-inner">
      <nav class="top-ribbon-links" aria-label="Audience segments">
        <a href="index.php" class="<?php echo ($current_page === 'index.php' || $current_page === 'course.php') ? 'active' : ''; ?>">For Individuals</a>
        <a href="index.php#enterpriseSection">For Businesses</a>
        <a href="index.php#degreesSection">For Universities</a>
        <a href="pricing.php" class="<?php echo $current_page === 'pricing.php' ? 'active' : ''; ?>">Coursera Plus</a>
      </nav>
      <div class="top-ribbon-promo">
        <?php if ($active_sub): ?>
          <span class="plus-pill-sm">PLUS ACTIVE</span>
          <span>Unlimited catalog unlocked</span>
        <?php else: ?>
          <a href="pricing.php">Save $309/yr on <strong>Coursera Plus Annual</strong> &rarr;</a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- COURSERA SLIDE-OUT SIDEBAR DRAWER & BACKDROP -->
  <div class="sidebar-backdrop" id="sidebarBackdrop" aria-hidden="true"></div>
  <aside class="coursera-sidebar" id="courseraSidebar" aria-label="Course and account navigation" aria-hidden="true">
    <div class="sidebar-header">
      <a href="index.php" class="brand-logo" aria-label="Coursera Clone Home">
        <span class="logo-word">coursera</span><sub class="logo-sub">clone</sub>
      </a>
      <button type="button" class="sidebar-close-btn" id="sidebarCloseBtn" aria-label="Close menu">
        <svg class="icon-md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
      </button>
    </div>

    <div class="sidebar-body">
      <div class="sidebar-group">
        <div class="sidebar-group-title">Subscriptions &amp; Degrees</div>
        <a href="pricing.php" class="sidebar-link"><span><strong>Coursera Plus</strong> &amp; Plans</span></a>
        <a href="index.php#careerSection" class="sidebar-link"><span>Career Academies</span></a>
        <a href="index.php#degreesSection" class="sidebar-link"><span>Online University Degrees</span></a>
      </div>

      <div class="sidebar-group">
        <div class="sidebar-group-title">Browse Subjects</div>
        <a href="index.php#catalogSection" class="sidebar-link"><span>All Courses</span></a>
        <a href="index.php?category=Web+Development#catalogSection" class="sidebar-link"><span>Web Development</span></a>
        <a href="index.php?category=Data+Science#catalogSection" class="sidebar-link"><span>Data Science</span></a>
        <a href="index.php?category=Artificial+Intelligence#catalogSection" class="sidebar-link"><span>Artificial Intelligence</span></a>
        <a href="index.php?category=Cloud+Computing#catalogSection" class="sidebar-link"><span>Cloud Computing</span></a>
        <a href="index.php?category=Cybersecurity#catalogSection" class="sidebar-link"><span>Cybersecurity</span></a>
        <a href="index.php?category=Business#catalogSection" class="sidebar-link"><span>Business &amp; Finance</span></a>
      </div>

      <div class="sidebar-group">
        <div class="sidebar-group-title">Your Account</div>
        <?php if (is_logged_in()): ?>
          <a href="my_learning.php" class="sidebar-link"><span>My Learning &amp; Certificates</span></a>
          <a href="my_learning.php#savedSection" class="sidebar-link"><span>Saved Wishlist</span></a>
          <a href="my_learning.php#billingSection" class="sidebar-link"><span>Billing &amp; Payment Receipts</span></a>
          <?php if (is_instructor()): ?>
            <a href="instructor.php" class="sidebar-link"><span>Instructor Studio</span></a>
          <?php endif; ?>
          <a href="profile.php" class="sidebar-link"><span>Profile &amp; Settings</span></a>
          <a href="logout.php" class="sidebar-link sidebar-link-danger"><span>Log Out</span></a>
        <?php else: ?>
          <a href="login.php" class="sidebar-link"><span>Log In</span></a>
          <a href="signup.php" class="sidebar-link sidebar-link-primary"><span>Join for Free</span></a>
        <?php endif; ?>
      </div>
    </div>
  </aside>

  <!-- Top Coursera-Style Sticky Navigation Header (Compact, Never Bulky) -->
  <header class="site-header">
    <div class="container header-inner">
      <!-- Left: Sidebar Trigger + Wordmark -->
      <div class="header-brand-group">
        <button type="button" class="sidebar-open-btn" id="sidebarOpenBtn" aria-label="Open navigation sidebar" title="Explore subjects & menu">
          <svg class="icon-md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="3" y1="6" x2="21" y2="6"></line>
            <line x1="3" y1="12" x2="21" y2="12"></line>
            <line x1="3" y1="18" x2="21" y2="18"></line>
          </svg>
        </button>

        <a href="index.php" class="brand-logo" aria-label="Coursera Clone Home">
          <span class="logo-word">coursera</span><sub class="logo-sub">clone</sub>
        </a>
      </div>

      <!-- Center: Balanced Search Bar with Live Autocomplete Dropdown -->
      <div class="search-autocomplete-wrap <?php echo is_logged_in() ? 'is-auth-search' : ''; ?>" id="headerSearchWrap">
        <form action="index.php#catalogSection" method="GET" class="header-search-form" id="headerSearchForm" role="search">
          <span class="search-leading-icon" aria-hidden="true">
            <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="11" cy="11" r="8"></circle>
              <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
          </span>
          <input
            type="text"
            name="q"
            id="headerSearchInput"
            placeholder="What do you want to learn?"
            value="<?php echo clean_output($_GET['q'] ?? ''); ?>"
            aria-label="Search courses"
            aria-autocomplete="list"
            aria-controls="headerSearchDropdown"
            aria-expanded="false"
            autocomplete="off"
          >
          <button type="button" class="search-clear-btn" id="headerSearchClear" aria-label="Clear search" title="Clear search" style="display:none;">&times;</button>
          <button type="submit" class="search-btn" aria-label="Search">
            <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="11" cy="11" r="8"></circle>
              <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
          </button>
        </form>
        <div class="search-dropdown" id="headerSearchDropdown" role="listbox" aria-label="Search suggestions"></div>
      </div>

      <!-- Mobile Navigation Toggle Button -->
      <button type="button" class="nav-toggle" id="navToggle" aria-label="Toggle navigation">
        &#9776;
      </button>

      <!-- Right: Crisp Single-Row Action Bar (Fixed Shapes & Widths) -->
      <nav class="main-nav" id="mainNav" aria-label="Main navigation">
        <?php if (is_logged_in()): ?>
          <a href="pricing.php" class="nav-link <?php echo $current_page === 'pricing.php' ? 'active' : ''; ?>">
            Plans
          </a>
          <a href="my_learning.php" class="nav-link <?php echo $current_page === 'my_learning.php' ? 'active' : ''; ?>">
            My Learning
          </a>

          <?php if (is_instructor()): ?>
            <a href="instructor.php" class="nav-link <?php echo $current_page === 'instructor.php' ? 'active' : ''; ?>">
              Studio
            </a>
          <?php endif; ?>

          <a href="profile.php" class="user-chip-link <?php echo $current_page === 'profile.php' ? 'active' : ''; ?>" title="<?php echo clean_output($full_user_name); ?>">
            <img
              src="<?php echo clean_output(resolve_avatar_image($_SESSION['user_avatar'] ?? '')); ?>"
              alt="Profile"
              class="nav-avatar"
            >
            <span class="user-chip-name"><?php echo clean_output($short_name); ?></span>
            <?php if ($active_sub): ?>
              <span class="plus-tag">PLUS</span>
            <?php endif; ?>
          </a>

          <span class="session-badge" id="sessionTimerBadge" title="Automatic inactivity session timeout">
            <svg class="icon-xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="12" cy="12" r="10"></circle>
              <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
            <span id="sessionTimerText">--:--</span>
          </span>

          <a href="logout.php" class="btn btn-outline btn-nav">Log Out</a>
        <?php else: ?>
          <a href="index.php#degreesSection" class="nav-link">Degrees</a>
          <a href="pricing.php" class="nav-link <?php echo $current_page === 'pricing.php' ? 'active' : ''; ?>">
            Coursera <span class="plus-tag">PLUS</span>
          </a>
          <a href="login.php" class="nav-link <?php echo $current_page === 'login.php' ? 'active' : ''; ?>">Log In</a>
          <a href="signup.php" class="btn btn-primary btn-nav">Join for Free</a>
        <?php endif; ?>

        <!-- Compact Icon + Label Theme Toggle -->
        <button
          type="button"
          id="themeToggleBtn"
          class="theme-toggle-btn"
          aria-label="Toggle dark and light mode"
          title="Switch between Dark and Light mode"
        >
          <span id="themeToggleIcon" class="theme-icon-wrap" aria-hidden="true">
            <svg class="icon-xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
          </span>
          <span id="themeToggleText" class="theme-label-text">Dark</span>
        </button>
      </nav>
    </div>
  </header>

  <!-- Global Flash Message Banner (if any) -->
  <?php if ($flash): ?>
    <div class="container flash-wrap">
      <div class="alert alert-<?php echo clean_output($flash['type']); ?>" role="alert">
        <span><?php echo clean_output($flash['message']); ?></span>
        <button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Close">&times;</button>
      </div>
    </div>
  <?php endif; ?>

  <!-- Dynamic Toast Container for AJAX Feedback -->
  <div id="toastContainer" class="toast-container" aria-live="polite"></div>

  <!-- Floating Back-to-Top Button -->
  <button type="button" id="scrollTopBtn" class="scroll-top-btn" aria-label="Scroll to top" title="Back to top">
    <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <polyline points="18 15 12 9 6 15"></polyline>
    </svg>
  </button>
