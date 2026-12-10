<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/functions.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/layout.php';

// Only unauthenticated guests can register for new accounts
requireGuest();

$errors = [];
$nameInput = '';
$emailInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $submittedToken = (string)($_POST['csrf_token'] ?? '');
  if (!verifyCsrfToken($submittedToken)) {
    $errors['general'] = 'Security validation failed (CSRF). Please refresh the page and try again.';
  } elseif (isBotSubmission('register', 2)) {
    $errors['general'] = 'Automated submission detected. Please try again normally.';
  } elseif (!checkRateLimit('register', 5, 3600)) {
    $errors['general'] = 'Too many registration attempts. Please wait a while before trying again.';
  } else {
    $nameInput = trim((string)($_POST['name'] ?? ''));
    $emailInput = trim((string)($_POST['email'] ?? ''));
    $passwordInput = (string)($_POST['password'] ?? '');
    $passwordConfirmInput = (string)($_POST['password_confirm'] ?? '');
    $acceptTerms = isset($_POST['accept_terms']);

    // Validation Rules
    if ($nameInput === '') {
      $errors['name'] = 'Full legal or campus name is required.';
    } elseif (mb_strlen($nameInput) > 80) {
      $errors['name'] = 'Name cannot exceed 80 characters.';
    }

    if ($emailInput === '') {
      $errors['email'] = 'University email address is required.';
    } elseif (!filter_var($emailInput, FILTER_VALIDATE_EMAIL)) {
      $errors['email'] = 'Please enter a valid email address.';
    } elseif (mb_strlen($emailInput) > 100) {
      $errors['email'] = 'Email address cannot exceed 100 characters.';
    }

    if ($passwordInput === '') {
      $errors['password'] = 'Password is required.';
    } elseif (strlen($passwordInput) < 8) {
      $errors['password'] = 'Password must be at least 8 characters long.';
    }

    if ($passwordConfirmInput !== $passwordInput) {
      $errors['password_confirm'] = 'Passwords do not match.';
    }

    if (!$acceptTerms) {
      $errors['terms'] = 'You must agree to the academic integrity terms.';
    }

    // Process Registration if validation succeeds
    if (empty($errors)) {
      $regResult = registerStudent($nameInput, $emailInput, $passwordInput);

      if ($regResult['success']) {
        // Automatically authenticate the new user
        attemptLogin($emailInput, $passwordInput, false);
        setFlash('success', 'Your student account has been created successfully. Welcome to Hiroba!');
        redirect('dashboard.php');
      } else {
        $errors['email'] = $regResult['message'];
      }
    }
  }
}

renderHeader('Create Account', ['current_page' => 'register']);
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-md-9 col-lg-6">
      <div class="card auth-card border-0 p-3 p-sm-4 p-md-5">
        <!-- Heading -->
        <div class="text-center mb-4">
          <span class="eyebrow">Academic Student Registration</span>
          <h1 class="h2 mt-1 mb-2">Create your Hiroba Account</h1>
          <p class="body-text small text-muted mb-0">Join your campus community to discover services, hire student freelancers, or offer skills.</p>
        </div>

        <!-- General Alert Banner -->
        <?php if (!empty($errors['general'])): ?>
          <div class="alert alert-danger d-flex align-items-center gap-2 mb-4" role="alert" style="background-color: var(--danger-soft); border-color: transparent; color: var(--danger); font-size: 0.88rem;">
            <?= renderIcon('alert', 'icon flex-shrink-0') ?>
            <div><?= e($errors['general']) ?></div>
          </div>
        <?php endif; ?>

        <!-- Registration Form -->
        <form action="<?= e(url('register.php')) ?>" method="POST" id="register-form" novalidate>
          <?= csrfField() ?>
          <?= honeypotField('register') ?>

          <div class="mb-3">
            <label for="reg-name" class="form-label">Full Name</label>
            <input
              type="text"
              name="name"
              id="reg-name"
              class="form-control <?= (!empty($errors['name']) ? 'is-invalid' : '') ?>"
              placeholder="e.g., Juan Dela Cruz"
              value="<?= e($nameInput) ?>"
              required
              autocomplete="name"
              enterkeyhint="next"
              autofocus>
            <?php if (!empty($errors['name'])): ?>
              <div class="invalid-feedback"><?= e($errors['name']) ?></div>
            <?php endif; ?>
          </div>

          <div class="mb-3">
            <label for="reg-email" class="form-label">University Email Address</label>
            <input
              type="email"
              name="email"
              id="reg-email"
              class="form-control <?= (!empty($errors['email']) ? 'is-invalid' : '') ?>"
              placeholder="e.g., yourname@campus.edu.ph"
              value="<?= e($emailInput) ?>"
              required
              autocomplete="email"
              enterkeyhint="next">
            <?php if (!empty($errors['email'])): ?>
              <div class="invalid-feedback"><?= e($errors['email']) ?></div>
            <?php endif; ?>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label for="reg-password" class="form-label">Password (Min. 8 chars)</label>
              <div class="position-relative mt-1">
                <input
                  type="password"
                  name="password"
                  id="reg-password"
                  class="form-control <?= (!empty($errors['password']) ? 'is-invalid' : '') ?>"
                  placeholder="Choose a strong password"
                  required
                  autocomplete="new-password"
                  enterkeyhint="next"
                  style="padding-right: 45px !important;">
                <button type="button" class="btn position-absolute top-50 translate-middle-y text-muted border-0 shadow-none d-flex align-items-center justify-content-center toggle-password" data-target="reg-password" style="right: 10px; z-index: 5; padding: 0; width: 32px; height: 32px;" aria-label="Toggle password visibility">
                  <svg class="eye-closed" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                    <line x1="1" y1="1" x2="23" y2="23"></line>
                  </svg>
                  <svg class="eye-open" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: none;">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                  </svg>
                </button>
              </div>
              <?php if (!empty($errors['password'])): ?>
                <div class="invalid-feedback d-block"><?= e($errors['password']) ?></div>
              <?php endif; ?>
            </div>

            <div class="col-md-6">
              <label for="reg-password-confirm" class="form-label">Confirm Password</label>
              <div class="position-relative mt-1">
                <input
                  type="password"
                  name="password_confirm"
                  id="reg-password-confirm"
                  class="form-control <?= (!empty($errors['password_confirm']) ? 'is-invalid' : '') ?>"
                  placeholder="Repeat password"
                  required
                  autocomplete="new-password"
                  enterkeyhint="done"
                  style="padding-right: 45px !important;">
                <button type="button" class="btn position-absolute top-50 translate-middle-y text-muted border-0 shadow-none d-flex align-items-center justify-content-center toggle-password" data-target="reg-password-confirm" style="right: 10px; z-index: 5; padding: 0; width: 32px; height: 32px;" aria-label="Toggle password visibility">
                  <svg class="eye-closed" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                    <line x1="1" y1="1" x2="23" y2="23"></line>
                  </svg>
                  <svg class="eye-open" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: none;">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                  </svg>
                </button>
              </div>
              <?php if (!empty($errors['password_confirm'])): ?>
                <div class="invalid-feedback d-block"><?= e($errors['password_confirm']) ?></div>
              <?php endif; ?>
            </div>
          </div>

          <div class="mb-4">
            <div class="form-check">
              <input
                class="form-check-input <?= (!empty($errors['terms']) ? 'is-invalid' : '') ?>"
                type="checkbox"
                name="accept_terms"
                id="accept_terms"
                value="1"
                required>
              <label class="form-check-label small text-muted" for="accept_terms">
                I agree to the <a href="#codeOfConductModal" data-bs-toggle="modal" data-bs-target="#codeOfConductModal" class="text-decoration-underline" style="color: var(--accent);">Hiroba Code of Conduct</a> and commit to upholding peer collaboration and academic integrity standards.
              </label>
              <?php if (!empty($errors['terms'])): ?>
                <div class="invalid-feedback d-block"><?= e($errors['terms']) ?></div>
              <?php endif; ?>
            </div>
          </div>

          <button type="submit" id="register-submit-btn" class="btn-tactile btn-accent w-100 justify-content-center" disabled>
            <?= renderIcon('check', 'icon') ?>
            <span>Complete Registration</span>
          </button>
        </form>

        <div class="mt-4 pt-3 border-top text-center">
          <p class="small text-muted mb-0">
            Already have an account? <a href="<?= e(url('login.php')) ?>" class="text-decoration-none" style="color: var(--accent); font-weight: 400;">Sign in here</a>.
          </p>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    const toggleButtons = document.querySelectorAll('.toggle-password');

    toggleButtons.forEach(button => {
      button.addEventListener('click', function() {
        const targetId = this.getAttribute('data-target');
        const input = document.getElementById(targetId);
        if (!input) return;

        const isPassword = input.getAttribute('type') === 'password';
        input.setAttribute('type', isPassword ? 'text' : 'password');

        const eyeOpen = this.querySelector('.eye-open');
        const eyeClosed = this.querySelector('.eye-closed');

        if (isPassword) {
          eyeOpen.style.display = 'block';
          eyeClosed.style.display = 'none';
        } else {
          eyeOpen.style.display = 'none';
          eyeClosed.style.display = 'block';
        }
      });
    });

    const form = document.getElementById('register-form');
    const nameInput = document.getElementById('reg-name');
    const emailInput = document.getElementById('reg-email');
    const passwordInput = document.getElementById('reg-password');
    const confirmInput = document.getElementById('reg-password-confirm');
    const termsCheckbox = document.getElementById('accept_terms');
    const submitBtn = document.getElementById('register-submit-btn');

    if (form && nameInput && emailInput && passwordInput && confirmInput && termsCheckbox && submitBtn) {
      const textFields = [nameInput, emailInput, passwordInput, confirmInput];

      const updateSubmitState = () => {
        const allFilled =
          nameInput.value.trim() !== '' &&
          emailInput.value.trim() !== '' &&
          passwordInput.value !== '' &&
          confirmInput.value !== '' &&
          termsCheckbox.checked;
        submitBtn.disabled = !allFilled;
      };

      const focusFirstIncomplete = () => {
        const firstEmpty = textFields.find(f => (f.type === 'password' ? f.value === '' : f.value.trim() === ''));
        if (firstEmpty) {
          firstEmpty.focus();
        } else if (!termsCheckbox.checked) {
          termsCheckbox.focus();
        }
      };

      textFields.forEach((field, index) => {
        field.addEventListener('input', updateSubmitState);
        field.addEventListener('change', updateSubmitState);

        field.addEventListener('keydown', function(e) {
          if (e.key !== 'Enter') return;
          e.preventDefault();

          const nextField = textFields[index + 1];
          if (nextField) {
            nextField.focus();
          } else {
            updateSubmitState();
            if (!submitBtn.disabled) {
              form.requestSubmit();
            } else {
              focusFirstIncomplete();
            }
          }
        });
      });

      termsCheckbox.addEventListener('change', updateSubmitState);
      termsCheckbox.addEventListener('keydown', function(e) {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        updateSubmitState();
        if (!submitBtn.disabled) {
          form.requestSubmit();
        } else {
          focusFirstIncomplete();
        }
      });

      updateSubmitState();
      setTimeout(updateSubmitState, 150);
      setTimeout(updateSubmitState, 500);
    }
  });
</script>

<?php
renderFooter();
