/**
 * ============================================================================
 * js/validation.js
 * Client-Side Form Validation using Pure JavaScript & Regular Expressions
 * ============================================================================
 * Validates user inputs BEFORE form submission and shows clear inline errors.
 * Every regex pattern is documented so anyone can easily explain or adjust it.
 */

// ----------------------------------------------------------------------------
// 1. REGULAR EXPRESSION PATTERNS
// ----------------------------------------------------------------------------
const REGEX = {
  // Full Name: 2 to 60 letters, spaces, dots, hyphens, or apostrophes
  fullName: /^[A-Za-z][A-Za-z\s.'-]{1,59}$/,

  // Standard Email Address format (e.g., user@example.com)
  email: /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/,

  // Strong Password: at least 8 chars, 1 uppercase, 1 lowercase, and 1 digit
  password: /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/,

  // OTP Code: strictly 6 numeric digits
  otp: /^\d{6}$/,

  // Course Title: 5 to 150 characters (letters, numbers, common punctuation)
  courseTitle: /^[A-Za-z0-9\s:&(),.'-]{5,150}$/,

  // Price: non-negative decimal number with up to 2 decimal places (e.g. 0, 29.99)
  price: /^\d+(\.\d{1,2})?$/,

  // Duration: e.g., "4 Weeks", "6 Months", "12 min"
  duration: /^[A-Za-z0-9\s-]{2,40}$/,

  // Payment Gateway Card Number: 15 or 16 numeric digits (after stripping spaces)
  cardNumber: /^\d{15,16}$/,

  // Payment Gateway Expiry: MM/YY (month 01-12)
  cardExpiry: /^(0[1-9]|1[0-2])\/\d{2}$/,

  // Payment Gateway CVV: 3 or 4 numeric digits
  cardCvv: /^\d{3,4}$/,

  // Mobile Wallet Phone: 11 digits starting with 03 (e.g. 03001234567)
  walletPhone: /^03\d{9}$/,

  // Mobile Wallet MPIN: 4 numeric digits
  walletMpin: /^\d{4}$/
};

// Expose regex patterns, Luhn checksum & expiry helpers globally for payment gateway
function isValidLuhnClient(digits) {
  if (!/^\d{15,16}$/.test(digits)) return false;
  let sum = 0;
  let alt = false;
  for (let i = digits.length - 1; i >= 0; i--) {
    let n = parseInt(digits.charAt(i), 10);
    if (alt) {
      n *= 2;
      if (n > 9) n -= 9;
    }
    sum += n;
    alt = !alt;
  }
  return (sum % 10) === 0;
}

function isCardExpiredClient(expiry) {
  const match = /^(0[1-9]|1[0-2])\/(\d{2})$/.exec(expiry);
  if (!match) return true;
  const expMonth = parseInt(match[1], 10);
  const expYear = 2000 + parseInt(match[2], 10);
  const now = new Date();
  const curYear = now.getFullYear();
  const curMonth = now.getMonth() + 1;
  return expYear < curYear || (expYear === curYear && expMonth < curMonth);
}

window.COURSERA_REGEX = REGEX;
window.isValidLuhnClient = isValidLuhnClient;
window.isCardExpiredClient = isCardExpiredClient;
window.setFieldError = setFieldError;
window.clearFieldError = clearFieldError;

/**
 * Displays an inline error message below an input field and marks it invalid.
 *
 * @param {HTMLElement} inputEl The form input element
 * @param {string}      message Error text to display
 */
function setFieldError(inputEl, message) {
  if (!inputEl) return;
  inputEl.classList.add('is-invalid');
  inputEl.classList.remove('is-valid');

  const group = inputEl.closest('.form-group') || inputEl.parentElement;
  const errorEl = group ? group.querySelector('.field-error') : null;
  if (errorEl) {
    errorEl.textContent = message;
  }
}

/**
 * Clears the error message for an input field and marks it valid.
 *
 * @param {HTMLElement} inputEl The form input element
 */
function clearFieldError(inputEl) {
  if (!inputEl) return;
  inputEl.classList.remove('is-invalid');
  inputEl.classList.add('is-valid');

  const group = inputEl.closest('.form-group') || inputEl.parentElement;
  const errorEl = group ? group.querySelector('.field-error') : null;
  if (errorEl) {
    errorEl.textContent = '';
  }
}

/**
 * Attaches client-side validation rules to all forms on the current page.
 */
document.addEventListener('DOMContentLoaded', function () {
  // --------------------------------------------------------------------------
  // A. SIGNUP FORM VALIDATION (signup.php)
  // --------------------------------------------------------------------------
  const signupForm = document.getElementById('signupForm');
  if (signupForm) {
    signupForm.addEventListener('submit', function (event) {
      let isValid = true;

      const fullName = document.getElementById('full_name');
      const email = document.getElementById('email');
      const password = document.getElementById('password');
      const confirmPassword = document.getElementById('confirm_password');

      if (!REGEX.fullName.test(fullName.value.trim())) {
        setFieldError(fullName, 'Enter a valid full name (2-60 letters only).');
        isValid = false;
      } else {
        clearFieldError(fullName);
      }

      if (!REGEX.email.test(email.value.trim())) {
        setFieldError(email, 'Please enter a valid email address.');
        isValid = false;
      } else {
        clearFieldError(email);
      }

      if (!REGEX.password.test(password.value)) {
        setFieldError(password, 'Password must be 8+ chars with uppercase, lowercase, and a number.');
        isValid = false;
      } else {
        clearFieldError(password);
      }

      if (confirmPassword.value !== password.value || confirmPassword.value === '') {
        setFieldError(confirmPassword, 'Passwords do not match.');
        isValid = false;
      } else {
        clearFieldError(confirmPassword);
      }

      if (!isValid) {
        event.preventDefault();
      }
    });
  }

  // --------------------------------------------------------------------------
  // B. LOGIN FORM VALIDATION (login.php)
  // --------------------------------------------------------------------------
  const loginForm = document.getElementById('loginForm');
  if (loginForm) {
    loginForm.addEventListener('submit', function (event) {
      let isValid = true;
      const email = document.getElementById('email');
      const password = document.getElementById('password');

      if (!REGEX.email.test(email.value.trim())) {
        setFieldError(email, 'Please enter a valid email address.');
        isValid = false;
      } else {
        clearFieldError(email);
      }

      if (password.value.trim().length < 4) {
        setFieldError(password, 'Please enter your password.');
        isValid = false;
      } else {
        clearFieldError(password);
      }

      if (!isValid) {
        event.preventDefault();
      }
    });
  }

  // --------------------------------------------------------------------------
  // C. OTP VERIFICATION FORM VALIDATION (verify_otp.php)
  // --------------------------------------------------------------------------
  const otpForm = document.getElementById('otpForm');
  if (otpForm) {
    otpForm.addEventListener('submit', function (event) {
      const otpInput = document.getElementById('otp_code');
      if (!REGEX.otp.test(otpInput.value.trim())) {
        setFieldError(otpInput, 'OTP must be exactly 6 numeric digits.');
        event.preventDefault();
      } else {
        clearFieldError(otpInput);
      }
    });
  }

  // --------------------------------------------------------------------------
  // D. FORGOT / RESET PASSWORD FORM VALIDATION (forgot_password.php)
  // --------------------------------------------------------------------------
  const resetRequestForm = document.getElementById('resetRequestForm');
  if (resetRequestForm) {
    resetRequestForm.addEventListener('submit', function (event) {
      const email = document.getElementById('reset_email');
      if (!REGEX.email.test(email.value.trim())) {
        setFieldError(email, 'Please enter a valid registered email address.');
        event.preventDefault();
      } else {
        clearFieldError(email);
      }
    });
  }

  const resetConfirmForm = document.getElementById('resetConfirmForm');
  if (resetConfirmForm) {
    resetConfirmForm.addEventListener('submit', function (event) {
      let isValid = true;
      const otp = document.getElementById('reset_otp');
      const newPass = document.getElementById('new_password');

      if (!REGEX.otp.test(otp.value.trim())) {
        setFieldError(otp, 'OTP must be exactly 6 digits.');
        isValid = false;
      } else {
        clearFieldError(otp);
      }

      if (!REGEX.password.test(newPass.value)) {
        setFieldError(newPass, 'New password must be 8+ chars with uppercase, lowercase, and a number.');
        isValid = false;
      } else {
        clearFieldError(newPass);
      }

      if (!isValid) {
        event.preventDefault();
      }
    });
  }

  // --------------------------------------------------------------------------
  // E. INSTRUCTOR CREATE / EDIT COURSE FORM VALIDATION (instructor.php)
  // --------------------------------------------------------------------------
  const courseForm = document.getElementById('courseForm');
  if (courseForm) {
    courseForm.addEventListener('submit', function (event) {
      let isValid = true;
      const title = document.getElementById('title');
      const partner = document.getElementById('partner_name');
      const duration = document.getElementById('duration');
      const price = document.getElementById('price');
      const description = document.getElementById('description');

      if (!REGEX.courseTitle.test(title.value.trim())) {
        setFieldError(title, 'Course title must be 5 to 150 valid characters.');
        isValid = false;
      } else {
        clearFieldError(title);
      }

      if (partner.value.trim().length < 2) {
        setFieldError(partner, 'Enter a university or company partner name.');
        isValid = false;
      } else {
        clearFieldError(partner);
      }

      if (!REGEX.duration.test(duration.value.trim())) {
        setFieldError(duration, 'Enter a valid duration (e.g., "6 Weeks").');
        isValid = false;
      } else {
        clearFieldError(duration);
      }

      if (!REGEX.price.test(price.value.trim())) {
        setFieldError(price, 'Enter a valid non-negative price (e.g., 0 or 39.00).');
        isValid = false;
      } else {
        clearFieldError(price);
      }

      if (description.value.trim().length < 20) {
        setFieldError(description, 'Description must be at least 20 characters long.');
        isValid = false;
      } else {
        clearFieldError(description);
      }

      if (!isValid) {
        event.preventDefault();
      }
    });
  }

  // --------------------------------------------------------------------------
  // F. PROFILE UPDATE FORM VALIDATION (profile.php)
  // --------------------------------------------------------------------------
  const profileForm = document.getElementById('profileForm');
  if (profileForm) {
    profileForm.addEventListener('submit', function (event) {
      let isValid = true;
      const fullName = document.getElementById('profile_full_name');
      const newPass = document.getElementById('profile_new_password');

      if (!REGEX.fullName.test(fullName.value.trim())) {
        setFieldError(fullName, 'Enter a valid full name (2-60 letters).');
        isValid = false;
      } else {
        clearFieldError(fullName);
      }

      // New password is optional on profile update, but if typed, validate it
      if (newPass && newPass.value.trim() !== '' && !REGEX.password.test(newPass.value)) {
        setFieldError(newPass, 'New password must be 8+ chars with uppercase, lowercase, and a number.');
        isValid = false;
      } else if (newPass) {
        clearFieldError(newPass);
      }

      if (!isValid) {
        event.preventDefault();
      }
    });
  }
});
