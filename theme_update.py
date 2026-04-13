import re

with open(r'd:\Vncye\Projeck_git\BSK\frontend\css\style.css', 'r', encoding='utf-8') as f:
    css = f.read()

# 1. Main Background and text
# The root base becomes white
# But wait, if root becomes white, sidebar text will become dark unless sidebar forces it.
# Let's change --clr-bg-base to Off-White and --clr-text-primary to dark
css = re.sub(
    r':root\s*\{.*?\/\* Typography \*\/',
    ''':root {
    /* Colors */
    --clr-bg-base: #F8FAFC; /* Off-white for main */
    --clr-bg-elevated: #FFFFFF; /* White for cards/topbar */
    --clr-bg-card: rgba(255, 255, 255, 1);
    --clr-bg-card-hover: rgba(255, 255, 255, 1);

    --clr-blue: #1D4ED8;
    --clr-blue-light: #3B82F6;
    --clr-blue-dark: #1E3A8A;
    --clr-blue-glow: rgba(29, 78, 216, 0.25);

    --clr-purple: #1034A6;
    --clr-purple-glow: rgba(16, 52, 166, 0.2);

    --clr-cyan: #1034A6;
    --clr-emerald: #1034A6;
    --clr-amber: #F59E0B;
    --clr-rose: #F43F5E;

    --clr-text-primary: #0F172A; /* Dark text */
    --clr-text-secondary: #475569;
    --clr-text-muted: #64748B;

    --clr-border: rgba(0, 0, 0, 0.08);
    --clr-border-hover: rgba(0, 0, 0, 0.15);

    --sidebar-bg: #043927; /* Dark Sacramento Green Sidebar */
    --sidebar-text: #FFFFFF;

    /* Typography */''',
    css, flags=re.DOTALL
)

# 2. Fix Topbar
css = css.replace('.topbar {\n    display: flex;', '.topbar {\n    background: var(--clr-bg-elevated);\n    display: flex;')
# Topbar title should be dark
css = css.replace('.topbar-title h2 {\n    font-size: 1.5rem;', '.topbar-title h2 {\n    font-size: 1.5rem;\n    color: var(--clr-text-primary);')

# 3. Fix Sidebar
# The sidebar was using glass border, make it dark sacramento green
sidebar_replace = """.sidebar {
    width: 280px;
    background: var(--sidebar-bg);
    color: var(--sidebar-text);"""
css = re.sub(r'\.sidebar\s*\{\s*width:\s*280px;\s*background:[^}]+backdrop-filter:[^}]+', sidebar_replace, css)

# Make sure sidebar nav links are white
css = re.sub(r'\.nav-item\s*\{[^\}]+color:\s*var\(--clr-text-secondary\);', lambda m: m.group(0).replace('var(--clr-text-secondary)', 'rgba(255,255,255,0.7)'), css)
css = css.replace('color: var(--clr-text-primary);', 'color: var(--clr-text-primary); /* dynamic */')
css = css.replace('background: var(--clr-bg-elevated);', 'background: var(--clr-bg-elevated);')

# Sidebar logo text white
css = re.sub(r'\.sidebar-logo-text\s*\{[^}]+\}', '.sidebar-logo-text {\n    font-size: 1.15rem;\n    font-weight: 700;\n    color: #FFFFFF;\n    letter-spacing: 0.02em;\n}', css)

# Dashboard bg-grid should be subtle
css = css.replace('linear-gradient(rgba(0, 72, 187, 0.03) 1px, transparent 1px)', 'linear-gradient(rgba(0, 0, 0, 0.03) 1px, transparent 1px)')

with open(r'd:\Vncye\Projeck_git\BSK\frontend\css\style.css', 'w', encoding='utf-8') as f:
    f.write(css)

# Bumping cache version in dashboard.html
with open(r'd:\Vncye\Projeck_git\BSK\frontend\dashboard.html', 'r', encoding='utf-8') as f:
    html = f.read()
html = html.replace('style.css?v=8', 'style.css?v=9').replace('style.css?v=9', 'style.css?v=10')
with open(r'd:\Vncye\Projeck_git\BSK\frontend\dashboard.html', 'w', encoding='utf-8') as f:
    f.write(html)
