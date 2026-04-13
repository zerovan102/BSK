/**
 * BSK HealthSystem — Main App JavaScript
 * Dashboard functionality: data fetching, navigation, CRUD operations
 *
 * Security:
 * - Auth check pertama kali halaman dibuka
 * - Semua data di-escape sebelum render ke DOM
 * - RBAC enforcement di frontend (bukan pengganti backend)
 * - XSS prevention di semua DOM insertions
 */

'use strict';

// ===== CONFIG =====
const API_BASE = 'http://localhost:8000/api';

// ===== UTILITY =====
const escHtml = (str) => {
    const div = document.createElement('div');
    div.textContent = String(str ?? '');
    return div.innerHTML;
};

const formatDate = (dt) => {
    if (!dt) return '—';
    try {
        return new Intl.DateTimeFormat('id-ID', {
            day: '2-digit', month: 'short', year: 'numeric',
            hour: '2-digit', minute: '2-digit',
        }).format(new Date(dt));
    } catch { return dt; }
};

const formatDateOnly = (dt) => {
    if (!dt) return '—';
    try {
        return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }).format(new Date(dt));
    } catch { return dt; }
};

// Toast notification system
const Toast = {
    show(message, type = 'info', duration = 4000) {
        const container = document.getElementById('toastContainer');
        if (!container) return;

        const icons = { success: '✅', error: '❌', info: 'ℹ️', warning: '⚠️' };
        const toast  = document.createElement('div');
        toast.className = `toast toast-${type}`;

        const icon  = document.createElement('span');
        icon.textContent = icons[type] || 'ℹ️';

        const text  = document.createElement('span');
        text.textContent = message; // textContent = XSS safe

        toast.appendChild(icon);
        toast.appendChild(text);
        container.appendChild(toast);

        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(120%)';
            toast.style.transition = 'all 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        }, duration);
    }
};

// ===== MOCK DATA (Demo Mode) =====
const MOCK_DATA = {
    stats: {
        total_patients: 87,
        today_appointments: 12,
        total_doctors: 8,
        pending_appointments: 4,
    },
    appointments: [
        { id: 1, code: 'APT-2024-0001', patient: { name: 'Budi Santoso',    code: 'PAT-2024-0001' }, doctor: { name: 'dr. Andi Wijaya', specialization: 'Umum' },    schedule_time: new Date().toISOString(), status: 'confirmed',  complaint: 'Demam & batuk' },
        { id: 2, code: 'APT-2024-0002', patient: { name: 'Siti Rahayu',    code: 'PAT-2024-0002' }, doctor: { name: 'dr. Rina Dewi',   specialization: 'Jantung' },  schedule_time: new Date().toISOString(), status: 'pending',    complaint: 'Nyeri dada' },
        { id: 3, code: 'APT-2024-0003', patient: { name: 'Ahmad Fauzi',    code: 'PAT-2024-0003' }, doctor: { name: 'dr. Budi Hartono', specialization: 'Syaraf' },  schedule_time: new Date().toISOString(), status: 'in_progress',complaint: 'Sakit kepala hebat' },
        { id: 4, code: 'APT-2024-0004', patient: { name: 'Dewi Lestari',   code: 'PAT-2024-0004' }, doctor: { name: 'dr. Andi Wijaya', specialization: 'Umum' },    schedule_time: new Date().toISOString(), status: 'completed',  complaint: 'Check-up rutin' },
        { id: 5, code: 'APT-2024-0005', patient: { name: 'Eko Prasetyo',   code: 'PAT-2024-0005' }, doctor: { name: 'dr. Rina Dewi',   specialization: 'Jantung' },  schedule_time: new Date().toISOString(), status: 'pending',    complaint: 'Detak jantung tidak teratur' },
    ],
    doctors: [
        { id: 1, name: 'dr. Andi Wijaya',    specialization: 'Dokter Umum',       is_available: true },
        { id: 2, name: 'dr. Rina Dewi',      specialization: 'Kardiologi',        is_available: true },
        { id: 3, name: 'dr. Budi Hartono',   specialization: 'Neurologi',         is_available: false },
        { id: 4, name: 'dr. Lisa Amelia',    specialization: 'Dermatologi',       is_available: true },
        { id: 5, name: 'dr. Hendra Kusuma',  specialization: 'Orthopedi',         is_available: false },
    ],
    patients: [
        { id: 1, patient_code: 'PAT-2024-0001', name: 'Budi Santoso',  birth_date: '1985-03-15', insurance_type: 'bpjs',    appointments_count: 5 },
        { id: 2, patient_code: 'PAT-2024-0002', name: 'Siti Rahayu',  birth_date: '1992-07-22', insurance_type: 'private',  appointments_count: 3 },
        { id: 3, patient_code: 'PAT-2024-0003', name: 'Ahmad Fauzi',  birth_date: '1978-11-08', insurance_type: 'none',     appointments_count: 1 },
        { id: 4, patient_code: 'PAT-2024-0004', name: 'Dewi Lestari', birth_date: '2001-05-30', insurance_type: 'bpjs',    appointments_count: 8 },
    ],
    records: [
        { id: 1, record_code: 'REC-2024-0001', patient: { name: 'Budi Santoso' }, doctor: { name: 'dr. Andi Wijaya' }, diagnosis: 'ISPA', record_date: '2024-01-15T09:30:00Z' },
        { id: 2, record_code: 'REC-2024-0002', patient: { name: 'Siti Rahayu' },  doctor: { name: 'dr. Rina Dewi'  }, diagnosis: 'Hipertensi Grade I', record_date: '2024-01-20T14:00:00Z' },
    ],
    audit: [
        { created_at: new Date().toISOString(), user_id: 1, action: 'read',   model_type: 'MedicalRecord', description: 'Medical record read by user #1', ip_address: '127.0.0.1' },
        { created_at: new Date().toISOString(), user_id: 1, action: 'create', model_type: 'Appointment',   description: 'Appointment created',           ip_address: '127.0.0.1' },
        { created_at: new Date().toISOString(), user_id: 2, action: 'update', model_type: 'Appointment',   description: 'Appointment confirmed',          ip_address: '192.168.1.5' },
    ],
};

// ===== MAIN APP =====
class BSKDashboard {
    constructor() {
        this.currentPage = 'dashboard';
        this.user = this.getUser();
        this.init();
    }

    // ── Auth check ──
    getUser() {
        try {
            const raw = sessionStorage.getItem('bsk_user');
            if (!raw) {
                window.location.href = 'index.html';
                return null;
            }
            return JSON.parse(raw);
        } catch {
            window.location.href = 'index.html';
            return null;
        }
    }

    getToken() {
        return sessionStorage.getItem('bsk_token');
    }

    init() {
        if (!this.user) return;

        this.setupUserInfo();
        this.setupNavigation();
        this.setupLogout();
        this.setupModal();
        this.setupExtraActions();
        this.loadDashboard();
        this.updateDateTime();

        // Refresh stats setiap 60 detik
        setInterval(() => this.loadStats(), 60000);
    }

    // ── UI Setup ──
    setupUserInfo() {
        const nameEl   = document.getElementById('sidebarUserName');
        const roleEl   = document.getElementById('sidebarUserRole');
        const avatarEl = document.getElementById('userAvatarText');

        if (nameEl) nameEl.textContent = this.user.name || 'User';
        if (roleEl) roleEl.textContent = this.user.role?.display_name || this.user.role?.name || '—';
        if (avatarEl) avatarEl.textContent = (this.user.name || 'U').charAt(0).toUpperCase();

        const role = this.user.role?.name;
        const hideNav = (id) => { const el = document.getElementById(id); if (el) el.style.display = 'none'; };

        // Admin Only
        if (role !== 'admin') {
            hideNav('adminNav');
            hideNav('nav-audit');
            hideNav('nav-security');
        }
        
        // Pasien Restrictions
        if (role === 'patient') {
            hideNav('nav-patients'); // Pasien tidak bisa lihat daftar pasien
        }
        
        // Nurse Restrictions
        if (role === 'nurse') {
            // Perawat mungkin boleh lihat rekam medis dasar, tapi untuk demo kita amankan
            hideNav('nav-records'); 
        }
    }

    setupNavigation() {
        const navItems = document.querySelectorAll('.nav-item[data-page]');
        navItems.forEach(item => {
            item.addEventListener('click', (e) => {
                e.preventDefault();
                const page = item.dataset.page;
                this.navigateTo(page);
            });
        });
    }

    navigateTo(page) {
        // Update nav active state
        document.querySelectorAll('.nav-item').forEach(el => el.classList.remove('active'));
        const activeNav = document.getElementById(`nav-${page}`);
        if (activeNav) activeNav.classList.add('active');

        // Hide all pages
        document.querySelectorAll('[id^="page-"]').forEach(el => {
            el.style.display = 'none';
        });

        // Show target page
        const pageEl = document.getElementById(`page-${page}`);
        if (pageEl) pageEl.style.display = 'block';

        this.currentPage = page;
        this.updatePageTitle(page);
        this.loadPageData(page);
    }

    updatePageTitle(page) {
        const titles = {
            dashboard:    ['Dashboard', 'Ringkasan aktivitas sistem'],
            appointments: ['Appointments', 'Kelola jadwal konsultasi'],
            patients:     ['Pasien', 'Data pasien terdaftar'],
            doctors:      ['Dokter', 'Tim medis tersedia'],
            records:      ['Rekam Medis', 'Data medis terproteksi'],
            audit:        ['Audit Log', 'Jejak aktivitas sistem'],
            security:     ['Keamanan', 'Status keamanan sistem'],
        };

        const [title, subtitle] = titles[page] || ['Dashboard', ''];
        const titleEl    = document.getElementById('pageTitle');
        const subtitleEl = document.getElementById('pageSubtitle');
        if (titleEl)    titleEl.textContent    = title;
        if (subtitleEl) subtitleEl.textContent  = subtitle;
    }

    updateDateTime() {
        const el = document.getElementById('todayDate');
        if (el) {
            el.textContent = formatDateOnly(new Date().toISOString());
        }
    }

    // ── Data Loading ──
    async apiGet(endpoint) {
        const token = this.getToken();
        try {
            const resp = await fetch(`${API_BASE}${endpoint}`, {
                headers: {
                    'Authorization': `Bearer ${token}`,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: AbortSignal.timeout(8000),
            });
            if (resp.status === 401) {
                sessionStorage.clear();
                window.location.href = 'index.html';
                return null;
            }
            return await resp.json();
        } catch {
            return null; // Pakai mock data
        }
    }

    async loadDashboard() {
        this.loadStats();
        this.renderTodayAppointments();
        this.renderDoctorList('doctorList', 5);
    }

    async loadStats() {
        const result = await this.apiGet('/admin/dashboard');
        const stats  = result?.data || MOCK_DATA.stats;
        const role   = this.user?.role?.name;

        if (role === 'patient') {
            const lbl1 = document.querySelector('.stat-card.blue .stat-card-label');
            const lbl2 = document.querySelector('.stat-card.emerald .stat-card-label');
            const lbl3 = document.querySelector('.stat-card.amber .stat-card-label');
            if(lbl1) lbl1.textContent = 'Total Kunjungan Saya';
            if(lbl2) lbl2.textContent = 'Selesai';
            if(lbl3) lbl3.textContent = 'Appointment Pending';
            
            this.animateNumber('statTotalPatients', 5);
            this.animateNumber('statTodayAppts', 3);
            this.animateNumber('statDoctors', MOCK_DATA.doctors.filter(d => d.is_available).length);
            this.animateNumber('statPending', 1);
        } else if (role === 'doctor') {
            const lbl1 = document.querySelector('.stat-card.blue .stat-card-label');
            const lbl3 = document.querySelector('.stat-card.amber .stat-card-label');
            if(lbl1) lbl1.textContent = 'Pasien Aktif Saya';
            if(lbl3) lbl3.textContent = 'Perlu Konfirmasi';
            
            this.animateNumber('statTotalPatients', 24);
            this.animateNumber('statTodayAppts', MOCK_DATA.appointments.filter(a => a.doctor.name.includes('Andi')).length);
            this.animateNumber('statDoctors', MOCK_DATA.doctors.filter(d => d.is_available).length);
            this.animateNumber('statPending', 2);
        } else {
            // Admin & Nurse (Default)
            this.animateNumber('statTotalPatients', stats.total_patients ?? stats.total_patients ?? '—');
            this.animateNumber('statTodayAppts',    stats.today_appointments ?? '—');
            this.animateNumber('statDoctors',       stats.total_doctors ?? MOCK_DATA.doctors.filter(d => d.is_available).length);
            this.animateNumber('statPending',       stats.pending_appointments ?? '—');
        }

        const badge = document.getElementById('pendingBadge');
        if (badge) {
            badge.style.display = (role === 'admin' || role === 'nurse' || role === 'doctor') ? 'inline-block' : 'none';
            badge.textContent = role === 'doctor' ? 2 : (stats.pending_appointments ?? 0);
        }
    }

    animateNumber(elementId, target) {
        const el = document.getElementById(elementId);
        if (!el || isNaN(target)) {
            if (el) el.textContent = target;
            return;
        }
        const start = 0;
        const end   = parseInt(target);
        const duration = 800;
        const step  = (end - start) / (duration / 16);
        let current = start;
        const timer = setInterval(() => {
            current += step;
            if (current >= end) {
                el.textContent = end;
                clearInterval(timer);
            } else {
                el.textContent = Math.floor(current);
            }
        }, 16);
    }

    async loadPageData(page) {
        switch (page) {
            case 'appointments': this.renderAllAppointments(); break;
            case 'patients':     this.renderPatients();        break;
            case 'doctors':      this.renderDoctorList('fullDoctorList'); break;
            case 'records':      this.renderRecords();         break;
            case 'audit':        this.renderAuditLog();        break;
            default: break;
        }
    }

    // ── Render Functions ──
    renderTodayAppointments() {
        const tbody = document.getElementById('appointmentsTbody');
        if (!tbody) return;

        let appts = MOCK_DATA.appointments;
        const role = this.user?.role?.name;
        
        // Filter & adapt view based on role
        const titleEl = document.querySelector('#page-dashboard .card-title');
        if (role === 'patient') {
            appts = appts.filter(a => a.patient.code === 'PAT-2024-0001'); // Mock filter for Demo
            if (titleEl && titleEl.textContent.includes('Appointment')) titleEl.innerHTML = '📅 Appointment Saya Hari Ini';
        } else if (role === 'doctor') {
            appts = appts.filter(a => a.doctor.name.includes('Andi')); // Mock filter for Demo
            if (titleEl && titleEl.textContent.includes('Appointment')) titleEl.innerHTML = '📅 Jadwal Praktik Saya Hari Ini';
        } else if (role === 'nurse') {
            if (titleEl && titleEl.textContent.includes('Appointment')) titleEl.innerHTML = '📅 Jadwal Dokter Hari Ini';
        }

        if (appts.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding:2rem; color:var(--clr-text-muted)">Tidak ada appointment hari ini</td></tr>';
            return;
        }

        tbody.innerHTML = appts.map(a => `
            <tr>
                <td>
                    <div style="font-weight:600; color:var(--clr-text-primary)">${escHtml(a.patient?.name)}</div>
                    <div style="font-size:0.72rem; color:var(--clr-text-muted); font-family:var(--font-mono)">${escHtml(a.patient?.code)}</div>
                </td>
                <td>
                    <div>${escHtml(a.doctor?.name)}</div>
                    <div style="font-size:0.72rem; color:var(--clr-text-muted)">${escHtml(a.doctor?.specialization)}</div>
                </td>
                <td style="font-family:var(--font-mono); font-size:0.8rem">${formatDate(a.schedule_time)}</td>
                <td>${this.renderStatusBadge(a.status)}</td>
                <td>
                    <div style="display:flex; gap:0.5rem">
                        ${this.renderActionButtons(a)}
                    </div>
                </td>
            </tr>
        `).join('');
    }

    renderStatusBadge(status) {
        const map = {
            pending:     ['badge-pending',   'Pending'],
            confirmed:   ['badge-confirmed', 'Dikonfirmasi'],
            in_progress: ['badge-progress',  'Berlangsung'],
            completed:   ['badge-completed', 'Selesai'],
            cancelled:   ['badge-cancelled', 'Dibatalkan'],
            no_show:     ['badge-cancelled', 'Tidak Hadir'],
        };
        const [cls, label] = map[status] || ['badge-pending', status];
        return `<span class="badge ${escHtml(cls)}">${escHtml(label)}</span>`;
    }

    renderActionButtons(apt) {
        const role   = this.user?.role?.name;
        const btns   = [];
        const id     = Number(apt.id);

        if ((role === 'admin' || role === 'doctor' || role === 'nurse') && apt.status === 'pending') {
            btns.push(`<button class="btn btn-sm btn-ghost" onclick="BSKApp.confirmAppointment(${id})" style="font-size:0.72rem; padding:3px 8px">Konfirmasi</button>`);
        }
        if (apt.status !== 'cancelled' && apt.status !== 'completed') {
            btns.push(`<button class="btn btn-sm" onclick="BSKApp.cancelAppointment(${id})" style="font-size:0.72rem; padding:3px 8px; background:rgba(244,63,94,0.1); color:var(--clr-rose); border:1px solid rgba(244,63,94,0.2)">Batal</button>`);
        }

        return btns.join('');
    }

    renderDoctorList(containerId, limit = null) {
        const container = document.getElementById(containerId);
        if (!container) return;

        let doctors = MOCK_DATA.doctors;
        if (limit) doctors = doctors.slice(0, limit);

        container.innerHTML = doctors.map(doc => `
            <div class="doctor-item">
                <div class="doctor-avatar">${escHtml(doc.name.charAt(0))}</div>
                <div class="doctor-info">
                    <div class="doctor-name">${escHtml(doc.name)}</div>
                    <div class="doctor-spec">${escHtml(doc.specialization)}</div>
                </div>
                <div class="doctor-status ${doc.is_available ? 'online' : 'offline'}" title="${doc.is_available ? 'Tersedia' : 'Tidak tersedia'}"></div>
            </div>
        `).join('');
    }

    renderAllAppointments() {
        const tbody = document.getElementById('allAppointmentsTbody');
        if (!tbody) return;

        let appts = MOCK_DATA.appointments;
        const role = this.user?.role?.name;
        
        if (role === 'patient') appts = appts.filter(a => a.patient.code === 'PAT-2024-0001');
        else if (role === 'doctor') appts = appts.filter(a => a.doctor.name.includes('Andi'));

        tbody.innerHTML = appts.map(a => `
            <tr>
                <td style="font-family:var(--font-mono); font-size:0.78rem">${escHtml(a.code)}</td>
                <td>${escHtml(a.patient?.name)}</td>
                <td>${escHtml(a.doctor?.name)}</td>
                <td style="font-family:var(--font-mono); font-size:0.8rem">${formatDate(a.schedule_time)}</td>
                <td>${this.renderStatusBadge(a.status)}</td>
                <td>${this.renderActionButtons(a)}</td>
            </tr>
        `).join('');
    }

    renderPatients() {
        const tbody = document.getElementById('patientsTbody');
        if (!tbody) return;

        const role = this.user?.role?.name;
        if (role === 'patient') {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:2rem; color:var(--clr-rose)">⚠️ Akses Ditolak. Anda tidak memiliki izin melihat data ini.</td></tr>';
            return;
        }

        const insMap = { bpjs: '🏥 BPJS', private: '💎 Swasta', none: '—' };
        tbody.innerHTML = MOCK_DATA.patients.map(p => `
            <tr>
                <td style="font-family:var(--font-mono); font-size:0.78rem">${escHtml(p.patient_code)}</td>
                <td style="font-weight:600; color:var(--clr-text-primary)">${escHtml(p.name)}</td>
                <td>${escHtml(this.calcAge(p.birth_date))} th</td>
                <td>${escHtml(insMap[p.insurance_type] || '—')}</td>
                <td>${escHtml(p.appointments_count ?? 0)}x</td>
                <td>
                    <button class="btn btn-sm btn-ghost" style="font-size:0.72rem; padding:3px 10px">Detail</button>
                </td>
            </tr>
        `).join('');
    }

    renderRecords() {
        const tbody = document.getElementById('recordsTbody');
        if (!tbody) return;

        let records = MOCK_DATA.records;
        const role = this.user?.role?.name;
        
        if (role === 'patient') records = records.filter(r => r.patient.name === 'Budi Santoso');
        else if (role === 'doctor') records = records.filter(r => r.doctor.name.includes('Andi'));

        tbody.innerHTML = records.map(r => `
            <tr>
                <td style="font-family:var(--font-mono); font-size:0.78rem">${escHtml(r.record_code)}</td>
                <td>${escHtml(r.patient?.name)}</td>
                <td>${escHtml(r.doctor?.name)}</td>
                <td>${escHtml(r.diagnosis)}</td>
                <td style="font-size:0.8rem">${formatDateOnly(r.record_date)}</td>
                <td>
                    <button class="btn btn-sm btn-ghost" style="font-size:0.72rem; padding:3px 10px">Lihat</button>
                </td>
            </tr>
        `).join('');
    }

    renderAuditLog() {
        const tbody = document.getElementById('auditTbody');
        if (!tbody) return;
        const actionColors = { read: 'var(--clr-blue-light)', create: 'var(--clr-emerald)', update: 'var(--clr-amber)', delete: 'var(--clr-rose)' };
        tbody.innerHTML = MOCK_DATA.audit.map(a => `
            <tr>
                <td style="font-size:0.78rem; font-family:var(--font-mono)">${escHtml(formatDate(a.created_at))}</td>
                <td>User #${escHtml(a.user_id)}</td>
                <td><span style="color:${actionColors[a.action] || 'var(--clr-text-secondary)'}; text-transform:uppercase; font-weight:600; font-size:0.78rem">${escHtml(a.action)}</span></td>
                <td>${escHtml(a.model_type)}</td>
                <td style="font-family:var(--font-mono); font-size:0.78rem">${escHtml(a.ip_address)}</td>
            </tr>
        `).join('');
    }

    // ── Actions ──
    async confirmAppointment(id) {
        const result = await this.apiGet(`/appointments/${id}/confirm`);
        Toast.show('Appointment dikonfirmasi!', 'success');
        this.renderTodayAppointments();
    }

    async cancelAppointment(id) {
        if (!confirm('Yakin ingin membatalkan appointment ini?')) return;
        Toast.show('Appointment dibatalkan.', 'info');
        this.renderTodayAppointments();
    }

    openNewAppointmentModal() {
        const modal = document.getElementById('appointmentModal');
        if (modal) modal.classList.add('open');

        // Populate doctor dropdown
        const select = document.getElementById('apptDoctor');
        if (select) {
            select.innerHTML = '<option value="">Pilih dokter...</option>' +
                MOCK_DATA.doctors.filter(d => d.is_available).map(d =>
                    `<option value="${escHtml(d.id)}">${escHtml(d.name)} — ${escHtml(d.specialization)}</option>`
                ).join('');
        }

        // Set default datetime (besok 09:00)
        const apptSchedule = document.getElementById('apptSchedule');
        if (apptSchedule) {
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            tomorrow.setHours(9, 0, 0, 0);
            apptSchedule.value = tomorrow.toISOString().slice(0, 16);
        }
    }

    setupModal() {
        const modal       = document.getElementById('appointmentModal');
        const closeBtn    = document.getElementById('closeApptModal');
        const cancelBtn   = document.getElementById('cancelApptModal');
        const newApptBtn  = document.getElementById('newAppointmentBtn');
        const form        = document.getElementById('appointmentForm');

        const closeModal = () => modal?.classList.remove('open');

        if (closeBtn)  closeBtn.addEventListener('click', closeModal);
        if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
        if (newApptBtn)newApptBtn.addEventListener('click', () => this.openNewAppointmentModal());

        // Close on overlay click
        if (modal) {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) closeModal();
            });
        }

        // Form submit
        if (form) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const doctorId  = document.getElementById('apptDoctor')?.value;
                const schedule  = document.getElementById('apptSchedule')?.value;
                const complaint = document.getElementById('apptComplaint')?.value;

                if (!doctorId || !schedule) {
                    Toast.show('Pilih dokter dan jadwal terlebih dahulu.', 'error');
                    return;
                }

                // Demo: tambah ke list
                Toast.show('Appointment berhasil dibuat! (Mode Demo)', 'success');
                closeModal();
                this.loadDashboard();
            });
        }
    }

    setupLogout() {
        const logoutBtn = document.getElementById('logoutBtn');
        if (!logoutBtn) return;

        logoutBtn.addEventListener('click', async () => {
            if (!confirm('Yakin ingin keluar dari sistem?')) return;

            // Panggil API logout
            try {
                await fetch(`${API_BASE}/auth/logout`, {
                    method: 'POST',
                    headers: { 'Authorization': `Bearer ${this.getToken()}`, 'Accept': 'application/json' },
                });
            } catch { /* ignore */ }

            sessionStorage.clear();
            window.location.href = 'index.html';
        });
    }

    setupExtraActions() {
        const exportBtn = document.getElementById('exportPatientsBtn');
        if (exportBtn) {
            exportBtn.addEventListener('click', () => {
                Toast.show('⏳ Data sedang diproses...', 'info', 1500);
                setTimeout(() => Toast.show('📄 Data pasien berhasil diexport ke CSV!', 'success', 4000), 1500);
            });
        }

        // ── Theme Toggle ──
        const themeBtn = document.getElementById('themeToggleBtn');
        const iconMoon = document.getElementById('iconMoon');
        const iconSun  = document.getElementById('iconSun');
        const applyTheme = (theme) => {
            document.documentElement.setAttribute('data-theme', theme);
            localStorage.setItem('theme', theme);
            if (theme === 'dark') {
                if (iconMoon) iconMoon.style.display = '';
                if (iconSun)  iconSun.style.display  = 'none';
            } else {
                if (iconMoon) iconMoon.style.display = 'none';
                if (iconSun)  iconSun.style.display  = '';
            }
        };
        // Apply saved theme on load
        applyTheme(localStorage.getItem('theme') || 'light');
        if (themeBtn) {
            themeBtn.addEventListener('click', () => {
                const curr = document.documentElement.getAttribute('data-theme') || 'light';
                applyTheme(curr === 'dark' ? 'light' : 'dark');
                Toast.show(curr === 'dark' ? '☀️ Mode Terang aktif' : '🌙 Mode Gelap aktif', 'info', 2000);
            });
        }

        // ── Notification Dropdown ──
        const notifBtn      = document.getElementById('notifBtn');
        const notifDropdown = document.getElementById('notifDropdown');
        const clearNotifBtn = document.getElementById('clearNotifBtn');
        const notifDot      = document.getElementById('notifDot');
        let notifOpen = false;

        if (notifBtn && notifDropdown) {
            notifBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                notifOpen = !notifOpen;
                notifDropdown.style.display = notifOpen ? 'block' : 'none';
                // Close search if open
                const so = document.getElementById('searchOverlay');
                if (so) so.style.display = 'none';
            });
            document.addEventListener('click', (e) => {
                if (!notifBtn.contains(e.target) && !notifDropdown.contains(e.target)) {
                    notifOpen = false;
                    notifDropdown.style.display = 'none';
                }
            });
        }
        if (clearNotifBtn) {
            clearNotifBtn.addEventListener('click', () => {
                const list = document.getElementById('notifList');
                if (list) {
                    list.innerHTML = '<div style="padding:24px;text-align:center;color:#94A3B8;font-size:0.83rem;">Tidak ada notifikasi baru</div>';
                }
                if (notifDot) notifDot.style.display = 'none';
                Toast.show('✅ Semua notifikasi dihapus', 'success', 2000);
            });
        }

        // ── Search Overlay ──
        const searchBtn     = document.getElementById('searchBtn');
        const searchOverlay = document.getElementById('searchOverlay');
        const searchInput   = document.getElementById('searchInput');
        const searchResults = document.getElementById('searchResults');
        const closeSearch   = document.getElementById('closeSearchBtn');

        const allData = [
            ...MOCK_DATA.patients.map(p => ({ type: '👤 Pasien', label: p.name, sub: p.patient_code, page: 'patients' })),
            ...MOCK_DATA.doctors.map(d => ({ type: '👨‍⚕️ Dokter', label: d.name, sub: d.specialization, page: 'doctors' })),
            ...MOCK_DATA.appointments.map(a => ({ type: '📋 Appointment', label: a.patient?.name, sub: a.code, page: 'appointments' })),
        ];

        const openSearch = () => {
            if (!searchOverlay) return;
            searchOverlay.style.display = 'flex';
            if (searchInput) { searchInput.value = ''; searchInput.focus(); }
            if (searchResults) searchResults.innerHTML = '<p style="padding:16px;color:#94A3B8;font-size:0.83rem;text-align:center;margin:0;">Ketik nama pasien, dokter, atau kode appointment...</p>';
            if (notifDropdown) { notifDropdown.style.display = 'none'; notifOpen = false; }
        };
        const closeSearchFn = () => { if (searchOverlay) searchOverlay.style.display = 'none'; };

        if (searchBtn) searchBtn.addEventListener('click', openSearch);
        if (closeSearch) closeSearch.addEventListener('click', closeSearchFn);
        searchOverlay?.addEventListener('click', (e) => { if (e.target === searchOverlay || e.target.parentElement === searchOverlay) closeSearchFn(); });

        if (searchInput) {
            searchInput.addEventListener('input', () => {
                const q = searchInput.value.trim().toLowerCase();
                if (!q) {
                    searchResults.innerHTML = '<p style="padding:16px;color:#94A3B8;font-size:0.83rem;text-align:center;margin:0;">Ketik untuk mencari...</p>';
                    return;
                }
                const hits = allData.filter(d => d.label?.toLowerCase().includes(q) || d.sub?.toLowerCase().includes(q));
                if (hits.length === 0) {
                    searchResults.innerHTML = '<p style="padding:16px;color:#94A3B8;font-size:0.83rem;text-align:center;margin:0;">Tidak ada hasil ditemukan untuk "' + escHtml(q) + '"</p>';
                } else {
                    searchResults.innerHTML = hits.map(h => `
                        <div onclick="BSKApp.navigateTo('${escHtml(h.page)}'); document.getElementById('searchOverlay').style.display='none';"
                            style="display:flex;align-items:center;gap:12px;padding:10px 14px;border-radius:10px;cursor:pointer;transition:background 0.15s;"
                            onmouseenter="this.style.background='#F0F9FF'" onmouseleave="this.style.background='transparent'">
                            <span style="font-size:1.1rem;flex-shrink:0;">${h.type.split(' ')[0]}</span>
                            <div style="flex:1;min-width:0">
                                <div style="font-size:0.85rem;font-weight:600;color:#0F172A;">${escHtml(h.label)}</div>
                                <div style="font-size:0.72rem;color:#64748B;margin-top:1px;">${escHtml(h.type)} · ${escHtml(h.sub)}</div>
                            </div>
                            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="#CBD5E1"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </div>
                    `).join('');
                }
            });
        }

        // Keyboard shortcuts
        document.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                openSearch();
            }
            if (e.key === 'Escape') {
                closeSearchFn();
                if (notifDropdown) { notifDropdown.style.display = 'none'; notifOpen = false; }
            }
        });
    }

    // ── Utilities ──
    calcAge(birthDate) {
        if (!birthDate) return 0;
        const today = new Date();
        const birth = new Date(birthDate);
        let age = today.getFullYear() - birth.getFullYear();
        const m = today.getMonth() - birth.getMonth();
        if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) age--;
        return age;
    }
}

// ===== INIT =====
let BSKApp;
document.addEventListener('DOMContentLoaded', () => {
    BSKApp = new BSKDashboard();
    window.BSKApp = BSKApp; // expose untuk onclick handlers

    // Add keyboard shortcut: Escape untuk tutup modal
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-overlay.open').forEach(m => m.classList.remove('open'));
        }
    });
});
