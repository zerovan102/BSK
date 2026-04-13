import re

with open(r'd:\Vncye\Projeck_git\BSK\frontend\css\style.css', 'r', encoding='utf-8') as f:
    css = f.read()

# 1. Update Design Tokens
css = re.sub(
    r':root\s*\{.*?\/\* Typography \*\/', 
    ''':root {
    /* Colors */
    --clr-bg-base: #F8FAFFC; /* Very light subtle green/white for health */
    --clr-bg-elevated: #FFFFFF;
    --clr-bg-card: rgba(255, 255, 255, 0.9);
    --clr-bg-card-hover: #FFFFFF;

    --clr-blue: #10B981; /* Primary Green */
    --clr-blue-light: #34D399; /* Lighter Green */
    --clr-blue-dark: #059669; /* Darker Green */
    --clr-blue-glow: rgba(16, 185, 129, 0.25);

    --clr-purple: #0EA5E9; /* Secondary accent */
    --clr-purple-glow: rgba(14, 165, 233, 0.2);

    --clr-cyan: #06B6D4;
    --clr-emerald: #10B981;
    --clr-amber: #F59E0B;
    --clr-rose: #F43F5E;

    --clr-text-primary: #064E3B; /* Very dark green almost black */
    --clr-text-secondary: #047857; /* Medium dark green */
    --clr-text-muted: #64748B;

    --clr-border: rgba(16, 185, 129, 0.15); /* light green border */
    --clr-border-hover: rgba(16, 185, 129, 0.3);

    /* Typography */''', 
    css, flags=re.DOTALL
)

# 2. Custom replaces for the messy changes from user
css = re.sub(r'rgba\(0, 75, 195, 0\.03\)', 'rgba(16, 185, 129, 0.05)', css)
css = re.sub(r'linear-gradient\([^)]+rgba\(59, 130, 246, 0\.03\)[^)]+\)', 'linear-gradient(rgba(16, 185, 129, 0.05) 1px, transparent 1px),\n        linear-gradient(90deg, rgba(16, 185, 129, 0.05) 1px, transparent 1px)', css)
css = re.sub(r'rgba\(22, 94, 203, 0\.8\)', 'rgba(255, 255, 255, 0.85)', css)
css = re.sub(r'rgba\(0, 167, 14, 0\.04\)', 'rgba(255, 255, 255, 0.8)', css)
css = re.sub(r'rgba\(0, 141, 17, 0\.06\)', '#FFFFFF', css)
css = re.sub(r'rgba\(0, 123, 43, 0\.12\)', 'rgba(244, 63, 94, 0.12)', css)
css = re.sub(r'rgba\(0, 129, 13, 0\.12\)', 'rgba(16, 185, 129, 0.12)', css)
css = re.sub(r'rgba\(6, 40, 175, 0\.96\)', '#F0FDF4', css) # auth panel background
css = re.sub(r'rgba\(23, 88, 186, 0\.6\)', 'rgba(255, 255, 255, 0.9)', css)
css = re.sub(r'rgba\(13, 17, 23, 0\.95\)', 'rgba(255, 255, 255, 0.95)', css) # sidebar

# Replace dark sidebars / elements text colors 
css = css.replace('color: white;', 'color: var(--clr-text-primary);')
# Except buttons, we want buttons to have white text
css = css.replace('.btn-primary {\n    background: linear-gradient(135deg, var(--clr-blue) 0%, var(--clr-blue-dark) 100%);\n    color: var(--clr-text-primary);', '.btn-primary {\n    background: linear-gradient(135deg, var(--clr-blue) 0%, var(--clr-blue-dark) 100%);\n    color: white;')


# 3. Auth brand panel background
css = re.sub(r'background: linear-gradient\(135deg,\s*rgba\(37, 56, 110, 0\.95\) 0%,\s*rgba\(29, 42, 80, 0\.98\) 40%,\s*rgba\(17, 25, 55, 0\.99\) 100%\);', 
             'background: linear-gradient(135deg, rgba(16, 185, 129, 0.9) 0%, rgba(5, 150, 105, 0.95) 100%);', css)
css = css.replace('linear-gradient(135deg, #fff 0%, var(--clr-blue-light) 100%)', 'linear-gradient(135deg, var(--clr-blue-dark) 0%, var(--clr-blue) 100%)')

css = css.replace('.brand-feature h3 {\n    font-size: 0.9rem;\n    font-weight: 600;\n    color: var(--clr-text-primary)', '.brand-feature h3 {\n    font-size: 0.9rem;\n    font-weight: 600;\n    color: #FFFFFF')
css = css.replace('.brand-feature p {\n    font-size: 0.78rem;\n    color: var(--clr-text-secondary)', '.brand-feature p {\n    font-size: 0.78rem;\n    color: rgba(255, 255, 255, 0.9)')
css = css.replace('.brand-tag {\n    font-size: 0.8rem;\n    color: var(--clr-text-secondary)', '.brand-tag {\n    font-size: 0.8rem;\n    color: rgba(255, 255, 255, 0.8)')


# Replace dark mode borders and transparent whites for a light theme
css = css.replace('rgba(255, 255, 255, 0.03)', 'rgba(0, 0, 0, 0.02)')
css = css.replace('rgba(255, 255, 255, 0.04)', 'rgba(0, 0, 0, 0.03)')
css = css.replace('rgba(255, 255, 255, 0.05)', 'rgba(0, 0, 0, 0.04)')
css = css.replace('rgba(255, 255, 255, 0.06)', 'rgba(0, 0, 0, 0.05)')
css = css.replace('rgba(255, 255, 255, 0.08)', 'rgba(0, 0, 0, 0.06)')
css = css.replace('rgba(255, 255, 255, 0.1)', 'rgba(0, 0, 0, 0.08)')
css = css.replace('rgba(0, 0, 0, 0.7)', 'rgba(255, 255, 255, 0.5)') # modal overlay 0.7 -> white tint

css = css.replace('rgba(255, 255, 255, 0.4', 'rgba(0, 0, 0, 0.4')

css = re.sub(r'inset 0 1px 0 rgba\(255, 255, 255, [0-9.]+\)', 'inset 0 1px 0 rgba(255, 255, 255, 0.8)', css)
css = css.replace('rgba(59, 130, 246', 'rgba(16, 185, 129')

css = css.replace('Modern Dark Theme CSS', 'Modern Light Health Theme CSS')

with open(r'd:\Vncye\Projeck_git\BSK\frontend\css\style.css', 'w', encoding='utf-8') as f:
    f.write(css)
