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
  const topBar = document.getElementById('topLoadingBar');
  if (topBar) {
    topBar.classList.add('active');
    topBar.style.width = '65%';
  }
  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), timeoutMs);
  try {
    return await fetch(url, { ...options, signal: controller.signal });
  } finally {
    clearTimeout(timer);
    if (topBar) {
      topBar.style.width = '100%';
      setTimeout(() => {
        topBar.classList.remove('active');
        topBar.style.width = '0%';
      }, 220);
    }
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
  // 2. MOBILE NAV MENU TOGGLE (Auto-closes after selecting any option)
  // --------------------------------------------------------------------------
  const navToggle = document.getElementById('navToggle');
  const mainNav = document.getElementById('mainNav');

  function closeMainNav() {
    if (mainNav) mainNav.classList.remove('open');
  }

  if (navToggle && mainNav) {
    navToggle.addEventListener('click', function (e) {
      e.stopPropagation();
      mainNav.classList.toggle('open');
    });

    // Close mobile nav whenever an option/link is clicked
    mainNav.querySelectorAll('a, button').forEach(function (item) {
      item.addEventListener('click', function () {
        closeMainNav();
        closeSidebar();
      });
    });

    // Close mobile nav when clicking outside or pressing Escape
    document.addEventListener('click', function (e) {
      if (!mainNav.contains(e.target) && !navToggle.contains(e.target)) {
        closeMainNav();
      }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeMainNav();
    });
  }

  // Always reset sidebar and navigation bar to closed state on page restore (Back/Forward cache)
  window.addEventListener('pageshow', function () {
    closeSidebar();
    closeMainNav();
  });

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
  // 4. SMART LIVE SEARCH, FUZZY AUTOCOMPLETE DROPDOWNS & FILTERING
  // --------------------------------------------------------------------------
  const courseGrid = document.getElementById('courseGrid');
  const categoryPills = document.querySelectorAll('.category-pill');
  const levelFilter = document.getElementById('levelFilter');
  const priceFilter = document.getElementById('priceFilter');
  const sortFilter = document.getElementById('sortFilter');
  const catalogSearch = document.getElementById('catalogSearchInput');
  const catalogClearBtn = document.getElementById('catalogSearchClear');
  const catalogDropdown = document.getElementById('catalogSearchDropdown');
  const headerSearchForm = document.getElementById('headerSearchForm');
  const headerSearchInput = document.getElementById('headerSearchInput');
  const headerClearBtn = document.getElementById('headerSearchClear');
  const headerDropdown = document.getElementById('headerSearchDropdown');
  const courseCountLabel = document.getElementById('courseCountLabel');
  const spellBanner = document.getElementById('searchSpellBanner');

  const RECENT_KEY = 'coursera_recent_searches';

  function getRecentSearches() {
    try {
      const raw = JSON.parse(localStorage.getItem(RECENT_KEY) || '[]');
      return Array.isArray(raw) ? raw.slice(0, 5) : [];
    } catch (e) {
      return [];
    }
  }

  function saveRecentSearch(term) {
    const clean = (term || '').trim();
    if (clean.length < 2) return;
    let list = getRecentSearches().filter((t) => t.toLowerCase() !== clean.toLowerCase());
    list.unshift(clean);
    try {
      localStorage.setItem(RECENT_KEY, JSON.stringify(list.slice(0, 5)));
    } catch (e) {}
  }

  function clearRecentSearches() {
    try { localStorage.removeItem(RECENT_KEY); } catch (e) {}
  }

  /**
   * Highlights matching query substring safely inside escaped text.
   */
  function highlightMatch(text, query) {
    const safe = escapeHtml(text || '');
    const q = (query || '').trim();
    if (q.length < 2) return safe;
    const escapedQ = q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    try {
      return safe.replace(new RegExp('(' + escapedQ + ')', 'ig'), '<mark class="ac-highlight">$1</mark>');
    } catch (e) {
      return safe;
    }
  }

  function syncClearButton(inputEl, clearBtn) {
    if (!inputEl || !clearBtn) return;
    clearBtn.style.display = inputEl.value.trim() !== '' ? 'inline-flex' : 'none';
  }

  // Reusable controller for both Catalog & Navbar autocomplete dropdowns
  let loadCoursesFn = null;
  let activeCategoryRef = courseGrid ? (courseGrid.dataset.initialCategory || 'All') : 'All';

  function applySearchTerm(term, scrollToCatalog = true, exactOnly = false) {
    const value = (term || '').trim();
    if (value) saveRecentSearch(value);
    if (catalogSearch) {
      catalogSearch.value = value;
      syncClearButton(catalogSearch, catalogClearBtn);
    }
    if (headerSearchInput) {
      headerSearchInput.value = value;
      syncClearButton(headerSearchInput, headerClearBtn);
    }
    if (courseGrid && typeof loadCoursesFn === 'function') {
      loadCoursesFn(1, exactOnly);
      if (scrollToCatalog) {
        document.getElementById('catalogSection')?.scrollIntoView({ behavior: 'smooth' });
      }
    } else if (value) {
      window.location.href = 'index.php?q=' + encodeURIComponent(value) + (exactOnly ? '&exact=1' : '') + '#catalogSection';
    }
  }

  function initAutocomplete(inputEl, dropdownEl, clearBtn, wrapEl) {
    if (!inputEl || !dropdownEl) return;
    let acTimer = null;
    let focusedIdx = -1;

    function closeDropdown() {
      dropdownEl.classList.remove('open');
      inputEl.setAttribute('aria-expanded', 'false');
      focusedIdx = -1;
    }

    function openDropdown() {
      dropdownEl.classList.add('open');
      inputEl.setAttribute('aria-expanded', 'true');
    }

    function getNavItems() {
      return Array.from(dropdownEl.querySelectorAll('.ac-keyword-item, .ac-course-item'));
    }

    function updateFocusHighlight(items) {
      items.forEach((el, i) => el.classList.toggle('ac-active', i === focusedIdx));
      if (focusedIdx >= 0 && items[focusedIdx]) {
        items[focusedIdx].scrollIntoView({ block: 'nearest' });
      }
    }

    function renderCourseRow(c, term, isSuggested = false) {
      const priceLabel = parseFloat(c.price) <= 0 ? 'Free' : '$' + parseFloat(c.price).toFixed(2);
      const rating = parseFloat(c.avg_rating) > 0 ? parseFloat(c.avg_rating).toFixed(1) : '4.8';
      const fuzzyTag = (!isSuggested && c.match_type === 'fuzzy')
        ? '<span class="ac-fuzzy-pill">Similar</span>'
        : (isSuggested ? '<span class="ac-fuzzy-pill">Suggested</span>' : '');

      return `
        <a href="course.php?id=${c.id}" class="ac-course-item" role="option">
          <img src="${escapeHtml(c.thumbnail)}" alt="" class="ac-course-thumb" loading="lazy">
          <div class="ac-course-info">
            <div class="ac-course-title">${highlightMatch(c.title, term)}${fuzzyTag}</div>
            <div class="ac-course-meta">${escapeHtml(c.partner_name)} &middot; ${escapeHtml(c.level)} &middot; &#9733; ${rating}</div>
          </div>
          <span class="ac-course-price">${escapeHtml(priceLabel)}</span>
        </a>
      `;
    }

    function renderDropdown(data, typedTerm) {
      let html = '';
      const recent = getRecentSearches();

      // Empty query view: Recent Searches + Trending Keywords + Popular Courses
      if (!typedTerm) {
        if (recent.length > 0) {
          html += '<div class="ac-section-header"><span>Recent Searches</span><button type="button" class="ac-clear-recent" data-clear-recent="1">Clear</button></div>';
          recent.forEach((r) => {
            html += `<button type="button" class="ac-keyword-item" data-pick-term="${escapeHtml(r)}" role="option">
              <span class="ac-keyword-icon">&#128337;</span><span>${escapeHtml(r)}</span><span class="ac-keyword-type">Recent</span></button>`;
          });
          html += '<div class="ac-divider"></div>';
        }
        if (data.keywords && data.keywords.length > 0) {
          html += '<div class="ac-section-header"><span>Trending Keywords</span></div><div class="ac-chip-row">';
          data.keywords.forEach((kw) => {
            html += `<button type="button" class="ac-mini-chip" data-pick-term="${escapeHtml(kw)}">${escapeHtml(kw)}</button>`;
          });
          html += '</div>';
        }
        if (data.courses && data.courses.length > 0) {
          html += '<div class="ac-divider"></div><div class="ac-section-header"><span>Popular Courses</span></div>';
          data.courses.forEach((c) => { html += renderCourseRow(c, '', false); });
        }
        dropdownEl.innerHTML = html;
        openDropdown();
        return;
      }

      // Spelling correction notice inside dropdown
      if (data.was_corrected && data.corrected_query) {
        html += `<div class="ac-spell-banner">Did you mean: <button type="button" class="spell-link-btn" data-pick-term="${escapeHtml(data.corrected_query)}"><strong>${escapeHtml(data.corrected_query)}</strong></button>? Showing closest matches.</div>`;
      }

      const activeTerm = data.was_corrected ? data.corrected_query : typedTerm;

      // Autocomplete Keyword Suggestions
      if (data.keywords && data.keywords.length > 0) {
        html += '<div class="ac-section-header"><span>Autocomplete Suggestions</span></div>';
        data.keywords.forEach((kw) => {
          html += `<button type="button" class="ac-keyword-item" data-pick-term="${escapeHtml(kw)}" role="option">
            <span class="ac-keyword-icon"><svg class="icon-xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg></span>
            <span>${highlightMatch(kw, activeTerm)}</span>
            <span class="ac-keyword-type">Keyword</span>
          </button>`;
        });
      }

      // Matching Categories & Partners quick chips
      const metaChips = [];
      (data.categories || []).forEach((cat) => metaChips.push({ label: cat, kind: 'cat' }));
      (data.partners || []).forEach((par) => metaChips.push({ label: par, kind: 'partner' }));
      if (metaChips.length > 0) {
        html += '<div class="ac-section-header"><span>Topics &amp; Partners</span></div><div class="ac-chip-row">';
        metaChips.forEach((ch) => {
          html += `<button type="button" class="ac-mini-chip" data-pick-term="${escapeHtml(ch.label)}" data-pick-kind="${ch.kind}">${escapeHtml(ch.label)}</button>`;
        });
        html += '</div>';
      }

      // Top Matching Courses OR No-Match Fallback Suggestions
      if (data.courses && data.courses.length > 0) {
        html += '<div class="ac-divider"></div><div class="ac-section-header"><span>Matching Courses (' + (data.total_count || data.courses.length) + ')</span></div>';
        data.courses.forEach((c) => { html += renderCourseRow(c, activeTerm, false); });
        html += `<button type="button" class="ac-footer-btn" data-pick-term="${escapeHtml(activeTerm)}">View all results for &ldquo;${escapeHtml(activeTerm)}&rdquo; &rarr;</button>`;
      } else {
        html += `<div class="ac-no-match-box">No exact matches found for <strong>&ldquo;${escapeHtml(typedTerm)}&rdquo;</strong>. Try one of these popular courses instead:</div>`;
        if (data.suggested_courses && data.suggested_courses.length > 0) {
          html += '<div class="ac-section-header"><span>Suggested Courses</span></div>';
          data.suggested_courses.forEach((sc) => { html += renderCourseRow(sc, '', true); });
        }
      }

      dropdownEl.innerHTML = html;
      openDropdown();
    }

    async function fetchSuggestions(term) {
      const cat = activeCategoryRef || 'All';
      const lvl = levelFilter ? levelFilter.value : 'All';
      const prc = priceFilter ? priceFilter.value : 'all';
      const params = new URLSearchParams({ q: term, category: cat, level: lvl, price_type: prc });
      try {
        const res = await fetchWithTimeout('api/search_suggest.php?' + params.toString(), {}, 6000);
        const data = await res.json();
        if (data && data.success) {
          focusedIdx = -1;
          renderDropdown(data, term);
        }
      } catch (err) {
        // Ignore transient aborted autocomplete requests
      }
    }

    inputEl.addEventListener('focus', function () {
      fetchSuggestions(inputEl.value.trim());
    });

    inputEl.addEventListener('input', function () {
      syncClearButton(inputEl, clearBtn);
      clearTimeout(acTimer);
      acTimer = setTimeout(() => fetchSuggestions(inputEl.value.trim()), 180);
    });

    // Keyboard navigation: ArrowDown, ArrowUp, Enter, Escape
    inputEl.addEventListener('keydown', function (e) {
      const isOpen = dropdownEl.classList.contains('open');
      const items = getNavItems();

      if (e.key === 'Escape') {
        closeDropdown();
        return;
      }
      if (!isOpen || items.length === 0) return;

      if (e.key === 'ArrowDown') {
        e.preventDefault();
        focusedIdx = (focusedIdx + 1) % items.length;
        updateFocusHighlight(items);
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        focusedIdx = (focusedIdx - 1 + items.length) % items.length;
        updateFocusHighlight(items);
      } else if (e.key === 'Enter' && focusedIdx >= 0 && items[focusedIdx]) {
        e.preventDefault();
        items[focusedIdx].click();
        closeDropdown();
      }
    });

    dropdownEl.addEventListener('click', function (e) {
      if (e.target.closest('[data-clear-recent]')) {
        clearRecentSearches();
        fetchSuggestions('');
        return;
      }
      const pickBtn = e.target.closest('[data-pick-term]');
      if (pickBtn) {
        const term = pickBtn.dataset.pickTerm || '';
        closeDropdown();
        applySearchTerm(term, true, false);
      }
    });

    if (clearBtn) {
      clearBtn.addEventListener('click', function () {
        inputEl.value = '';
        syncClearButton(inputEl, clearBtn);
        if (inputEl === catalogSearch && headerSearchInput) {
          headerSearchInput.value = '';
          syncClearButton(headerSearchInput, headerClearBtn);
        } else if (inputEl === headerSearchInput && catalogSearch) {
          catalogSearch.value = '';
          syncClearButton(catalogSearch, catalogClearBtn);
        }
        if (courseGrid && typeof loadCoursesFn === 'function') {
          loadCoursesFn(1, false);
        }
        fetchSuggestions('');
        inputEl.focus();
      });
    }

    document.addEventListener('click', function (e) {
      if (wrapEl && !wrapEl.contains(e.target)) {
        closeDropdown();
      }
    });

    syncClearButton(inputEl, clearBtn);
  }

  // Always activate Navbar Search Autocomplete across EVERY page
  initAutocomplete(headerSearchInput, headerDropdown, headerClearBtn, document.getElementById('headerSearchWrap'));

  // Handle header search form submit cleanly
  if (headerSearchForm && headerSearchInput) {
    headerSearchForm.addEventListener('submit', function (event) {
      const qVal = headerSearchInput.value.trim();
      if (headerDropdown) headerDropdown.classList.remove('open');
      if (courseGrid) {
        event.preventDefault();
        applySearchTerm(qVal, true, false);
      } else if (qVal) {
        saveRecentSearch(qVal);
      }
    });
  }

  if (courseGrid) {
    let activeCategory = courseGrid.dataset.initialCategory || 'All';
    activeCategoryRef = activeCategory;
    let currentPage = 1;
    let searchDebounce = null;
    const paginationBar = document.getElementById('coursePagination');

    // Activate Catalog Search Autocomplete too
    initAutocomplete(catalogSearch, catalogDropdown, catalogClearBtn, document.getElementById('catalogSearchWrap'));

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

    function updateSpellBanner(data) {
      if (!spellBanner) return;
      if (data.was_corrected && data.corrected_query) {
        spellBanner.innerHTML =
          `<span>Showing results for <strong>&ldquo;${escapeHtml(data.corrected_query)}&rdquo;</strong> ` +
          `(auto-corrected from <em>&ldquo;${escapeHtml(data.original_query)}&rdquo;</em>).</span>` +
          `<button type="button" class="spell-link-btn" id="searchExactInsteadBtn" data-raw="${escapeHtml(data.original_query)}">` +
          `Search exact &ldquo;${escapeHtml(data.original_query)}&rdquo; instead</button>`;
        spellBanner.classList.add('visible');
      } else {
        spellBanner.innerHTML = '';
        spellBanner.classList.remove('visible');
      }
    }

    if (spellBanner) {
      spellBanner.addEventListener('click', function (e) {
        const exactBtn = e.target.closest('#searchExactInsteadBtn');
        if (exactBtn) {
          applySearchTerm(exactBtn.dataset.raw || '', false, true);
        }
      });
    }

    async function loadCoursesAjax(page = 1, exactOnly = false) {
      currentPage = page;
      activeCategoryRef = activeCategory;
      const query = (catalogSearch ? catalogSearch.value : '').trim();
      const level = levelFilter ? levelFilter.value : 'All';
      const priceType = priceFilter ? priceFilter.value : 'all';
      const sort = sortFilter ? sortFilter.value : 'relevance';

      const params = new URLSearchParams({
        q: query,
        category: activeCategory,
        level: level,
        price_type: priceType,
        sort: sort,
        page: String(currentPage)
      });
      if (exactOnly) params.set('exact', '1');

      renderSkeletons(3);

      try {
        const response = await fetchWithTimeout('api/courses.php?' + params.toString(), {}, 8000);
        const data = await response.json();

        if (!data.success) {
          showToast(data.error || 'Could not load courses.', 'error');
          return;
        }

        updateSpellBanner(data);
        renderCourseCards(
          data.courses,
          data.total_count ?? data.courses.length,
          data.original_query || query,
          data.suggested_courses || [],
          data.suggested_keywords || []
        );
        renderPagination(data.page || 1, data.total_pages || 1);
      } catch (err) {
        const msg = err.name === 'AbortError' ? 'Request timed out. Please try again.' : 'Network error while loading courses.';
        showToast(msg, 'error');
      }
    }

    loadCoursesFn = loadCoursesAjax;

    function buildCardHtml(course, isSuggested = false) {
      const priceLabel = parseFloat(course.price) <= 0 ? 'Free' : '$' + parseFloat(course.price).toFixed(2);
      const avgRating = parseFloat(course.avg_rating) > 0 ? parseFloat(course.avg_rating).toFixed(1) : '4.8';
      const reviewCount = Math.max(1, parseInt(course.review_count || 0, 10));
      const monogram = (course.partner_name || 'C').trim().charAt(0).toUpperCase();
      const isSaved = Boolean(course.wishlisted);
      const credType = parseFloat(course.price) >= 45 ? 'SPECIALIZATION' : 'PROFESSIONAL CERTIFICATE';
      const badgeHtml = isSuggested ? '<span class="degree-online-pill">RECOMMENDED</span>' : '';

      return `
        <article class="course-card ${isSuggested ? 'suggested-card' : ''}">
          <div class="course-thumb-wrap img-skeleton-wrap loaded">
            <a href="course.php?id=${course.id}" class="course-thumb-link">
              <img src="${escapeHtml(course.thumbnail)}" alt="${escapeHtml(course.title)}" class="course-thumb lazy-fade-img is-loaded" width="600" height="340" loading="lazy" decoding="async">
            </a>
            ${badgeHtml}
            <span class="course-price-badge">${escapeHtml(priceLabel)}</span>
            <button type="button" class="wishlist-heart-btn ${isSaved ? 'saved' : ''}" data-course-id="${course.id}" aria-label="Save course">
              ${isSaved ? '&#9829;' : '&#9825;'}
            </button>
          </div>
          <div class="course-body">
            <div class="partner-row">
              <span class="partner-monogram">${escapeHtml(monogram)}</span>
              <div class="course-partner" style="margin-bottom:0;">${escapeHtml(course.partner_name)}</div>
            </div>
            <h3 class="course-title">
              <a href="course.php?id=${course.id}">${escapeHtml(course.title)}</a>
            </h3>
            <p style="font-size:13px;color:var(--text-muted);margin:0 0 8px;">
              ${escapeHtml(course.category)} &middot; ${escapeHtml(course.level)} &middot; ${escapeHtml(course.duration)}
            </p>
            <div class="course-cred-label">${credType}</div>
            <div class="course-meta">
              <span class="rating-stars">&#9733; ${escapeHtml(avgRating)} <small style="color:var(--text-muted);font-weight:400;">(${reviewCount})</small></span>
              <a href="course.php?id=${course.id}" class="btn btn-outline btn-sm">View Program</a>
            </div>
          </div>
        </article>
      `;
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

    function renderCourseCards(courses, totalCount, rawQuery = '', suggestedCourses = [], suggestedKeywords = []) {
      if (courseCountLabel) {
        courseCountLabel.textContent = totalCount + (totalCount === 1 ? ' course found' : ' courses found');
      }

      if (courses.length === 0) {
        const chipsHtml = suggestedKeywords.map(
          (kw) => `<button type="button" class="quick-chip" data-search="${escapeHtml(kw)}">${escapeHtml(kw)}</button>`
        ).join('');

        let fallbackHtml =
          `<div class="empty-state">` +
          `<h3>No exact matches found${rawQuery ? ' for &ldquo;' + escapeHtml(rawQuery) + '&rdquo;' : ''}</h3>` +
          `<p>Check your spelling, try broader keywords, or reset your active filters.</p>` +
          `<div class="empty-state-chips">${chipsHtml}<button type="button" class="btn btn-outline btn-sm" id="resetCatalogFiltersBtn">Reset All Filters</button></div>` +
          `</div>`;

        if (suggestedCourses.length > 0) {
          fallbackHtml +=
            '<div class="suggested-courses-header">' +
            '<h3>Recommended Courses You May Like</h3>' +
            '<p>Popular top-rated programs picked from our catalog</p>' +
            '</div>';
          fallbackHtml += suggestedCourses.map((sc) => buildCardHtml(sc, true)).join('');
        }

        courseGrid.innerHTML = fallbackHtml;
        return;
      }

      courseGrid.innerHTML = courses.map((course) => buildCardHtml(course, false)).join('');
    }

    // Delegated handler for Quick Chips & Reset Filters inside empty states
    courseGrid.addEventListener('click', function (e) {
      const chip = e.target.closest('.quick-chip');
      if (chip) {
        applySearchTerm(chip.dataset.search || '', false, false);
        return;
      }
      if (e.target.closest('#resetCatalogFiltersBtn')) {
        activeCategory = 'All';
        activeCategoryRef = 'All';
        categoryPills.forEach((p) => p.classList.toggle('active', p.dataset.category === 'All'));
        if (levelFilter) levelFilter.value = 'All';
        if (priceFilter) priceFilter.value = 'all';
        if (sortFilter) sortFilter.value = 'relevance';
        applySearchTerm('', false, false);
      }
    });

    categoryPills.forEach(function (pill) {
      pill.addEventListener('click', function () {
        categoryPills.forEach((p) => p.classList.remove('active'));
        pill.classList.add('active');
        activeCategory = pill.dataset.category;
        loadCoursesAjax(1);
      });
    });

    [levelFilter, priceFilter, sortFilter].forEach(function (sel) {
      if (sel) sel.addEventListener('change', () => loadCoursesAjax(1));
    });

    if (catalogSearch) {
      catalogSearch.addEventListener('input', function () {
        clearTimeout(searchDebounce);
        searchDebounce = setTimeout(() => loadCoursesAjax(1), 300);
      });
      catalogSearch.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && (!catalogDropdown || !catalogDropdown.querySelector('.ac-active'))) {
          e.preventDefault();
          if (catalogDropdown) catalogDropdown.classList.remove('open');
          applySearchTerm(catalogSearch.value, false, false);
        }
      });
    }

    // Popular Search Quick Chips click handler (outside grid)
    document.querySelectorAll('.quick-searches .quick-chip').forEach(function (chip) {
      chip.addEventListener('click', function () {
        applySearchTerm(chip.dataset.search || '', true, false);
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
          if (data.requires_payment && data.checkout_url) {
            window.location.href = data.checkout_url;
            return;
          }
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

  // --------------------------------------------------------------------------
  // 9. IMAGE SKELETON FADE-IN & VIDEO PLAYER SKELETON LOADER
  // --------------------------------------------------------------------------
  document.querySelectorAll('.lazy-fade-img').forEach(function (img) {
    function markLoaded() {
      img.classList.add('is-loaded');
      img.closest('.img-skeleton-wrap')?.classList.add('loaded');
    }
    if (img.complete && img.naturalWidth > 0) {
      markLoaded();
    } else {
      img.addEventListener('load', markLoaded);
      img.addEventListener('error', markLoaded);
    }
  });

  const videoSkeleton = document.getElementById('videoSkeletonLoader');
  const speedSelect = document.getElementById('videoSpeedSelect');
  const autoNextToggle = document.getElementById('autoNextToggle');

  if (mainVideo && videoSkeleton) {
    const hideVideoSkeleton = () => videoSkeleton.classList.add('hidden');
    if (mainVideo.readyState >= 1) {
      setTimeout(hideVideoSkeleton, 220);
    }
    mainVideo.addEventListener('loadedmetadata', hideVideoSkeleton);
    mainVideo.addEventListener('loadeddata', hideVideoSkeleton);
    mainVideo.addEventListener('canplay', hideVideoSkeleton);
    mainVideo.addEventListener('error', hideVideoSkeleton);
    // Safety fallback so skeleton never blocks controls longer than 2s
    setTimeout(hideVideoSkeleton, 2000);

    // Show video skeleton briefly when switching lessons
    lessonItems.forEach(function (item) {
      item.addEventListener('click', function (ev) {
        if (ev.target.classList.contains('lesson-check')) return;
        videoSkeleton.classList.remove('hidden');
        setTimeout(hideVideoSkeleton, 950);
      });
    });

    if (speedSelect) {
      speedSelect.addEventListener('change', function () {
        mainVideo.playbackRate = parseFloat(speedSelect.value) || 1;
        showToast('Playback speed set to ' + speedSelect.value + 'x', 'info');
      });
    }

    mainVideo.addEventListener('ended', function () {
      if (autoNextToggle && autoNextToggle.checked) {
        const activeRow = document.querySelector('.lesson-item.active');
        const nextRow = activeRow ? activeRow.nextElementSibling : null;
        if (nextRow && nextRow.classList.contains('lesson-item')) {
          setTimeout(() => {
            nextRow.click();
            mainVideo.play().catch(() => {});
          }, 800);
        }
      }
    });
  }

  // --------------------------------------------------------------------------
  // 10. 7-PHOTO HERO SLIDESHOW CONTROLLER (index.php) - Auto 7s, clean view
  // --------------------------------------------------------------------------
  const heroSlideshow = document.getElementById('heroSlideshow');
  if (heroSlideshow) {
    const slides = heroSlideshow.querySelectorAll('.hero-slide');
    let activeIdx = 0;
    let slideTimer = null;

    function goToSlide(index) {
      activeIdx = (index + slides.length) % slides.length;
      slides.forEach((s, i) => {
        s.classList.toggle('active', i === activeIdx);
        s.setAttribute('aria-hidden', i === activeIdx ? 'false' : 'true');
      });
    }

    function startAutoSlide() {
      stopAutoSlide();
      if (slides.length > 1) {
        slideTimer = setInterval(() => goToSlide(activeIdx + 1), 7000);
      }
    }

    function stopAutoSlide() {
      if (slideTimer) clearInterval(slideTimer);
    }

    heroSlideshow.addEventListener('mouseenter', stopAutoSlide);
    heroSlideshow.addEventListener('mouseleave', startAutoSlide);
    startAutoSlide();
  }

  // --------------------------------------------------------------------------
  // 11. MONTHLY / ANNUAL COURSERA PLUS BILLING TOGGLE (index.php & pricing.php)
  // --------------------------------------------------------------------------
  const billingToggle = document.getElementById('homeBillingToggle');
  if (billingToggle) {
    const tabs = billingToggle.querySelectorAll('.billing-tab');
    const titleEl = document.getElementById('plusCardTitle');
    const priceEl = document.getElementById('plusCardPrice');
    const cycleEl = document.getElementById('plusCardCycle');
    const subEl = document.getElementById('plusCardSubnote');
    const ctaEl = document.getElementById('plusCardCta');

    tabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        tabs.forEach((t) => t.classList.remove('active'));
        tab.classList.add('active');
        const isAnnual = tab.dataset.cycle === 'annual';

        if (titleEl) titleEl.textContent = isAnnual ? 'Coursera Plus Annual' : 'Coursera Plus Monthly';
        if (priceEl) priceEl.textContent = isAnnual ? '$399' : '$59';
        if (cycleEl) cycleEl.textContent = isAnnual ? '/ year ($33.25/mo)' : '/ month';
        if (subEl) subEl.textContent = isAnnual ? 'Save $309/year · 14-day money-back guarantee' : 'Cancel anytime · Instant unlimited catalog unlock';
        if (ctaEl) ctaEl.setAttribute('href', isAnnual ? 'checkout.php?plan=plus_annual' : 'checkout.php?plan=plus_monthly');
      });
    });
  }

  // --------------------------------------------------------------------------
  // 12. AJAX COURSE WISHLIST / BOOKMARK HEART TOGGLE
  // --------------------------------------------------------------------------
  document.addEventListener('click', async function (event) {
    const heartBtn = event.target.closest('.wishlist-heart-btn, .wishlist-toggle-inline');
    if (!heartBtn) return;

    event.preventDefault();
    const courseId = heartBtn.dataset.courseId;

    try {
      const formData = new FormData();
      formData.append('csrf_token', getCsrfToken());
      formData.append('course_id', courseId);

      const res = await fetchWithTimeout('api/wishlist.php', { method: 'POST', body: formData }, 8000);
      const data = await res.json();

      if (!data.success) {
        if (data.auth_required || res.status === 401) {
          window.location.href = 'login.php?auth_required=1';
          return;
        }
        showToast(data.error || 'Could not update wishlist.', 'error');
        return;
      }

      heartBtn.classList.toggle('saved', data.saved);
      if (heartBtn.classList.contains('wishlist-toggle-inline')) {
        heartBtn.innerHTML = data.saved ? '&#9829; Saved' : '&#9825; Save Course';
      } else {
        heartBtn.innerHTML = data.saved ? '&#9829;' : '&#9825;';
      }
      showToast(data.message, 'success');
    } catch (err) {
      showToast('Network error updating wishlist.', 'error');
    }
  });

  // --------------------------------------------------------------------------
  // 13. TIMESTAMPED LECTURE NOTES AJAX CRUD & VIDEO SEEK (course.php)
  // --------------------------------------------------------------------------
  const noteForm = document.getElementById('lectureNoteForm');
  const notesList = document.getElementById('lectureNotesList');

  if (noteForm && notesList) {
    noteForm.addEventListener('submit', async function (event) {
      event.preventDefault();
      const input = document.getElementById('lectureNoteInput');
      const text = input.value.trim();
      if (text.length < 2) return;

      const courseId = noteForm.dataset.courseId;
      const lessonId = mainVideo ? (mainVideo.dataset.lessonId || '0') : '0';
      const ts = mainVideo ? Math.floor(mainVideo.currentTime || 0) : 0;

      const formData = new FormData();
      formData.append('csrf_token', getCsrfToken());
      formData.append('action', 'create');
      formData.append('course_id', courseId);
      formData.append('lesson_id', lessonId);
      formData.append('video_timestamp', String(ts));
      formData.append('note_text', text);

      try {
        const res = await fetchWithTimeout('api/notes.php', { method: 'POST', body: formData }, 8000);
        const data = await res.json();
        if (!data.success) {
          showToast(data.error || 'Could not save note.', 'error');
          return;
        }

        document.getElementById('emptyNotesMsg')?.remove();
        const row = document.createElement('div');
        row.className = 'note-item';
        row.dataset.noteId = data.note_id;
        row.innerHTML =
          `<button type="button" class="note-time-pill" data-seek="${data.timestamp}">&#9654; ${escapeHtml(data.formatted_time)}</button>` +
          `<div class="note-content">${escapeHtml(data.note_text)}</div>` +
          `<button type="button" class="note-del-btn" data-note-id="${data.note_id}" aria-label="Delete note">&times;</button>`;
        notesList.prepend(row);
        input.value = '';
        showToast(data.message, 'success');
      } catch (err) {
        showToast('Network error saving note.', 'error');
      }
    });

    notesList.addEventListener('click', async function (event) {
      const seekBtn = event.target.closest('.note-time-pill');
      const delBtn = event.target.closest('.note-del-btn');

      if (seekBtn && mainVideo) {
        mainVideo.currentTime = parseInt(seekBtn.dataset.seek || '0', 10);
        mainVideo.play().catch(() => {});
        mainVideo.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }

      if (delBtn) {
        const noteId = delBtn.dataset.noteId;
        const formData = new FormData();
        formData.append('csrf_token', getCsrfToken());
        formData.append('action', 'delete');
        formData.append('note_id', noteId);

        const res = await fetchWithTimeout('api/notes.php', { method: 'POST', body: formData }, 8000);
        const data = await res.json();
        if (data.success) {
          delBtn.closest('.note-item')?.remove();
          showToast('Note removed.', 'info');
        }
      }
    });
  }

  // --------------------------------------------------------------------------
  // 14. CUSTOM PAYMENT GATEWAY, VIRTUAL CARD, COUPONS & SUB CANCEL (checkout.php)
  // --------------------------------------------------------------------------
  const gatewayForm = document.getElementById('paymentGatewayForm');
  if (gatewayForm) {
    const methodInput = document.getElementById('selected_gateway_method');
    const methodTabs = document.querySelectorAll('.gateway-tab');
    const cardNumIn = document.getElementById('card_number');
    const cardHolderIn = document.getElementById('card_holder');
    const cardExpIn = document.getElementById('card_expiry');
    const cardCvvIn = document.getElementById('card_cvv');
    const errBanner = document.getElementById('gatewayErrorBanner');
    const errCodeEl = document.getElementById('gatewayErrorCode');
    const errTextEl = document.getElementById('gatewayErrorText');

    function showGatewayDecline(code, message) {
      if (!errBanner) return;
      if (errCodeEl) errCodeEl.textContent = code || 'ERR_GATEWAY_DECLINED';
      if (errTextEl) errTextEl.textContent = message;
      errBanner.classList.add('visible');
      errBanner.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function clearGatewayDecline() {
      if (errBanner) errBanner.classList.remove('visible');
    }

    // 1-Click Test Card Scenario Chips
    document.querySelectorAll('.test-card-chip').forEach(function (chip) {
      chip.addEventListener('click', function () {
        clearGatewayDecline();
        if (cardNumIn) {
          cardNumIn.value = chip.dataset.fillCard || '';
          cardNumIn.dispatchEvent(new Event('input'));
          window.clearFieldError(cardNumIn);
        }
        if (cardExpIn) {
          cardExpIn.value = chip.dataset.fillExp || '';
          cardExpIn.dispatchEvent(new Event('input'));
          window.clearFieldError(cardExpIn);
        }
        if (cardCvvIn) {
          cardCvvIn.value = chip.dataset.fillCvv || '';
          window.clearFieldError(cardCvvIn);
        }
        showToast('Test card loaded into payment gateway.', 'info');
      });
    });

    // Switch Payment Gateway Method Tabs
    methodTabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        clearGatewayDecline();
        methodTabs.forEach((t) => t.classList.remove('active'));
        tab.classList.add('active');
        const method = tab.dataset.method;
        methodInput.value = method;

        ['card', 'paypal', 'mobile_wallet'].forEach(function (m) {
          const panel = document.getElementById('panel_' + m);
          if (panel) panel.style.display = (m === method) ? 'block' : 'none';
        });
      });
    });

    // Live Virtual Credit Card Formatting & Network Brand Detection
    if (cardNumIn) {
      cardNumIn.addEventListener('input', function () {
        const digits = cardNumIn.value.replace(/\D/g, '').slice(0, 16);
        const grouped = digits.replace(/(\d{4})(?=\d)/g, '$1 ');
        cardNumIn.value = grouped;

        const vNum = document.getElementById('vcardNumber');
        const vBrand = document.getElementById('vcardBrand');
        if (vNum) vNum.textContent = grouped || '•••• •••• •••• 4242';
        if (vBrand) {
          if (digits.startsWith('4')) vBrand.textContent = 'VISA';
          else if (/^5[1-5]/.test(digits)) vBrand.textContent = 'MASTERCARD';
          else if (/^3[47]/.test(digits)) vBrand.textContent = 'AMEX';
          else vBrand.textContent = 'CARD';
        }
      });
    }

    if (cardHolderIn) {
      cardHolderIn.addEventListener('input', function () {
        const vHolder = document.getElementById('vcardHolder');
        if (vHolder) vHolder.textContent = (cardHolderIn.value.trim() || 'LEARNER NAME').toUpperCase();
      });
    }

    if (cardExpIn) {
      cardExpIn.addEventListener('input', function () {
        let digits = cardExpIn.value.replace(/\D/g, '').slice(0, 4);
        if (digits.length >= 3) {
          digits = digits.slice(0, 2) + '/' + digits.slice(2);
        }
        cardExpIn.value = digits;
        const vExp = document.getElementById('vcardExpiry');
        if (vExp) vExp.textContent = digits || '12/29';
      });
    }

    // Live AJAX Promo / Coupon Code Validation
    const applyCouponBtn = document.getElementById('applyCouponBtn');
    const couponInput = document.getElementById('couponInput');
    const couponFeedback = document.getElementById('couponFeedback');
    const appliedCouponHidden = document.getElementById('applied_coupon_code');

    if (applyCouponBtn && couponInput) {
      applyCouponBtn.addEventListener('click', async function () {
        const code = couponInput.value.trim();
        if (!code) return;

        const formData = new FormData();
        formData.append('csrf_token', getCsrfToken());
        formData.append('action', 'apply_coupon');
        formData.append('coupon_code', code);
        formData.append('subtotal', gatewayForm.dataset.subtotal);

        try {
          const res = await fetchWithTimeout('api/payment.php', { method: 'POST', body: formData }, 8000);
          const data = await res.json();

          if (!data.success) {
            appliedCouponHidden.value = '';
            document.getElementById('discountRow').style.display = 'none';
            document.getElementById('finalTotalText').textContent = '$' + parseFloat(gatewayForm.dataset.subtotal).toFixed(2);
            document.getElementById('payBtnAmountText').textContent = parseFloat(gatewayForm.dataset.subtotal).toFixed(2);
            if (couponFeedback) {
              couponFeedback.style.color = 'var(--danger)';
              couponFeedback.textContent = data.label || 'Invalid promo code.';
            }
            return;
          }

          appliedCouponHidden.value = data.code;
          document.getElementById('discountRow').style.display = 'flex';
          document.getElementById('discountLabel').textContent = data.label;
          document.getElementById('discountAmount').textContent = '-$' + data.discount;
          document.getElementById('finalTotalText').textContent = '$' + data.final;
          document.getElementById('payBtnAmountText').textContent = data.final;

          if (couponFeedback) {
            couponFeedback.style.color = 'var(--success)';
            couponFeedback.textContent = '✓ ' + data.label + ' applied!';
          }
          showToast(data.label + ' applied!', 'success');
        } catch (err) {
          showToast('Could not verify promo code.', 'error');
        }
      });
    }

    // Submit Payment Gateway Form with Luhn, Future-Expiry & Network Validation
    gatewayForm.addEventListener('submit', async function (event) {
      event.preventDefault();
      clearGatewayDecline();
      const rx = window.COURSERA_REGEX || {};
      const method = methodInput.value;
      let valid = true;

      if (method === 'card') {
        const rawDigits = cardNumIn.value.replace(/\D/g, '');
        const isAmex = /^3[47]/.test(rawDigits);
        const cvvVal = cardCvvIn.value.trim();

        if (!rx.fullName.test(cardHolderIn.value.trim())) {
          window.setFieldError(cardHolderIn, 'Enter the cardholder full name.');
          valid = false;
        } else window.clearFieldError(cardHolderIn);

        if (!rx.cardNumber.test(rawDigits)) {
          window.setFieldError(cardNumIn, isAmex ? 'Amex card must be 15 digits.' : 'Card number must be 16 digits.');
          valid = false;
        } else if (window.isValidLuhnClient && !window.isValidLuhnClient(rawDigits)) {
          window.setFieldError(cardNumIn, 'Invalid card number (failed Luhn security checksum).');
          showGatewayDecline('ERR_LUHN_CHECKSUM', 'Card number failed Luhn modulo-10 checksum verification.');
          valid = false;
        } else window.clearFieldError(cardNumIn);

        if (!rx.cardExpiry.test(cardExpIn.value.trim())) {
          window.setFieldError(cardExpIn, 'Use valid MM/YY format (e.g., 08/29).');
          valid = false;
        } else if (window.isCardExpiredClient && window.isCardExpiredClient(cardExpIn.value.trim())) {
          window.setFieldError(cardExpIn, 'This card is expired.');
          showGatewayDecline('ERR_CARD_EXPIRED', 'Card expiration date (' + cardExpIn.value.trim() + ') is in the past.');
          valid = false;
        } else window.clearFieldError(cardExpIn);

        const expectedCvvLen = isAmex ? 4 : 3;
        if (!new RegExp('^\\d{' + expectedCvvLen + '}$').test(cvvVal) || /^0+$/.test(cvvVal)) {
          window.setFieldError(cardCvvIn, 'Enter a valid ' + expectedCvvLen + '-digit security code.');
          valid = false;
        } else window.clearFieldError(cardCvvIn);
      } else if (method === 'paypal') {
        const ppIn = document.getElementById('paypal_email');
        if (!rx.email.test(ppIn.value.trim())) {
          window.setFieldError(ppIn, 'Enter a valid PayPal email address.');
          valid = false;
        } else window.clearFieldError(ppIn);
      } else if (method === 'mobile_wallet') {
        const phIn = document.getElementById('wallet_phone');
        const pinIn = document.getElementById('wallet_mpin');
        if (!rx.walletPhone.test(phIn.value.trim())) {
          window.setFieldError(phIn, 'Enter 11-digit number starting with 03.');
          valid = false;
        } else window.clearFieldError(phIn);

        if (!rx.walletMpin.test(pinIn.value.trim()) || pinIn.value.trim() === '0000') {
          window.setFieldError(pinIn, 'Enter a valid 4-digit wallet MPIN (cannot be 0000).');
          valid = false;
        } else window.clearFieldError(pinIn);
      }

      if (!valid) return;

      // Launch Animated 3-Stage Payment Gateway Processing Modal
      const modal = document.getElementById('gatewayProcessingModal');
      const stageTitle = document.getElementById('gatewayStageTitle');
      const stageSub = document.getElementById('gatewayStageSub');
      const submitBtn = document.getElementById('payNowSubmitBtn');
      submitBtn.disabled = true;
      if (stageTitle) stageTitle.textContent = 'Connecting to Secure Gateway...';
      if (stageSub) stageSub.textContent = 'Encrypting transaction payload via 256-bit TLS.';
      if (modal) modal.style.display = 'flex';

      setTimeout(() => {
        if (stageTitle) stageTitle.textContent = 'Authorizing Payment Method...';
        if (stageSub) stageSub.textContent = 'Verifying issuer security token & anti-fraud checks.';
      }, 650);

      const formData = new FormData();
      formData.append('csrf_token', getCsrfToken());
      formData.append('action', 'process_payment');
      formData.append('payment_type', gatewayForm.dataset.paymentType);
      formData.append('course_id', gatewayForm.dataset.courseId);
      formData.append('plan_code', gatewayForm.dataset.planCode);
      formData.append('gateway_method', method);
      formData.append('coupon_code', appliedCouponHidden.value);

      if (method === 'card') {
        formData.append('card_holder', cardHolderIn.value.trim());
        formData.append('card_number', cardNumIn.value);
        formData.append('card_expiry', cardExpIn.value.trim());
        formData.append('card_cvv', cardCvvIn.value.trim());
      } else if (method === 'paypal') {
        formData.append('paypal_email', document.getElementById('paypal_email').value.trim());
      } else {
        formData.append('wallet_phone', document.getElementById('wallet_phone').value.trim());
        formData.append('wallet_mpin', document.getElementById('wallet_mpin').value.trim());
      }

      try {
        const [res] = await Promise.all([
          fetchWithTimeout('api/payment.php', { method: 'POST', body: formData }, 10000),
          new Promise((r) => setTimeout(r, 1350))
        ]);
        const data = await res.json();

        if (!data.success) {
          if (modal) modal.style.display = 'none';
          submitBtn.disabled = false;
          showGatewayDecline(data.error_code || 'ERR_PAYMENT_DECLINED', data.error || 'Payment declined by issuing bank.');
          showToast(data.error || 'Payment declined.', 'error');
          return;
        }

        if (stageTitle) stageTitle.textContent = 'Payment Approved!';
        if (stageSub) stageSub.textContent = 'Issuing verified receipt ' + data.transaction_ref + '...';

        setTimeout(() => {
          window.location.href = data.redirect_url;
        }, 650);
      } catch (err) {
        if (modal) modal.style.display = 'none';
        submitBtn.disabled = false;
        showGatewayDecline('ERR_GATEWAY_TIMEOUT', 'Gateway connection interrupted. No charge was made.');
        showToast('Gateway connection interrupted. No charge was made.', 'error');
      }
    });
  }

  // Cancel active subscription button (my_learning.php)
  const cancelSubBtn = document.getElementById('cancelSubBtn');
  if (cancelSubBtn) {
    cancelSubBtn.addEventListener('click', async function () {
      if (!confirm('Cancel auto-renewal on your Coursera Plus subscription?')) return;
      const formData = new FormData();
      formData.append('csrf_token', getCsrfToken());
      formData.append('action', 'cancel_subscription');
      formData.append('subscription_id', cancelSubBtn.dataset.subscriptionId);

      const res = await fetchWithTimeout('api/payment.php', { method: 'POST', body: formData }, 8000);
      const data = await res.json();
      if (data.success) {
        showToast(data.message, 'info');
        setTimeout(() => window.location.reload(), 600);
      }
    });
  }
});
