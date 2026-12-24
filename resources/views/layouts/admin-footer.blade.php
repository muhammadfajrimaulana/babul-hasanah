    @php
        $u = auth()->user();
        $dashRoute = \App\Support\Akses::dashboardRoute($u);
    @endphp

    <!-- BOTTOM NAVIGATION -->
    <div
        class="md:hidden fixed bottom-0 left-0 right-0 bg-gradient-to-r from-emerald-800 via-emerald-900 to-emerald-950 backdrop-blur-md border-t border-emerald-700/50 px-2 pt-2 flex items-stretch justify-around z-30 shadow-2xl"
        style="padding-bottom: calc(0.5rem + env(safe-area-inset-bottom));">
        <a href="{{ route($dashRoute) }}"
            class="flex min-h-[48px] flex-1 flex-col items-center justify-center gap-1 rounded-xl py-1 text-center {{ (request()->routeIs('admin.dashboard*') || request()->routeIs('guru.dashboard*')) ? 'text-amber-300' : 'text-emerald-100/70 hover:text-white' }} transition">
            <i class="fa-solid fa-chart-pie text-base"></i>
            <span class="max-w-full truncate text-[10px] font-bold">Dashboard</span>
        </a>
        @if ($u?->bisa('pendaftaran.lihat'))
            <a href="{{ route('admin.pendaftaran.index') }}"
                class="flex min-h-[48px] flex-1 flex-col items-center justify-center gap-1 rounded-xl py-1 text-center {{ request()->routeIs('admin.pendaftaran.*') ? 'text-amber-300' : 'text-emerald-100/70 hover:text-white' }} transition">
                <i class="fas fa-address-book text-base"></i>
                <span class="max-w-full truncate text-[10px] font-bold">Pendaftaran</span>
            </a>
        @endif
        <!-- Tombol Menu Tambahan untuk buka Sidebar Drawer -->
        <button @click="sidebarOpen = true"
            class="flex min-h-[48px] flex-1 flex-col items-center justify-center gap-1 rounded-xl py-1 text-center text-emerald-100/70 transition hover:text-white"
            aria-label="Buka menu lainnya" aria-controls="admin-sidebar" :aria-expanded="sidebarOpen">
            <i class="fa-solid fa-bars text-base"></i>
            <span class="max-w-full truncate text-[10px] font-bold">Menu Lain</span>
        </button>
    </div>
