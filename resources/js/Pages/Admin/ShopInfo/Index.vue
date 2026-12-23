<template>
  <AdminLayout>
    <Head title="Info Toko" />
    <div class="flex flex-col gap-8 w-full max-w-4xl mx-auto pb-12">

      <!-- Top Title -->
      <div>
        <h1 class="font-headline-lg text-xl font-bold text-on-surface">Kelola Info Toko</h1>
        <p class="text-sm text-secondary mt-0.5">
          Atur kontak person, nomor WhatsApp, Instagram, alamat, dan jam operasional toko. Perubahan langsung berlaku di header, footer katalog, invoice, dan WhatsApp.
        </p>
      </div>

      <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- Form Utama -->
        <div class="lg:col-span-8 bg-surface-clean rounded-2xl p-6 shadow-xs border border-border-subtle/50 flex flex-col gap-4">
          <h2 class="font-bold text-sm text-on-surface flex items-center gap-2 border-b border-border-subtle/50 pb-3">
            <span class="material-symbols-outlined text-[20px] text-primary">storefront</span>
            <span>Informasi Publik Toko</span>
          </h2>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="flex flex-col gap-1.5">
              <label for="shopinfo-1" class="text-xs font-semibold text-on-surface">Nama Toko *</label>
              <input id="shopinfo-1"
                v-model="form.shop_name"
                type="text"
                required
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              />
              <span v-if="form.errors.shop_name" class="text-xs text-error">{{ form.errors.shop_name }}</span>
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="shopinfo-2" class="text-xs font-semibold text-on-surface">Nomor Kontak Person *</label>
              <input id="shopinfo-2"
                v-model="form.contact_person"
                type="text"
                required
                placeholder="081234567890"
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              />
              <span v-if="form.errors.contact_person" class="text-xs text-error">{{ form.errors.contact_person }}</span>
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="shopinfo-3" class="text-xs font-semibold text-on-surface">Nomor WhatsApp Tujuan Pemesanan *</label>
              <input id="shopinfo-3"
                v-model="form.whatsapp_number"
                type="text"
                required
                placeholder="6281234567890 atau 081234567890"
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              />
              <span v-if="form.errors.whatsapp_number" class="text-xs text-error">{{ form.errors.whatsapp_number }}</span>
              <span class="text-[12px] text-secondary leading-relaxed">
                Nomor ini dipakai tombol <strong>Kirim via WhatsApp</strong> dan <strong>Salin Daftar Keranjang</strong> di halaman keranjang pengunjung.
                Boleh ditulis dengan spasi/tanda hubung; sistem otomatis merapikannya.
              </span>
              <span v-if="normalizedWa" class="text-[12px] text-whatsapp-cta font-semibold break-all">
                Tautan aktif: https://wa.me/{{ normalizedWa }}
              </span>
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="shopinfo-4" class="text-xs font-semibold text-on-surface">Nomor Telepon Display</label>
              <input id="shopinfo-4"
                v-model="form.phone_number"
                type="text"
                placeholder="+62 812-3456-7890"
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              />
              <span v-if="form.errors.phone_number" class="text-xs text-error">{{ form.errors.phone_number }}</span>
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="shopinfo-5" class="text-xs font-semibold text-on-surface">Akun Instagram</label>
              <input id="shopinfo-5"
                v-model="form.instagram_account"
                type="text"
                placeholder="@cinemagear.rental"
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              />
              <span v-if="form.errors.instagram_account" class="text-xs text-error">{{ form.errors.instagram_account }}</span>
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="shopinfo-6" class="text-xs font-semibold text-on-surface">Jam Operasional *</label>
              <input id="shopinfo-6"
                v-model="form.operational_hours"
                type="text"
                required
                placeholder="Senin - Minggu (08:00 - 21:00 WIB)"
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              />
              <span v-if="form.errors.operational_hours" class="text-xs text-error">{{ form.errors.operational_hours }}</span>
            </div>
          </div>

          <div class="flex flex-col gap-1.5">
            <label for="shopinfo-7" class="text-xs font-semibold text-on-surface">Alamat Toko *</label>
            <textarea id="shopinfo-7"
              v-model="form.address"
              rows="2"
              required
              class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none leading-relaxed"
            ></textarea>
            <span v-if="form.errors.address" class="text-xs text-error">{{ form.errors.address }}</span>
          </div>

          <div class="flex flex-col gap-1.5">
            <label for="shopinfo-8" class="text-xs font-semibold text-on-surface">Deskripsi Singkat Toko</label>
            <textarea id="shopinfo-8"
              v-model="form.shop_description"
              rows="2"
              placeholder="Deskripsi yang tampil di footer katalog..."
              class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none leading-relaxed"
            ></textarea>
            <span v-if="form.errors.shop_description" class="text-xs text-error">{{ form.errors.shop_description }}</span>
          </div>

          <div class="flex flex-col gap-1.5">
            <label for="shopinfo-9" class="text-xs font-semibold text-on-surface">Syarat & Ketentuan Invoice</label>
            <textarea id="shopinfo-9"
              v-model="form.invoice_terms"
              rows="4"
              maxlength="2000"
              placeholder="Teks ini dicetak pada setiap invoice PDF yang diunduh..."
              class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none leading-relaxed"
            ></textarea>
            <span v-if="form.errors.invoice_terms" class="text-xs text-error">{{ form.errors.invoice_terms }}</span>
            <span class="text-[12px] text-secondary">{{ (form.invoice_terms || '').length }} / 2000 karakter</span>
          </div>

          <div class="flex justify-end pt-2 border-t border-border-subtle/50">
            <button
              type="submit"
              :disabled="form.processing"
              class="px-6 py-2.5 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary text-xs font-bold shadow-sm transition-all active:scale-95 disabled:opacity-60"
            >
              Simpan Info Toko
            </button>
          </div>
        </div>

        <!-- Preview Ringkas -->
        <aside class="lg:col-span-4 bg-surface-clean rounded-2xl p-6 shadow-xs border border-border-subtle/50 flex flex-col gap-4">
          <h2 class="font-bold text-sm text-on-surface flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px] text-tertiary">preview</span>
            <span>Pratinjau Kontak</span>
          </h2>

          <div class="flex flex-col gap-3 text-xs">
            <div class="flex items-start gap-2 text-secondary">
              <span class="material-symbols-outlined text-[18px] text-primary shrink-0">storefront</span>
              <span class="font-bold text-on-surface">{{ form.shop_name || 'Nama Toko' }}</span>
            </div>
            <div class="flex items-start gap-2 text-secondary">
              <span class="material-symbols-outlined text-[18px] text-primary shrink-0">person</span>
              <span>Kontak Person: <strong class="text-on-surface">{{ form.contact_person || '-' }}</strong></span>
            </div>
            <div class="flex items-start gap-2 text-secondary">
              <span class="material-symbols-outlined text-[18px] text-whatsapp-cta shrink-0">chat</span>
              <span>WA: <strong class="text-on-surface">{{ form.whatsapp_number || '-' }}</strong></span>
            </div>
            <div class="flex items-start gap-2 text-secondary">
              <span class="material-symbols-outlined text-[18px] text-primary shrink-0">photo_camera</span>
              <span>Instagram: <strong class="text-on-surface">@{{ (form.instagram_account || '').replace('@', '') || '-' }}</strong></span>
            </div>
            <div class="flex items-start gap-2 text-secondary">
              <span class="material-symbols-outlined text-[18px] text-primary shrink-0">location_on</span>
              <span>{{ form.address || 'Alamat toko...' }}</span>
            </div>
            <div class="flex items-start gap-2 text-secondary">
              <span class="material-symbols-outlined text-[18px] text-primary shrink-0">schedule</span>
              <span>{{ form.operational_hours || 'Jam operasional...' }}</span>
            </div>
          </div>
        </aside>
      </form>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
  info: {
    type: Object,
    default: () => ({}),
  },
});

const form = useForm({
  shop_name: props.info?.shop_name || '',
  contact_person: props.info?.contact_person || '',
  whatsapp_number: props.info?.whatsapp_number || '',
  phone_number: props.info?.phone_number || '',
  instagram_account: props.info?.instagram_account || '',
  address: props.info?.address || '',
  operational_hours: props.info?.operational_hours || '',
  shop_description: props.info?.shop_description || '',
  invoice_terms: props.info?.invoice_terms || '',
});

const submit = () => {
  form.post('/admin/info-toko');
};

/** Pratinjau nomor WA yang sudah dirapikan (0 -> 62). */
const normalizedWa = computed(() => {
  let digits = String(form.whatsapp_number || '').replace(/\D/g, '');

  if (digits.startsWith('0')) {
    digits = '62' + digits.substring(1);
  } else if (digits.startsWith('8')) {
    digits = '62' + digits;
  }

  return digits.length >= 10 ? digits : '';
});
</script>
