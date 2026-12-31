<template>
  <AdminLayout>
    <Head title="Buat Booking Baru" />
    <div class="flex flex-col gap-6 w-full max-w-5xl mx-auto pb-12">

      <!-- Top Bar -->
      <div class="flex items-center gap-3">
        <Link prefetch aria-label="Kembali" href="/admin/booking" class="p-2 rounded-xl bg-surface-clean hover:bg-surface-muted text-secondary hover:text-on-surface transition-colors shadow-xs">
          <span class="material-symbols-outlined text-[20px]">arrow_back</span>
        </Link>
        <div>
          <h1 class="font-headline-lg text-xl font-bold text-on-surface">Buat Booking Baru</h1>
          <p class="text-sm text-secondary mt-0.5">
            Tambahkan beberapa alat sekaligus, pilih tanggal sewa, lalu ACC untuk mencetak invoice.
          </p>
        </div>
      </div>

      <form @submit.prevent="submit" class="flex flex-col gap-5">

        <!-- DATA PEMINJAM -->
        <section class="bg-surface-clean rounded-2xl p-5 shadow-xs border border-border-subtle/50 flex flex-col gap-4">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-border-subtle/50 pb-3">
            <h2 class="font-bold text-sm text-on-surface flex items-center gap-2">
              <span class="material-symbols-outlined text-[20px] text-primary">person</span>
              Data Peminjam
            </h2>
            <div class="flex items-center gap-2">
              <button
                type="button"
                @click="setMode('existing')"
                class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all"
                :class="form.borrower_mode === 'existing' ? 'bg-on-surface text-surface-clean' : 'bg-surface-muted text-secondary hover:text-on-surface'"
              >
                Pilih Data Peminjam
              </button>
              <button
                type="button"
                @click="setMode('new')"
                class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all"
                :class="form.borrower_mode === 'new' ? 'bg-on-surface text-surface-clean' : 'bg-surface-muted text-secondary hover:text-on-surface'"
              >
                Peminjam Baru (Manual)
              </button>
            </div>
          </div>

          <!-- Mode: peminjam lama -->
          <div v-if="form.borrower_mode === 'existing'" class="flex flex-col gap-1.5">
            <label for="bookings-create-1" class="text-xs font-semibold text-on-surface">Pilih Peminjam Terdaftar *</label>
            <select id="bookings-create-1"
              v-model="form.borrower_id"
              class="w-full px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
            >
              <option value="">-- Pilih dari Data Peminjam --</option>
              <option v-for="b in borrowers_list" :key="b.id" :value="b.id">
                {{ b.name }} ({{ b.whatsapp_number }})
              </option>
            </select>
            <span v-if="form.errors.borrower_id" class="text-[12px] text-error">{{ form.errors.borrower_id }}</span>
          </div>

          <!-- Mode: peminjam baru -->
          <div v-else class="flex flex-col gap-3">
            <p class="text-[12px] text-secondary">
              Peminjam baru akan otomatis tersimpan ke menu <strong>Kelola Data Peminjam</strong>. Foto selfie & KTP wajib diunggah (JPG/PNG, maksimal 5 MB).
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div class="flex flex-col gap-1.5">
                <label for="bookings-create-2" class="text-xs font-semibold text-on-surface">Nama Lengkap *</label>
                <input id="bookings-create-2" v-model="form.name" type="text" maxlength="50" class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none" />
                <span v-if="form.errors.name" class="text-[12px] text-error">{{ form.errors.name }}</span>
              </div>

              <div class="flex flex-col gap-1.5">
                <label for="bookings-create-3" class="text-xs font-semibold text-on-surface">Nomor WhatsApp *</label>
                <input id="bookings-create-3" v-model="form.whatsapp_number" type="text" placeholder="08xxxxxxxxxx" maxlength="15" class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none" />
                <span v-if="form.errors.whatsapp_number" class="text-[12px] text-error">{{ form.errors.whatsapp_number }}</span>
              </div>

              <div class="flex flex-col gap-1.5">
                <label for="bookings-create-4" class="text-xs font-semibold text-on-surface">Email *</label>
                <input id="bookings-create-4" v-model="form.email" type="email" maxlength="100" class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none" />
                <span v-if="form.errors.email" class="text-[12px] text-error">{{ form.errors.email }}</span>
              </div>

              <div class="flex flex-col gap-1.5">
                <label for="bookings-create-5" class="text-xs font-semibold text-on-surface">Alamat *</label>
                <input id="bookings-create-5" v-model="form.address" type="text" maxlength="255" class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none" />
                <span v-if="form.errors.address" class="text-[12px] text-error">{{ form.errors.address }}</span>
              </div>

              <div class="flex flex-col gap-1.5">
                <label for="bookings-create-6" class="text-xs font-semibold text-on-surface">Foto Selfie *</label>
                <input id="bookings-create-6" type="file" accept="image/jpeg,image/png" @change="onSelfieChange" class="text-[12px] text-secondary file:mr-3 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:bg-surface-muted file:text-on-surface file:text-xs file:font-bold" />
                <span v-if="form.errors.selfie" class="text-[12px] text-error">{{ form.errors.selfie }}</span>
              </div>

              <div class="flex flex-col gap-1.5">
                <label for="bookings-create-7" class="text-xs font-semibold text-on-surface">Foto KTP *</label>
                <input id="bookings-create-7" type="file" accept="image/jpeg,image/png" @change="onKtpChange" class="text-[12px] text-secondary file:mr-3 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:bg-surface-muted file:text-on-surface file:text-xs file:font-bold" />
                <span v-if="form.errors.ktp" class="text-[12px] text-error">{{ form.errors.ktp }}</span>
              </div>
            </div>
          </div>
        </section>

        <!-- PERIODE SEWA -->
        <section class="bg-surface-clean rounded-2xl p-5 shadow-xs border border-border-subtle/50 flex flex-col gap-4">
          <h2 class="font-bold text-sm text-on-surface flex items-center gap-2 border-b border-border-subtle/50 pb-3">
            <span class="material-symbols-outlined text-[20px] text-primary">calendar_month</span>
            Periode Sewa
          </h2>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="flex flex-col gap-1.5">
              <label for="bookings-create-8" class="text-xs font-semibold text-on-surface">Tanggal Mulai Pinjam *</label>
              <input id="bookings-create-8" v-model="form.start_date" :min="minStart" type="datetime-local" class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none" />
              <span v-if="form.errors.start_date" class="text-[12px] text-error">{{ form.errors.start_date }}</span>
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="bookings-create-9" class="text-xs font-semibold text-on-surface">Tanggal Selesai Pinjam *</label>
              <input id="bookings-create-9" v-model="form.end_date" :min="form.start_date || minStart" type="datetime-local" class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none" />
              <span v-if="form.errors.end_date" class="text-[12px] text-error">{{ form.errors.end_date }}</span>
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="bookings-create-10" class="text-xs font-semibold text-on-surface">Durasi Sewa *</label>
              <select id="bookings-create-10" v-model="form.duration_type" class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none">
                <option value="24_jam">24 Jam (Harga Full Day)</option>
                <option value="12_jam">12 Jam (Harga Half Day)</option>
              </select>
            </div>
          </div>

          <span class="text-[12px] text-secondary flex items-center gap-1">
            <span class="material-symbols-outlined text-[15px]" :class="availabilityLoading ? 'animate-spin text-primary' : 'text-tertiary'">autorenew</span>
            {{ availabilityLoading ? 'Memeriksa sisa stok...' : 'Sisa stok dihitung otomatis sesuai tanggal dan unit yang dipinjam.' }}
          </span>
        </section>

        <!-- DAFTAR ALAT (BATCH) -->
        <section class="bg-surface-clean rounded-2xl p-5 shadow-xs border border-border-subtle/50 flex flex-col gap-4">
          <div class="flex items-center justify-between border-b border-border-subtle/50 pb-3">
            <h2 class="font-bold text-sm text-on-surface flex items-center gap-2">
              <span class="material-symbols-outlined text-[20px] text-primary">inventory_2</span>
              Daftar Alat (Bisa Beberapa Item)
            </h2>
            <button type="button" @click="addRow" class="text-xs text-primary font-bold hover:underline">
              + Tambah Baris Alat
            </button>
          </div>

          <div class="flex flex-col gap-3">
            <div
              v-for="(item, idx) in form.items"
              :key="idx"
              class="p-3 bg-surface-muted rounded-xl flex flex-col gap-2 border border-border-subtle/40"
            >
              <div class="grid grid-cols-1 md:grid-cols-12 gap-2 items-end">
                <div class="md:col-span-7 flex flex-col gap-1">
                  <label :for="`bookings-create-11-${idx}`" class="text-[12px] text-secondary font-bold uppercase tracking-wider">Pilih Alat</label>
                  <select :id="`bookings-create-11-${idx}`" v-model="item.product_id" class="w-full px-3 py-2 rounded-lg bg-surface-clean text-xs text-on-surface border border-border-subtle focus:outline-none">
                    <option value="">-- Pilih Alat --</option>
                    <option v-for="p in products_list" :key="p.id" :value="p.id">
                      {{ p.name }} — {{ p.model_code || 'SKU' }}
                    </option>
                  </select>
                </div>

                <div class="md:col-span-2 flex flex-col gap-1">
                  <label :for="`bookings-create-12-${idx}`" class="text-[12px] text-secondary font-bold uppercase tracking-wider">Qty</label>
                  <input :id="`bookings-create-12-${idx}`" v-model.number="item.qty" type="number" min="1" max="99" class="w-full px-3 py-2 rounded-lg bg-surface-clean text-xs text-on-surface border border-border-subtle focus:outline-none" />
                </div>

                <div class="md:col-span-2 flex flex-col gap-1">
                  <span class="text-[12px] text-secondary font-bold uppercase tracking-wider">Subtotal</span>
                  <span class="px-3 py-2 rounded-lg bg-surface-clean text-xs font-bold text-on-surface border border-border-subtle tabular-nums">
                    {{ formatCurrency(lineTotal(item)) }}
                  </span>
                </div>

                <div class="md:col-span-1 flex justify-end">
                  <button
                    v-if="form.items.length > 1"
                    type="button"
                    @click="removeRow(idx)"
                    class="p-2 rounded-lg text-error hover:bg-error-container/40 transition-colors"
                    title="Hapus baris" aria-label="Hapus baris"
                  >
                    <span class="material-symbols-outlined text-[18px]">delete</span>
                  </button>
                </div>
              </div>

              <div class="flex flex-wrap items-center gap-3 text-[12px]">
                <span v-if="item.product_id" class="text-secondary">
                  Harga satuan: <strong class="text-on-surface">{{ formatCurrency(unitPrice(item)) }}</strong> × {{ totalDays }} hari
                </span>
                <span v-if="item.product_id && availableFor(item) !== null" :class="availableFor(item) > 0 ? 'text-whatsapp-cta font-bold' : 'text-error font-bold'">
                  Sisa stok: {{ availableFor(item) }} unit
                </span>
                <span v-if="form.errors[`items.${idx}.product_id`]" class="text-error">{{ form.errors[`items.${idx}.product_id`] }}</span>
                <span v-if="form.errors[`items.${idx}.qty`]" class="text-error">{{ form.errors[`items.${idx}.qty`] }}</span>
              </div>
            </div>
          </div>

          <span v-if="form.errors.items" class="text-[12px] text-error">{{ form.errors.items }}</span>
        </section>

        <!-- CATATAN & RINGKASAN -->
        <section class="bg-surface-clean rounded-2xl p-5 shadow-xs border border-border-subtle/50 flex flex-col gap-4">
          <div class="flex flex-col gap-1.5">
            <label for="bookings-create-13" class="text-xs font-semibold text-secondary">Catatan Tambahan (Opsional)</label>
            <textarea id="bookings-create-13" v-model="form.notes" rows="2" maxlength="500" placeholder="Contoh: Shooting di Cilandak, include memory" class="px-3.5 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:outline-none"></textarea>
          </div>

          <div class="flex items-center justify-between pt-3 border-t border-border-subtle/50">
            <div class="flex flex-col">
              <span class="text-[12px] uppercase tracking-wider text-secondary font-bold">{{ totalUnits }} Unit • {{ form.items.length }} Jenis Alat</span>
              <span class="font-display-lg text-xl font-bold text-primary tabular-nums">{{ formatCurrency(grandTotal) }}</span>
            </div>

            <div class="flex items-center gap-3">
              <Link prefetch href="/admin/booking" class="px-4 py-2.5 rounded-xl bg-surface-muted hover:bg-surface-container text-xs font-bold text-on-surface transition-all">
                Batal
              </Link>
              <button
                type="submit"
                :disabled="form.processing"
                class="px-6 py-2.5 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary text-xs font-bold shadow-sm transition-all active:scale-95 disabled:opacity-60"
              >
                Simpan Booking
              </button>
            </div>
          </div>

          <p class="text-[12px] text-secondary">
            Booking tersimpan dengan status <strong>Menunggu ACC</strong>. Setelah di-ACC, invoice terbit otomatis dan siap dicetak.
          </p>
        </section>
      </form>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useCart } from '@/Composables/useCart';

const { formatCurrency, rentalDays } = useCart();

const props = defineProps({
  borrowers_list: Array,
  products_list: Array,
});

/** Booking baru paling awal mulai hari ini (WIB). */
const minStart = `${new Date().toLocaleDateString('sv-SE', { timeZone: 'Asia/Jakarta' })}T00:00`;

const form = useForm({
  borrower_mode: 'existing',
  borrower_id: '',
  name: '',
  whatsapp_number: '',
  email: '',
  address: '',
  selfie: null,
  ktp: null,
  start_date: '',
  end_date: '',
  duration_type: '24_jam',
  items: [{ product_id: '', qty: 1 }],
  notes: '',
});

const availability = ref({});
const availabilityLoading = ref(false);
let availabilityTimer = null;

const productsById = computed(() => {
  const map = {};
  (props.products_list || []).forEach((product) => {
    map[product.id] = product;
  });
  return map;
});

const setMode = (mode) => {
  if (form.borrower_mode === mode) return;

  form.borrower_mode = mode;
  // Input foto kembali kosong saat mode berganti, jadi pilihan lamanya ikut dihapus.
  form.reset('selfie', 'ktp');
  form.clearErrors('borrower_id', 'name', 'whatsapp_number', 'email', 'address', 'selfie', 'ktp');
};

const onSelfieChange = (event) => {
  form.selfie = event.target.files?.[0] || null;
};

const onKtpChange = (event) => {
  form.ktp = event.target.files?.[0] || null;
};

const addRow = () => {
  form.items.push({ product_id: '', qty: 1 });
};

const removeRow = (idx) => {
  form.items.splice(idx, 1);
};

const unitPrice = (item) => {
  const product = productsById.value[item.product_id];
  if (!product) return 0;
  return Number(form.duration_type === '12_jam' ? product.price_half_day : product.price_full_day) || 0;
};

/** Jumlah hari sewa, sama dengan hitungan di server dan keranjang. */
const totalDays = computed(() => rentalDays(form.start_date.substring(0, 10), form.end_date.substring(0, 10)));

const lineTotal = (item) => unitPrice(item) * (Number(item.qty) || 0) * totalDays.value;

const grandTotal = computed(() => form.items.reduce((sum, item) => sum + lineTotal(item), 0));

const totalUnits = computed(() => form.items.reduce((sum, item) => sum + (Number(item.qty) || 0), 0));

const availableFor = (item) => {
  const data = availability.value[item.product_id];
  if (data) return data.available;
  const product = productsById.value[item.product_id];
  return product ? product.total_stock : null;
};

const fetchAvailability = () => {
  clearTimeout(availabilityTimer);

  if (!form.start_date || !form.end_date) {
    availability.value = {};
    return;
  }

  availabilityTimer = setTimeout(async () => {
    availabilityLoading.value = true;
    try {
      const params = new URLSearchParams({
        start_date: form.start_date,
        end_date: form.end_date,
      });
      const response = await fetch(`/admin/booking/availability?${params.toString()}`, {
        headers: { Accept: 'application/json' },
      });
      if (response.ok) {
        const data = await response.json();
        const map = {};
        (data.products || []).forEach((product) => {
          map[product.id] = product;
        });
        availability.value = map;
      }
    } catch (error) {
      // Abaikan kegagalan jaringan; validasi stok tetap dilakukan di server.
    } finally {
      availabilityLoading.value = false;
    }
  }, 350);
};

watch(() => [form.start_date, form.end_date], fetchAvailability);

const submit = () => {
  form.post('/admin/booking/batch', { forceFormData: true });
};
</script>
