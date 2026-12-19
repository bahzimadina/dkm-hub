import glob, os, re

files = sorted(glob.glob('/home/DarkSector/Projects/System-Masjid/DKM-HUB/resources/views/admin/**/*.blade.php', recursive=True))

for f in files:
    rel = f.replace('/home/DarkSector/Projects/System-Masjid/DKM-HUB/resources/views/admin/', '')
    with open(f, 'r', encoding='utf-8') as fp:
        lines = fp.readlines()
    
    # Look for top 80 lines
    content_start = 0
    for idx, l in enumerate(lines):
        if "  content \ in l:
 content_start = idx
 break
 
 header_snippet = lines[content_start:content_start+45]
 print(f'*** {rel} ***')
 print(''.join(header_snippet))
 print('-'*60)