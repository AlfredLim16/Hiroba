// Hiroba Master Client Script
// Zero-build vanilla JavaScript for UI interactions, theme switching, and notifications

document.addEventListener('DOMContentLoaded', function () {
  'use strict';

  // 1. Theme Switcher and Persistence
  initThemeToggle();

  // 2. Flash Toast System
  initFlashToasts();

  // 3. Skeleton Loading Content Transitions
  initSkeletonTransitions();

  // 4. Smooth Horizontal Scrolling for Categories and Filter Tabs
  initHorizontalScroll();

  // 5. Inline New Category Toggle on Service Forms
  initNewCategoryToggle();

  // 6. Blur focused descendants before Bootstrap applies aria-hidden on modals
  initModalFocusFix();

  // 7. Prevent double-submit & show loading feedback on POST forms
  initFormSubmitLoading();

  // 8. Global password visibility toggles (.js-toggle-password)
  initPasswordToggles();

  // 9. Instant client-side image upload previews
  initImageUploadPreviews();
});

// Reads the current theme and sets up all theme toggle buttons
function initThemeToggle() {
  const toggleButtons = document.querySelectorAll('.btn-theme-toggle');
  if (toggleButtons.length === 0) {
    return;
  }

  toggleButtons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
      const nextTheme = currentTheme === 'dark' ? 'light' : 'dark';

      document.documentElement.setAttribute('data-theme', nextTheme);
      document.documentElement.setAttribute('data-bs-theme', nextTheme);
      document.cookie = 'hiroba_theme=' + nextTheme + '; path=/; max-age=31536000; SameSite=Lax';

      // Synchronize icons across all toggle buttons in DOM
      toggleButtons.forEach(function (b) {
        const lightIcon = b.querySelector('.theme-icon--light');
        const darkIcon = b.querySelector('.theme-icon--dark');
        if (lightIcon && darkIcon) {
          if (nextTheme === 'dark') {
            lightIcon.style.display = 'inline-block';
            darkIcon.style.display = 'none';
          } else {
            lightIcon.style.display = 'none';
            darkIcon.style.display = 'inline-block';
          }
        }
      });
    });
  });
}

// Auto-dismisses flash toasts after 4000ms with a smooth countdown progress bar
function initFlashToasts() {
  const toasts = document.querySelectorAll('.hiroba-toast');
  toasts.forEach(function (toast) {
    const bar = toast.querySelector('.hiroba-toast__bar');
    const closeBtn = toast.querySelector('.hiroba-toast__close');

    if (bar) {
      // Double rAF guarantees initial 100% width is painted before transitioning to 0%
      requestAnimationFrame(function () {
        requestAnimationFrame(function () {
          bar.style.width = '0%';
        });
      });
    }

    const timer = setTimeout(function () {
      dismissToast(toast);
    }, 4000);

    if (closeBtn) {
      closeBtn.addEventListener('click', function () {
        clearTimeout(timer);
        dismissToast(toast);
      });
    }
  });
}

// Fades out and removes a toast element from the DOM
function dismissToast(toast) {
  toast.style.opacity = '0';
  toast.style.transform = 'translateY(-8px)';
  setTimeout(function () {
    if (toast.parentNode) {
      toast.parentNode.removeChild(toast);
    }
  }, 200);
}

// Crossfades skeleton placeholder containers into real content
function initSkeletonTransitions() {
  const skeletonContainers = document.querySelectorAll('[data-skeleton-container]');
  skeletonContainers.forEach(function (container) {
    const realContent = container.querySelector('[data-real-content]');
    const skeletonPlaceholder = container.querySelector('[data-skeleton-placeholder]');

    if (realContent && skeletonPlaceholder) {
      skeletonPlaceholder.classList.add('skeleton-fade-out');
      setTimeout(function () {
        skeletonPlaceholder.style.display = 'none';
        realContent.style.display = 'block';
        realContent.classList.add('content-fade-in');
        container.removeAttribute('aria-busy');
      }, 200);
    }
  });
}

// Translates mouse wheel actions to horizontal scroll and provides drag-to-scroll
function initHorizontalScroll() {
  const rows = document.querySelectorAll('.nav-pill-row');
  rows.forEach(function (row) {
    row.addEventListener('wheel', function (e) {
      if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
        e.preventDefault();
        row.scrollLeft += e.deltaY;
      }
    }, { passive: false });

    let isDown = false;
    let hasDragged = false;
    let startX = 0;
    let scrollLeft = 0;

    row.addEventListener('mousedown', function (e) {
      isDown = true;
      hasDragged = false;
      startX = e.pageX - row.offsetLeft;
      scrollLeft = row.scrollLeft;
    });

    row.addEventListener('mouseleave', function () {
      isDown = false;
    });

    row.addEventListener('mouseup', function () {
      isDown = false;
    });

    row.addEventListener('mousemove', function (e) {
      if (!isDown) {
        return;
      }
      const x = e.pageX - row.offsetLeft;
      if (Math.abs(x - startX) > 5) {
        hasDragged = true;
      }
      if (!hasDragged) {
        return;
      }
      e.preventDefault();
      const walk = (x - startX) * 1.5;
      row.scrollLeft = scrollLeft - walk;
    });

    row.addEventListener('click', function (e) {
      if (hasDragged) {
        e.preventDefault();
        e.stopPropagation();
        hasDragged = false;
      }
    }, true);
  });
}

// Reveals inline new-category inputs when '+ Add new category...' is selected
function initNewCategoryToggle() {
  const select = document.getElementById('service-category');
  const fields = document.getElementById('new-category-fields');
  if (!select || !fields) {
    return;
  }

  const nameInput = fields.querySelector('input[name="new_category_name"]');
  const syncVisibility = function () {
    const isNew = select.value === '__new__';
    fields.classList.toggle('d-none', !isNew);
    if (nameInput) {
      nameInput.required = isNew;
    }
  };

  syncVisibility();
  select.addEventListener('change', function () {
    syncVisibility();
    if (select.value === '__new__' && nameInput) {
      nameInput.focus();
    }
  });
}

// Prevents browser warning: "Blocked aria-hidden on an element because its descendant retained focus"
function initModalFocusFix() {
  document.addEventListener('hide.bs.modal', function (event) {
    const active = document.activeElement;
    if (active && event.target && event.target.contains(active) && typeof active.blur === 'function') {
      active.blur();
    }
  });
}

// Disables submit buttons on POST forms while processing to prevent accidental double-submits
function initFormSubmitLoading() {
  document.addEventListener('submit', function (event) {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    if ((form.method || '').toUpperCase() !== 'POST') return;
    if (event.defaultPrevented) return;

    if (form.dataset.submitting === 'true') {
      event.preventDefault();
      return;
    }
    form.dataset.submitting = 'true';

    const submitter = event.submitter || form.querySelector('button[type="submit"], input[type="submit"]');
    if (submitter && submitter instanceof HTMLButtonElement) {
      setTimeout(function () {
        submitter.disabled = true;
        submitter.innerHTML =
          '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>' +
          '<span>Processing...</span>';
      }, 0);
    }
  });
}

// Reusable show/hide password toggle for buttons with .js-toggle-password[data-target]
function initPasswordToggles() {
  document.querySelectorAll('.js-toggle-password').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const targetId = this.getAttribute('data-target');
      const input = targetId ? document.getElementById(targetId) : null;
      if (!input) return;

      const isPwd = input.getAttribute('type') === 'password';
      input.setAttribute('type', isPwd ? 'text' : 'password');

      const eyeOpen = this.querySelector('.eye-open');
      const eyeClosed = this.querySelector('.eye-closed');
      if (eyeOpen && eyeClosed) {
        eyeOpen.style.display = isPwd ? 'block' : 'none';
        eyeClosed.style.display = isPwd ? 'none' : 'block';
      }
    });
  });
}

// Instant thumbnail preview for image file inputs before form submission
function initImageUploadPreviews() {
  document.querySelectorAll('input[type="file"][data-preview-target]').forEach(function (input) {
    input.addEventListener('change', function () {
      const targetId = this.getAttribute('data-preview-target');
      const img = targetId ? document.getElementById(targetId) : null;
      const wrapId = this.getAttribute('data-preview-wrap');
      const wrap = wrapId ? document.getElementById(wrapId) : null;
      if (!img) return;

      const file = this.files && this.files[0];
      if (!file || !file.type.startsWith('image/')) {
        if (wrap && !img.dataset.originalSrc) {
          wrap.classList.add('d-none');
        } else if (img.dataset.originalSrc) {
          img.src = img.dataset.originalSrc;
        }
        return;
      }

      if (!img.dataset.originalSrc && img.getAttribute('src')) {
        img.dataset.originalSrc = img.getAttribute('src');
      }
      if (img.dataset.objectUrl) {
        URL.revokeObjectURL(img.dataset.objectUrl);
      }
      const objectUrl = URL.createObjectURL(file);
      img.dataset.objectUrl = objectUrl;
      img.src = objectUrl;
      if (wrap) {
        wrap.classList.remove('d-none');
      }
    });
  });
}
