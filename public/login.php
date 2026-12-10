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
$recoveryError = '';
$openRecoveryModal = false;
$savedEmail = $_COOKIE['hiroba_saved_email'] ?? '';
$emailInput = $savedEmail;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $submittedToken = (string)($_POST['csrf_token'] ?? '');
  $formAction = trim((string)($_POST['form_action'] ?? 'login'));

  if (!verifyCsrfToken($submittedToken)) {
    $msg = 'Security validation failed (CSRF). Please refresh the page and try again.';
    if ($formAction === 'recovery_request') {
      $recoveryError = $msg;
      $openRecoveryModal = true;
    } else {
      $errorMessage = $msg;
    }
  } elseif ($formAction === 'recovery_request') {
    if (isBotSubmission('recovery', 2)) {
      $recoveryError = 'Automated submission detected. Please try again normally.';
      $openRecoveryModal = true;
    } elseif (!checkRateLimit('recovery', 3, 900)) {
      $recoveryError = 'Too many recovery requests. Please wait 15 minutes before submitting another request.';
      $openRecoveryModal = true;
    } else {
      $recName = trim((string)($_POST['rec_name'] ?? ''));
      $recEmail = mb_strtolower(trim((string)($_POST['rec_email'] ?? '')));
      $recStudentId = trim((string)($_POST['rec_student_id'] ?? ''));
      $recReason = trim((string)($_POST['rec_reason'] ?? ''));

      if (mb_strlen($recName) < 2 || mb_strlen($recName) > 80) {
        $recoveryError = 'Please enter your full name (2 to 80 characters).';
        $openRecoveryModal = true;
      } elseif (!filter_var($recEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($recEmail) > 190) {
        $recoveryError = 'Please enter a valid registered university email address.';
        $openRecoveryModal = true;
      } elseif (mb_strlen($recStudentId) > 30) {
        $recoveryError = 'Student ID cannot exceed 30 characters.';
        $openRecoveryModal = true;
      } elseif (mb_strlen($recReason) < 5 || mb_strlen($recReason) > 500) {
        $recoveryError = 'Please describe your recovery issue (5 to 500 characters).';
        $openRecoveryModal = true;
      } else {
        try {
          $pdo = getDbConnection();
          $pdo->exec('
            CREATE TABLE IF NOT EXISTS recovery_requests (
              id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
              user_id INT NULL,
              full_name VARCHAR(80) NOT NULL,
              email VARCHAR(190) NOT NULL,
              student_id VARCHAR(30) NULL,
              reason VARCHAR(500) NOT NULL,
              status ENUM(\'pending\', \'resolved\', \'dismissed\') NOT NULL DEFAULT \'pending\',
              resolved_by INT NULL,
              created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              FOREIGN KEY (user_id) REFERENCES users(id),
              FOREIGN KEY (resolved_by) REFERENCES users(id)
            )
          ');

          // Silently match non-admin user without leaking account existence
          $uStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email AND is_admin = 0 LIMIT 1');
          $uStmt->execute([':email' => $recEmail]);
          $matchedUserId = $uStmt->fetchColumn();
          $linkedUserId = $matchedUserId !== false ? (int)$matchedUserId : null;

          // Avoid duplicate pending spam from the same email within 10 minutes
          $dupStmt = $pdo->prepare('
            SELECT id FROM recovery_requests
            WHERE email = :email AND status = \'pending\' AND created_at > DATE_SUB(NOW(), INTERVAL 10 MINUTE)
            LIMIT 1
          ');
          $dupStmt->execute([':email' => $recEmail]);

          if (!$dupStmt->fetch()) {
            $ins = $pdo->prepare('
              INSERT INTO recovery_requests (user_id, full_name, email, student_id, reason, status, created_at)
              VALUES (:user_id, :full_name, :email, :student_id, :reason, \'pending\', NOW())
            ');
            $ins->bindValue(':user_id', $linkedUserId, $linkedUserId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $ins->bindValue(':full_name', $recName, PDO::PARAM_STR);
            $ins->bindValue(':email', $recEmail, PDO::PARAM_STR);
            $ins->bindValue(':student_id', $recStudentId !== '' ? $recStudentId : null, $recStudentId !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $ins->bindValue(':reason', $recReason, PDO::PARAM_STR);
            $ins->execute();
          }

          setFlash('success', 'Your account recovery request has been sent to the Hiroba Admin Desk for verification.');
          redirect('login.php');
        } catch (PDOException $e) {
          $recoveryError = 'Unable to submit your recovery request right now. Please try again shortly.';
          $openRecoveryModal = true;
        }
      }
    }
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
            Forgot your password or locked out?
            <button
              type="button"
              class="btn btn-link p-0 align-baseline small text-decoration-underline border-0"
              style="color: var(--accent);"
              data-bs-toggle="modal"
              data-bs-target="#recoveryRequestModal">
              Request Account Recovery
            </button>
          </small>
          <p class="small text-muted mb-0">
            Do not have an account? <a href="<?= e(url('register.php')) ?>" class="text-decoration-none" style="color: var(--accent); font-weight: 400;">Join Plaza here</a>.
          </p>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Account Recovery Request Modal -->
<div class="modal fade" id="recoveryRequestModal" tabindex="-1" aria-labelledby="recoveryRequestModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="background-color: var(--surface); border: 1px solid var(--line); border-radius: var(--radius); color: var(--ink);">
      <div class="modal-header border-bottom" style="border-color: var(--line) !important;">
        <div>
          <span class="eyebrow d-block mb-1">Admin Desk Support</span>
          <h2 class="modal-title h4 mb-0" id="recoveryRequestModalLabel">Request Account Recovery</h2>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form action="<?= e(url('login.php')) ?>" method="POST" id="recovery-request-form" novalidate>
        <?= csrfField() ?>
        <?= honeypotField('recovery') ?>
        <input type="hidden" name="form_action" value="recovery_request">
        <div class="modal-body p-4">
          <p class="small text-muted mb-3">
            Submit your details below. Your request will go directly to the Hiroba Admin Desk for identity verification and password reset or account unlock.
          </p>

          <?php if ($recoveryError !== ''): ?>
            <div class="alert alert-danger d-flex align-items-center gap-2 mb-3" role="alert" style="background-color: var(--danger-soft); border-color: transparent; color: var(--danger); font-size: 0.85rem;">
              <?= renderIcon('alert', 'icon flex-shrink-0') ?>
              <div><?= e($recoveryError) ?></div>
            </div>
          <?php endif; ?>

          <div class="mb-3">
            <label for="rec-name" class="form-label">Full Name</label>
            <input type="text" name="rec_name" id="rec-name" class="form-control" placeholder="e.g., Juan Dela Cruz" value="<?= e((string)($_POST['rec_name'] ?? '')) ?>" maxlength="80" required>
          </div>

          <div class="mb-3">
            <label for="rec-email" class="form-label">Your Registered University Email</label>
            <input type="email" name="rec_email" id="rec-email" class="form-control" placeholder="e.g., student@campus.edu.ph" value="<?= e((string)($_POST['rec_email'] ?? '')) ?>" maxlength="190" required>
          </div>

          <div class="mb-3">
            <label for="rec-role" class="form-label">Account Type</label>
            <select name="rec_role" id="rec-role" class="form-select">
              <option value="buyer" <?= (($_POST['rec_role'] ?? 'buyer') === 'buyer') ? 'selected' : '' ?>>Student / Buyer</option>
              <option value="seller" <?= (($_POST['rec_role'] ?? '') === 'seller') ? 'selected' : '' ?>>Student Seller</option>
            </select>
          </div>

          <div class="mb-3" id="rec-student-id-wrap" style="display: <?= (($_POST['rec_role'] ?? 'buyer') === 'seller') ? 'block' : 'none' ?>;">
            <label for="rec-student-id" class="form-label">Student ID</label>
            <input type="text" name="rec_student_id" id="rec-student-id" class="form-control font-monospace" placeholder="e.g., 2023-01452" value="<?= e((string)($_POST['rec_student_id'] ?? '')) ?>" maxlength="30">
          </div>

          <div class="mb-1">
            <label for="rec-reason" class="form-label">Issue & Verification Notes</label>
            <textarea name="rec_reason" id="rec-reason" class="form-control" rows="3" maxlength="500" placeholder="e.g., Forgot my password / Account locked after failed logins..." required><?= e((string)($_POST['rec_reason'] ?? '')) ?></textarea>
          </div>
        </div>
        <div class="modal-footer border-top" style="border-color: var(--line) !important;">
          <button type="button" class="btn-tactile btn-outline" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" id="recovery-submit-btn" class="btn-tactile btn-accent" disabled>Submit Request</button>
        </div>
      </form>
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

    // Recovery Request Modal: Toggle Student ID for Sellers + Auto-disable submit button
    const recName = document.getElementById('rec-name');
    const recEmail = document.getElementById('rec-email');
    const recRole = document.getElementById('rec-role');
    const recStudentIdWrap = document.getElementById('rec-student-id-wrap');
    const recStudentId = document.getElementById('rec-student-id');
    const recReason = document.getElementById('rec-reason');
    const recSubmit = document.getElementById('recovery-submit-btn');

    if (recName && recEmail && recReason && recSubmit) {
      const updateRecoveryBtn = () => {
        const isSellerRole = recRole && recRole.value === 'seller';
        if (recStudentIdWrap) {
          recStudentIdWrap.style.display = isSellerRole ? 'block' : 'none';
        }
        if (recStudentId) {
          recStudentId.required = isSellerRole;
          if (!isSellerRole) recStudentId.value = '';
        }

        const sellerIdOk = !isSellerRole || (recStudentId && recStudentId.value.trim() !== '');
        const ready =
          recName.value.trim().length >= 2 &&
          recEmail.value.trim() !== '' &&
          sellerIdOk &&
          recReason.value.trim().length >= 5;
        recSubmit.disabled = !ready;
      };
      [recName, recEmail, recRole, recStudentId, recReason].filter(Boolean).forEach(el => {
        el.addEventListener('input', updateRecoveryBtn);
        el.addEventListener('change', updateRecoveryBtn);
      });
      updateRecoveryBtn();
    }

    <?php if ($openRecoveryModal): ?>
      const recModalEl = document.getElementById('recoveryRequestModal');
      if (recModalEl && typeof bootstrap !== 'undefined') {
        new bootstrap.Modal(recModalEl).show();
      }
    <?php endif; ?>
  });
</script>

<?php
renderFooter();
