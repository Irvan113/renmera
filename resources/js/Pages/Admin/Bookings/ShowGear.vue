<template>
  <AdminLayout>
    <Head :title="`Jadwal ${gear.name}`" />
    <div class="flex flex-col gap-6 w-full max-w-6xl mx-auto pb-12">
      
      <!-- Top Bar: Back Button & Judul Nama Alat -->
      <div class="flex items-center gap-3">
        <Link prefetch aria-label="Kembali" href="/admin/booking" class="p-2 rounded-xl bg-surface-clean hover:bg-surface-muted text-secondary hover:text-on-surface transition-colors shadow-xs">
          <span class="material-symbols-outlined text-[20px]">arrow_back</span>
        </Link>
        <div>
          <!-- Nama alat seperti di judul di bagian atas -->
          <h1 class="font-headline-lg text-2xl font-bold text-on-surface">
            {{ gear.name }}
          </h1>
          <p class="text-sm text-secondary mt-0.5">
            {{ gear.brand }} • {{ gear.category?.name }} • SKU: {{ gear.model_code || 'CG-ITEM' }}
          </p>
        </div>
      </div>

      <!-- Action Bar: Sisi Kiri Filter, Sisi Tengah Pencarian, Sisi Kanan Tambahkan Peminjam Baru -->
      <div class="p-4 bg-surface-clean rounded-2xl shadow-xs border border-border-subtle/50 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
        
        <!-- Sisi Kiri: Tombol Filter -->
        <div class="flex flex-wrap items-center gap-2">
          <button 
            type="button" 
            @click="setFilterStatus('active')"
            class="px-3 py-2 rounded-xl text-xs font-bold transition-all shadow-xs"
            :class="currentStatus === 'active' 
              ? 'bg-on-surface text-surface-clean' 
              : 'bg-surface-muted text-secondary hover:text-on-surface'"
          >
            Aktif (Sedang Pinjam)
          </button>
          <button 
            type="button" 
            @click="setFilterStatus('pending')"
            class="px-3 py-2 rounded-xl text-xs font-bold transition-all shadow-xs"
            :class="currentStatus === 'pending' 
              ? 'bg-on-surface text-surface-clean' 
              : 'bg-surface-muted text-secondary hover:text-on-surface'"
          >
            Menunggu ACC
          </button>
          <button 
            type="button" 
            @click="setFilterStatus('all')"
            class="px-3 py-2 rounded-xl text-xs font-bold transition-all shadow-xs"
            :class="currentStatus === 'all' 
              ? 'bg-on-surface text-surface-clean' 
              : 'bg-surface-muted text-secondary hover:text-on-surface'"
          >
            Semua Jadwal
          </button>
        </div>

        <!-- Sisi Tengah: Fitur Pencarian -->
        <div class="relative flex-1 max-w-md">
          <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-secondary text-[18px]">search</span>
          <input aria-label="Cari nama peminjam atau no WA" 
            v-model="search"
            @keyup.enter="handleSearch"
            type="text" 
            placeholder="Cari nama peminjam atau no WA..." 
            class="w-full h-10 pl-10 pr-4 rounded-xl bg-surface-muted text-xs text-on-surface placeholder:text-secondary focus:bg-surface-clean focus:outline-none border border-border-subtle/60"
          />
        </div>

        <!-- Sisi Kanan Pencarian: Tombol Tambahkan Peminjam Baru -->
        <button 
          type="button" 
          @click="openAddBorrowerModal"
          class="h-10 px-4 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary text-xs font-bold flex items-center justify-center gap-1.5 shadow-sm transition-all active:scale-95 shrink-0"
        >
          <span class="material-symbols-outlined text-[18px]">person_add</span>
          <span>+ Tambahkan Peminjam Baru</span>
        </button>
      </div>

      <!-- LIST CUSTOMER-CUSTOMER YANG MEMINJAM ALAT TERSEBUT -->
      <div class="flex flex-col gap-3">
        <div class="flex items-center justify-between text-xs text-secondary px-2">
          <span class="font-bold uppercase tracking-wider text-on-surface">Daftar Peminjam</span>
          <span>Ubah status menjadi Selesai setelah alat dikembalikan</span>
        </div>

        <!-- Kartu List Peminjam (Pencet peminjam untuk edit, simpan, atau hapus) -->
        <div 
          v-for="rental in rentals" 
          :key="rental.id"
          @click="openEditModal(rental)"
          class="bg-surface-clean rounded-2xl p-4 sm:p-5 shadow-xs border border-border-subtle/60 hover:shadow-md transition-all cursor-pointer flex flex-col md:flex-row items-start md:items-center justify-between gap-4 group"
        >
          <!-- Customer Info -->
          <div class="flex items-center gap-3.5 min-w-0">
            <img 
              :src="rental.borrower?.selfie_preview_url || rental.borrower?.selfie_path || 'https://via.placeholder.com/60'" 
              :alt="rental.borrower?.name" 
              class="w-12 h-12 rounded-xl object-cover bg-surface-muted border border-border-subtle shrink-0" 
            />
            <div class="flex flex-col min-w-0">
              <div class="flex items-center gap-2">
                <span class="font-bold text-sm text-on-surface group-hover:text-primary transition-colors">
                  {{ rental.borrower?.name }}
                </span>
                <span 
                  v-if="rental.quantity > 1"
                  class="px-1.5 py-0.5 rounded bg-surface-muted text-on-surface text-[12px] font-bold"
                >
                  {{ rental.quantity }} unit
                </span>
                <span 
                  class="px-2 py-0.5 rounded-full text-[12px] font-bold"
                  :class="statusClass(rental)"
                >
                  {{ statusLabel(rental) }}
                </span>
              </div>
              <span class="text-xs text-secondary">{{ rental.borrower?.whatsapp_number }} • {{ rental.borrower?.email }}</span>
            </div>
          </div>

          <!-- Periode Tanggal Pinjam -->
          <div class="flex flex-col gap-0.5 text-xs text-secondary">
            <span class="text-[12px] font-bold uppercase tracking-wider text-secondary">Periode Sewa Unit:</span>
            <div class="flex items-center gap-1.5 font-bold text-on-surface">
              <span class="material-symbols-outlined text-[16px] text-tertiary">calendar_clock</span>
              <span>{{ formatDateTime(rental.start_date) }}</span>
              <span>s/d</span>
              <span class="text-primary">{{ formatDateTime(rental.end_date) }}</span>
              <span v-if="rental.quantity > 1" class="ml-1 px-1.5 py-0.5 rounded bg-surface-muted text-on-surface text-[12px] font-bold">
                {{ rental.quantity }} unit
              </span>
            </div>
          </div>

          <!-- Tombol ACC / Tolak untuk peminjaman yang menunggu -->
          <div v-if="rental.status === 'pending'" class="flex items-center gap-2">
            <button 
              type="button"
              @click.stop="approveRental(rental)"
              class="px-3 py-1.5 rounded-lg bg-whatsapp-cta text-white text-xs font-bold flex items-center gap-1 shadow-xs hover:opacity-90 transition-all active:scale-95"
            >
              <span class="material-symbols-outlined text-[16px]">check_circle</span>
              <span>ACC</span>
            </button>
            <button 
              type="button"
              @click.stop="rejectRental(rental)"
              class="px-3 py-1.5 rounded-lg bg-error-container text-error text-xs font-bold flex items-center gap-1 hover:bg-error hover:text-white transition-all active:scale-95"
            >
              <span class="material-symbols-outlined text-[16px]">cancel</span>
              <span>Tolak</span>
            </button>
          </div>

          <!-- Click Hint -->
          <button type="button" @click.stop="openEditModal(rental)" class="flex items-center gap-2 text-xs text-primary font-bold hover:underline">
            <span>{{ isHistory(rental) ? 'Lihat Riwayat' : 'Edit / Perpanjang / Hapus' }}</span>
            <span class="material-symbols-outlined text-[18px]">{{ isHistory(rental) ? 'history' : 'edit_note' }}</span>
          </button>
        </div>

        <!-- Empty State -->
        <div v-if="rentals.length === 0" class="p-12 text-center bg-surface-clean rounded-2xl border border-dashed border-border-subtle flex flex-col items-center gap-2">
          <span class="material-symbols-outlined text-[32px] text-secondary">event_busy</span>
          <p class="text-sm text-secondary font-medium">Tidak ada peminjam yang sedang meminjam alat ini saat ini.</p>
        </div>
      </div>

      <!-- RIWAYAT STATUS ALAT (RNM-008 / SRS 4.3.19) -->
      <section class="bg-surface-clean rounded-2xl shadow-xs border border-border-subtle/50 overflow-hidden">
        <div class="p-4 border-b border-border-subtle/50 flex items-center justify-between">
          <h3 class="font-bold text-sm text-on-surface flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px] text-primary">history</span>
            Riwayat Status Alat
          </h3>
          <span class="text-xs text-secondary">{{ status_logs?.length || 0 }} Perubahan Terakhir</span>
        </div>

        <div v-if="status_logs && status_logs.length > 0" class="divide-y divide-border-subtle/40">
          <div v-for="log in status_logs" :key="log.id" class="px-4 py-2.5 flex items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-2.5 min-w-0">
              <span class="px-2 py-0.5 rounded-full text-[12px] font-bold shrink-0" :class="statusLogClass(log.status)">
                {{ log.status_label }}
              </span>
              <span class="text-secondary truncate">
                {{ log.rental?.borrower?.name || '-' }}
                <span v-if="log.note"> &bull; {{ log.note }}</span>
              </span>
            </div>
            <div class="flex items-center gap-3 text-[12px] text-secondary shrink-0">
              <span>{{ log.user?.name || 'Sistem' }}</span>
              <span class="font-semibold">{{ formatDateTime(log.created_at) }}</span>
            </div>
          </div>
        </div>

        <p v-else class="text-sm text-secondary p-6 text-center">
          Belum ada perubahan status alat yang tercatat.
        </p>
      </section>

      <!-- MODAL 1: FORM TAMBAHKAN PEMINJAM BARU
           Superadmin HANYA BISA menambahkan peminjam baru yang customernya sudah dimasukkan ke data peminjam.
           Isi form yang harus diisi: nama, tanggal mulai pinjam, tanggal selesai pinjam, tombol batal dan tambahkan. -->
      <div 
        v-if="showAddModal"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-inverse-surface/50 backdrop-blur-sm"
      >
        <div role="dialog" aria-modal="true" class="relative w-full max-w-lg max-h-[calc(100dvh-2rem)] bg-surface-clean rounded-2xl shadow-2xl p-6 pb-0 flex flex-col gap-5 border border-border-subtle animate-in zoom-in-95 duration-200">
          
          <div class="flex items-center justify-between pb-3 border-b border-border-subtle shrink-0">
            <div class="flex items-center gap-2">
              <span class="material-symbols-outlined text-[20px] text-primary">person_add</span>
              <h3 class="font-bold text-sm text-on-surface">Tambahkan Peminjam untuk {{ gear.name }}</h3>
            </div>
            <button aria-label="Tutup" type="button" @click="showAddModal = false" class="text-secondary hover:text-on-surface">
              <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
          </div>

          <form @submit.prevent="submitAddBorrower" class="flex flex-col gap-4 min-h-0 overflow-y-auto -mx-6 px-6">
            
            <!-- Pilih Nama Customer (Hanya dari Data Peminjam yang sudah terdaftar) -->
            <div class="flex flex-col gap-1.5">
              <label for="bookings-showgear-1" class="text-xs font-semibold text-on-surface">Nama Peminjam (Wajib dari Data Peminjam) *</label>
              <select id="bookings-showgear-1" 
                v-model="addForm.borrower_id" 
                required 
                class="w-full px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              >
                <option value="" disabled>-- Pilih Peminjam Terdaftar --</option>
                <option v-for="b in borrowers_list" :key="b.id" :value="b.id">
                  {{ b.name }} ({{ b.whatsapp_number }})
                </option>
              </select>
              <span v-if="addForm.errors.borrower_id" class="text-[12px] text-error">{{ addForm.errors.borrower_id }}</span>
              <p class="text-[12px] text-secondary">
                Hanya peminjam yang sudah terdaftar di menu <strong>Kelola Data Peminjam</strong> yang dapat dipilih.
              </p>
            </div>

            <!-- Tanggal Mulai Pinjam -->
            <div class="flex flex-col gap-1.5">
              <label for="bookings-showgear-2" class="text-xs font-semibold text-on-surface">Tanggal Mulai Pinjam *</label>
              <input id="bookings-showgear-2" 
                v-model="addForm.start_date" 
                :min="minStart"
                type="datetime-local" 
                required 
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              />
              <span v-if="addForm.errors.start_date" class="text-[12px] text-error">{{ addForm.errors.start_date }}</span>
            </div>

            <!-- Tanggal Selesai Pinjam -->
            <div class="flex flex-col gap-1.5">
              <label for="bookings-showgear-3" class="text-xs font-semibold text-on-surface">Tanggal Selesai Pinjam *</label>
              <input id="bookings-showgear-3" 
                v-model="addForm.end_date" 
                :min="addForm.start_date || minStart"
                type="datetime-local" 
                required 
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              />
              <span v-if="addForm.errors.end_date" class="text-[12px] text-error">{{ addForm.errors.end_date }}</span>
            </div>

            <!-- Durasi Sewa -->
            <div class="flex flex-col gap-1.5">
              <label for="bookings-showgear-4" class="text-xs font-semibold text-on-surface">Durasi Sewa *</label>
              <select id="bookings-showgear-4" 
                v-model="addForm.duration_type" 
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              >
                <option value="24_jam">24 Jam ({{ formatCurrency(gear.price_full_day) }} / hari)</option>
                <option value="12_jam">12 Jam ({{ formatCurrency(gear.price_half_day) }} / hari)</option>
              </select>
              <span v-if="addForm.errors.duration_type" class="text-[12px] text-error">{{ addForm.errors.duration_type }}</span>
            </div>

            <!-- Catatan Keperluan -->
            <div class="flex flex-col gap-1.5">
              <label for="bookings-showgear-5" class="text-xs font-semibold text-secondary">Catatan Tambahan (Opsional)</label>
              <input id="bookings-showgear-5" 
                v-model="addForm.notes" 
                type="text" 
                placeholder="Contoh: Shooting di Cilandak, include memory" 
                class="px-3.5 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:outline-none"
              />
              <span v-if="addForm.errors.notes" class="text-[12px] text-error">{{ addForm.errors.notes }}</span>
            </div>

            <!-- Tombol Batal dan Tambahkan -->
            <div class="sticky bottom-0 bg-surface-clean flex items-center justify-end gap-3 pt-3 pb-6 border-t border-border-subtle/50">
              <button 
                type="button" 
                @click="showAddModal = false"
                class="px-4 py-2.5 rounded-xl bg-surface-muted hover:bg-surface-container text-xs font-bold text-on-surface transition-all"
              >
                Batal
              </button>

              <button 
                type="submit" 
                :disabled="addForm.processing"
                class="px-6 py-2.5 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary text-xs font-bold shadow-sm transition-all active:scale-95 disabled:opacity-60"
              >
                Tambahkan
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- MODAL 2: FORM EDIT / SIMPAN / HAPUS PEMINJAM
           Ketika pencet peminjam yang ada di halaman, muncul form beserta tombol edit, simpan dan hapus. -->
      <div 
        v-if="showEditModal"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-inverse-surface/50 backdrop-blur-sm"
      >
        <div role="dialog" aria-modal="true" class="relative w-full max-w-lg max-h-[calc(100dvh-2rem)] bg-surface-clean rounded-2xl shadow-2xl p-6 pb-0 flex flex-col gap-5 border border-border-subtle animate-in zoom-in-95 duration-200">
          
          <div class="flex items-center justify-between pb-3 border-b border-border-subtle shrink-0">
            <div class="flex items-center gap-2">
              <span class="material-symbols-outlined text-[20px] text-primary">edit_calendar</span>
              <h3 class="font-bold text-sm text-on-surface">Kelola & Perpanjang Peminjaman</h3>
            </div>
            <button aria-label="Tutup" type="button" @click="showEditModal = false" class="text-secondary hover:text-on-surface">
              <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
          </div>

          <form @submit.prevent="submitUpdateBooking" class="flex flex-col gap-4 min-h-0 overflow-y-auto -mx-6 px-6">
            
            <div class="p-3 bg-surface-muted rounded-xl flex items-center gap-3">
              <img 
                :src="selectedRental?.borrower?.selfie_preview_url || selectedRental?.borrower?.selfie_path || 'https://via.placeholder.com/50'" 
                class="w-10 h-10 rounded-lg object-cover bg-surface-clean" 
              />
              <div class="flex flex-col">
                <div class="flex items-center gap-2">
                  <span class="font-bold text-xs text-on-surface">{{ selectedRental?.borrower?.name }}</span>
                  <Link prefetch
                    v-if="selectedRental?.borrower?.id"
                    :href="`/admin/peminjam/${selectedRental.borrower.id}`"
                    @click.stop
                    class="text-[12px] text-primary font-bold hover:underline"
                  >
                    Lihat Profil
                  </Link>
                </div>
                <span class="text-[12px] text-secondary">{{ selectedRental?.borrower?.whatsapp_number }}</span>
              </div>
            </div>

            <!-- Tanggal Mulai Pinjam -->
            <div class="flex flex-col gap-1.5">
              <label for="bookings-showgear-6" class="text-xs font-semibold text-on-surface">Tanggal Mulai Pinjam</label>
              <input id="bookings-showgear-6" 
                v-model="editForm.start_date" 
                :min="editMinStart"
                type="datetime-local" 
                required 
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              />
              <span v-if="editForm.errors.start_date" class="text-[12px] text-error">{{ editForm.errors.start_date }}</span>
            </div>

            <!-- Tanggal Selesai Pinjam (Perpanjangan) -->
            <div class="flex flex-col gap-1.5">
              <label for="bookings-showgear-7" class="text-xs font-semibold text-on-surface">Tanggal Selesai Pinjam (Perpanjangan Sewa)</label>
              <input id="bookings-showgear-7" 
                v-model="editForm.end_date" 
                :min="editForm.start_date"
                type="datetime-local" 
                required 
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none font-bold"
              />
              <span v-if="editForm.errors.end_date" class="text-[12px] text-error">{{ editForm.errors.end_date }}</span>
            </div>

            <!-- Status -->
            <div class="flex flex-col gap-1.5">
              <label for="bookings-showgear-8" class="text-xs font-semibold text-on-surface">Status Peminjaman</label>
              <select id="bookings-showgear-8" 
                v-model="editForm.status" 
                class="px-3.5 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:outline-none"
              >
                <option value="pending">Menunggu ACC</option>
                <option value="active">Aktif (Sedang Berjalan)</option>
                <option value="completed">Selesai (Sudah Dikembalikan)</option>
                <option value="cancelled">Dibatalkan</option>
              </select>
              <span v-if="editForm.errors.status" class="text-[12px] text-error">{{ editForm.errors.status }}</span>
            </div>

            <!-- Catatan -->
            <div class="flex flex-col gap-1.5">
              <label for="bookings-showgear-9" class="text-xs font-semibold text-secondary">Catatan Perpanjangan</label>
              <textarea id="bookings-showgear-9" 
                v-model="editForm.notes" 
                rows="2" 
                class="px-3.5 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:outline-none"
              ></textarea>
              <span v-if="editForm.errors.notes" class="text-[12px] text-error">{{ editForm.errors.notes }}</span>
            </div>

            <!-- Riwayat & Pengajuan Perpanjangan (RNM-009) -->
            <div class="flex flex-col gap-3 p-3.5 rounded-xl bg-surface-muted/60 border border-border-subtle/50">
              <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-on-surface flex items-center gap-1.5">
                  <span class="material-symbols-outlined text-[16px] text-primary">event_repeat</span>
                  Riwayat Perpanjangan
                </span>
                <span class="text-[12px] text-secondary">Pengajuan maks. H-1</span>
              </div>

              <div v-if="selectedExtensions.length === 0" class="text-[12px] text-secondary">
                Belum ada pengajuan perpanjangan untuk peminjaman ini.
              </div>

              <div
                v-for="ext in selectedExtensions"
                :key="ext.id"
                class="p-2.5 rounded-lg bg-surface-clean border border-border-subtle/60 flex flex-col gap-1.5"
              >
                <div class="flex items-center justify-between gap-2">
                  <span class="text-[12px] font-bold text-on-surface">
                    {{ formatDateTime(ext.old_end_date) }} &rarr; {{ formatDateTime(ext.new_end_date) }}
                  </span>
                  <span class="px-2 py-0.5 rounded-full text-[12px] font-bold" :class="extensionClass(ext.status)">
                    {{ ext.status_label }}
                  </span>
                </div>
                <div class="flex items-center justify-between text-[12px] text-secondary">
                  <span>+{{ ext.additional_days }} hari &bull; {{ formatCurrency(ext.extension_fee) }}</span>
                  <span>Diajukan {{ formatDateTime(ext.requested_at) }}</span>
                </div>

                <div v-if="ext.status === 'diajukan'" class="flex items-center gap-2 pt-1">
                  <button
                    type="button"
                    @click="approveExtension(ext)"
                    class="px-2.5 py-1 rounded-lg bg-whatsapp-cta text-white text-[12px] font-bold hover:opacity-90 transition-all"
                  >
                    Setujui
                  </button>
                  <button
                    type="button"
                    @click="rejectExtension(ext)"
                    class="px-2.5 py-1 rounded-lg bg-error-container text-error text-[12px] font-bold hover:bg-error hover:text-white transition-all"
                  >
                    Tolak
                  </button>
                </div>
              </div>

              <div class="flex flex-col gap-1.5 pt-2 border-t border-border-subtle/50">
                <label for="bookings-showgear-10" class="text-[12px] font-semibold text-secondary">Ajukan Tanggal Selesai Baru</label>
                <div class="flex items-center gap-2">
                  <input id="bookings-showgear-10"
                    v-model="extForm.new_end_date"
                    type="datetime-local"
                    class="flex-1 px-2.5 py-1.5 rounded-lg bg-surface-clean text-[12px] text-on-surface border border-border-subtle focus:outline-none"
                  />
                  <button
                    type="button"
                    @click="submitExtension"
                    :disabled="extForm.processing"
                    class="px-3 py-1.5 rounded-lg bg-primary-container hover:bg-on-primary-container text-on-primary text-[12px] font-bold transition-all active:scale-95 disabled:opacity-60"
                  >
                    Ajukan
                  </button>
                </div>
                <span v-if="extForm.errors.new_end_date" class="text-[12px] text-error">{{ extForm.errors.new_end_date }}</span>
              </div>
            </div>

            <!-- Tombol Aksi Sesuai Prompt: Edit, Simpan, dan Hapus -->
            <div class="sticky bottom-0 bg-surface-clean flex items-center justify-between gap-3 pt-3 pb-6 border-t border-border-subtle/50">
              <button 
                type="button" 
                @click="deleteRental"
                class="px-4 py-2.5 rounded-xl bg-error-container hover:bg-error hover:text-white text-error text-xs font-bold transition-all"
              >
                Hapus
              </button>

              <div class="flex items-center gap-2">
                <button 
                  type="button" 
                  @click="showEditModal = false"
                  class="px-4 py-2.5 rounded-xl bg-surface-muted hover:bg-surface-container text-xs font-bold text-on-surface transition-all"
                >
                  Batal
                </button>

                <button 
                  type="submit" 
                  :disabled="editForm.processing"
                  class="px-6 py-2.5 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary text-xs font-bold shadow-sm transition-all active:scale-95 disabled:opacity-60"
                >
                  Simpan
                </button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Head, useForm, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useCart } from '@/Composables/useCart';
import { useEscape } from '@/Composables/useEscape';
import { useConfirm } from '@/Composables/useConfirm';

const { confirmAction } = useConfirm();

const { formatCurrency } = useCart();

const props = defineProps({
  gear: Object,
  rentals: Array,
  status_logs: {
    type: Array,
    default: () => [],
  },
  borrowers_list: Array,
  filters: Object,
});

const search = ref(props.filters?.search || '');
const currentStatus = ref(props.filters?.status || 'active');

const showAddModal = ref(false);
const showEditModal = ref(false);
const selectedRental = ref(null);

useEscape(() => {
  showAddModal.value = false;
  showEditModal.value = false;
});

/** Booking baru paling awal mulai hari ini (WIB). */
const minStart = `${new Date().toLocaleDateString('sv-SE', { timeZone: 'Asia/Jakarta' })}T00:00`;

const addForm = useForm({
  borrower_id: '',
  start_date: '',
  end_date: '',
  duration_type: '24_jam',
  notes: '',
});

const editForm = useForm({
  start_date: '',
  end_date: '',
  status: 'active',
  notes: '',
});

const extForm = useForm({
  new_end_date: '',
  notes: '',
});

const selectedExtensions = computed(() => selectedRental.value?.extensions || []);

const extensionClass = (status) => ({
  'bg-primary-fixed text-primary': status === 'diajukan',
  'bg-whatsapp-cta/15 text-whatsapp-cta': status === 'disetujui',
  'bg-error-container text-error': status === 'ditolak',
}[status] || 'bg-surface-muted text-secondary');

const statusLogClass = (status) => ({
  'bg-primary-fixed text-primary': status === 'pending',
  'bg-whatsapp-cta/15 text-whatsapp-cta': status === 'active',
  'bg-surface-muted text-secondary': status === 'completed',
  'bg-error-container text-error': status === 'cancelled',
}[status] || 'bg-surface-muted text-secondary');

const submitExtension = () => {
  if (!selectedRental.value) return;

  extForm.post(`/admin/booking/rental/${selectedRental.value.id}/extension`, {
    preserveScroll: true,
    onSuccess: () => {
      extForm.reset();
      showEditModal.value = false;
    },
  });
};

const approveExtension = async (ext) => {
  if (!(await confirmAction(`Setujui perpanjangan ${ext.additional_days} hari?`, { confirmLabel: 'Ya, Setujui' }))) return;
  router.post(`/admin/booking/extension/${ext.id}/approve`, {}, {
    preserveScroll: true,
    onSuccess: () => { showEditModal.value = false; },
  });
};

const rejectExtension = async (ext) => {
  if (!(await confirmAction(`Tolak perpanjangan ${ext.additional_days} hari?`, { confirmLabel: 'Ya, Tolak' }))) return;
  router.post(`/admin/booking/extension/${ext.id}/reject`, {}, {
    preserveScroll: true,
    onSuccess: () => { showEditModal.value = false; },
  });
};

const handleSearch = () => {
  router.get(`/admin/booking/gear/${props.gear.id}`, {
    search: search.value,
    status: currentStatus.value,
  }, { preserveState: true, replace: true });
};

const setFilterStatus = (status) => {
  currentStatus.value = status;
  router.get(`/admin/booking/gear/${props.gear.id}`, {
    search: search.value,
    status: status,
  }, { preserveState: true, replace: true });
};

const openAddBorrowerModal = () => {
  addForm.reset();
  addForm.clearErrors();
  showAddModal.value = true;
};

const submitAddBorrower = () => {
  addForm.post(`/admin/booking/gear/${props.gear.id}/borrower`, {
    onSuccess: () => {
      showAddModal.value = false;
      addForm.reset();
    },
  });
};

/** Server mengirim waktu UTC; isian datetime-local harus memakai WIB. */
const toInputDateTime = (value) => {
  if (!value) return '';
  return new Date(value).toLocaleString('sv-SE', { timeZone: 'Asia/Jakarta' }).replace(' ', 'T').substring(0, 16);
};

/** Booking yang sudah mulai tetap boleh memakai tanggal mulainya yang lama. */
const editMinStart = computed(() => {
  const oldStart = `${toInputDateTime(selectedRental.value?.start_date).substring(0, 10)}T00:00`;
  return oldStart.length === minStart.length && oldStart < minStart ? oldStart : minStart;
});

/** Booking selesai atau batal hanya bisa dilihat di Riwayat Peminjaman. */
const isHistory = (rental) => ['completed', 'cancelled'].includes(rental.status);

const openEditModal = (rental) => {
  if (isHistory(rental)) {
    router.visit(`/admin/riwayat-peminjaman/${rental.id}`);
    return;
  }

  selectedRental.value = rental;
  editForm.clearErrors();
  extForm.reset();
  extForm.clearErrors();
  editForm.start_date = toInputDateTime(rental.start_date);
  editForm.end_date = toInputDateTime(rental.end_date);
  editForm.status = rental.status;
  editForm.notes = rental.notes || '';
  showEditModal.value = true;
};

const submitUpdateBooking = () => {
  if (!selectedRental.value) return;
  editForm.put(`/admin/booking/rental/${selectedRental.value.id}`, {
    onSuccess: () => {
      showEditModal.value = false;
    },
  });
};

const deleteRental = async () => {
  if (!selectedRental.value) return;
  if (await confirmAction(`Hapus peminjam '${selectedRental.value.borrower?.name}' dari jadwal alat ini?`, { confirmLabel: 'Ya, Hapus' })) {
    router.delete(`/admin/booking/rental/${selectedRental.value.id}`, {
      onSuccess: () => {
        showEditModal.value = false;
      },
    });
  }
};

const isExpired = (endDateStr) => {
  if (!endDateStr) return false;
  return new Date(endDateStr) < new Date();
};

const statusLabel = (rental) => {
  if (rental.status === 'pending') return 'Menunggu ACC';
  if (rental.status === 'cancelled') return 'Dibatalkan';
  if (rental.status === 'completed') return 'Selesai';
  if (isExpired(rental.end_date)) return 'Terlambat Kembali';
  return 'Sedang Dipinjam';
};

const statusClass = (rental) => {
  if (rental.status === 'pending') return 'bg-primary-fixed text-on-primary-fixed';
  if (rental.status === 'cancelled') return 'bg-error-container text-error';
  if (rental.status === 'completed') return 'bg-surface-muted text-secondary';
  if (isExpired(rental.end_date)) return 'bg-error-container text-error';
  return 'bg-whatsapp-cta/15 text-whatsapp-cta';
};

const approveRental = async (rental) => {
  if (await confirmAction(`ACC peminjaman '${rental.borrower?.name}'?`, { message: 'Unit akan ditandai sedang dipinjam.', confirmLabel: 'Ya, ACC' })) {
    router.post(`/admin/booking/rental/${rental.id}/approve`);
  }
};

const rejectRental = async (rental) => {
  if (await confirmAction(`Tolak peminjaman '${rental.borrower?.name}'?`, { confirmLabel: 'Ya, Tolak' })) {
    router.post(`/admin/booking/rental/${rental.id}/reject`);
  }
};

const formatDateTime = (dtStr) => {
  if (!dtStr) return '-';
  const d = new Date(dtStr);
  return d.toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  }) + ' WIB';
};
</script>
