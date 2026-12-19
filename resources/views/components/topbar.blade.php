<!-- resources/views/components/topbar.blade.php -->
<header class="sticky top-0 z-30 flex h-[68px] w-full items-center justify-between bg-surface-container-lowest px-4 sm:px-6 lg:px-8 border-b border-outline-variant shadow-none">
    
    <div class="flex items-center">
        <!-- Mobile hamburger menu -->
        <button @click="sidebarOpen = true" 
                class="min-w-[44px] min-h-[44px] flex items-center justify-center text-on-surface-variant hover:text-primary hover:bg-surface-container rounded-full lg:hidden mr-2 transition-colors focus:outline-none focus:ring-2 focus:ring-primary"
                aria-label="Buka menu navigasi">
            <span class="material-symbols-outlined text-[24px]">menu</span>
        </button>
        
        <!-- Search -->
        <div class="hidden sm:flex items-center relative">
            <span class="material-symbols-outlined absolute left-3.5 text-on-surface-variant text-[20px] pointer-events-none">search</span>
            <input type="text" 
                   placeholder="Cari data jamaah atau donasi..." 
                   class="pl-11 pr-4 py-2 min-h-[44px] w-64 md:w-80 border border-outline-variant rounded-full bg-surface-container-low text-on-surface placeholder:text-on-surface-variant/60 text-sm focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-colors">
        </div>
    </div>

    <!-- Right Topbar Items -->
    <div class="flex items-center gap-3">
        <!-- Notifications -->
        <button class="min-w-[44px] min-h-[44px] flex items-center justify-center relative text-on-surface-variant hover:text-primary hover:bg-surface-container rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-primary"
                aria-label="Notifikasi">
            <span class="material-symbols-outlined text-[22px]">notifications</span>
            <span class="absolute top-2.5 right-2.5 w-2 h-2 bg-secondary rounded-full ring-2 ring-surface-container-lowest"></span>
        </button>

        <!-- Divider -->
        <div class="h-6 w-px bg-outline-variant hidden sm:block"></div>
        
        <!-- User Dropdown (Pill Profile) -->
        <div class="flex items-center gap-2.5 cursor-pointer hover:bg-surface-container px-3 py-1.5 rounded-full border border-outline-variant transition-colors min-h-[44px]">
            <div class="w-8 h-8 rounded-full bg-primary text-on-primary flex items-center justify-center font-bold text-sm">
                M
            </div>
            <span class="hidden sm:block text-sm font-semibold text-on-surface">Marbot</span>
            <span class="material-symbols-outlined text-on-surface-variant hidden sm:block text-[18px]">expand_more</span>
        </div>
    </div>
</header>
