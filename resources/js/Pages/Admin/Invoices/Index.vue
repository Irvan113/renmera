<template>
  <AdminLayout>
    <Head title="Invoice" />
    <div class="flex flex-col gap-8 w-full max-w-7xl mx-auto pb-12">
      
      <!-- Top Title -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="font-headline-lg text-xl font-bold text-on-surface">Invoice Studio Rental</h1>
          <p class="text-sm text-secondary mt-0.5">
            Buat invoice resmi dengan pratinjau langsung, hitungan DP, dan siap dicetak atau diunduh.
          </p>
        </div>

        <button 
          type="button" 
          @click="showCreateForm = !showCreateForm"
          class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary text-xs font-bold shadow-sm transition-all active:scale-95"
        >
          <span class="material-symbols-outlined text-[18px]">{{ showCreateForm ? 'close' : 'add' }}</span>
          <span>{{ showCreateForm ? 'Tutup Form' : 'Buat Invoice Baru' }}</span>
        </button>
      </div>

      <!-- KARTU RINGKASAN PENERIMAAN HARI INI -->
      <section class="bg-surface-container-low rounded-2xl p-5 shadow-xs border border-border-subtle/40 flex items-center justify-between gap-4">
        <div class="flex items-center gap-4">
          <div class="w-14 h-14 rounded-2xl bg-primary-fixed flex items-center justify-center text-primary shadow-xs shrink-0">
            <span class="material-symbols-outlined text-[28px]">receipt_long</span>
          </div>
          <div class="flex flex-col">
            <span class="text-xs text-secondary font-semibold">Total Penerimaan Hari Ini</span>
            <span class="font-display-lg text-2xl font-bold text-on-surface tabular-nums">{{ formatCurrency(today_total || 0) }}</span>
          </div>
        </div>
        <span class="px-3 py-1 rounded-full bg-surface-container text-primary text-xs font-bold shrink-0">
          {{ today_count || 0 }} Selesai
        </span>
      </section>

      <!-- INVOICE GENERATOR WITH LIVE PREVIEW (TAMPIL JIKA SHOWCREATEFORM AKTIF) -->
      <div v-if="showCreateForm" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        
        <!-- Sisi Kiri: Form Input Invoice (5 Cols) -->
        <div class="lg:col-span-5 bg-surface-clean rounded-2xl p-6 shadow-xs border border-border-subtle/50 flex flex-col gap-5">
          <div class="flex items-center justify-between border-b border-border-subtle/50 pb-3">
            <h2 class="font-bold text-sm text-on-surface">Data Tagihan Invoice</h2>
            <span class="text-xs font-mono text-primary font-bold">LIVE DRAFT</span>
          </div>

          <form @submit.prevent="submitInvoice" class="flex flex-col gap-4">
            
            <!-- Pilih Peminjam -->
            <div class="flex flex-col gap-1.5">
              <label for="invoices-1" class="text-xs font-semibold text-on-surface">Peminjam *</label>
              <select id="invoices-1" 
                v-model="form.borrower_id" 
                @change="onBorrowerChange"
                required 
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              >
                <option value="" disabled>-- Pilih Data Peminjam --</option>
                <option v-for="b in borrowers" :key="b.id" :value="b.id">
                  {{ b.name }} ({{ b.whatsapp_number }})
                </option>
              </select>
              <span v-if="form.errors.borrower_id" class="text-xs text-error">{{ form.errors.borrower_id }}</span>
            </div>

            <!-- Pilih Booking: mengisi customer, barang, harga, dan durasi -->
            <div class="flex flex-col gap-1.5">
              <label for="invoices-2" class="text-xs font-semibold text-on-surface">Booking *</label>
              <select id="invoices-2" 
                v-model="form.rental_id" 
                @change="fillFromBooking"
                required
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              >
                <option value="" disabled>-- Pilih Booking --</option>
                <option v-for="b in borrowerBookings" :key="b.rental_id" :value="b.rental_id">
                  {{ b.borrower_name }}, {{ formatDate(b.start_date) }} — {{ b.items.map((i) => i.name).join(', ') }}{{ b.booking_code ? ` (${b.booking_code})` : '' }}
                </option>
              </select>
              <span v-if="borrowerBookings.length === 0" class="text-xs text-secondary">
                {{ form.borrower_id ? 'Peminjam ini tidak punya booking yang belum ber-invoice.' : 'Tidak ada booking yang belum ber-invoice.' }}
                Booking yang sudah di-ACC otomatis punya invoice, lihat daftar di bawah.
              </span>
              <span v-if="form.errors.rental_id" class="text-xs text-error">{{ form.errors.rental_id }}</span>
            </div>

            <!-- Nama Penerima Invoice -->
            <div class="flex flex-col gap-1.5">
              <label for="invoices-3" class="text-xs font-semibold text-on-surface">Nama Penerima *</label>
              <input id="invoices-3" 
                v-model="form.recipient_name" 
                type="text" 
                required 
                maxlength="50"
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              />
              <span v-if="form.errors.recipient_name" class="text-xs text-error">{{ form.errors.recipient_name }}</span>
            </div>

            <!-- Tanggal Invoice & Jatuh Tempo -->
            <div class="grid grid-cols-2 gap-3">
              <div class="flex flex-col gap-1.5">
                <label for="invoices-4" class="text-xs font-semibold text-on-surface">Tanggal Invoice *</label>
                <input id="invoices-4" 
                  v-model="form.invoice_date" 
                  type="date" 
                  required 
                  class="px-3 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:outline-none"
                />
                <span v-if="form.errors.invoice_date" class="text-xs text-error">{{ form.errors.invoice_date }}</span>
              </div>
              <div class="flex flex-col gap-1.5">
                <label for="invoices-5" class="text-xs font-semibold text-on-surface">Jatuh Tempo</label>
                <input id="invoices-5" 
                  v-model="form.due_date" 
                  type="date" 
                  class="px-3 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:outline-none"
                />
                <span v-if="form.errors.due_date" class="text-xs text-error">{{ form.errors.due_date }}</span>
              </div>
            </div>

            <!-- Items Form Generator -->
            <div class="flex flex-col gap-3 pt-2 border-t border-border-subtle/50">
              <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-on-surface">Daftar Alat / Jasa</span>
                <button 
                  type="button" 
                  @click="addItemRow"
                  class="text-xs text-primary font-bold hover:underline"
                >
                  + Tambah Baris
                </button>
              </div>

              <div 
                v-for="(item, idx) in form.items" 
                :key="idx"
                class="p-3 bg-surface-muted rounded-xl flex flex-col gap-2 border border-border-subtle/40"
              >
                <div class="flex items-center justify-between gap-2">
                  <input aria-label="Nama alat (e.g. Sony FX3)" 
                    v-model="item.name" 
                    type="text" 
                    placeholder="Nama alat (e.g. Sony FX3)" 
                    class="flex-1 px-3 py-1.5 rounded-lg bg-surface-clean text-xs text-on-surface border border-border-subtle focus:outline-none"
                  />
                  <button aria-label="Tutup" 
                    v-if="form.items.length > 1"
                    type="button" 
                    @click="removeItemRow(idx)"
                    class="text-error p-1 hover:bg-error-container/40 rounded"
                  >
                    <span class="material-symbols-outlined text-[16px]">close</span>
                  </button>
                </div>

                <div class="grid grid-cols-3 gap-2 text-xs">
                  <div>
                    <label :for="`invoices-6-${idx}`" class="text-[12px] text-secondary">Durasi</label>
                    <input :id="`invoices-6-${idx}`" 
                      v-model="item.duration" 
                      type="text" 
                      placeholder="24 Jam" 
                      class="w-full px-2 py-1 rounded bg-surface-clean text-xs border border-border-subtle"
                    />
                  </div>
                  <div>
                    <label :for="`invoices-7-${idx}`" class="text-[12px] text-secondary">Harga Satuan</label>
                    <input :id="`invoices-7-${idx}`" 
                      v-model.number="item.price" 
                      type="number" 
                      @input="recalculate"
                      class="w-full px-2 py-1 rounded bg-surface-clean text-xs border border-border-subtle font-bold"
                    />
                  </div>
                  <div>
                    <label :for="`invoices-8-${idx}`" class="text-[12px] text-secondary">Qty</label>
                    <input :id="`invoices-8-${idx}`" 
                      v-model.number="item.qty" 
                      type="number" 
                      min="1"
                      @input="recalculate"
                      class="w-full px-2 py-1 rounded bg-surface-clean text-xs border border-border-subtle"
                    />
                  </div>
                </div>
              </div>
            </div>

            <span v-if="itemError" class="text-xs text-error">{{ itemError }}</span>

            <!-- Discount, DP, & Payment Status -->
            <div class="grid grid-cols-2 gap-3 pt-2 border-t border-border-subtle/50">
              <div class="flex flex-col gap-1">
                <label for="invoices-9" class="text-xs font-semibold text-secondary">Potongan / Diskon</label>
                <div class="flex gap-2">
                  <select id="invoices-9" 
                    v-model="form.discount_type" 
                    @change="recalculate"
                    class="px-2 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle"
                  >
                    <option value="nominal">Rp</option>
                    <option value="percent">%</option>
                  </select>
                  <input aria-label="Nilai diskon" 
                    v-model.number="form.discount_value" 
                    type="number" 
                    min="0"
                    :max="form.discount_type === 'percent' ? 100 : form.subtotal"
                    step="any"
                    @input="recalculate"
                    placeholder="0" 
                    class="w-full min-w-0 px-3 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle"
                  />
                </div>
                <span v-if="selectedBooking?.promo_discount > 0" class="text-[12px] text-secondary">
                  Promo: {{ selectedBooking.promo_label }} = {{ formatCurrency(selectedBooking.promo_discount) }}
                </span>
                <span v-if="form.errors.discount_value" class="text-xs text-error">{{ form.errors.discount_value }}</span>
                <span v-if="form.errors.discount" class="text-xs text-error">{{ form.errors.discount }}</span>
              </div>

              <div class="flex flex-col gap-1">
                <label for="invoices-10" class="text-xs font-semibold text-secondary">Uang Muka / DP (Rp)</label>
                <input id="invoices-10" 
                  v-model.number="form.down_payment" 
                  type="number" 
                  min="0"
                  @input="onDownPaymentInput"
                  placeholder="0" 
                  class="px-3 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle"
                />
                <span v-if="form.errors.down_payment" class="text-xs text-error">{{ form.errors.down_payment }}</span>
              </div>
            </div>

            <div class="flex flex-col gap-1">
              <label for="invoices-11" class="text-xs font-semibold text-on-surface">Status Pembayaran</label>
              <select id="invoices-11" 
                v-model="form.payment_status" 
                @change="onStatusChange"
                class="px-3 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle"
              >
                <option value="unpaid">Belum Lunas</option>
                <option value="down_payment">Uang Muka (DP Terbayar)</option>
                <option value="paid">Lunas (Paid)</option>
              </select>
              <span v-if="form.errors.payment_status" class="text-xs text-error">{{ form.errors.payment_status }}</span>
            </div>

            <div class="flex flex-col gap-1">
              <label for="invoices-12" class="text-xs font-semibold text-secondary">Catatan Pembayaran</label>
              <textarea id="invoices-12" 
                v-model="form.notes" 
                rows="2" 
                placeholder="Pelunasan dilakukan saat pengembalian unit..." 
                class="px-3 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle"
              ></textarea>
              <span v-if="form.errors.notes" class="text-xs text-error">{{ form.errors.notes }}</span>
            </div>

            <button 
              type="submit" 
              :disabled="form.processing"
              class="w-full py-3 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary font-bold text-xs shadow-md transition-all active:scale-95 mt-2"
            >
              Terbitkan Invoice Resmi
            </button>
          </form>
        </div>

        <!-- Sisi Kanan: LIVE PREVIEW INVOICE (7 Cols) -->
        <div class="lg:col-span-7 bg-surface-clean rounded-2xl p-5 sm:p-8 shadow-sm border border-border-subtle flex flex-col gap-6">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-border-subtle pb-4">
            <div class="flex items-center gap-3">
              <img :src="shop.logo_url" :alt="shop.name" class="h-8 w-auto object-contain" />
              <div class="flex flex-col">
                <span class="font-bold text-sm text-on-surface">{{ shop.name }}</span>
                <span class="text-[12px] text-secondary">{{ shop.address }}</span>
              </div>
            </div>

            <div class="flex flex-col sm:items-end shrink-0 whitespace-nowrap">
              <span class="font-mono text-sm font-bold text-primary">DRAFT-INV</span>
              <span class="text-[12px] text-secondary">Tgl: {{ form.invoice_date || '-' }}</span>
            </div>
          </div>

          <!-- Customer Live Preview -->
          <div class="p-4 rounded-xl bg-surface-muted flex flex-col gap-1 text-xs">
            <span class="text-[12px] font-bold uppercase tracking-wider text-secondary">Diterbitkan Kepada:</span>
            <span class="font-bold text-sm text-on-surface">{{ form.recipient_name || selectedBorrower?.name || '[Pilih Peminjam]' }}</span>
            <span class="text-secondary">{{ selectedBorrower?.whatsapp_number || '+62 ...' }} • {{ selectedBorrower?.email || 'email@...' }}</span>
            <span class="text-secondary">{{ selectedBorrower?.address || 'Alamat domisili...' }}</span>
          </div>

          <!-- Live Table Preview -->
          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead class="border-b border-border-subtle text-secondary font-bold uppercase text-[12px]">
                <tr>
                  <th class="py-2">Nama Alat</th>
                  <th class="py-2">Durasi</th>
                  <th class="py-2 text-right">Harga Satuan</th>
                  <th class="py-2 text-center">Qty</th>
                  <th class="py-2 text-right">Subtotal</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-border-subtle/50">
                <tr v-for="(item, i) in form.items" :key="i">
                  <td class="py-2.5 font-bold text-on-surface">{{ item.name || 'Alat belum diisi' }}</td>
                  <td class="py-2.5 text-secondary">{{ item.duration || '24 Jam' }}</td>
                  <td class="py-2.5 text-right tabular-nums">{{ formatCurrency(item.price || 0) }}</td>
                  <td class="py-2.5 text-center">{{ item.qty || 1 }}</td>
                  <td class="py-2.5 text-right font-bold tabular-nums">{{ formatCurrency((item.price || 0) * (item.qty || 1)) }}</td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Summary Calculations -->
          <div class="flex flex-col gap-1.5 pt-3 border-t border-border-subtle text-xs">
            <div class="flex items-center justify-between text-secondary">
              <span>Subtotal:</span>
              <span class="tabular-nums font-semibold">{{ formatCurrency(form.subtotal) }}</span>
            </div>
            <div v-if="form.discount > 0" class="flex items-center justify-between text-error font-medium">
              <span>Potongan Diskon:</span>
              <span class="tabular-nums">- {{ formatCurrency(form.discount) }}</span>
            </div>
            <div class="flex items-center justify-between font-bold text-sm text-on-surface pt-1 border-t border-border-subtle/40">
              <span>Total Tagihan:</span>
              <span class="text-primary tabular-nums">{{ formatCurrency(form.total_amount) }}</span>
            </div>
            <div v-if="form.down_payment > 0" class="flex items-center justify-between text-whatsapp-cta font-semibold">
              <span>Uang Muka (DP):</span>
              <span class="tabular-nums">{{ formatCurrency(form.down_payment) }}</span>
            </div>
            <div v-if="form.balance_due > 0" class="flex items-center justify-between font-bold text-on-surface">
              <span>Sisa Pelunasan:</span>
              <span class="tabular-nums text-error">{{ formatCurrency(form.balance_due) }}</span>
            </div>
          </div>

          <!-- Payment Badge -->
          <div class="flex items-center justify-between pt-2">
            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider"
              :class="{
                'bg-whatsapp-cta/15 text-whatsapp-cta': form.payment_status === 'paid',
                'bg-primary-fixed text-primary': form.payment_status === 'down_payment',
                'bg-error-container text-error': form.payment_status === 'unpaid',
              }"
            >
              Status: {{ paymentLabel(form.payment_status) }}
            </span>
          </div>

          <!-- Tombol Aksi Cetak & Kirim WA -->
          <div class="grid grid-cols-2 gap-3 pt-2 border-t border-border-subtle/50">
            <button 
              type="button" 
              @click="printPreview"
              class="py-2.5 rounded-xl bg-surface-muted hover:bg-surface-container text-on-surface text-xs font-bold flex items-center justify-center gap-1.5 transition-all"
            >
              <span class="material-symbols-outlined text-[18px]">picture_as_pdf</span>
              <span>Cetak Draft</span>
            </button>
            <a 
              :href="waUrl" 
              target="_blank" 
              rel="noopener noreferrer"
              class="py-2.5 rounded-xl bg-whatsapp-cta hover:opacity-95 text-white text-xs font-bold flex items-center justify-center gap-1.5 transition-all"
            >
              <span class="material-symbols-outlined text-[18px]">send</span>
              <span>Kirim WA</span>
            </a>
          </div>
        </div>
      </div>

      <!-- DAFTAR INVOICE TERBIT -->
      <section class="bg-surface-clean rounded-2xl shadow-xs border border-border-subtle/50 overflow-hidden flex flex-col">
        <div class="p-4 border-b border-border-subtle/50 flex items-center justify-between">
          <h3 class="font-bold text-sm text-on-surface">Riwayat Arsip Invoice Diterbitkan</h3>
          <span class="text-xs text-secondary font-semibold">{{ invoices.total || 0 }} Invoice</span>
        </div>

        <!-- Kartu di ponsel -->
        <div v-if="invoices.data.length > 0" class="md:hidden divide-y divide-border-subtle/40">
          <div v-for="inv in invoices.data" :key="inv.id" class="p-4 flex flex-col gap-2 text-xs">
            <div class="flex items-start justify-between gap-3">
              <span class="font-mono font-bold text-primary break-all">{{ inv.invoice_number }}</span>
              <span class="px-2.5 py-0.5 rounded-full text-[12px] font-bold shrink-0" :class="paymentClass(inv.payment_status)">{{ paymentLabel(inv.payment_status) }}</span>
            </div>
            <span class="font-bold text-sm text-on-surface">{{ inv.borrower?.name }}</span>
            <div class="flex items-center justify-between gap-3">
              <span class="text-secondary">{{ formatDate(inv.invoice_date) }}</span>
              <span class="font-bold text-sm tabular-nums">{{ formatCurrency(inv.total_amount) }}</span>
            </div>
            <div class="flex items-center gap-2 pt-1">
              <Link prefetch :href="`/admin/invoice/${inv.id}`" class="flex-1 py-2.5 rounded-xl bg-surface-muted text-on-surface font-bold text-center">Lihat</Link>
              <a :href="`/admin/invoice/${inv.id}/pdf`" class="flex-1 py-2.5 rounded-xl bg-surface-muted text-on-surface font-bold text-center">PDF</a>
              <button v-if="inv.payment_status !== 'paid'" type="button" @click="deleteInvoice(inv)" class="flex-1 py-2.5 rounded-xl bg-error-container text-error font-bold">Hapus</button>
            </div>
          </div>
        </div>

        <div v-if="invoices.data.length > 0" class="hidden md:block overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-surface-muted/80 text-secondary uppercase font-semibold border-b border-border-subtle/60">
              <tr>
                <th class="py-3 px-4">No. Invoice</th>
                <th class="py-3 px-4">Peminjam</th>
                <th class="py-3 px-4">Tanggal</th>
                <th class="py-3 px-4">Total Tagihan</th>
                <th class="py-3 px-4">Status</th>
                <th class="py-3 px-4 text-right">Tindakan</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border-subtle/40">
              <tr v-for="inv in invoices.data" :key="inv.id" class="hover:bg-surface-muted/50 transition-colors">
                <td class="py-3 px-4 font-mono font-bold text-primary">{{ inv.invoice_number }}</td>
                <td class="py-3 px-4 font-bold text-on-surface">
                  <Link prefetch v-if="inv.borrower?.id" :href="`/admin/peminjam/${inv.borrower.id}`" class="hover:text-primary transition-colors">
                    {{ inv.borrower?.name }}
                  </Link>
                  <span v-else>{{ inv.borrower?.name }}</span>
                </td>
                <td class="py-3 px-4 text-secondary">{{ formatDate(inv.invoice_date) }}</td>
                <td class="py-3 px-4 font-bold tabular-nums">{{ formatCurrency(inv.total_amount) }}</td>
                <td class="py-3 px-4">
                  <span 
                    class="px-2.5 py-0.5 rounded-full text-[12px] font-bold uppercase"
                    :class="paymentClass(inv.payment_status)"
                  >
                    {{ paymentLabel(inv.payment_status) }}
                  </span>
                </td>
                <td class="py-3 px-4 text-right">
                  <div class="flex items-center justify-end gap-1">
                    <Link prefetch
                      :href="`/admin/invoice/${inv.id}`"
                      class="p-1.5 rounded-lg text-secondary hover:text-primary transition-colors"
                      title="Detail & Cetak" aria-label="Detail & Cetak"
                    >
                      <span class="material-symbols-outlined text-[18px]">visibility</span>
                    </Link>
                    <a 
                      :href="`/admin/invoice/${inv.id}/pdf`"
                      class="p-1.5 rounded-lg text-secondary hover:text-primary transition-colors"
                      title="Unduh PDF" aria-label="Unduh PDF"
                    >
                      <span class="material-symbols-outlined text-[18px]">picture_as_pdf</span>
                    </a>
                    <button 
                      v-if="inv.payment_status !== 'paid'"
                      type="button" 
                      @click="deleteInvoice(inv)"
                      class="p-1.5 rounded-lg text-secondary hover:text-error transition-colors"
                      title="Hapus Invoice" aria-label="Hapus Invoice"
                    >
                      <span class="material-symbols-outlined text-[18px]">delete</span>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <p v-else class="text-sm text-secondary p-8 text-center">
          Belum ada invoice yang diterbitkan. Klik tombol "Buat Invoice Baru" untuk membuat invoice sewa.
        </p>

        <!-- Pagination -->
        <div v-if="invoices.links && invoices.links.length > 3" class="p-4 border-t border-border-subtle/50 flex items-center justify-between">
          <span class="text-xs text-secondary">Halaman {{ invoices.current_page }} dari {{ invoices.last_page }}</span>
          <div class="flex items-center gap-1">
            <Link prefetch
              v-for="(link, i) in invoices.links" 
              :key="i"
              :href="link.url || '#'" 
              preserve-scroll
              class="px-3 py-1.5 rounded-lg text-xs font-semibold"
              :class="link.active ? 'bg-primary-container text-on-primary' : 'bg-surface-muted text-secondary hover:text-on-surface'"
              v-html="link.label"
            />
          </div>
        </div>
      </section>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Head, useForm, router, usePage, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useCart } from '@/Composables/useCart';
import { useConfirm } from '@/Composables/useConfirm';

const { confirmAction } = useConfirm();

const props = defineProps({
  invoices: Object,
  borrowers: Array,
  products: Array,
  rentals: {
    type: Array,
    default: () => [],
  },
  bookings: {
    type: Array,
    default: () => [],
  },
  today_total: {
    type: Number,
    default: 0,
  },
  today_count: {
    type: Number,
    default: 0,
  },
});

const page = usePage();
const shop = computed(() => page.props.shop || {});
const { formatCurrency, normalizeWhatsAppNumber } = useCart();

const showCreateForm = ref(false);

/** SRS 6.1-a-3: tanggal ditampilkan dengan format DD-MM-YYYY. */
const formatDate = (value) => {
  if (!value) return '-';
  const d = new Date(value);
  if (Number.isNaN(d.getTime())) return value;
  const day = String(d.getDate()).padStart(2, '0');
  const month = String(d.getMonth() + 1).padStart(2, '0');
  return `${day}-${month}-${d.getFullYear()}`;
};

/** Tanggal lokal untuk input date; toISOString memakai UTC dan bisa mundur sehari. */
const inputDate = (daysAhead = 0) => {
  const d = new Date();
  d.setDate(d.getDate() + daysAhead);
  return d.toLocaleDateString('sv-SE');
};

const form = useForm({
  borrower_id: '',
  rental_id: '',
  recipient_name: '',
  invoice_date: inputDate(),
  due_date: inputDate(2),
  items: [
    { name: '', duration: '24 Jam', price: 0, qty: 1, subtotal: 0 },
  ],
  subtotal: 0,
  discount_type: 'nominal',
  discount_value: 0,
  discount: 0,
  total_amount: 0,
  down_payment: 0,
  balance_due: 0,
  payment_status: 'unpaid',
  notes: '',
});

// Kesalahan baris barang dikirim per baris, misalnya "items.0.name".
const itemError = computed(() => {
  const key = Object.keys(form.errors).find((k) => k.startsWith('items'));
  return key ? form.errors[key] : '';
});

const selectedBorrower = computed(() => {
  return props.borrowers?.find(b => b.id === form.borrower_id) || null;
});

/** Booking tanpa invoice milik peminjam terpilih, atau semuanya bila belum memilih. */
const borrowerBookings = computed(() => {
  return form.borrower_id ? props.bookings.filter((b) => b.borrower_id === form.borrower_id) : props.bookings;
});

const selectedBooking = computed(() => props.bookings.find((b) => b.rental_id === form.rental_id) || null);

const waUrl = computed(() => {
  const cleanNumber = normalizeWhatsAppNumber(selectedBorrower.value?.whatsapp_number);
  let text = `*Invoice ${shop.value.name || 'CinemaGear'}*\n`;
  text += `Kepada: ${form.recipient_name || selectedBorrower.value?.name || '-'}\n`;
  text += `Tanggal: ${form.invoice_date || '-'}\n\n`;
  form.items.forEach((item, i) => {
    text += `${i + 1}. ${item.name || 'Alat'} (${item.duration || '24 Jam'}) x${item.qty || 1} = ${formatCurrency((item.price || 0) * (item.qty || 1))}\n`;
  });
  text += `\nSubtotal: ${formatCurrency(form.subtotal)}\n`;
  if (form.discount > 0) text += `Diskon: -${formatCurrency(form.discount)}\n`;
  text += `*Total: ${formatCurrency(form.total_amount)}*\n`;
  if (form.down_payment > 0) text += `DP: ${formatCurrency(form.down_payment)}\nSisa: ${formatCurrency(form.balance_due)}\n`;
  text += `Status: ${paymentLabel(form.payment_status)}`;
  return `https://wa.me/${cleanNumber}?text=${encodeURIComponent(text)}`;
});

const printPreview = () => {
  window.print();
};

const addItemRow = () => {
  form.items.push({ name: '', duration: '24 Jam', price: 0, qty: 1, subtotal: 0 });
};

const removeItemRow = (idx) => {
  form.items.splice(idx, 1);
  recalculate();
};

/** Peminjam diganti: isian booking lama dikosongkan, booking satu-satunya langsung terpilih. */
const onBorrowerChange = () => {
  form.recipient_name = selectedBorrower.value?.name || '';
  form.rental_id = borrowerBookings.value.length === 1 ? borrowerBookings.value[0].rental_id : '';
  if (form.rental_id) return fillFromBooking();

  form.items = [{ name: '', duration: '24 Jam', price: 0, qty: 1, subtotal: 0 }];
  form.discount_type = 'nominal';
  form.discount_value = 0;
  recalculate();
};

const fillFromBooking = () => {
  const booking = selectedBooking.value;
  if (!booking) return;

  if (form.borrower_id !== booking.borrower_id || !form.recipient_name) form.recipient_name = booking.borrower_name;
  form.borrower_id = booking.borrower_id;
  form.items = booking.items.map((item) => ({ ...item }));
  form.discount_type = 'nominal';
  form.discount_value = booking.promo_discount;
  recalculate();
};

const onDownPaymentInput = () => {
  if (Number(form.down_payment) > 0 && form.payment_status === 'unpaid') form.payment_status = 'down_payment';
  recalculate();
};

const onStatusChange = () => {
  if (form.payment_status === 'unpaid') form.down_payment = 0;
  recalculate();
};

const recalculate = () => {
  let sub = 0;
  form.items.forEach(item => {
    item.subtotal = (Number(item.price) || 0) * (Number(item.qty) || 1);
    sub += item.subtotal;
  });
  form.subtotal = sub;
  const value = Number(form.discount_value) || 0;
  form.discount = form.discount_type === 'percent' ? Math.min(sub, Math.round((sub * value) / 100)) : value;
  form.total_amount = Math.max(0, sub - form.discount);
  form.balance_due = form.payment_status === 'paid'
    ? 0
    : Math.max(0, form.total_amount - (Number(form.down_payment) || 0));
};

const submitInvoice = () => {
  recalculate();
  form.post('/admin/invoice', {
    onSuccess: () => {
      showCreateForm.value = false;
      form.reset();
    },
  });
};

const paymentClass = (status) => ({
  paid: 'bg-whatsapp-cta/15 text-whatsapp-cta',
  down_payment: 'bg-primary-fixed text-primary',
  unpaid: 'bg-error-container text-error',
}[status]);

const paymentLabel = (status) => ({
  paid: 'Lunas',
  down_payment: 'DP Terbayar',
  unpaid: 'Belum Lunas',
}[status] || status);

const deleteInvoice = async (inv) => {
  const message = 'Booking dari invoice ini ikut dibatalkan, stok alatnya kembali tersedia, dan tercatat di riwayat penyewa sebagai Dibatalkan.';
  if (await confirmAction(`Hapus invoice ${inv.invoice_number}?`, { message, confirmLabel: 'Ya, Hapus' })) {
    router.delete(`/admin/invoice/${inv.id}`);
  }
};
</script>
