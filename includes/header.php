<?php
/**
 * ============================================================================
 * includes/header.php
 * Reusable HTML5 Header, Coursera Wordmark + Subscript, Slide-Out Sidebar Drawer
 * ============================================================================
 */

require_once __DIR__ . '/helpers.php';
start_secure_session();

$page_title   = $page_title ?? 'Coursera | Degrees, Certificates, & Free Online Courses';
$current_page = basename($_SERVER['PHP_SELF']);
$flash        = get_flash();
$remaining    = get_session_remaining_seconds();
$csrf_token   = get_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?php echo clean_output($csrf_token); ?>">
  <title><?php echo clean_output($page_title); ?></title>
  <!-- Apply saved Dark/Light theme before CSS renders to avoid flicker -->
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
        <div class="sidebar-group-title">Subjects</div>
        <a href="index.php#catalogSection" class="sidebar-link">
          <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
          <span>All Courses</span>
        </a>
        <a href="index.php?category=Web+Development#catalogSection" class="sidebar-link">
          <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"></polyline><polyline points="8 6 2 12 8 18"></polyline></svg>
          <span>Web Development</span>
        </a>
        <a href="index.php?category=Data+Science#catalogSection" class="sidebar-link">
          <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>
          <span>Data Science</span>
        </a>
        <a href="index.php?category=Artificial+Intelligence#catalogSection" class="sidebar-link">
          <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.604.852.997 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
          <span>Artificial Intelligence</span>
        </a>
        <a href="index.php?category=Cybersecurity#catalogSection" class="sidebar-link">
          <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
          <span>Cybersecurity</span>
        </a>
        <a href="index.php?category=Business#catalogSection" class="sidebar-link">
          <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>
          <span>Business &amp; Finance</span>
        </a>
      </div>

      <div class="sidebar-group">
        <div class="sidebar-group-title">Learning Levels</div>
        <a href="index.php?level=Beginner#catalogSection" class="sidebar-link"><span>Beginner Certificates</span></a>
        <a href="index.php?level=Intermediate#catalogSection" class="sidebar-link"><span>Intermediate Specializations</span></a>
        <a href="index.php?level=Advanced#catalogSection" class="sidebar-link"><span>Advanced Courses</span></a>
      </div>

      <div class="sidebar-group">
        <div class="sidebar-group-title">Your Account</div>
        <?php if (is_logged_in()): ?>
          <a href="my_learning.php" class="sidebar-link"><span>My Learning</span></a>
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

  <!-- Top Coursera-Style Sticky Navigation Header -->
  <header class="site-header">
    <div class="container header-inner">
      <!-- Sidebar Menu Trigger + Coursera Wordmark Logo with Subscript -->
      <div class="header-brand-group">
        <button type="button" class="sidebar-open-btn" id="sidebarOpenBtn" aria-label="Open navigation sidebar" title="Browse subjects & menu">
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

      <!-- Enhanced Coursera Pill Search Bar with Inline SVG Icon -->
      <form action="index.php" method="GET" class="header-search-form" id="headerSearchForm" role="search">
        <span class="search-leading-icon" aria-hidden="true">
          <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="11" cy="11" r="8"></circle>
            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
          </svg>
        </span>
        <input
          type="search"
          name="q"
          id="headerSearchInput"
          placeholder="What do you want to learn?"
          value="<?php echo clean_output($_GET['q'] ?? ''); ?>"
          aria-label="Search courses"
          autocomplete="off"
        >
        <button type="submit" class="search-btn" aria-label="Search">
          <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="11" cy="11" r="8"></circle>
            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
          </svg>
        </button>
      </form>

      <!-- Mobile Navigation Toggle Button -->
      <button type="button" class="nav-toggle" id="navToggle" aria-label="Toggle navigation">
        &#9776;
      </button>

      <!-- Primary Navigation Links -->
      <nav class="main-nav" id="mainNav" aria-label="Main navigation">
        <?php if (is_logged_in()): ?>
          <a href="my_learning.php" class="nav-link <?php echo $current_page === 'my_learning.php' ? 'active' : ''; ?>">My Learning</a>

          <?php if (is_instructor()): ?>
            <a href="instructor.php" class="nav-link <?php echo $current_page === 'instructor.php' ? 'active' : ''; ?>">Instructor Studio</a>
          <?php endif; ?>

          <a href="profile.php" class="nav-link nav-user <?php echo $current_page === 'profile.php' ? 'active' : ''; ?>">
            <img
              src="<?php echo clean_output($_SESSION['user_avatar'] ?? 'assets/images/default-avatar.svg'); ?>"
              alt="Profile"
              class="nav-avatar"
            >
            <span><?php echo clean_output($_SESSION['user_name'] ?? 'Account'); ?></span>
          </a>

          <!-- Live Session Timeout Indicator -->
          <span class="session-badge" id="sessionTimerBadge" title="Automatic inactivity session timeout">
            <svg class="icon-xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="12" cy="12" r="10"></circle>
              <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
            <span id="sessionTimerText">--:--</span>
          </span>

          <a href="logout.php" class="btn btn-outline btn-sm">Log Out</a>
        <?php else: ?>
          <a href="login.php" class="nav-link <?php echo $current_page === 'login.php' ? 'active' : ''; ?>">Log In</a>
          <a href="signup.php" class="btn btn-primary btn-sm">Join for Free</a>
        <?php endif; ?>

        <!-- Dark / Light Mode Toggle Button -->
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
          <span id="themeToggleText">Dark</span>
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
