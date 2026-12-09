/**
 * Planify - Vanilla JavaScript
 * IMS207 / IMS301 Web Design and Internet Programming
 * 
 * Features:
 * 1. Client-side Form Validation (Task & Project Forms)
 * 2. DOM Interaction: Modal Window Show/Hide
 * 3. DOM Interaction: Live Character Counter
 * 4. Mobile Navigation Menu (Hamburger Toggle)
 * 5. Dynamic Filtering and Flash Auto-Close
 */

document.addEventListener('invalid', function (e) {
    e.target.setCustomValidity('Please fill out this field.');
}, true);

// Göz ikonu aç/kapat (SVG toggle)
document.querySelectorAll('.toggle-eye').forEach(btn => {
    btn.addEventListener('click', () => {
        const input = document.getElementById(btn.dataset.target);
        if (!input) return;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.querySelector('.eye-open').style.display = show ? 'none' : 'block';
        btn.querySelector('.eye-closed').style.display = show ? 'block' : 'none';
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
});

function setInputState(input, state) {
    input.style.borderColor = state === 'valid' ? '#16a34a' : state === 'invalid' ? '#dc2626' : '';
    input.style.boxShadow = state === 'valid' ? '0 0 0 3px rgba(22,163,74,.12)' : state === 'invalid' ? '0 0 0 3px rgba(220,38,38,.12)' : '';
}

function setIconState(iconId, state) {
    const el = document.getElementById(iconId);
    if (!el) return;
    el.textContent = state === 'valid' ? '✓' : state === 'invalid' ? '✗' : '';
    el.style.color = state === 'valid' ? '#16a34a' : '#dc2626';
    el.style.fontWeight = '700';
}

// Confirm password match
document.addEventListener('input', function (e) {
    if (e.target && (e.target.id === 'password' || e.target.id === 'password_confirm')) {
        const p = document.getElementById('password');
        const c = document.getElementById('password_confirm');
        const msg = document.getElementById('pwdMatch');
        if (p && c && msg) {
            if (c.value === '') {
                msg.textContent = '';
                setInputState(c, '');
                validateRegistrationForm();
                return;
            }
            if (p.value === c.value) {
                msg.textContent = '✓ Passwords match';
                msg.style.color = '#16a34a';
                msg.style.fontWeight = '600';
                setInputState(c, 'valid');
            } else {
                msg.textContent = '✗ Passwords do not match';
                msg.style.color = '#dc2626';
                msg.style.fontWeight = '600';
                setInputState(c, 'invalid');
            }
        }
        validateRegistrationForm();
    }
});

// Username validation
document.addEventListener('input', function (e) {
    if (e.target && e.target.id === 'username') {
        const v = e.target.value;
        const msg = document.getElementById('usernameValidation');
        if (!msg) return;

        if (v.length === 0) {
            msg.textContent = '';
            setInputState(e.target, '');
            setIconState('usernameIcon', '');
            validateRegistrationForm();
            return;
        }

        const isValidLength = v.length >= 3 && v.length <= 50;
        const isValidFormat = /^[a-zA-Z0-9_]+$/.test(v);

        if (isValidLength && isValidFormat) {
            msg.textContent = '✓ Username is valid';
            msg.style.color = '#16a34a';
            msg.style.fontWeight = '600';
            setInputState(e.target, 'valid');
            setIconState('usernameIcon', 'valid');
        } else if (!isValidLength) {
            msg.textContent = '✗ Must be 3–50 characters';
            msg.style.color = '#dc2626';
            msg.style.fontWeight = '600';
            setInputState(e.target, 'invalid');
            setIconState('usernameIcon', 'invalid');
        } else {
            msg.textContent = '✗ Only letters, numbers and underscores';
            msg.style.color = '#dc2626';
            msg.style.fontWeight = '600';
            setInputState(e.target, 'invalid');
            setIconState('usernameIcon', 'invalid');
        }
        validateRegistrationForm();
    }
});

// Email validation
document.addEventListener('input', function (e) {
    if (e.target && e.target.id === 'email') {
        const v = e.target.value;
        const msg = document.getElementById('emailValidation');
        if (!msg) return;

        if (v.length === 0) {
            msg.textContent = '';
            setInputState(e.target, '');
            setIconState('emailIcon', '');
            validateRegistrationForm();
            return;
        }

        const isValidEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v);

        if (isValidEmail) {
            msg.textContent = '✓ Email format is valid';
            msg.style.color = '#16a34a';
            msg.style.fontWeight = '600';
            setInputState(e.target, 'valid');
            setIconState('emailIcon', 'valid');
        } else {
            msg.textContent = '✗ Please enter a valid email address';
            msg.style.color = '#dc2626';
            msg.style.fontWeight = '600';
            setInputState(e.target, 'invalid');
            setIconState('emailIcon', 'invalid');
        }
        validateRegistrationForm();
    }
});

// Registration form validation
function validateRegistrationForm() {
    const submitBtn = document.getElementById('submitBtn');
    if (!submitBtn) return;
    
    const username = document.getElementById('username');
    const email = document.getElementById('email');
    const password = document.getElementById('password');
    const passwordConfirm = document.getElementById('password_confirm');
    
    if (!username || !email || !password || !passwordConfirm) return;
    
    // Check username
    const isUsernameValid = username.value.length >= 3 && 
                           username.value.length <= 50 && 
                           /^[a-zA-Z0-9_]+$/.test(username.value);
    
    // Check email
    const isEmailValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value);
    
    // Check password rules
    const pwd = password.value;
    const isPasswordValid = pwd.length >= 12 && 
                           /[A-Z]/.test(pwd) && 
                           /[a-z]/.test(pwd) && 
                           /[0-9]/.test(pwd) && 
                           /[^A-Za-z0-9]/.test(pwd);
    
    // Check password match
    const isPasswordMatch = password.value === passwordConfirm.value && passwordConfirm.value.length > 0;
    
    // Enable or disable submit button
    if (isUsernameValid && isEmailValid && isPasswordValid && isPasswordMatch) {
        submitBtn.disabled = false;
        submitBtn.style.opacity = '1';
        submitBtn.style.cursor = 'pointer';
    } else {
        submitBtn.disabled = true;
        submitBtn.style.opacity = '0.5';
        submitBtn.style.cursor = 'not-allowed';
    }
}
// Şifre kuralları yeşile dönsün + strength bar
const pw = document.getElementById('password');
if (pw) {
    const checks = {
        length:  v => v.length >= 12,
        upper:   v => /[A-Z]/.test(v),
        lower:   v => /[a-z]/.test(v),
        number:  v => /\d/.test(v),
        special: v => /[^A-Za-z0-9]/.test(v)
    };
    const strengthColors = ['', '#ef4444', '#f97316', '#eab308', '#22c55e', '#16a34a'];
    const strengthLabels = ['', 'Very Weak', 'Weak', 'Fair', 'Good', 'Strong'];
    pw.addEventListener('input', () => {
        let score = 0;
        document.querySelectorAll('#rules li').forEach(li => {
            const rule = li.dataset.rule;
            const ok = checks[rule] && checks[rule](pw.value);
            li.classList.toggle('valid', ok);
            if (ok) score++;
        });
        const fill = document.getElementById('strengthFill');
        const label = document.getElementById('strengthLabel');
        if (fill) {
            fill.style.width = (score * 20) + '%';
            fill.style.backgroundColor = strengthColors[score] || '';
        }
        if (label) {
            label.textContent = pw.value.length > 0 ? strengthLabels[score] : '';
            label.style.color = strengthColors[score] || '';
            label.style.fontWeight = score > 0 ? '600' : '';
        }
        validateRegistrationForm();
    });
}
document.addEventListener('DOMContentLoaded', function () {
    // Play sound if task moved to Done
    const flashEl = document.querySelector('.flash.done');
    if (flashEl) {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const o1 = ctx.createOscillator();
            const o2 = ctx.createOscillator();
            const gain = ctx.createGain();
            o1.connect(gain); o2.connect(gain); gain.connect(ctx.destination);
            o1.type = 'sine'; o1.frequency.setValueAtTime(523, ctx.currentTime);
            o2.type = 'sine'; o2.frequency.setValueAtTime(659, ctx.currentTime);
            gain.gain.setValueAtTime(0.3, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.6);
            o1.start(ctx.currentTime); o1.stop(ctx.currentTime + 0.6);
            o2.start(ctx.currentTime + 0.15); o2.stop(ctx.currentTime + 0.6);
        } catch(e) {}
    }

    document.querySelectorAll('[required]').forEach(function (el) {
        el.oninvalid = function () { this.setCustomValidity('Please fill out this field.'); };
        el.oninput = function () { this.setCustomValidity(''); };
    });
    initMobileNav();
    initModals();
    initCharCounters();
    initFormValidation();
    initQuickFilter();
    initSidebarAdd();
});

/**
 * 1. Mobile Menu Toggle
 */
function initMobileNav() {
    const toggleBtn = document.getElementById('menuToggle');
    const nav = document.getElementById('mainNav');

    if (toggleBtn && nav) {
        toggleBtn.addEventListener('click', function () {
            nav.classList.toggle('is-open');
        });
    }
}

/**
 * 2. Modal Window Management (DOM Interaction)
 */
function initModals() {
    // Modal open buttons (data-modal-target="#modalId")
    const openButtons = document.querySelectorAll('[data-modal-target]');
    openButtons.forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const targetId = this.getAttribute('data-modal-target');
            const modal = document.querySelector(targetId);
            if (modal) {
                modal.classList.add('is-active');
                // Focus first input field
                const firstInput = modal.querySelector('input:not([type="hidden"]), textarea, select');
                if (firstInput) {
                    firstInput.focus();
                }
            }
        });
    });

    // Modal close buttons
    const closeButtons = document.querySelectorAll('[data-modal-close]');
    closeButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            const modal = this.closest('.modal-overlay');
            if (modal) {
                modal.classList.remove('is-active');
            }
        });
    });

    // Close on overlay click
    const modals = document.querySelectorAll('.modal-overlay');
    modals.forEach(modal => {
        modal.addEventListener('click', function (e) {
            if (e.target === this) {
                this.classList.remove('is-active');
            }
        });
    });

    // Close with ESC key
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            modals.forEach(m => m.classList.remove('is-active'));
        }
    });
}

/**
 * 3. Live Character Counter (DOM Interaction)
 */
function initCharCounters() {
    const textareas = document.querySelectorAll('textarea[maxlength]');
    textareas.forEach(textarea => {
        const maxLen = textarea.getAttribute('maxlength');
        const counterSpan = textarea.parentElement.querySelector('.char-counter');
        
        if (counterSpan) {
            const updateCount = () => {
                const currentLen = textarea.value.length;
                counterSpan.textContent = `${currentLen} / ${maxLen}`;
                if (currentLen >= maxLen) {
                    counterSpan.style.color = '#e74c3c';
                } else {
                    counterSpan.style.color = '';
                }
            };
            
            // Initial value
            updateCount();
            textarea.addEventListener('input', updateCount);
        }
    });
}

/**
 * 4. Client-side Form Validation
 */
function initFormValidation() {
    // Task Add / Edit Form
    const taskForms = document.querySelectorAll('.js-validate-task');
    taskForms.forEach(form => {
        form.addEventListener('submit', function (e) {
            let isValid = true;
            
            // Title validation
            const titleInput = form.querySelector('[name="title"]');
            const titleError = form.querySelector('.js-error-title');
            if (titleInput) {
                const val = titleInput.value.trim();
                if (val.length < 3) {
                    isValid = false;
                    showError(titleInput, titleError, 'Task title must be at least 3 characters.');
                } else if (val.length > 160) {
                    isValid = false;
                    showError(titleInput, titleError, 'Task title cannot exceed 160 characters.');
                } else {
                    clearError(titleInput, titleError);
                }
            }

            // Project selection validation (if exists)
            const projectSelect = form.querySelector('[name="project_id"]');
            const projectError = form.querySelector('.js-error-project');
            if (projectSelect) {
                if (!projectSelect.value || projectSelect.value === '') {
                    isValid = false;
                    showError(projectSelect, projectError, 'Please select a project.');
                } else {
                    clearError(projectSelect, projectError);
                }
            }

            // Due date validation (if date selected, check format)
            const dueInput = form.querySelector('[name="due_date"]');
            const dueError = form.querySelector('.js-error-due');
            if (dueInput && dueInput.value) {
                const dateRegex = /^\d{4}-\d{2}-\d{2}$/;
                if (!dateRegex.test(dueInput.value)) {
                    isValid = false;
                    showError(dueInput, dueError, 'Please select a valid date (YYYY-MM-DD).');
                } else {
                    clearError(dueInput, dueError);
                }
            }

            if (!isValid) {
                e.preventDefault();
            }
        });
    });

    // Project Add / Edit Form
    const projectForms = document.querySelectorAll('.js-validate-project');
    projectForms.forEach(form => {
        form.addEventListener('submit', function (e) {
            let isValid = true;
            const titleInput = form.querySelector('[name="title"]');
            const titleError = form.querySelector('.js-error-title');

            if (titleInput) {
                const val = titleInput.value.trim();
                if (val.length < 3) {
                    isValid = false;
                    showError(titleInput, titleError, 'Project title must be at least 3 characters.');
                } else if (val.length > 120) {
                    isValid = false;
                    showError(titleInput, titleError, 'Project title cannot exceed 120 characters.');
                } else {
                    clearError(titleInput, titleError);
                }
            }

            if (!isValid) {
                e.preventDefault();
            }
        });
    });

    // Profile Image Upload Form (Client-side file size and extension check)
    const profileForm = document.querySelector('.js-validate-profile');
    if (profileForm) {
        const fileInput = profileForm.querySelector('input[type="file"][name="profile_image"]');
        const fileError = profileForm.querySelector('.js-error-file');
        
        if (fileInput) {
            fileInput.addEventListener('change', function () {
                if (this.files && this.files[0]) {
                    const file = this.files[0];
                    const maxSizeBytes = 1048576; // 1 MB
                    const allowedExts = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

                    if (file.size > maxSizeBytes) {
                        showError(this, fileError, 'Selected image must be smaller than 1 MB.');
                        this.value = '';
                        return;
                    }

                    if (!allowedExts.includes(file.type)) {
                        showError(this, fileError, 'Only JPG, PNG, WEBP or GIF formats are accepted.');
                        this.value = '';
                        return;
                    }

                    clearError(this, fileError);

                    // Image preview (optional)
                    const reader = new FileReader();
                    reader.onload = function (e) {
                        const previewImg = document.getElementById('avatarPreview');
                        if (previewImg) {
                            previewImg.src = e.target.result;
                        }
                    };
                    reader.readAsDataURL(file);
                }
            });
        }
    }
}

function showError(inputElement, errorElement, message) {
    if (inputElement) {
        inputElement.style.borderColor = '#dc2626';
    }
    if (errorElement) {
        errorElement.textContent = message;
        errorElement.style.display = 'block';
    }
}

function clearError(inputElement, errorElement) {
    if (inputElement) {
        inputElement.style.borderColor = '';
    }
    if (errorElement) {
        errorElement.textContent = '';
        errorElement.style.display = 'none';
    }
}

/**
 * 5. Project Filter (Auto-submit on change)
 */
function initQuickFilter() {
    const filterSelect = document.getElementById('projectFilterSelect');
    if (filterSelect) {
        filterSelect.addEventListener('change', function () {
            this.form.submit();
        });
    }
}

/**
 * 6. Sidebar Add Button
 */
function initSidebarAdd() {
    const btn = document.getElementById('sidebarAddBtn');
    const menu = document.getElementById('sidebarAddMenu');
    if (!btn || !menu) return;

    btn.addEventListener('click', function (e) {
        e.stopPropagation();
        menu.classList.toggle('is-open');
    });

    document.addEventListener('click', function () {
        menu.classList.remove('is-open');
    });

    const params = new URLSearchParams(window.location.search);
    const open = params.get('open');
    if (open === 'task') {
        const modal = document.getElementById('addTaskModal');
        if (modal) {
            modal.classList.add('is-active');
            // Clean URL so refresh doesn't reopen modal
            params.delete('open');
            const newUrl = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
            history.replaceState(null, '', newUrl);
        }
    } else if (open === 'project') {
        const modal = document.getElementById('newProjectModal');
        if (modal) {
            modal.classList.add('is-active');
            params.delete('open');
            const newUrl = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
            history.replaceState(null, '', newUrl);
        }
    }
}