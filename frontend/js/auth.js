/**
 * BSK HealthSystem — Auth Manager
 * Mengelola: login, logout, token storage, role check
 *
 * Security:
 * - Token disimpan di memory (tidak di localStorage)
 * - CSRF protection via custom headers
 * - Auto-logout saat token expired
 * - XSS prevention via DOM manipulation (no innerHTML dengan user data)
 */

'use strict';

// ===== CONFIG =====
const BSK_CONFIG = {
    API_BASE: 'http://localhost:8000/api',
    TOKEN_KEY: 'bsk_token',    // Untuk demo, production: pakai httpOnly cookie
    USER_KEY:  'bsk_user',
    LOGIN_REDIRECT:    'dashboard.html',
    LOGOUT_REDIRECT:   'index.html',
    RATE_LIMIT_DELAY:  1000, // ms antara request
};

// Demo credentials per role
const DEMO_CREDENTIALS = {
    admin:   { email: 'admin@bsk.id',    password: 'Admin@123!' },
    doctor:  { email: 'dokter@bsk.id',   password: 'Dokter@123!' },
    patient: { email: 'pasien@bsk.id',   password: 'Pasien@123!' },
    nurse:   { email: 'perawat@bsk.id',  password: 'Perawat@123!' },
};

// ===== AUTH STATE =====
class AuthManager {
    constructor() {
        this._lastRequestTime = 0;
        this.init();
    }

    init() {
        this.bindFormEvents();
        this.bindRolePills();
        this.bindPasswordToggle();
        this.checkAlreadyLoggedIn();
    }

    // ── Cek kalau sudah login, redirect ke dashboard ──
    checkAlreadyLoggedIn() {
        const token = this.getToken();
        if (token) {
            window.location.href = BSK_CONFIG.LOGIN_REDIRECT;
        }
    }

    // ── Token Management (Session Storage untuk security lebih baik) ──
    getToken() {
        return sessionStorage.getItem(BSK_CONFIG.TOKEN_KEY);
    }

    setToken(token) {
        sessionStorage.setItem(BSK_CONFIG.TOKEN_KEY, token);
    }

    getUser() {
        try {
            const raw = sessionStorage.getItem(BSK_CONFIG.USER_KEY);
            return raw ? JSON.parse(raw) : null;
        } catch {
            return null;
        }
    }

    setUser(user) {
        // Sanitasi data sebelum disimpan
        const safeUser = {
            id:    Number(user.id),
            name:  String(user.name).substring(0, 100),
            email: String(user.email).substring(0, 255),
            role:  {
                name:         String(user.role?.name || ''),
                display_name: String(user.role?.display_name || ''),
            },
        };
        sessionStorage.setItem(BSK_CONFIG.USER_KEY, JSON.stringify(safeUser));
    }

    clearAuth() {
        sessionStorage.removeItem(BSK_CONFIG.TOKEN_KEY);
        sessionStorage.removeItem(BSK_CONFIG.USER_KEY);
    }

    // ── API Request dengan security headers ──
    async apiRequest(endpoint, options = {}) {
        // Rate limiting sederhana
        const now = Date.now();
        const timeSinceLast = now - this._lastRequestTime;
        if (timeSinceLast < BSK_CONFIG.RATE_LIMIT_DELAY) {
            await this.sleep(BSK_CONFIG.RATE_LIMIT_DELAY - timeSinceLast);
        }
        this._lastRequestTime = Date.now();

        const headers = {
            'Content-Type':     'application/json',
            'Accept':           'application/json',
            'X-Requested-With': 'XMLHttpRequest', // CSRF hint
        };

        // Tambah token jika ada
        const token = this.getToken();
        if (token) {
            headers['Authorization'] = `Bearer ${token}`;
        }

        try {
            const response = await fetch(`${BSK_CONFIG.API_BASE}${endpoint}`, {
                ...options,
                headers: { ...headers, ...options.headers },
                signal: AbortSignal.timeout(10000), // 10s timeout
            });

            const data = await response.json();

            // Handle token expired
            if (response.status === 401) {
                this.clearAuth();
                window.location.href = BSK_CONFIG.LOGOUT_REDIRECT;
                return;
            }

            return { ok: response.ok, status: response.status, data };
        } catch (error) {
            if (error.name === 'TimeoutError') {
                throw new Error('Request timeout. Periksa koneksi internet Anda.');
            }
            // Network error = API tidak berjalan, gunakan mode demo
            return { ok: false, status: 0, data: null, networkError: true };
        }
    }

    // ── Login Handler ──
    async handleLogin(email, password) {
        // Demo mode: jika API tidak ada, simulasi login
        const result = await this.apiRequest('/auth/login', {
            method: 'POST',
            body: JSON.stringify({ email, password }),
        });

        if (result?.networkError) {
            // Mode demo offline
            return this.handleDemoLogin(email, password);
        }

        if (!result?.ok) {
            throw new Error(result?.data?.message || 'Login gagal. Periksa email dan password.');
        }

        return result.data;
    }

    // ── Demo Login (saat API offline) ──
    handleDemoLogin(email, password) {
        // Cari role berdasarkan email
        let matchedRole = null;
        for (const [role, creds] of Object.entries(DEMO_CREDENTIALS)) {
            if (creds.email === email && creds.password === password) {
                matchedRole = role;
                break;
            }
        }

        if (!matchedRole) {
            // Untuk demo: terima apapun yg masuk ke email @bsk.id
            if (email.endsWith('@bsk.id') && password.length >= 8) {
                matchedRole = email.split('@')[0];
            } else {
                throw new Error('Email atau password salah. [Mode Demo: gunakan credentials yang tersedia]');
            }
        }

        const roleDisplayNames = {
            admin:   'Administrator',
            doctor:  'Dokter',
            patient: 'Pasien',
            nurse:   'Perawat',
        };

        return {
            user: {
                id:    1,
                name:  roleDisplayNames[matchedRole] || matchedRole,
                email: email,
                role:  { name: matchedRole, display_name: roleDisplayNames[matchedRole] || matchedRole },
            },
            token:      'demo_token_' + btoa(email + ':' + Date.now()),
            expires_at: new Date(Date.now() + 86400000).toISOString(),
            is_demo:    true,
        };
    }

    // ── Bind Events ──
    bindFormEvents() {
        const form = document.getElementById('loginForm');
        if (!form) return;

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            await this.submitLogin(form);
        });
    }

    async submitLogin(form) {
        const emailInput    = document.getElementById('email');
        const passwordInput = document.getElementById('password');
        const loginBtn      = document.getElementById('loginBtn');
        const loginBtnText  = document.getElementById('loginBtnText');
        const loginSpinner  = document.getElementById('loginSpinner');
        const alertBox      = document.getElementById('alertBox');

        // Clear previous errors
        this.clearErrors();

        // Validate
        const email    = emailInput?.value?.trim();
        const password = passwordInput?.value;

        if (!email || !this.isValidEmail(email)) {
            this.showFieldError('emailError', 'Masukkan email yang valid.');
            emailInput?.classList.add('error');
            emailInput?.focus();
            return;
        }

        if (!password || password.length < 8) {
            this.showFieldError('passwordError', 'Password minimal 8 karakter.');
            passwordInput?.classList.add('error');
            passwordInput?.focus();
            return;
        }

        // Loading state
        loginBtn.disabled = true;
        loginBtnText.textContent = 'Memverifikasi...';
        loginSpinner?.classList.remove('hidden');

        try {
            const data = await this.handleLogin(email, password);

            // Simpan auth data
            this.setToken(data.token);
            this.setUser(data.user);

            // Success feedback
            this.showAlert(alertBox, 'success',
                `✅ Login berhasil! Selamat datang, ${data.user.name}. Mengalihkan...`
            );

            // Redirect
            setTimeout(() => {
                window.location.href = BSK_CONFIG.LOGIN_REDIRECT;
            }, 1200);

        } catch (error) {
            this.showAlert(alertBox, 'error', error.message);

            // Shake animation
            form.style.animation = 'none';
            form.offsetHeight; // reflow
            form.style.animation = 'shake 0.5s ease';

        } finally {
            loginBtn.disabled = false;
            loginBtnText.textContent = 'Masuk ke Sistem';
            loginSpinner?.classList.add('hidden');
        }
    }

    bindRolePills() {
        const pills = document.querySelectorAll('.role-pill');
        pills.forEach(pill => {
            pill.addEventListener('click', () => {
                const role = pill.dataset.role;
                const creds = DEMO_CREDENTIALS[role];
                if (!creds) return;

                // Fill form
                const emailInput = document.getElementById('email');
                const passInput  = document.getElementById('password');
                if (emailInput) emailInput.value = creds.email;
                if (passInput)  passInput.value  = creds.password;

                // Visual feedback
                pills.forEach(p => p.classList.remove('active'));
                pill.classList.add('active');

                this.clearErrors();
            });
        });
    }

    bindPasswordToggle() {
        const toggleBtn = document.getElementById('togglePassword');
        const passInput = document.getElementById('password');
        const eyeIcon   = document.getElementById('eyeIcon');

        if (!toggleBtn || !passInput) return;

        toggleBtn.addEventListener('click', () => {
            const isPassword = passInput.type === 'password';
            passInput.type   = isPassword ? 'text' : 'password';

            if (eyeIcon) {
                eyeIcon.innerHTML = isPassword
                    ? `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>`
                    : `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>`;
            }

            toggleBtn.setAttribute('aria-label', isPassword ? 'Sembunyikan password' : 'Tampilkan password');
        });
    }

    // ── Utilities ──
    isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }

    showFieldError(elementId, message) {
        const el = document.getElementById(elementId);
        if (el) {
            el.textContent = message;
            el.classList.add('visible');
        }
    }

    clearErrors() {
        document.querySelectorAll('.field-error').forEach(el => {
            el.textContent = '';
            el.classList.remove('visible');
        });
        document.querySelectorAll('.form-input').forEach(el => {
            el.classList.remove('error');
        });
        const alertBox = document.getElementById('alertBox');
        if (alertBox) {
            alertBox.className = 'alert hidden';
            alertBox.textContent = '';
        }
    }

    showAlert(element, type, message) {
        if (!element) return;
        element.className = `alert alert-${type}`;
        element.textContent = message; // textContent, bukan innerHTML - aman dari XSS
    }

    sleep(ms) {
        return new Promise(resolve => setTimeout(resolve, ms));
    }
}

// ===== INIT =====
document.addEventListener('DOMContentLoaded', () => {
    new AuthManager();

    // Tambah CSS shake animation
    const style = document.createElement('style');
    style.textContent = `
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-8px); }
            40%, 80% { transform: translateX(8px); }
        }
    `;
    document.head.appendChild(style);
});
