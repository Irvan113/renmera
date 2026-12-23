import { router } from '@inertiajs/vue3';

/** Tunggu sebentar sebelum memuat, supaya kursor yang hanya lewat tidak membebani server. */
export const HOVER_DELAY = 50;

/** Umur data yang dimuat lebih awal. Sengaja pendek agar stok dan booking tidak basi. */
export const PREFETCH_TTL = 5000;

const LOCK_LIMIT = 10000;

/**
 * Jaga agar halaman yang dimuat lebih awal tidak basi dan tidak mengganggu perpindahan:
 * - setiap simpan/ubah/hapus membuang semua data yang dimuat lebih awal;
 * - selama perpindahan atau penyimpanan berjalan, tidak ada pemuatan awal baru. Pemuatan
 *   baru membatalkan yang lama, padahal yang lama bisa sedang ditunggu oleh klik, dan
 *   bisa menghabiskan pesan sukses/gagal sebelum sempat tampil.
 */
export const guardPrefetch = () => {
  let lockedUntil = 0;
  let saving = 0;

  router.on('before', (event) => {
    const { visit } = event.detail;

    if (visit.prefetch) {
      if (saving > 0 || Date.now() < lockedUntil) event.preventDefault();
      return;
    }

    if (visit.method !== 'get') router.flushAll();
    lockedUntil = Date.now() + LOCK_LIMIT;
  });

  router.on('start', (event) => {
    if (event.detail.visit.method !== 'get') saving += 1;
  });

  router.on('finish', (event) => {
    const { visit } = event.detail;
    if (visit.prefetch) return;

    if (visit.method !== 'get') {
      saving = Math.max(0, saving - 1);
      router.flushAll();
    }
    lockedUntil = 0;
  });

  router.on('navigate', () => {
    lockedUntil = 0;
  });
};

/** Unduh berkas tampilan halaman lain di bagian yang sama saat browser menganggur, satu per satu. */
export const preloadPages = (pages) => {
  const started = new Set();
  const whenIdle = window.requestIdleCallback || ((run) => setTimeout(run, 200));

  router.on('navigate', (event) => {
    const { component } = event.detail.page;
    const isAdmin = component.startsWith('Admin/') && component !== 'Admin/Auth/Login';
    const folder = isAdmin ? './Pages/Admin/' : './Pages/Catalog/';
    if (started.has(folder)) return;
    started.add(folder);

    const queue = Object.keys(pages).filter((path) => path.startsWith(folder));
    const next = () => {
      const path = queue.shift();
      if (path) pages[path]().catch(() => {}).finally(() => whenIdle(next));
    };
    whenIdle(next);
  });
};
