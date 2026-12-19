@extends('layouts.app-mobile')

@section('title', 'Tasbih Digital: DKM HUB')
@section('header_title', 'Tasbih Digital')
@section('header_right')
<button onclick="resetTasbih()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition-colors" title="Reset Hitungan">
    <span class="material-symbols-outlined text-sm">refresh</span>
</button>
@endsection

@section('content')
<div class="px-4 py-6 flex flex-col items-center justify-between min-h-[75vh]">
    
    <!-- Dhikr Selector -->
    <div class="w-full max-w-sm mb-6">
        <label class="block text-[11px] font-bold text-on-surface-variant uppercase tracking-wider mb-1.5">Pilih Kalimat Dzikir</label>
        <select id="dhikrSelect" class="w-full bg-white border border-outline-variant rounded-2xl px-4 py-3 text-xs font-semibold text-on-surface shadow-sm focus:border-emerald focus:ring focus:ring-emerald/20 transition-all" onchange="changeDhikr()">
            <option value="Subhanallah">Subhanallah (سُبْحَانَ اللَّهِ)</option>
            <option value="Alhamdulillah">Alhamdulillah (الْحَمْدُ لِلَّهِ)</option>
            <option value="Allahu Akbar">Allahu Akbar (اللَّهُ أَكْبَرُ)</option>
            <option value="Lailahaillallah">La ilaha illallah (لَا إِلَٰهَ إِلَّا اللَّهُ)</option>
            <option value="Astaghfirullah">Astaghfirullah (أَسْتَغْفِرُ اللَّهَ)</option>
        </select>
    </div>

    <!-- Counter Display -->
    <div class="bg-white rounded-3xl shadow-card border border-slate-100 p-6 w-full max-w-sm text-center mb-8 relative overflow-hidden">
        <div class="bg-surface-container-low absolute inset-0 rounded-3xl"></div>
        <h3 class="relative z-10 text-base font-extrabold text-emerald mb-1" id="dhikrName">Subhanallah</h3>
        <div class="relative z-10 text-7xl font-extrabold text-on-surface tracking-tighter my-3 font-mono" id="tasbihCounter">0</div>
        
        <div class="relative z-10 flex justify-between items-center text-xs text-on-surface-variant font-semibold px-2 mb-2">
            <span>Progress Target</span>
            <span id="targetLabel">0 / 33</span>
        </div>
        
        <!-- Progress bar -->
        <div class="relative z-10 w-full bg-surface-container-low rounded-full h-2 overflow-hidden shadow-inner">
            <div id="tasbihProgress" class="bg-success h-2 rounded-full transition-all duration-200" style="width: 0%"></div>
        </div>
    </div>

    <!-- Tap Area Button -->
    <button id="tapBtn" onclick="incrementTasbih()" class="bg-primary w-48 h-48 rounded-full text-on-primary shadow-card border-4 border-emerald-bright/30 flex flex-col items-center justify-center transition-all active:scale-90 shadow-glow mb-4">
        <span class="material-symbols-outlined text-5xl mb-1 text-amber-300">ads_click</span>
        <span class="font-extrabold text-base tracking-widest uppercase text-white">KETUK</span>
        <span class="text-[10px] text-emerald-100 opacity-80 mt-1">Tap mana saja</span>
    </button>
</div>
@endsection

@push('scripts')
<script>
    let count = 0;
    let target = 33;
    let currentDhikr = 'Subhanallah';
    
    const counterEl = document.getElementById('tasbihCounter');
    const progressEl = document.getElementById('tasbihProgress');
    const dhikrNameEl = document.getElementById('dhikrName');
    const dhikrSelect = document.getElementById('dhikrSelect');
    const targetLabelEl = document.getElementById('targetLabel');
    
    document.addEventListener('DOMContentLoaded', () => {
        if(localStorage.getItem('tasbih_count')) {
            count = parseInt(localStorage.getItem('tasbih_count'));
        }
        if(localStorage.getItem('tasbih_dhikr')) {
            currentDhikr = localStorage.getItem('tasbih_dhikr');
            dhikrSelect.value = currentDhikr;
            dhikrNameEl.innerText = currentDhikr;
        }
        updateDisplay();
    });

    function updateDisplay() {
        counterEl.innerText = count;
        
        if (['Subhanallah', 'Alhamdulillah', 'Allahu Akbar'].includes(currentDhikr)) {
            target = 33;
        } else if (currentDhikr === 'Astaghfirullah') {
            target = 100;
        } else {
            target = 33; 
        }

        targetLabelEl.innerText = `${count % target} / ${target}`;

        let progress = (count % target) / target * 100;
        if(count > 0 && count % target === 0) progress = 100;
        progressEl.style.width = `${progress}%`;
    }

    function incrementTasbih() {
        count++;
        localStorage.setItem('tasbih_count', count);
        updateDisplay();
        
        if (navigator.vibrate) {
            if (count > 0 && count % target === 0) {
                navigator.vibrate([100, 50, 100]);
                if(window.showToast) window.showToast(`Alhamdulillah! Mencapai target ${target}x 🎉`, 'celebration');
            } else {
                navigator.vibrate(25);
            }
        }
    }

    function resetTasbih() {
        if(confirm('Apakah Anda yakin ingin mereset hitungan tasbih?')) {
            count = 0;
            localStorage.setItem('tasbih_count', 0);
            updateDisplay();
            if(window.showToast) window.showToast('Hitungan tasbih direset.', 'refresh');
        }
    }

    function changeDhikr() {
        currentDhikr = dhikrSelect.value;
        dhikrNameEl.innerText = currentDhikr;
        localStorage.setItem('tasbih_dhikr', currentDhikr);
        updateDisplay();
    }
</script>
@endpush
