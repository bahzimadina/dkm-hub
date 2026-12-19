import glob
import os
import re

admin_dir = '/home/DarkSector/Projects/System-Masjid/DKM-HUB/resources/views/admin'
files = sorted(glob.glob(f'{admin_dir}/**/*.blade.php', recursive=True))

for f in files:
    rel = os.path.relpath(f, admin_dir)
    with open(f, 'r', encoding='utf-8', errors='ignore') as fp:
        content = fp.read()
    
    # find lines around h1
    lines = content.splitlines()
    h1_idx = -1
    for i, line in enumerate(lines):
        if '<h1' in line:
            h1_idx = i
            break
            
    print(f'=== {rel} ===')
    if h1_idx != -1:
        start = max(0, h1_idx - 6)
        end = min(len(lines), h1_idx + 25)
        for i in range(start, end):
            print(f'{i+1:3d}: {lines[i]}')
    else:
        print('NO H1 FOUND - Showing top 25 lines:')
        for i in range(min(25, len(lines))):
            print(f'{i+1:3d}: {lines[i]}')
    print('-' * 60)
