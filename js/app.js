/**
 * Planify - Vanilla JavaScript
 * IMS207 / IMS301 Web Design and Internet Programming
 * 
 * Features:
 * 1. Client-side Form Doğrulama (Task & Project Forms)
 * 2. DOM Etkileşimi: Modal Pencere Göster/Gizle
 * 3. DOM Etkileşimi: Canlı Karakter Sayacı (Character Counter)
 * 4. Mobil Navigasyon Menüsü (Hamburger Toggle)
 * 5. Dinamik Filtreleme ve Flash Otomatik Kapatma
 */

document.addEventListener('DOMContentLoaded', function () {
    initMobileNav();
    initModals();
    initCharCounters();
    initFormValidation();
    initQuickFilter();
});

/**
 * 1. Mobil Menü Toggle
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
 * 2. Modal Pencere Yönetimi (DOM Etkileşimi)
 */
function initModals() {
    // Modal açma butonları (data-modal-target="#modalId")
    const openButtons = document.querySelectorAll('[data-modal-target]');
    openButtons.forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const targetId = this.getAttribute('data-modal-target');
            const modal = document.querySelector(targetId);
            if (modal) {
                modal.classList.add('is-active');
                // İlk input alanına odaklan
                const firstInput = modal.querySelector('input:not([type="hidden"]), textarea, select');
                if (firstInput) {
                    firstInput.focus();
                }
            }
        });
    });

    // Modal kapatma butonları
    const closeButtons = document.querySelectorAll('[data-modal-close]');
    closeButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            const modal = this.closest('.modal-overlay');
            if (modal) {
                modal.classList.remove('is-active');
            }
        });
    });

    // Overlay dışına tıklandığında kapatma
    const modals = document.querySelectorAll('.modal-overlay');
    modals.forEach(modal => {
        modal.addEventListener('click', function (e) {
            if (e.target === this) {
                this.classList.remove('is-active');
            }
        });
    });

    // ESC tuşu ile kapatma
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            modals.forEach(m => m.classList.remove('is-active'));
        }
    });
}

/**
 * 3. Canlı Karakter Sayacı (DOM Etkileşimi)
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
            
            // Başlangıç değeri
            updateCount();
            textarea.addEventListener('input', updateCount);
        }
    });
}

/**
 * 4. Client-side Form Doğrulama (İstemci Doğrulaması)
 */
function initFormValidation() {
    // Görev Ekleme / Düzenleme Formu
    const taskForms = document.querySelectorAll('.js-validate-task');
    taskForms.forEach(form => {
        form.addEventListener('submit', function (e) {
            let isValid = true;
            
            // Başlık kontrolü
            const titleInput = form.querySelector('[name="title"]');
            const titleError = form.querySelector('.js-error-title');
            if (titleInput) {
                const val = titleInput.value.trim();
                if (val.length < 3) {
                    isValid = false;
                    showError(titleInput, titleError, 'Görev başlığı en az 3 karakter olmalıdır.');
                } else if (val.length > 160) {
                    isValid = false;
                    showError(titleInput, titleError, 'Görev başlığı 160 karakterden uzun olamaz.');
                } else {
                    clearError(titleInput, titleError);
                }
            }

            // Proje seçimi kontrolü (varsa)
            const projectSelect = form.querySelector('[name="project_id"]');
            const projectError = form.querySelector('.js-error-project');
            if (projectSelect) {
                if (!projectSelect.value || projectSelect.value === '') {
                    isValid = false;
                    showError(projectSelect, projectError, 'Lütfen bir proje seçin.');
                } else {
                    clearError(projectSelect, projectError);
                }
            }

            // Teslim tarihi kontrolü (tarih seçildiyse format kontrolü)
            const dueInput = form.querySelector('[name="due_date"]');
            const dueError = form.querySelector('.js-error-due');
            if (dueInput && dueInput.value) {
                const dateRegex = /^\d{4}-\d{2}-\d{2}$/;
                if (!dateRegex.test(dueInput.value)) {
                    isValid = false;
                    showError(dueInput, dueError, 'Geçerli bir tarih seçiniz (YYYY-AA-GG).');
                } else {
                    clearError(dueInput, dueError);
                }
            }

            if (!isValid) {
                e.preventDefault();
            }
        });
    });

    // Proje Ekleme / Düzenleme Formu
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
                    showError(titleInput, titleError, 'Proje başlığı en az 3 karakter olmalıdır.');
                } else if (val.length > 120) {
                    isValid = false;
                    showError(titleInput, titleError, 'Proje başlığı 120 karakterden uzun olamaz.');
                } else {
                    clearError(titleInput, titleError);
                }
            }

            if (!isValid) {
                e.preventDefault();
            }
        });
    });

    // Profil Resmi Yükleme Formu (Dosya boyutu ve uzantı client-side kontrol)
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
                        showError(this, fileError, 'Seçilen resim 1 MB boyutundan küçük olmalıdır.');
                        this.value = '';
                        return;
                    }

                    if (!allowedExts.includes(file.type)) {
                        showError(this, fileError, 'Yalnızca JPG, PNG, WEBP veya GIF formatları kabul edilir.');
                        this.value = '';
                        return;
                    }

                    clearError(this, fileError);

                    // Görsel önizleme (opsiyonel)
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
 * 5. Proje Filtresi (Değiştiğinde otomatik submit)
 */
function initQuickFilter() {
    const filterSelect = document.getElementById('projectFilterSelect');
    if (filterSelect) {
        filterSelect.addEventListener('change', function () {
            this.form.submit();
        });
    }
}
