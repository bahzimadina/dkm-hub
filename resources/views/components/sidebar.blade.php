<!-- resources/views/components/sidebar.blade.php -->

<!-- Mobile overlay -->
<div x-show="sidebarOpen" 
     x-transition:enter="transition-opacity ease-linear duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition-opacity ease-linear duration-200"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-40 bg-gray-900/80 lg:hidden"
     @click="sidebarOpen = false"
     x-cloak></div>

<!-- Sidebar component -->
<div :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
     class="fixed inset-y-0 left-0 z-50 w-72 bg-primary text-surface transition-transform duration-300 ease-in-out lg:translate-x-0 lg:static lg:inset-0 flex flex-col h-full shadow-lg">
    
    <!-- Sidebar Header / Logo -->
    <div class="flex items-center justify-between h-16 px-6 bg-primary-dark shrink-0">
        <a href="{{ (auth()->check() && auth()->user()->role === 'super_admin') ? url('admin/dashboard') : url('posko/jumatan') }}"
            class="text-2xl font-bold tracking-wider text-surface">
            DKM HUB
        </a>
        <button @click="sidebarOpen = false" class="lg:hidden text-surface/80 hover:text-surface">
            <span class="material-symbols-outlined">close</span>
        </button>
    </div>

    <!-- Sidebar Links -->
    <div class="flex flex-col flex-1 overflow-y-auto mt-4 px-4 space-y-1">
        
        <p class="px-2 text-xs font-semibold text-surface/50 uppercase tracking-wider mb-2 mt-4">Dashboard</p>
        
        <a href="{{ (auth()->check() && auth()->user()->role === 'super_admin') ? url('admin/dashboard') : url('posko/jumatan') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg bg-primary-light text-surface font-medium transition-colors">
            <span class="material-symbols-outlined">dashboard</span>
            Overview
        </a>

        <p class="px-2 text-xs font-semibold text-surface/50 uppercase tracking-wider mb-2 mt-6">Manajemen Keuangan</p>
        
        <a href="{{ url('kas') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-surface/80 hover:bg-primary-light hover:text-surface font-medium transition-colors">
            <span class="material-symbols-outlined">account_balance_wallet</span>
            Kas Masjid
        </a>
        <a href="{{ url('ui/zakat') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-surface/80 hover:bg-primary-light hover:text-surface font-medium transition-colors">
            <span class="material-symbols-outlined">volunteer_activism</span>
            Zakat & Infaq
        </a>

        <p class="px-2 text-xs font-semibold text-surface/50 uppercase tracking-wider mb-2 mt-6">Operasional</p>
        
        <a href="{{ url('posko/jumatan') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-surface/80 hover:bg-primary-light hover:text-surface font-medium transition-colors">
            <span class="material-symbols-outlined">calendar_today</span>
            Jadwal Jumat
        </a>
        <a href="{{ url('posko/kurban/manajemen') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-surface/80 hover:bg-primary-light hover:text-surface font-medium transition-colors">
            <x-m3.ikon-sapi class="text-[20px]" />
            Modul Kurban
        </a>
        <a href="{{ url('posko/kurban/scanner') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-surface/80 hover:bg-primary-light hover:text-surface font-medium transition-colors">
            <span class="material-symbols-outlined">qr_code_scanner</span>
            Scanner Kupon
        </a>
    </div>

    <!-- Sidebar Footer (User Info) -->
    <div class="p-4 bg-primary-dark shrink-0">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-accent-earth flex items-center justify-center text-surface font-bold">
                M
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-surface truncate">Marbot Masjid</p>
                <p class="text-xs text-surface/60 truncate">marbot@dkmhub.com</p>
            </div>
        </div>
    </div>
</div>
