<?php
/**
 * ============================================================================
 * includes/footer.php
 * Authentic Multi-Column Coursera Footer with Payment Gateway & Trust Badges
 * ============================================================================
 */
?>
  <!-- Coursera-Style Multi-Column Footer -->
  <footer class="site-footer">
    <div class="container footer-grid-5">
      <div class="footer-col">
        <div class="footer-logo">
          <span class="logo-word">coursera</span><sub class="logo-sub">clone</sub>
        </div>
        <p class="footer-tagline">
          Learn without limits. Start, switch, or advance your career with 7,000+ courses,
          Professional Certificates, and degrees from world-class universities and companies.
        </p>
        <div class="footer-payment-badges" aria-label="Accepted payment gateways">
          <span class="pay-chip">VISA</span>
          <span class="pay-chip">Mastercard</span>
          <span class="pay-chip">PayPal</span>
          <span class="pay-chip">Mobile Pay</span>
          <span class="pay-chip">256-Bit TLS</span>
        </div>
      </div>

      <div class="footer-col">
        <h4>Career Academies</h4>
        <ul>
          <li><a href="index.php?category=Web+Development#catalogSection">Front-End Developer</a></li>
          <li><a href="index.php?category=Data+Science#catalogSection">Data Analyst</a></li>
          <li><a href="index.php?category=Artificial+Intelligence#catalogSection">AI &amp; ML Engineer</a></li>
          <li><a href="index.php?category=Cybersecurity#catalogSection">Cybersecurity Analyst</a></li>
          <li><a href="index.php?category=Cloud+Computing#catalogSection">Cloud Architect</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Popular Subjects</h4>
        <ul>
          <li><a href="index.php?category=Web+Development#catalogSection">Web Development</a></li>
          <li><a href="index.php?category=Data+Science#catalogSection">Data Science</a></li>
          <li><a href="index.php?category=Artificial+Intelligence#catalogSection">Generative AI</a></li>
          <li><a href="index.php?category=Cybersecurity#catalogSection">Cybersecurity</a></li>
          <li><a href="index.php?category=Business#catalogSection">Business &amp; Finance</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Plans &amp; Programs</h4>
        <ul>
          <li><a href="pricing.php">Coursera Plus Monthly</a></li>
          <li><a href="pricing.php">Coursera Plus Annual</a></li>
          <li><a href="index.php#degreesSection">Online Degrees</a></li>
          <li><a href="index.php#enterpriseSection">Coursera for Teams</a></li>
          <li><a href="instructor.php">Teach on Coursera</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Account &amp; Billing</h4>
        <ul>
          <li><a href="signup.php">Join for Free</a></li>
          <li><a href="login.php">Log In</a></li>
          <li><a href="my_learning.php">My Learning</a></li>
          <li><a href="my_learning.php#billingSection">Billing &amp; Receipts</a></li>
          <li><a href="profile.php">Account Settings</a></li>
        </ul>
      </div>
    </div>

    <div class="container footer-bottom">
      <p>&copy; <?php echo date('Y'); ?> Coursera Clone Inc. All rights reserved. Secure Checkout &amp; Verified Credentials.</p>
    </div>
  </footer>

  <!-- Client-side RegExp Validation & AJAX DOM Interactivity (cache-busted with filemtime) -->
  <script src="js/validation.js?v=<?php echo filemtime(BASE_PATH . '/js/validation.js'); ?>"></script>
  <script src="js/app.js?v=<?php echo filemtime(BASE_PATH . '/js/app.js'); ?>"></script>
</body>
</html>
