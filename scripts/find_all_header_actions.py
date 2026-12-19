import glob, os, re

files = sorted(glob.glob('/home/DarkSector/Projects/System-Masjid/DKM-HUB/resources/views/admin/**/*.blade.php', recursive=True))

for f in files:
    rel = f.replace('/home/DarkSector/Projects/System-Masjid/DKM-HUB/resources/views/admin/', '')
    with open(f, 'r', encoding='utf-8') as fp:
        lines = fp.readlines()
    
    actions = []
    for i, line in enumerate(lines[:120]):
        if any(w in line for w in ['x-m3.tombol', 'rounded-full', 'rounded-xl', 'rounded-lg', 'Kembali', 'Tambah', 'Lihat', 'Export', 'bukaModal']) and any(tag in line for tag in ['<a', '<button', '<x-m3.tombol']):
            actions.append((i+1, line.strip()))
    
    print(f'=== {rel} ===')
    if actions:
        for ln, txt in actions:
            print(f'  L{ln}: {txt[:140]}')
    else:
        print('  NO TOP ACTIONS')