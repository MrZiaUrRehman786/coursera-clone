<?php
/**
 * ============================================================================
 * includes/footer.php
 * Reusable Coursera-Style Footer & Script Includes
 * ============================================================================
 */
?>
  <!-- Coursera-Style Footer -->
  <footer class="site-footer">
    <div class="container footer-grid">
      <div class="footer-col">
        <div class="footer-logo">
          <span class="logo-word">coursera</span><sub class="logo-sub">clone</sub>
        </div>
        <p class="footer-tagline">
          Start, switch, or advance your career with online courses, Professional Certificates,
          and specializations from world-class universities and companies.
        </p>
      </div>

      <div class="footer-col">
        <h4>Popular Subjects</h4>
        <ul>
          <li><a href="index.php?category=Web+Development#catalogSection">Web Development</a></li>
          <li><a href="index.php?category=Data+Science#catalogSection">Data Science</a></li>
          <li><a href="index.php?category=Artificial+Intelligence#catalogSection">Artificial Intelligence</a></li>
          <li><a href="index.php?category=Cybersecurity#catalogSection">Cybersecurity</a></li>
          <li><a href="index.php?category=Business#catalogSection">Business &amp; Finance</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Coursera</h4>
        <ul>
          <li><a href="index.php#catalogSection">Course Catalog</a></li>
          <li><a href="my_learning.php">My Learning</a></li>
          <li><a href="instructor.php">Teach on Coursera</a></li>
          <li><a href="profile.php">Account Settings</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Account</h4>
        <ul>
          <li><a href="signup.php">Join for Free</a></li>
          <li><a href="login.php">Log In</a></li>
          <li><a href="forgot_password.php">Reset Password</a></li>
        </ul>
      </div>
    </div>

    <div class="container footer-bottom">
      <p>&copy; <?php echo date('Y'); ?> Coursera Clone. All rights reserved.</p>
    </div>
  </footer>

  <!-- Client-side RegExp Validation & AJAX DOM Interactivity (cache-busted with filemtime) -->
  <script src="js/validation.js?v=<?php echo filemtime(BASE_PATH . '/js/validation.js'); ?>"></script>
  <script src="js/app.js?v=<?php echo filemtime(BASE_PATH . '/js/app.js'); ?>"></script>
</body>
</html>
