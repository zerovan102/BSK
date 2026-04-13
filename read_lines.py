f = open(r'd:\Vncye\Projeck_git\BSK\frontend\dashboard.html', encoding='utf-8')
lines = f.readlines()
f.close()
for i in range(115, 145):
    print(f"LINE {i+1}: {repr(lines[i])}")
