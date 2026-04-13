"""Replace topbar section in dashboard.html and add working search, notif panel, and theme toggle JS"""

with open(r'd:\Vncye\Projeck_git\BSK\frontend\dashboard.html', 'r', encoding='utf-8') as f:
    html = f.read()

# Replace old topbar-actions block
OLD_TOPBAR = '''            <div class="topbar-actions">
                <button class="icon-btn" title="Toggle Theme" id="themeToggleBtn" aria-label="Toggle Theme">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                    </svg>
                </button>
                <button class="icon-btn" title="Pencarian" id="searchBtn" aria-label="Pencarian">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </button>
                <button class="icon-btn" title="Notifikasi" id="notifBtn" aria-label="Notifikasi">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                    <span class="notif-dot" id="notifDot"></span>
                </button>
                <button class="btn btn-sm btn-ghost" id="logoutBtn">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    Logout
                </button>
            </div>
        </header>'''

NEW_TOPBAR = '''            <div class="topbar-actions">
                <button class="icon-btn" title="Toggle Theme" id="themeToggleBtn" aria-label="Toggle Theme">
                    <svg id="iconMoon" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                    </svg>
                    <svg id="iconSun" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display:none">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707M17.657 17.657l-.707-.707M6.343 6.343l-.707-.707M12 7a5 5 0 100 10A5 5 0 0012 7z"/>
                    </svg>
                </button>
                <button class="icon-btn" title="Pencarian (Ctrl+K)" id="searchBtn" aria-label="Pencarian">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </button>
                <button class="icon-btn" title="Notifikasi" id="notifBtn" aria-label="Notifikasi" style="position:relative">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                    <span class="notif-dot" id="notifDot"></span>
                </button>
                <button class="btn btn-sm btn-ghost" id="logoutBtn">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    Logout
                </button>
            </div>
        </header>

        <!-- Notification Dropdown -->
        <div id="notifDropdown" style="display:none;position:fixed;top:72px;right:20px;width:320px;background:#fff;border:1px solid #E2E8F0;border-radius:14px;box-shadow:0 8px 30px rgba(0,0,0,0.13);z-index:9998;overflow:hidden;">
            <div style="padding:14px 18px;border-bottom:1px solid #E2E8F0;display:flex;justify-content:space-between;align-items:center;background:#F8FAFC;">
                <span style="font-weight:700;font-size:0.9rem;color:#0F172A;">&#128276; Notifikasi</span>
                <button id="clearNotifBtn" style="font-size:0.72rem;color:#1D4ED8;background:none;border:none;cursor:pointer;font-weight:600;padding:0;">Hapus Semua</button>
            </div>
            <div id="notifList" style="max-height:280px;overflow-y:auto;">
                <div class="notif-item" style="padding:12px 18px;border-bottom:1px solid #F1F5F9;display:flex;gap:10px;cursor:pointer;transition:background 0.15s;" onmouseenter="this.style.background='#F0F9FF'" onmouseleave="this.style.background='#fff'">
                    <span style="font-size:1.1rem;margin-top:1px;">&#128203;</span>
                    <div><div style="font-size:0.82rem;font-weight:600;color:#0F172A;">4 Appointment Menunggu Konfirmasi</div><div style="font-size:0.71rem;color:#64748B;margin-top:2px;">Beberapa menit lalu</div></div>
                </div>
                <div class="notif-item" style="padding:12px 18px;border-bottom:1px solid #F1F5F9;display:flex;gap:10px;cursor:pointer;transition:background 0.15s;" onmouseenter="this.style.background='#F0F9FF'" onmouseleave="this.style.background='#fff'">
                    <span style="font-size:1.1rem;margin-top:1px;">&#128100;</span>
                    <div><div style="font-size:0.82rem;font-weight:600;color:#0F172A;">Pasien Baru Terdaftar</div><div style="font-size:0.71rem;color:#64748B;margin-top:2px;">1 jam yang lalu</div></div>
                </div>
                <div class="notif-item" style="padding:12px 18px;display:flex;gap:10px;cursor:pointer;transition:background 0.15s;" onmouseenter="this.style.background='#F0F9FF'" onmouseleave="this.style.background='#fff'">
                    <span style="font-size:1.1rem;margin-top:1px;">&#9989;</span>
                    <div><div style="font-size:0.82rem;font-weight:600;color:#0F172A;">Rekam Medis Diperbarui</div><div style="font-size:0.71rem;color:#64748B;margin-top:2px;">3 jam yang lalu</div></div>
                </div>
            </div>
        </div>

        <!-- Search Overlay -->
        <div id="searchOverlay" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.55);z-index:9999;backdrop-filter:blur(4px);">
            <div style="display:flex;align-items:flex-start;justify-content:center;padding-top:100px;padding-left:16px;padding-right:16px;">
                <div style="background:#FFFFFF;border-radius:16px;width:100%;max-width:580px;box-shadow:0 25px 60px rgba(0,0,0,0.2);overflow:hidden;">
                    <div style="display:flex;align-items:center;gap:12px;padding:18px 20px;border-bottom:1px solid #E2E8F0;">
                        <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#94A3B8"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input id="searchInput" type="text" placeholder="Cari pasien, dokter, appointment..." autocomplete="off" style="flex:1;border:none;outline:none;font-size:1rem;color:#0F172A;background:transparent;font-family:inherit;">
                        <kbd id="closeSearchBtn" style="border:1px solid #CBD5E1;background:#F1F5F9;border-radius:6px;padding:3px 8px;font-size:0.72rem;color:#64748B;cursor:pointer;font-family:inherit;">ESC</kbd>
                    </div>
                    <div id="searchResults" style="padding:12px;max-height:360px;overflow-y:auto;">
                        <p style="padding:16px;color:#94A3B8;font-size:0.83rem;text-align:center;margin:0;">Ketik nama pasien, dokter, atau kode appointment untuk mencari...</p>
                    </div>
                </div>
            </div>
        </div>'''

if OLD_TOPBAR in html:
    html = html.replace(OLD_TOPBAR, NEW_TOPBAR)
    print("Replaced topbar OK")
else:
    print("OLD_TOPBAR not found, searching by segment...")
    # Try to find the topbar-actions block
    idx1 = html.find('<div class="topbar-actions">')
    idx2 = html.find('</header>', idx1)
    if idx1 > 0 and idx2 > 0:
        html = html[:idx1] + NEW_TOPBAR.split('</header>')[0] + NEW_TOPBAR.split('</header>')[1] + html[idx2 + len('</header>'):]
        print("Replaced by segment OK")
    else:
        print("NOT FOUND - manual check needed")

# Bump cache version
import re
html = re.sub(r'style\.css\?v=\d+', 'style.css?v=13', html)

with open(r'd:\Vncye\Projeck_git\BSK\frontend\dashboard.html', 'w', encoding='utf-8') as f:
    f.write(html)
print("Done writing file")
