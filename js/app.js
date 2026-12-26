/**
 * ============================================================================
 * js/app.js
 * Asynchronous JavaScript (Fetch API), Dark/Light Mode & Auto Video Progress
 * ============================================================================
 * Handles all live interactions without full page reloads:
 *   1. Dark / Light Mode toggle with localStorage persistence
 *   2. Mobile navigation toggle & live session timeout countdown
 *   3. Live AJAX course catalog search, category pills & level filtering
 *   4. AJAX course enrollment, unenrollment, and automatic video completion
 *      progress bar updates
 *   5. AJAX course review creation, editing, and deletion (Full CRUD)
 *   6. AJAX OTP resend button with 60-second cooldown timer
 *   7. AJAX instructor course deletion (all POST calls include CSRF token)
 */

/**
 * Reads the page's CSRF token from the <meta name="csrf-token"> tag.
 *
 * @return {string} CSRF token
 */
function getCsrfToken() {
  const meta = document.querySelector('meta[name="csrf-token"]');
  return meta ? meta.getAttribute('content') : '';
}

/**
 * Shows a temporary floating toast notification in the bottom-right corner.
 *
 * @param {string} message Text to display
 * @param {string} type    'success', 'error', or 'info'
 */
function showToast(message, type = 'info') {
  const container = document.getElementById('toastContainer');
  if (!container) return;

  const toast = document.createElement('div');
  toast.className = 'toast toast-' + type;
  toast.textContent = message;
  container.appendChild(toast);

  setTimeout(() => {
    toast.remove();
  }, 3500);
}

/**
 * Fetch wrapper with AbortController timeout so requests never hang forever.
 *
 * @param {string} url       Target URL
 * @param {Object} options   Standard fetch options
 * @param {number} timeoutMs Timeout in milliseconds (default 8000ms)
 * @return {Promise<Response>}
 */
async function fetchWithTimeout(url, options = {}, timeoutMs = 8000) {
  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), timeoutMs);
  try {
    return await fetch(url, { ...options, signal: controller.signal });
  } finally {
    clearTimeout(timer);
  }
}

/**
 * Safely escapes text before inserting into HTML strings in JavaScript.
 *
 * @param {string} str Raw string
 * @return {string} Escaped HTML string
 */
function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str ?? '';
  return div.innerHTML;
}

document.addEventListener('DOMContentLoaded', function () {
  // --------------------------------------------------------------------------
  // 1. DARK / LIGHT MODE TOGGLE (Persisted in localStorage)
  // --------------------------------------------------------------------------
  const themeBtn = document.getElementById('themeToggleBtn');
  const themeIcon = document.getElementById('themeToggleIcon');
  const themeText = document.getElementById('themeToggleText');

  const moonSvg =
    '<svg class="icon-xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">' +
    '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>';
  const sunSvg =
    '<svg class="icon-xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">' +
    '<circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line>' +
    '<line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>' +
    '<line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line>' +
    '<line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>';

  function syncThemeButton() {
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    if (themeIcon) themeIcon.innerHTML = isDark ? sunSvg : moonSvg;
    if (themeText) themeText.textContent = isDark ? 'Light' : 'Dark';
  }

  syncThemeButton();

  if (themeBtn) {
    themeBtn.addEventListener('click', function () {
      const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
      if (isDark) {
        document.documentElement.removeAttribute('data-theme');
        localStorage.setItem('coursera_theme', 'light');
      } else {
        document.documentElement.setAttribute('data-theme', 'dark');
        localStorage.setItem('coursera_theme', 'dark');
      }
      syncThemeButton();
    });
  }

  // --------------------------------------------------------------------------
  // 1B. PASSWORD SHOW / HIDE EYE TOGGLE (Signup, Login, Reset, Profile)
  // --------------------------------------------------------------------------
  const eyeOpenSvg =
    '<svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
    '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
  const eyeOffSvg =
    '<svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
    '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>' +
    '<line x1="1" y1="1" x2="23" y2="23"></line></svg>';

  document.querySelectorAll('.password-toggle-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const targetId = btn.dataset.target;
      const input = document.getElementById(targetId);
      if (!input) return;

      const showing = input.type === 'text';
      input.type = showing ? 'password' : 'text';
      btn.innerHTML = showing ? eyeOpenSvg : eyeOffSvg;
      btn.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
      btn.setAttribute('title', showing ? 'Show password' : 'Hide password');
    });
  });

  // Live Password Strength Meter on Signup Form
  const signupPassInput = document.getElementById('password');
  const strengthFill = document.getElementById('strengthFill');
  const strengthLabel = document.getElementById('strengthLabel');
  if (signupPassInput && strengthFill && strengthLabel) {
    signupPassInput.addEventListener('input', function () {
      const val = signupPassInput.value;
      let score = 0;
      if (val.length >= 8) score++;
      if (/[A-Z]/.test(val)) score++;
      if (/[a-z]/.test(val)) score++;
      if (/\d/.test(val)) score++;
      if (/[^A-Za-z0-9]/.test(val)) score++;

      const widths = ['0%', '25%', '45%', '70%', '90%', '100%'];
      const colors = ['#CBD5E1', '#EF4444', '#F59E0B', '#3B82F6', '#10B981', '#059669'];
      const labels = ['', 'Weak', 'Fair', 'Good', 'Strong', 'Very Strong'];

      strengthFill.style.width = widths[score];
      strengthFill.style.backgroundColor = colors[score];
      strengthLabel.textContent = labels[score];
      strengthLabel.style.color = colors[score];
    });
  }

  // Coursera Slide-Out Left Sidebar Drawer (Open / Close / Backdrop / Escape)
  const sidebar = document.getElementById('courseraSidebar');
  const sidebarBackdrop = document.getElementById('sidebarBackdrop');
  const sidebarOpenBtn = document.getElementById('sidebarOpenBtn');
  const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');

  function openSidebar() {
    if (!sidebar) return;
    sidebar.classList.add('open');
    sidebar.setAttribute('aria-hidden', 'false');
    if (sidebarBackdrop) sidebarBackdrop.classList.add('open');
    document.body.style.overflow = 'hidden';
  }

  function closeSidebar() {
    if (!sidebar) return;
    sidebar.classList.remove('open');
    sidebar.setAttribute('aria-hidden', 'true');
    if (sidebarBackdrop) sidebarBackdrop.classList.remove('open');
    document.body.style.overflow = '';
  }

  if (sidebarOpenBtn) sidebarOpenBtn.addEventListener('click', openSidebar);
  if (sidebarCloseBtn) sidebarCloseBtn.addEventListener('click', closeSidebar);
  if (sidebarBackdrop) sidebarBackdrop.addEventListener('click', closeSidebar);
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeSidebar();
  });
  if (sidebar) {
    sidebar.querySelectorAll('a').forEach(function (link) {
      link.addEventListener('click', closeSidebar);
    });
  }

  // Live Profile Avatar Preview (clicking the camera icon on profile.php)
  const avatarInput = document.getElementById('avatar');
  const avatarPreview = document.getElementById('profileAvatarPreview');
  const avatarHint = document.getElementById('avatarSelectedHint');
  if (avatarInput && avatarPreview) {
    avatarInput.addEventListener('change', function () {
      const file = avatarInput.files && avatarInput.files[0];
      if (!file) return;
      if (!file.type.startsWith('image/')) {
        showToast('Please select a valid image file (JPG, PNG, GIF, or WebP).', 'error');
        avatarInput.value = '';
        return;
      }
      avatarPreview.src = URL.createObjectURL(file);
      if (avatarHint) avatarHint.style.display = 'block';
      showToast('Preview updated! Click "Save Profile Changes" to upload.', 'info');
    });
  }

  // Live Bio Character Counter (profile.php)
  const bioInput = document.getElementById('bio');
  const bioCount = document.getElementById('bioCharCount');
  if (bioInput && bioCount) {
    bioInput.addEventListener('input', function () {
      bioCount.textContent = bioInput.value.length;
    });
  }

  // Scroll-to-Top Floating Button
  const scrollTopBtn = document.getElementById('scrollTopBtn');
  if (scrollTopBtn) {
    window.addEventListener('scroll', function () {
      if (window.scrollY > 360) {
        scrollTopBtn.classList.add('visible');
      } else {
        scrollTopBtn.classList.remove('visible');
      }
    });
    scrollTopBtn.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  // --------------------------------------------------------------------------
  // 2. MOBILE NAV MENU TOGGLE
  // --------------------------------------------------------------------------
  const navToggle = document.getElementById('navToggle');
  const mainNav = document.getElementById('mainNav');
  if (navToggle && mainNav) {
    navToggle.addEventListener('click', function () {
      mainNav.classList.toggle('open');
    });
  }

  // --------------------------------------------------------------------------
  // 3. LIVE SESSION INACTIVITY COUNTDOWN TIMER
  // --------------------------------------------------------------------------
  const isLoggedIn = document.body.dataset.loggedIn === '1';
  const timerText = document.getElementById('sessionTimerText');
  if (isLoggedIn && timerText) {
    let remaining = parseInt(document.body.dataset.sessionRemaining || '1800', 10);

    function renderSessionClock() {
      const mins = Math.floor(remaining / 60);
      const secs = remaining % 60;
      timerText.textContent = String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
    }

    renderSessionClock();
    setInterval(function () {
      if (remaining > 0) {
        remaining--;
        renderSessionClock();
      } else {
        window.location.href = 'login.php?timeout=1';
      }
    }, 1000);
  }

  // --------------------------------------------------------------------------
  // 4. LIVE AJAX COURSE SEARCH & FILTERING (index.php)
  // --------------------------------------------------------------------------
  const courseGrid = document.getElementById('courseGrid');
  const categoryPills = document.querySelectorAll('.category-pill');
  const levelFilter = document.getElementById('levelFilter');
  const catalogSearch = document.getElementById('catalogSearchInput');
  const headerSearchForm = document.getElementById('headerSearchForm');
  const headerSearchInput = document.getElementById('headerSearchInput');
  const courseCountLabel = document.getElementById('courseCountLabel');

  if (courseGrid) {
    let activeCategory = courseGrid.dataset.initialCategory || 'All';
    let currentPage = 1;
    let searchDebounce = null;
    const paginationBar = document.getElementById('coursePagination');

    /**
     * Renders animated skeleton placeholder cards while AJAX courses load.
     */
    function renderSkeletons(count = 3) {
      let html = '';
      for (let i = 0; i < count; i++) {
        html +=
          '<div class="skeleton-card" aria-hidden="true">' +
          '<div class="skeleton-box skeleton-thumb"></div>' +
          '<div style="padding:18px;">' +
          '<div class="skeleton-box skeleton-line" style="width:40%;"></div>' +
          '<div class="skeleton-box skeleton-line" style="width:88%;height:18px;"></div>' +
          '<div class="skeleton-box skeleton-line" style="width:65%;"></div>' +
          '</div></div>';
      }
      courseGrid.innerHTML = html;
    }

    async function loadCoursesAjax(page = 1) {
      currentPage = page;
      const query = (catalogSearch ? catalogSearch.value : '').trim();
      const level = levelFilter ? levelFilter.value : 'All';

      const params = new URLSearchParams({
        q: query,
        category: activeCategory,
        level: level,
        page: String(currentPage)
      });

      renderSkeletons(3);

      try {
        const response = await fetchWithTimeout('api/courses.php?' + params.toString(), {}, 8000);
        const data = await response.json();

        if (!data.success) {
          showToast(data.error || 'Could not load courses.', 'error');
          return;
        }

        renderCourseCards(data.courses, data.total_count ?? data.courses.length);
        renderPagination(data.page || 1, data.total_pages || 1);
      } catch (err) {
        const msg = err.name === 'AbortError' ? 'Request timed out. Please try again.' : 'Network error while loading courses.';
        showToast(msg, 'error');
      }
    }

    function renderPagination(page, totalPages) {
      if (!paginationBar) return;
      if (totalPages <= 1) {
        paginationBar.innerHTML = '';
        return;
      }

      let html = `<button type="button" class="page-btn" data-page="${page - 1}" ${page <= 1 ? 'disabled' : ''}>&larr; Prev</button>`;
      for (let p = 1; p <= totalPages; p++) {
        html += `<button type="button" class="page-btn ${p === page ? 'active' : ''}" data-page="${p}">${p}</button>`;
      }
      html += `<button type="button" class="page-btn" data-page="${page + 1}" ${page >= totalPages ? 'disabled' : ''}>Next &rarr;</button>`;
      paginationBar.innerHTML = html;
    }

    if (paginationBar) {
      paginationBar.addEventListener('click', function (e) {
        const btn = e.target.closest('.page-btn');
        if (!btn || btn.disabled) return;
        const targetPage = parseInt(btn.dataset.page || '1', 10);
        loadCoursesAjax(targetPage);
        document.getElementById('catalogSection')?.scrollIntoView({ behavior: 'smooth' });
      });
    }

    function renderCourseCards(courses, totalCount) {
      if (courseCountLabel) {
        courseCountLabel.textContent = totalCount + (totalCount === 1 ? ' course found' : ' courses found');
      }

      if (courses.length === 0) {
        courseGrid.innerHTML =
          '<div class="empty-state">' +
          '<h3>No matching courses found</h3>' +
          '<p>Try a different search keyword, category, or difficulty level.</p>' +
          '</div>';
        return;
      }

      courseGrid.innerHTML = courses.map(function (course) {
        const priceLabel = parseFloat(course.price) <= 0 ? 'Free' : '$' + parseFloat(course.price).toFixed(2);
        const avgRating = course.avg_rating ? parseFloat(course.avg_rating).toFixed(1) : 'New';
        const reviewCount = parseInt(course.review_count || 0, 10);
        const monogram = (course.partner_name || 'C').trim().charAt(0).toUpperCase();

        return `
          <article class="course-card">
            <a href="course.php?id=${course.id}" class="course-thumb-wrap">
              <img src="${escapeHtml(course.thumbnail)}?v=2" alt="${escapeHtml(course.title)}" class="course-thumb" width="600" height="340" loading="lazy" decoding="async">
              <span class="course-price-badge">${escapeHtml(priceLabel)}</span>
            </a>
            <div class="course-body">
              <div class="partner-row">
                <span class="partner-monogram">${escapeHtml(monogram)}</span>
                <div class="course-partner" style="margin-bottom:0;">${escapeHtml(course.partner_name)}</div>
              </div>
              <h3 class="course-title">
                <a href="course.php?id=${course.id}">${escapeHtml(course.title)}</a>
              </h3>
              <p style="font-size:13px;color:var(--text-muted);margin:0 0 12px;">
                ${escapeHtml(course.category)} &middot; ${escapeHtml(course.level)} &middot; ${escapeHtml(course.duration)}
              </p>
              <div class="course-meta">
                <span class="rating-stars">&#9733; ${escapeHtml(avgRating)} <small style="color:var(--text-muted);font-weight:400;">(${reviewCount})</small></span>
                <a href="course.php?id=${course.id}" class="btn btn-outline btn-sm">View Course</a>
              </div>
            </div>
          </article>
        `;
      }).join('');
    }

    categoryPills.forEach(function (pill) {
      pill.addEventListener('click', function () {
        categoryPills.forEach((p) => p.classList.remove('active'));
        pill.classList.add('active');
        activeCategory = pill.dataset.category;
        loadCoursesAjax(1);
      });
    });

    if (levelFilter) {
      levelFilter.addEventListener('change', function () {
        loadCoursesAjax(1);
      });
    }

    if (catalogSearch) {
      catalogSearch.addEventListener('input', function () {
        clearTimeout(searchDebounce);
        searchDebounce = setTimeout(() => loadCoursesAjax(1), 300);
      });
    }

    if (headerSearchForm && headerSearchInput && catalogSearch) {
      headerSearchForm.addEventListener('submit', function (event) {
        event.preventDefault();
        catalogSearch.value = headerSearchInput.value;
        loadCoursesAjax(1);
        document.getElementById('catalogSection')?.scrollIntoView({ behavior: 'smooth' });
      });
    }

    // Popular Search Quick Chips click handler
    document.querySelectorAll('.quick-chip').forEach(function (chip) {
      chip.addEventListener('click', function () {
        const term = chip.dataset.search || '';
        if (catalogSearch) catalogSearch.value = term;
        if (headerSearchInput) headerSearchInput.value = term;
        loadCoursesAjax(1);
        document.getElementById('catalogSection')?.scrollIntoView({ behavior: 'smooth' });
      });
    });
  }

  // --------------------------------------------------------------------------
  // 5. AJAX ENROLL / UNENROLL & AUTOMATIC VIDEO PROGRESS TRACKING (course.php)
  // --------------------------------------------------------------------------
  const enrollBtn = document.getElementById('enrollActionBtn');
  if (enrollBtn) {
    enrollBtn.addEventListener('click', async function () {
      const courseId = enrollBtn.dataset.courseId;
      const action = enrollBtn.dataset.action;

      try {
        const formData = new FormData();
        formData.append('csrf_token', getCsrfToken());
        formData.append('course_id', courseId);
        formData.append('action', action);

        const res = await fetch('api/enroll.php', { method: 'POST', body: formData });
        const data = await res.json();

        if (!data.success) {
          if (data.timeout || res.status === 401) {
            window.location.href = 'login.php?auth_required=1';
            return;
          }
          showToast(data.error || 'Action failed.', 'error');
          return;
        }

        showToast(data.message, 'success');
        setTimeout(() => window.location.reload(), 600);
      } catch (err) {
        showToast('Network error. Please try again.', 'error');
      }
    });
  }

  /**
   * Helper to update the course progress bar UI and show certificate at 100%.
   *
   * @param {number} percent Updated progress percentage (0-100)
   */
  function updateCourseProgressUI(percent) {
    const fill = document.getElementById('progressBarFill');
    const label = document.getElementById('progressPercentText');
    const certCard = document.getElementById('certificateCard');

    if (fill) fill.style.width = percent + '%';
    if (label) label.textContent = percent + '% Completed';
    if (certCard) {
      certCard.style.display = percent >= 100 ? 'block' : 'none';
    }
  }

  // Video player & lesson playlist elements
  const lessonItems = document.querySelectorAll('.lesson-item');
  const mainVideo = document.getElementById('courseVideoPlayer');
  const activeLessonTitle = document.getElementById('activeLessonTitle');
  const activeLessonSummary = document.getElementById('activeLessonSummary');
  const videoWatchFill = document.getElementById('videoWatchFill');
  const videoWatchText = document.getElementById('videoWatchText');
  let autoCompletedThisPlay = false;

  // Switch active HTML5 video lecture when clicking a lesson row
  lessonItems.forEach(function (item) {
    item.addEventListener('click', function (event) {
      if (event.target.classList.contains('lesson-check')) return;

      lessonItems.forEach((li) => li.classList.remove('active'));
      item.classList.add('active');

      const lessonId = item.dataset.lessonId;
      const videoSrc = item.dataset.video;
      const title = item.dataset.title;
      const summary = item.dataset.summary;

      autoCompletedThisPlay = false;
      if (videoWatchFill) videoWatchFill.style.width = '0%';
      if (videoWatchText) videoWatchText.textContent = '0% watched';

      if (mainVideo && videoSrc) {
        mainVideo.dataset.lessonId = lessonId;
        mainVideo.src = videoSrc;
        mainVideo.load();
      }
      if (activeLessonTitle) activeLessonTitle.textContent = title;
      if (activeLessonSummary) activeLessonSummary.textContent = summary;
    });
  });

  /**
   * Automatically marks the currently playing lesson as completed via AJAX.
   */
  async function autoCompleteActiveLesson() {
    if (!mainVideo || mainVideo.dataset.enrolled !== '1') return;

    const courseId = mainVideo.dataset.courseId;
    const lessonId = mainVideo.dataset.lessonId;
    if (!courseId || !lessonId) return;

    const checkbox = document.getElementById('lessonCheck_' + lessonId);
    if (checkbox && checkbox.checked) {
      return; // Already completed
    }

    try {
      const formData = new FormData();
      formData.append('csrf_token', getCsrfToken());
      formData.append('action', 'mark_complete');
      formData.append('course_id', courseId);
      formData.append('lesson_id', lessonId);

      const res = await fetch('api/enroll.php', { method: 'POST', body: formData });
      const data = await res.json();

      if (data.success) {
        if (checkbox) checkbox.checked = true;
        updateCourseProgressUI(data.progress_percent);
        showToast('Video completed! Course progress updated to ' + data.progress_percent + '%.', 'success');
      }
    } catch (err) {
      // Fail silently so playback is not interrupted
    }
  }

  // Track real-time HTML5 video playback progress & auto-complete on finish
  if (mainVideo) {
    mainVideo.addEventListener('timeupdate', function () {
      if (!mainVideo.duration || isNaN(mainVideo.duration)) return;
      const pct = Math.min(100, Math.round((mainVideo.currentTime / mainVideo.duration) * 100));

      if (videoWatchFill) videoWatchFill.style.width = pct + '%';
      if (videoWatchText) videoWatchText.textContent = pct + '% watched';

      // Auto-complete lesson once user watches >= 90% of the video
      if (pct >= 90 && !autoCompletedThisPlay) {
        autoCompletedThisPlay = true;
        autoCompleteActiveLesson();
      }
    });

    mainVideo.addEventListener('ended', function () {
      if (videoWatchFill) videoWatchFill.style.width = '100%';
      if (videoWatchText) videoWatchText.textContent = '100% watched';
      if (!autoCompletedThisPlay) {
        autoCompletedThisPlay = true;
        autoCompleteActiveLesson();
      }
    });
  }

  // Manual lesson checkbox toggle with Optimistic UI + automatic rollback on error
  const lessonCheckboxes = document.querySelectorAll('.lesson-check');
  lessonCheckboxes.forEach(function (checkbox) {
    checkbox.addEventListener('change', async function () {
      const courseId = checkbox.dataset.courseId;
      const lessonId = checkbox.dataset.lessonId;

      // Optimistic UI: calculate & display expected progress immediately
      const totalBoxes = lessonCheckboxes.length || 1;
      const checkedNow = document.querySelectorAll('.lesson-check:checked').length;
      const optimisticPct = Math.min(100, Math.round((checkedNow / totalBoxes) * 100));
      const prevFill = document.getElementById('progressBarFill')?.style.width || '0%';
      const prevText = document.getElementById('progressPercentText')?.textContent || '0% Completed';
      updateCourseProgressUI(optimisticPct);

      try {
        const formData = new FormData();
        formData.append('csrf_token', getCsrfToken());
        formData.append('action', 'toggle_lesson');
        formData.append('course_id', courseId);
        formData.append('lesson_id', lessonId);

        const res = await fetchWithTimeout('api/enroll.php', { method: 'POST', body: formData }, 8000);
        const data = await res.json();

        if (!data.success) {
          // Roll back optimistic UI on server failure
          checkbox.checked = !checkbox.checked;
          if (document.getElementById('progressBarFill')) document.getElementById('progressBarFill').style.width = prevFill;
          if (document.getElementById('progressPercentText')) document.getElementById('progressPercentText').textContent = prevText;
          showToast(data.error || 'Could not update progress.', 'error');
          return;
        }

        updateCourseProgressUI(data.progress_percent);
        showToast('Progress updated (' + data.progress_percent + '%).', 'success');
      } catch (err) {
        checkbox.checked = !checkbox.checked;
        if (document.getElementById('progressBarFill')) document.getElementById('progressBarFill').style.width = prevFill;
        if (document.getElementById('progressPercentText')) document.getElementById('progressPercentText').textContent = prevText;
        showToast('Network error updating lesson progress.', 'error');
      }
    });
  });

  // --------------------------------------------------------------------------
  // 6. AJAX COURSE REVIEWS CRUD (course.php)
  // --------------------------------------------------------------------------
  const reviewForm = document.getElementById('reviewForm');
  const reviewsList = document.getElementById('reviewsList');

  if (reviewForm && reviewsList) {
    reviewForm.addEventListener('submit', async function (event) {
      event.preventDefault();

      const rating = document.getElementById('review_rating').value;
      const comment = document.getElementById('review_comment').value.trim();
      const reviewId = document.getElementById('review_id').value;
      const courseId = reviewForm.dataset.courseId;

      if (comment.length < 5) {
        showToast('Please write at least 5 characters for your review.', 'error');
        return;
      }

      const formData = new FormData();
      formData.append('csrf_token', getCsrfToken());
      formData.append('action', reviewId ? 'update' : 'create');
      formData.append('course_id', courseId);
      formData.append('review_id', reviewId);
      formData.append('rating', rating);
      formData.append('comment', comment);

      try {
        const res = await fetch('api/reviews.php', { method: 'POST', body: formData });
        const data = await res.json();

        if (!data.success) {
          showToast(data.error || 'Could not save review.', 'error');
          return;
        }

        showToast(data.message, 'success');
        setTimeout(() => window.location.reload(), 500);
      } catch (err) {
        showToast('Network error while saving review.', 'error');
      }
    });

    reviewsList.addEventListener('click', async function (event) {
      const editBtn = event.target.closest('.edit-review-btn');
      const deleteBtn = event.target.closest('.delete-review-btn');

      if (editBtn) {
        document.getElementById('review_id').value = editBtn.dataset.id;
        document.getElementById('review_rating').value = editBtn.dataset.rating;
        document.getElementById('review_comment').value = editBtn.dataset.comment;
        document.getElementById('reviewSubmitBtn').textContent = 'Update Review';
        reviewForm.scrollIntoView({ behavior: 'smooth' });
      }

      if (deleteBtn) {
        if (!confirm('Are you sure you want to delete your review?')) return;

        const formData = new FormData();
        formData.append('csrf_token', getCsrfToken());
        formData.append('action', 'delete');
        formData.append('review_id', deleteBtn.dataset.id);

        try {
          const res = await fetch('api/reviews.php', { method: 'POST', body: formData });
          const data = await res.json();

          if (!data.success) {
            showToast(data.error || 'Could not delete review.', 'error');
            return;
          }

          deleteBtn.closest('.review-card')?.remove();
          showToast('Review deleted.', 'success');
        } catch (err) {
          showToast('Network error deleting review.', 'error');
        }
      }
    });
  }

  // --------------------------------------------------------------------------
  // 7. AJAX RESEND OTP WITH COOLDOWN TIMER (verify_otp.php)
  // --------------------------------------------------------------------------
  const resendOtpBtn = document.getElementById('resendOtpBtn');
  if (resendOtpBtn) {
    resendOtpBtn.addEventListener('click', async function () {
      const email = resendOtpBtn.dataset.email;
      resendOtpBtn.disabled = true;
      resendOtpBtn.textContent = 'Sending OTP...';

      try {
        const formData = new FormData();
        formData.append('csrf_token', getCsrfToken());
        formData.append('email', email);

        const res = await fetch('api/resend_otp.php', { method: 'POST', body: formData });
        const data = await res.json();

        if (!data.success) {
          showToast(data.error || 'Failed to resend OTP.', 'error');
          resendOtpBtn.disabled = false;
          resendOtpBtn.textContent = 'Resend OTP';
          return;
        }

        showToast(data.message, 'success');

        let seconds = 60;
        const interval = setInterval(function () {
          seconds--;
          resendOtpBtn.textContent = 'Resend OTP (' + seconds + 's)';
          if (seconds <= 0) {
            clearInterval(interval);
            resendOtpBtn.disabled = false;
            resendOtpBtn.textContent = 'Resend OTP';
          }
        }, 1000);
      } catch (err) {
        showToast('Network error while resending OTP.', 'error');
        resendOtpBtn.disabled = false;
        resendOtpBtn.textContent = 'Resend OTP';
      }
    });
  }

  // --------------------------------------------------------------------------
  // 8. AJAX INSTRUCTOR COURSE DELETE (instructor.php)
  // --------------------------------------------------------------------------
  const deleteCourseButtons = document.querySelectorAll('.ajax-delete-course');
  deleteCourseButtons.forEach(function (btn) {
    btn.addEventListener('click', async function () {
      const courseId = btn.dataset.courseId;
      const title = btn.dataset.courseTitle;

      if (!confirm('Delete course "' + title + '"? All lessons and enrollments will also be removed.')) {
        return;
      }

      try {
        const formData = new FormData();
        formData.append('csrf_token', getCsrfToken());
        formData.append('action', 'delete');
        formData.append('course_id', courseId);

        const res = await fetch('api/courses.php', { method: 'POST', body: formData });
        const data = await res.json();

        if (!data.success) {
          showToast(data.error || 'Could not delete course.', 'error');
          return;
        }

        btn.closest('tr')?.remove();
        showToast('Course deleted successfully.', 'success');
      } catch (err) {
        showToast('Network error while deleting course.', 'error');
      }
    });
  });
});
