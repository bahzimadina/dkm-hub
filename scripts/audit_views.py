import glob, os, re

files = sorted(glob.glob('/home/DarkSector/Projects/System-Masjid/DKM-HUB/resources/views/admin/**/*.blade.php', recursive=True))

for f in files:
    rel = f.replace('/home/DarkSector/Projects/System-Masjid/DKM-HUB/resources/views/admin/', '')
    with open(f, 'r', encoding='utf-8') as fp:
        content = fp.read()
    
    lines = content.splitlines()
    print(f'FILE: {rel} ({len(lines)} lines)')
    
    # print first 60 lines with line numbers
    for i in range(min(60, len(lines))):
        print(f'{i+1:3d}: {lines[i]}')
    print('=' * 80)