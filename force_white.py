import re

with open(r'd:\Vncye\Projeck_git\BSK\frontend\css\style.css', 'r', encoding='utf-8') as f:
    css = f.read()

# Force Topbar to have explicit white background regardless of theme inheritance
css = re.sub(r'(\.topbar\s*\{[^\}]*)', r'\1\n    background-color: #FFFFFF !important;\n    color: #0F172A !important;', css, count=1)

# Force Main body and Page Content to be explicitly white/light gray
css = re.sub(r'(body\s*\{[^\}]*)', r'\1\n    background-color: #F8FAFC !important;', css, count=1)

# Sidebar explicitly dark blue to contrast
css = re.sub(r'(\.sidebar\s*\{[^\}]*)', r'\1\n    background-color: #0A2271 !important;', css, count=1)

# .glass-card explicitly white
css = re.sub(r'(\.glass-card\s*\{[^\}]*)', r'\1\n    background-color: #FFFFFF !important;', css, count=1)

with open(r'd:\Vncye\Projeck_git\BSK\frontend\css\style.css', 'w', encoding='utf-8') as f:
    f.write(css)

# Update HTML to force light theme data attribute directly
with open(r'd:\Vncye\Projeck_git\BSK\frontend\dashboard.html', 'r', encoding='utf-8') as f:
    html = f.read()
html = html.replace('<html lang="id">', '<html lang="id" data-theme="light">')
html = html.replace('style.css?v=11', 'style.css?v=12').replace('style.css?v=10', 'style.css?v=12').replace('style.css?v=9', 'style.css?v=12').replace('style.css?v=8', 'style.css?v=12')
with open(r'd:\Vncye\Projeck_git\BSK\frontend\dashboard.html', 'w', encoding='utf-8') as f:
    f.write(html)
