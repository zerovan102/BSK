import re

with open(r'd:\Vncye\Projeck_git\BSK\frontend\css\style.css', 'r', encoding='utf-8') as f:
    css = f.read()

# Make it a dark Tosca & Emerald Theme
# Deep base: #042F2E (Teal 900)
# Elevated: #134E4A (Teal 800) or #064E3B (Emerald 900)
# Primary Emerald: #10B981
# Primary Tosca: #14B8A6

# Tokens replacement
css = re.sub(
    r':root\s*\{.*?\/\* Typography \*\/', 
    ''':root {
    /* Colors */
    --clr-bg-base: #022C22; /* Very Dark Emerald */
    --clr-bg-elevated: #064E3B; /* Dark Emerald */
    --clr-bg-card: rgba(6, 78, 59, 0.7); /* Glass Dark Emerald */
    --clr-bg-card-hover: rgba(6, 78, 59, 0.9);

    --clr-blue: #10B981; /* Emerald */
    --clr-blue-light: #34D399; /* Light Emerald */
    --clr-blue-dark: #059669; /* Darker Emerald */
    --clr-blue-glow: rgba(16, 185, 129, 0.3);

    --clr-purple: #14B8A6; /* Tosca / Teal */
    --clr-purple-glow: rgba(20, 184, 166, 0.3);

    --clr-cyan: #06B6D4;
    --clr-emerald: #10B981;
    --clr-amber: #F59E0B;
    --clr-rose: #F43F5E;

    --clr-text-primary: #F1F5F9;
    --clr-text-secondary: #94A3B8;
    --clr-text-muted: #475569;

    --clr-border: rgba(52, 211, 153, 0.15); /* Emerald border */
    --clr-border-hover: rgba(52, 211, 153, 0.3);

    /* Typography */''', 
    css, flags=re.DOTALL
)

# Convert all backgrounds
# Old dark background #0A0E1A or rgba(13, 17, 23, ...)
css = re.sub(r'rgba\(13,\s*17,\s*23,\s*([0-9.]+)\)', r'rgba(2, 44, 34, \1)', css)
css = re.sub(r'#0A0E1A', '#022C22', css)
css = re.sub(r'#060810', '#022C22', css)

# Previous light theme attempts
css = css.replace('#F0FDF4', '#022C22')
css = css.replace('rgba(255, 255, 255, 0.85)', 'rgba(6, 78, 59, 0.8)')
css = css.replace('rgba(255, 255, 255, 0.9)', 'rgba(6, 78, 59, 0.85)')
css = css.replace('rgba(255, 255, 255, 0.95)', 'rgba(4, 47, 46, 0.95)') # sidebar tosca

# Revert borders/shadows to dark theme styles
css = css.replace('rgba(0, 0, 0, 0.02)', 'rgba(255, 255, 255, 0.03)')
css = css.replace('rgba(0, 0, 0, 0.03)', 'rgba(255, 255, 255, 0.04)')
css = css.replace('rgba(0, 0, 0, 0.04)', 'rgba(255, 255, 255, 0.05)')
css = css.replace('rgba(0, 0, 0, 0.05)', 'rgba(255, 255, 255, 0.06)')
css = css.replace('rgba(0, 0, 0, 0.06)', 'rgba(255, 255, 255, 0.08)')
css = css.replace('rgba(0, 0, 0, 0.08)', 'rgba(255, 255, 255, 0.1)')
css = css.replace('rgba(255, 255, 255, 0.5)', 'rgba(0, 0, 0, 0.7)') # modal overlay

# Auth brand background
css = re.sub(r'background: linear-gradient\(135deg, rgba\(16, 185, 129, 0\.9\) 0%, rgba\(5, 150, 105, 0\.95\) 100%\);', 
             'background: linear-gradient(135deg, rgba(2, 44, 34, 0.95) 0%, rgba(4, 47, 46, 0.98) 100%);', css)

# Make sure all #000, rgba(0,0,0) blacks get tosca tints if used in shadows
# We keep rgba(0,0,0,...) for standard shadows, but maybe make them dark emerald shadows?
# For now standard shadows are fine.

# Replace text colors back to dark mode
css = re.sub(r'var\(--clr-text-primary\)', 'var(--clr-text-primary)', css)
css = css.replace('color: #064E3B', 'color: var(--clr-text-primary)')
css = css.replace('color: #047857', 'color: var(--clr-text-secondary)')
css = css.replace('background: #FFFFFF', 'background: rgba(16, 185, 129, 0.05)') # form input focus
css = css.replace('background: rgba(255, 255, 255, 0.8)', 'background: rgba(16, 185, 129, 0.03)') # form input

# Any hardcoded blacks
css = re.sub(r'rgba\(0,\s*0,\s*0,\s*(0\.[89]|1(?:\.0+)?)\)', r'rgba(2, 44, 34, \1)', css)

# Gradients
css = css.replace('linear-gradient(135deg, var(--clr-blue-dark) 0%, var(--clr-blue) 100%)', 'linear-gradient(135deg, #fff 0%, var(--clr-blue-light) 100%)')

with open(r'd:\Vncye\Projeck_git\BSK\frontend\css\style.css', 'w', encoding='utf-8') as f:
    f.write(css)
