<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/functions.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/layout.php';

// Only unauthenticated guests can access the login portal
requireGuest();

$errorMessage = '';
$savedEmail = $_COOKIE['hiroba_saved_email'] ?? '';
$emailInput = $savedEmail;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $submittedToken = (string)($_POST['csrf_token'] ?? '');
  if (!verifyCsrfToken($submittedToken)) {
    $errorMessage = 'Security validation failed (CSRF). Please refresh the page and try again.';
  } else {
    $emailInput = trim((string)($_POST['email'] ?? ''));
    $passwordInput = (string)($_POST['password'] ?? '');
    $rememberEmail = isset($_POST['remember_email']);

    if ($emailInput === '' || $passwordInput === '') {
      $errorMessage = 'Please enter both your university email address and password.';
    } else {
      $loginResult = attemptLogin($emailInput, $passwordInput, $rememberEmail);

      if ($loginResult['success']) {
        setFlash('success', 'Welcome back, ' . ($_SESSION['user_name'] ?? 'Student') . '!');
        if (isAdmin()) {
          redirect('admin.php');
        } else {
          redirect('dashboard.php');
        }
      } else {
        $errorMessage = $loginResult['message'];
      }
    }
  }
}

renderHeader('Sign In', ['current_page' => 'login']);
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-5">
      <div class="card auth-card border-0 p-3 p-sm-4 p-md-5">
        <!-- Heading -->
        <div class="text-center mb-4">
          <span class="eyebrow">Student Authentication</span>
          <h1 class="h2 mt-1 mb-2">Sign in to Hiroba</h1>
          <p class="body-text small text-muted mb-0">Enter your university credentials to access your campus workspace.</p>
        </div>

        <!-- Feedback Alert Banner -->
        <?php if ($errorMessage !== ''): ?>
          <div class="alert alert-danger d-flex align-items-center gap-2 mb-4" role="alert" style="background-color: var(--danger-soft); border-color: transparent; color: var(--danger); font-size: 0.88rem;">
            <?= renderIcon('alert', 'icon flex-shrink-0') ?>
            <div><?= e($errorMessage) ?></div>
          </div>
        <?php endif; ?>

        <!-- Login Form -->
        <form action="<?= e(url('login.php')) ?>" method="POST" id="login-form" novalidate>
          <?= csrfField() ?>

          <div class="mb-3">
            <label for="login-email" class="form-label">University Email Address</label>
            <input
              type="email"
              name="email"
              id="login-email"
              class="form-control <?= ($errorMessage !== '' ? 'is-invalid' : '') ?>"
              placeholder="e.g., student@campus.edu.ph"
              value="<?= e($emailInput) ?>"
              required
              autocomplete="email"
              enterkeyhint="next"
              autofocus>
          </div>

          <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center">
              <label for="login-password" class="form-label mb-0">Password</label>
            </div>

            <!-- Relative container para pantay ang alignment -->
            <div class="position-relative mt-1">
              <input
                type="password"
                name="password"
                id="login-password"
                class="form-control <?= ($errorMessage !== '' ? 'is-invalid' : '') ?>"
                placeholder="Enter your account password"
                required
                autocomplete="current-password"
                enterkeyhint="done"
                style="padding-right: 45px !important;">

              <!-- Eye Icon Button -->
              <button
                type="button"
                id="togglePassword"
                class="btn position-absolute top-50 translate-middle-y text-muted border-0 shadow-none d-flex align-items-center justify-content-center"
                style="right: 10px; z-index: 5; padding: 0; width: 32px; height: 32px;"
                aria-label="Toggle password visibility">

                <!-- Eye Closed SVG -->
                <svg id="eye-closed" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                  <line x1="1" y1="1" x2="23" y2="23"></line>
                </svg>

                <!-- Eye Open SVG -->
                <svg id="eye-open" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: none;">
                  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                  <circle cx="12" cy="12" r="3"></circle>
                </svg>
              </button>
            </div>
          </div>

          <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="form-check">
              <input
                class="form-check-input"
                type="checkbox"
                name="remember_email"
                id="remember_email"
                value="1"
                <?= ($savedEmail !== '' ? 'checked' : '') ?>>
              <label class="form-check-label small text-muted" for="remember_email">
                Remember my email
              </label>
            </div>
          </div>

          <button type="submit" id="login-submit-btn" class="btn-tactile btn-accent w-100 justify-content-center" disabled>
            <?= renderIcon('check', 'icon') ?>
            <span>Sign In</span>
          </button>
        </form>

        <!-- Recovery Help Section -->
        <div class="mt-4 pt-3 border-top text-center">
          <small class="text-muted d-block mb-2">
            Forgot your password? Contact Hiroba Administration at
            <a href="mailto:admin@hiroba.edu.ph?subject=Hiroba%20Account%20Recovery%20Request" class="text-decoration-underline" style="color: var(--accent);">admin@hiroba.edu.ph</a>
            with your full name, registered university email, and Student ID for identity verification and password reset.
          </small>
          <p class="small text-muted mb-0">
            Do not have an account? <a href="<?= e(url('register.php')) ?>" class="text-decoration-none" style="color: var(--accent); font-weight: 400;">Join Plaza here</a>.
          </p>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('login-form');
    const emailInput = document.getElementById('login-email');
    const passwordInput = document.getElementById('login-password');
    const submitBtn = document.getElementById('login-submit-btn');
    const togglePassword = document.getElementById('togglePassword');
    const eyeOpen = document.getElementById('eye-open');
    const eyeClosed = document.getElementById('eye-closed');

    if (togglePassword && passwordInput) {
      togglePassword.addEventListener('click', function() {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);

        if (type === 'text') {
          eyeOpen.style.display = 'block';
          eyeClosed.style.display = 'none';
        } else {
          eyeOpen.style.display = 'none';
          eyeClosed.style.display = 'block';
        }
      });
    }

    if (form && emailInput && passwordInput && submitBtn) {
      const fields = [emailInput, passwordInput];

      const updateSubmitState = () => {
        const allFilled = emailInput.value.trim() !== '' && passwordInput.value !== '';
        submitBtn.disabled = !allFilled;
      };

      fields.forEach((field, index) => {
        field.addEventListener('input', updateSubmitState);
        field.addEventListener('change', updateSubmitState);

        field.addEventListener('keydown', function(e) {
          if (e.key !== 'Enter') return;
          e.preventDefault();

          const nextField = fields[index + 1];
          if (nextField) {
            nextField.focus();
          } else {
            updateSubmitState();
            if (!submitBtn.disabled) {
              form.requestSubmit();
            } else {
              const firstEmpty = fields.find(f => f.value.trim() === '');
              if (firstEmpty) firstEmpty.focus();
            }
          }
        });
      });

      updateSubmitState();
      setTimeout(updateSubmitState, 150);
      setTimeout(updateSubmitState, 500);
    }
  });
</script>

<?php
renderFooter();
