<template>
  <div class="min-h-screen bg-surface font-sans text-on-surface flex">
    <!-- Backdrop (hanya mobile saat drawer terbuka) -->
    <div
      v-if="isSidebarOpen"
      @click="isSidebarOpen = false"
      class="fixed inset-0 bg-inverse-surface/50 backdrop-blur-sm z-40 lg:hidden"
    ></div>

    <!-- Sidebar Kiri Fixed (w-72) -->
    <aside
      class="fixed left-0 top-0 h-full w-72 bg-surface-clean shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-50 flex flex-col justify-between overflow-y-auto transition-transform duration-300 ease-out lg:translate-x-0"
      :class="isSidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    >
      <div class="flex flex-col">
        <!-- Brand Header Sidebar -->
        <div class="h-16 px-6 flex items-center justify-between gap-3 bg-surface-muted/80 border-b border-border-subtle/50">
          <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-primary-container flex items-center justify-center text-on-primary shadow-sm shrink-0">
              <span class="material-symbols-outlined text-[20px]">videocam</span>
            </div>
            <div class="flex flex-col leading-none min-w-0">
              <span class="font-headline-sm text-base font-bold text-on-surface tracking-tight truncate">{{ shop.name || 'CinemaGear' }}</span>
              <span class="font-label-sm text-[12px] text-primary font-bold tracking-wider uppercase mt-1">{{ isSuperadmin ? 'Superadmin' : 'Admin' }}</span>
            </div>
          </div>

          <!-- Tutup drawer (mobile) -->
          <button
            type="button"
            @click="isSidebarOpen = false"
            class="lg:hidden p-1.5 rounded-lg text-secondary hover:text-on-surface hover:bg-surface-container transition-colors shrink-0"
            aria-label="Tutup menu"
          >
            <span class="material-symbols-outlined text-[20px]">close</span>
          </button>
        </div>

        <!-- Navigation Menu Berurutan Sesuai Spesifikasi -->
        <div class="px-4 py-4">
          <p class="px-3 py-1 font-label-sm text-[12px] text-secondary uppercase font-bold tracking-wider">
            Menu Operasional
          </p>
          <nav class="flex flex-col gap-1 mt-2">
            
            <!-- 1. Dashboard -->
            <Link prefetch
              href="/admin/dashboard" 
              class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all"
              :class="isActive('/admin/dashboard') ? 'bg-primary-container text-on-primary font-semibold shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface'"
            >
              <span class="material-symbols-outlined text-[20px]">dashboard</span>
              <span>Dashboard</span>
            </Link>

            <!-- 2. Kelola Katalog -->
            <Link prefetch
              href="/admin/katalog" 
              class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all"
              :class="isActive('/admin/katalog') ? 'bg-primary-container text-on-primary font-semibold shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface'"
            >
              <span class="material-symbols-outlined text-[20px]">inventory_2</span>
              <span>Kelola Katalog</span>
            </Link>

            <!-- 3. Kelola Kategori -->
            <Link prefetch
              href="/admin/kategori" 
              class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all"
              :class="isActive('/admin/kategori') ? 'bg-primary-container text-on-primary font-semibold shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface'"
            >
              <span class="material-symbols-outlined text-[20px]">category</span>
              <span>Kelola Kategori</span>
            </Link>

            <!-- 4. Kelola Carousel, Banner dan Logo Toko -->
            <Link prefetch
              v-if="isSuperadmin"
              href="/admin/media" 
              class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all"
              :class="isActive('/admin/media') ? 'bg-primary-container text-on-primary font-semibold shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface'"
            >
              <span class="material-symbols-outlined text-[20px]">view_carousel</span>
              <span>Carousel, Banner & Logo</span>
            </Link>

            <!-- 5. Kelola Diskon Promosi -->
            <Link prefetch
              v-if="isSuperadmin"
              href="/admin/diskon-promosi" 
              class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all"
              :class="isActive('/admin/diskon-promosi') ? 'bg-primary-container text-on-primary font-semibold shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface'"
            >
              <span class="material-symbols-outlined text-[20px]">loyalty</span>
              <span>Kelola Diskon Promosi</span>
            </Link>

            <!-- 6. Kelola Partnership -->
            <Link prefetch
              v-if="isSuperadmin"
              href="/admin/partnership" 
              class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all"
              :class="isActive('/admin/partnership') ? 'bg-primary-container text-on-primary font-semibold shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface'"
            >
              <span class="material-symbols-outlined text-[20px]">handshake</span>
              <span>Kelola Partnership</span>
            </Link>

            <!-- 7. Kelola Data Peminjam -->
            <Link prefetch
              href="/admin/peminjam" 
              class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all"
              :class="isActive('/admin/peminjam') ? 'bg-primary-container text-on-primary font-semibold shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface'"
            >
              <span class="material-symbols-outlined text-[20px]">badge</span>
              <span>Kelola Data Peminjam</span>
            </Link>

            <!-- 8. Kelola Booking, Status Peminjaman Alat dan Perpanjangan Peminjaman -->
            <Link prefetch
              href="/admin/booking" 
              class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all"
              :class="isActive('/admin/booking') ? 'bg-primary-container text-on-primary font-semibold shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface'"
            >
              <span class="material-symbols-outlined text-[20px]">pending_actions</span>
              <span>Kelola Booking & Rental</span>
            </Link>

            <!-- 8b. Status Penyewaan Alat -->
            <Link prefetch
              href="/admin/status-alat" 
              class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all"
              :class="isActive('/admin/status-alat') ? 'bg-primary-container text-on-primary font-semibold shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface'"
            >
              <span class="material-symbols-outlined text-[20px]">event_repeat</span>
              <span>Status Penyewaan Alat</span>
            </Link>

            <!-- 8c. Laporan Booking Bentrok (khusus Superadmin) -->
            <Link prefetch
              v-if="isSuperadmin"
              href="/admin/laporan-bentrok" 
              class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all"
              :class="isActive('/admin/laporan-bentrok') ? 'bg-primary-container text-on-primary font-semibold shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface'"
            >
              <span class="material-symbols-outlined text-[20px]">warning</span>
              <span>Laporan Bentrok</span>
              <span v-if="page.props.open_conflicts > 0" class="ml-auto px-2 py-0.5 rounded-full bg-error text-on-error text-[12px] font-bold">
                {{ page.props.open_conflicts }}
              </span>
            </Link>

            <!-- 9. Invoice -->
            <Link prefetch
              href="/admin/invoice" 
              class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all"
              :class="isActive('/admin/invoice') ? 'bg-primary-container text-on-primary font-semibold shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface'"
            >
              <span class="material-symbols-outlined text-[20px]">receipt_long</span>
              <span>Invoice</span>
            </Link>

            <!-- 10. Riwayat Peminjaman -->
            <Link prefetch
              href="/admin/riwayat-peminjaman" 
              class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all"
              :class="isActive('/admin/riwayat-peminjaman') ? 'bg-primary-container text-on-primary font-semibold shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface'"
            >
              <span class="material-symbols-outlined text-[20px]">history</span>
              <span>Riwayat Peminjaman</span>
            </Link>

          </nav>
        </div>
      </div>

      <!-- Sesi Akun & Keluar -->
      <div class="p-4 bg-surface-muted/50 border-t border-border-subtle/50 flex flex-col gap-1">
        <p class="px-3 py-1 font-label-sm text-[12px] text-secondary uppercase font-bold tracking-wider">
          Sistem & Sesi
        </p>

        <!-- 11. Kelola Admin -->
        <Link prefetch
          v-if="isSuperadmin"
          href="/admin/kelola-admin" 
          class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-medium transition-all"
          :class="isActive('/admin/kelola-admin') ? 'bg-primary-container text-on-primary font-semibold shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface'"
        >
          <span class="material-symbols-outlined text-[20px]">admin_panel_settings</span>
          <span>Kelola Admin</span>
        </Link>

        <!-- Kelola Info Toko -->
        <Link prefetch
          v-if="isSuperadmin"
          href="/admin/info-toko" 
          class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-medium transition-all"
          :class="isActive('/admin/info-toko') ? 'bg-primary-container text-on-primary font-semibold shadow-sm' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface'"
        >
          <span class="material-symbols-outlined text-[20px]">storefront</span>
          <span>Info Toko</span>
        </Link>

        <!-- Lihat Etalase Publik -->
        <Link prefetch
          href="/" 
          target="_blank"
          class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-medium text-secondary hover:bg-surface-container-high hover:text-on-surface transition-all"
        >
          <span class="material-symbols-outlined text-[20px]">storefront</span>
          <span>Lihat Etalase Publik</span>
        </Link>

        <!-- Logout -->
        <button 
          @click="handleLogout"
          class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-medium text-error hover:bg-error-container hover:text-on-error-container transition-all text-left w-full mt-1"
        >
          <span class="material-symbols-outlined text-[20px]">logout</span>
          <span>Keluar (Logout)</span>
        </button>
      </div>
    </aside>

    <!-- Main Container -->
    <div class="pl-0 lg:pl-72 flex-1 flex flex-col min-h-screen min-w-0 w-full">
      <!-- Fixed Header Admin -->
      <header class="fixed top-0 left-0 right-0 lg:left-72 h-16 bg-surface-clean/90 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-40 flex items-center justify-between px-4 sm:px-8 border-b border-border-subtle/40 gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <!-- Tombol menu (mobile) -->
          <button
            type="button"
            @click="isSidebarOpen = true"
            class="lg:hidden p-2 rounded-xl bg-surface-muted hover:bg-surface-container text-on-surface transition-colors shrink-0"
            aria-label="Buka menu"
          >
            <span class="material-symbols-outlined text-[22px]">menu</span>
          </button>

          <div class="min-w-0">
            <p class="font-headline-sm text-sm font-bold text-on-surface leading-tight truncate">
              Selamat Datang, {{ authUser.name || 'Admin' }}
            </p>
            <p class="font-label-sm text-[12px] text-secondary truncate">
              {{ shop.name || 'CinemaGear' }}
            </p>
          </div>
        </div>

        <div class="flex items-center gap-3 sm:gap-5 shrink-0">
          <!-- User Profile Pill -->
          <div class="flex items-center gap-3 pl-0 sm:pl-3 border-l-0 sm:border-l border-border-subtle">
            <div class="text-right hidden sm:block">
              <span class="block text-xs font-bold text-on-surface">{{ authUser.username || 'admin' }}</span>
              <span class="block text-[12px] text-secondary capitalize">{{ authUser.role || 'Admin' }}</span>
            </div>
            <div class="w-8 h-8 rounded-full bg-primary-container text-on-primary flex items-center justify-center font-bold text-xs shadow-xs">
              <span class="material-symbols-outlined text-[18px]">person</span>
            </div>
          </div>
        </div>
      </header>

      <!-- Main Page Slot -->
      <main class="w-full pt-[5.5rem] pb-6 lg:pt-24 lg:pb-8 flex-1 bg-surface px-4 sm:px-6 lg:px-8 overflow-x-hidden">
        
        <slot />
      </main>
    </div>

    <!-- Notifikasi melayang (SRS 3.1) -->
    <div class="no-print fixed top-20 left-4 right-4 sm:left-auto sm:w-96 z-[60] pointer-events-none" aria-live="polite">
      <div
        v-if="toast.text"
        :role="toast.type === 'error' ? 'alert' : 'status'"
        class="pointer-events-auto p-4 rounded-xl bg-surface-clean shadow-xl border flex items-start gap-2 animate-in slide-in-from-top-4"
        :class="toast.type === 'error' ? 'border-error/40 text-error' : 'border-whatsapp-cta/40 text-whatsapp-cta'"
      >
        <span class="material-symbols-outlined text-[20px] shrink-0">{{ toast.type === 'error' ? 'warning' : 'check_circle' }}</span>
        <span class="text-sm font-semibold flex-1 min-w-0 break-words">{{ toast.text }}</span>
        <button type="button" @click="dismissToast" class="shrink-0 text-secondary hover:text-on-surface" aria-label="Tutup notifikasi">
          <span class="material-symbols-outlined text-[20px]">close</span>
        </button>
      </div>
    </div>

    <ConfirmationModal
      :is-open="confirmState.isOpen"
      :title="confirmState.title"
      :message="confirmState.message"
      :confirm-label="confirmState.confirmLabel"
      @cancel="settleConfirm(false)"
      @confirm="settleConfirm(true)"
    />
  </div>
</template>

<script setup>
import { computed, onUnmounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import ConfirmationModal from '@/Components/ConfirmationModal.vue';
import { useConfirm } from '@/Composables/useConfirm';
import { useNotify } from '@/Composables/useNotify';

const page = usePage();
const authUser = computed(() => page.props.auth?.user || {});
const shop = computed(() => page.props.shop || {});
const isSuperadmin = computed(() => authUser.value.role === 'superadmin');

const { confirmState, confirmAction, settleConfirm } = useConfirm();
const { toast, notify, dismissToast } = useNotify();

watch(() => page.props.flash, (flash) => {
  if (flash?.error) notify('error', flash.error);
  else if (flash?.success) notify('success', flash.success);
  else if (toast.type === 'error') dismissToast();
}, { immediate: true });

watch(() => page.props.errors?.search, (message) => {
  if (message) notify('error', message);
}, { immediate: true });

onUnmounted(() => settleConfirm(false));

// Drawer sidebar untuk tampilan mobile/tablet.
const isSidebarOpen = ref(false);

// Tutup drawer otomatis setiap kali berpindah halaman.
watch(() => page.url, () => {
  isSidebarOpen.value = false;
});

const isActive = (path) => {
  return page.url.startsWith(path);
};

const handleLogout = async () => {
  if (await confirmAction('Keluar dari panel admin?', { confirmLabel: 'Ya, Keluar' })) {
    router.post('/admin/logout');
  }
};
</script>
