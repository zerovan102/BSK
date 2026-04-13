import re

def process_text(text):
    # Hex replacements
    text = text.replace('#10B981', '#1034A6') # Emerald -> Egyptian Blue
    text = text.replace('#10b981', '#1034A6')
    text = text.replace('#0fa580', '#1034A6') # Custom emerald -> Egyptian Blue
    text = text.replace('#006745', '#1034A6') # Custom emerald -> Egyptian Blue
    text = text.replace('#059669', '#0A2271') # Dark Emerald -> Dark Egyptian Blue
    text = text.replace('#34D399', '#3A56C4') # Light Emerald -> Light Egyptian Blue
    text = text.replace('#14B8A6', '#1034A6') # Tosca -> Egyptian Blue
    text = text.replace('#0EA5E9', '#1034A6') # Cyan/Tosca variant -> Egyptian Blue
    
    # RGB replacements (Catch spacing variations)
    text = re.sub(r'rgba?\s*\(\s*16\s*,\s*185\s*,\s*129', 'rgba(16, 52, 166', text) # Emerald #10B981
    text = re.sub(r'rgba?\s*\(\s*5\s*,\s*150\s*,\s*105', 'rgba(10, 34, 113', text) # Dark emerald #059669
    text = re.sub(r'rgba?\s*\(\s*52\s*,\s*211\s*,\s*153', 'rgba(58, 86, 196', text) # Light emerald #34D399
    text = re.sub(r'rgba?\s*\(\s*20\s*,\s*184\s*,\s*166', 'rgba(16, 52, 166', text) # Tosca #14B8A6
    text = re.sub(r'rgba?\s*\(\s*14\s*,\s*165\s*,\s*233', 'rgba(16, 52, 166', text) # Light tosca
    
    # Check alert colors and specific text highlights
    text = text.replace('color: #6EE7B7;', 'color: #93C5FD;') # success text
    
    # Bump v=7 to v=8 if there
    text = text.replace('style.css?v=7', 'style.css?v=8')

    return text

with open(r'd:\Vncye\Projeck_git\BSK\frontend\css\style.css', 'r', encoding='utf-8') as f:
    css = f.read()

with open(r'd:\Vncye\Projeck_git\BSK\frontend\dashboard.html', 'r', encoding='utf-8') as f:
    html = f.read()

css = process_text(css)
html = process_text(html)

with open(r'd:\Vncye\Projeck_git\BSK\frontend\css\style.css', 'w', encoding='utf-8') as f:
    f.write(css)

with open(r'd:\Vncye\Projeck_git\BSK\frontend\dashboard.html', 'w', encoding='utf-8') as f:
    f.write(html)
