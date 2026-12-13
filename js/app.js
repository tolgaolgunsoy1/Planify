document.addEventListener('invalid', function (e) {
    e.target.setCustomValidity('Please fill out this field.');
}, true);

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

function validateRegistrationForm() {
    const submitBtn = document.getElementById('submitBtn');
    if (!submitBtn) return;

    const username = document.getElementById('username');
    const email = document.getElementById('email');
    const password = document.getElementById('password');
    const passwordConfirm = document.getElementById('password_confirm');

    if (!username || !email || !password || !passwordConfirm) return;

    const isUsernameValid = username.value.length >= 3 &&
                           username.value.length <= 50 &&
                           /^[a-zA-Z0-9_]+$/.test(username.value);

    const isEmailValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value);

    const pwd = password.value;
    const isPasswordValid = pwd.length >= 12 &&
                           /[A-Z]/.test(pwd) &&
                           /[a-z]/.test(pwd) &&
                           /[0-9]/.test(pwd) &&
                           /[^A-Za-z0-9]/.test(pwd);

    const isPasswordMatch = password.value === passwordConfirm.value && passwordConfirm.value.length > 0;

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
    initPomodoro();
});

function initMobileNav() {
    const toggleBtn = document.getElementById('menuToggle');
    const nav = document.getElementById('mainNav');

    if (toggleBtn && nav) {
        toggleBtn.addEventListener('click', function () {
            nav.classList.toggle('is-open');
        });
    }
}

function initModals() {
    const openButtons = document.querySelectorAll('[data-modal-target]');
    openButtons.forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const targetId = this.getAttribute('data-modal-target');
            const modal = document.querySelector(targetId);
            if (modal) {
                modal.classList.add('is-active');
                const firstInput = modal.querySelector('input:not([type="hidden"]), textarea, select');
                if (firstInput) {
                    firstInput.focus();
                }
            }
        });
    });

    const closeButtons = document.querySelectorAll('[data-modal-close]');
    closeButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            const modal = this.closest('.modal-overlay');
            if (modal) {
                modal.classList.remove('is-active');
            }
        });
    });

    const modals = document.querySelectorAll('.modal-overlay');
    modals.forEach(modal => {
        modal.addEventListener('click', function (e) {
            if (e.target === this) {
                this.classList.remove('is-active');
            }
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            modals.forEach(m => m.classList.remove('is-active'));
        }
    });
}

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

            updateCount();
            textarea.addEventListener('input', updateCount);
        }
    });
}

function initFormValidation() {
    const taskForms = document.querySelectorAll('.js-validate-task');
    taskForms.forEach(form => {
        form.addEventListener('submit', function (e) {
            let isValid = true;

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

    const profileForm = document.querySelector('.js-validate-profile');
    if (profileForm) {
        const fileInput = profileForm.querySelector('input[type="file"][name="profile_image"]');
        const fileError = profileForm.querySelector('.js-error-file');

        if (fileInput) {
            fileInput.addEventListener('change', function () {
                if (this.files && this.files[0]) {
                    const file = this.files[0];
                    const maxSizeBytes = 1048576;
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

function initQuickFilter() {
    const filterSelect = document.getElementById('projectFilterSelect');
    if (filterSelect) {
        filterSelect.addEventListener('change', function () {
            this.form.submit();
        });
    }
}

function initPomodoro() {
    const fmt = s => `${String(Math.floor(s/60)).padStart(2,'0')}:${String(s%60).padStart(2,'0')}`;

    document.querySelectorAll('.task-pomodoro').forEach(box => {
        const taskId  = box.dataset.taskId;
        const totalEl = box.querySelector('.pomo-total');
        const len     = box.querySelector('.pomo-len');
        len.style.setProperty('display', 'none', 'important');
        const time    = box.querySelector('.pomo-display');
        const play    = box.querySelector('.pomo-start');
        let left = parseInt(len.value) * 60, timer = null;

        const menu = document.createElement('div');
        menu.className = 'pomo-menu';
        menu.hidden = true;

        const stop = (save) => {
            clearInterval(timer); timer = null;
            play.innerHTML = '&#9654;';
            if (save && left < parseInt(len.value) * 60) {
                const elapsed = parseInt(len.value) * 60 - left;
                fetch('task_time.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ task_id: parseInt(taskId), seconds: elapsed })
                }).then(() => {
                    const prev = parseInt(box.dataset.spent) || 0;
                    const next = prev + elapsed;
                    box.dataset.spent = next;
                    const m = Math.floor(next / 60);
                    totalEl.textContent = 'Total: ' + (next >= 3600
                        ? Math.floor(next/3600) + 'h ' + String(Math.floor((next%3600)/60)).padStart(2,'0') + 'm'
                        : m + 'm');
                });
            }
        };

        const setMinutes = m => {
            stop(false);
            len.value = m;
            left = m * 60;
            box.dataset.minutes = m;
            time.textContent = fmt(left);
            menu.querySelectorAll('button').forEach(b =>
                b.classList.toggle('active', Number(b.dataset.m) === m));
            menu.hidden = true;
        };

        [5, 15, 25, 50].forEach(m => {
            const b = document.createElement('button');
            b.type = 'button'; b.dataset.m = m;
            b.textContent = `${m} dk`;
            b.classList.toggle('active', m === 25);
            b.onclick = () => setMinutes(m);
            menu.appendChild(b);
        });

        const custom = document.createElement('input');
        custom.type = 'number'; custom.min = 1; custom.max = 180;
        custom.placeholder = 'dk'; custom.className = 'pomo-custom';
        custom.onkeydown = e => {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            const m = parseInt(custom.value, 10);
            if (m >= 1 && m <= 180) setMinutes(m);
        };
        menu.appendChild(custom);

        const controls = box.querySelector('.pomo-controls');
        controls.appendChild(menu);
        box.dataset.minutes = parseInt(len.value);

        time.style.cursor = 'pointer';
        time.onclick = () => { if (!timer) menu.hidden = !menu.hidden; };
        document.addEventListener('click', e => {
            if (e.target !== time && !menu.contains(e.target)) menu.hidden = true;
        });

        play.addEventListener('click', () => {
            if (timer) { stop(true); return; }
            if (!left) left = box.dataset.minutes * 60;
            menu.hidden = true;
            const end = Date.now() + left * 1000;
            play.textContent = '\u275A\u275A';
            timer = setInterval(() => {
                left = Math.max(0, Math.round((end - Date.now()) / 1000));
                time.textContent = fmt(left);
                if (!left) stop(true);
            }, 250);
        });
    });
}

function initCalendar() {
    const box = document.getElementById('planifyCalendar');
    if (!box) return;
    const params = new URLSearchParams(window.location.search);
    const activeDue = params.get('due') || '';
    fetch('calendar.php')
        .then(function(r) { return r.json(); })
        .then(function(events) {
            for (var i = 0; i < 7; i++) {
                var d = new Date();
                d.setDate(d.getDate() + i);
                var key = d.toLocaleDateString('sv-SE');
                var count = events.filter(function(e) { return e.start === key; }).length;
                var cell = document.createElement('div');
                var cls = 'week-day';
                if (count) cls += ' has-task';
                if (i === 0) cls += ' is-today';
                if (key === activeDue) cls += ' is-active';
                cell.className = cls;
                cell.dataset.date = key;
                cell.style.cursor = 'pointer';
                cell.innerHTML =
                    d.toLocaleDateString('en-US', { weekday: 'short' }) + '<br>' +
                    d.getDate() + '<br>' +
                    '<span class="week-dots">' + '\u25CF'.repeat(Math.min(count, 3)) + '</span>';
                cell.addEventListener('click', function() {
                    var p = new URLSearchParams(window.location.search);
                    if (p.get('due') === this.dataset.date) {
                        p.delete('due');
                    } else {
                        p.set('due', this.dataset.date);
                    }
                    window.location.search = p.toString();
                });
                box.appendChild(cell);
            }
        });
}

if (document.getElementById('planifyCalendar')) initCalendar();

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
