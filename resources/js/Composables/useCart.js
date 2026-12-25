import { ref, computed } from 'vue';

const CART_STORAGE_KEY = 'cinemagear_cart_items';
const PERIOD_STORAGE_KEY = 'cinemagear_rental_period';

const items = ref([]);

/**
 * Periode sewa disimpan terpisah dari item agar tanggal yang baru dipilih
 * (misalnya baru mengisi tanggal mulai) tidak langsung hilang.
 */
const period = ref({ start_date: '', end_date: '' });

const MIN_QTY = 1;
const MAX_QTY = 99;

/**
 * Normalisasi item dari localStorage agar data lama (sebelum ada qty & tanggal)
 * tetap valid saat dimuat.
 */
const normalizeItem = (item) => ({
    ...item,
    qty: clampQty(item.qty),
    start_date: item.start_date || '',
    end_date: item.end_date || '',
});

const clampQty = (value) => {
    const qty = parseInt(value, 10);
    if (Number.isNaN(qty)) return MIN_QTY;
    return Math.min(MAX_QTY, Math.max(MIN_QTY, qty));
};

// Load from LocalStorage on initialization
try {
    const saved = localStorage.getItem(CART_STORAGE_KEY);
    if (saved) {
        const parsed = JSON.parse(saved);
        items.value = Array.isArray(parsed) ? parsed.map(normalizeItem) : [];
    }
} catch (e) {
    items.value = [];
}

// Muat periode sewa yang tersimpan.
try {
    const savedPeriod = localStorage.getItem(PERIOD_STORAGE_KEY);
    if (savedPeriod) {
        const parsed = JSON.parse(savedPeriod);
        period.value = {
            start_date: parsed?.start_date || '',
            end_date: parsed?.end_date || '',
        };
    }
} catch (e) {
    period.value = { start_date: '', end_date: '' };
}

const savePeriod = () => {
    try {
        localStorage.setItem(PERIOD_STORAGE_KEY, JSON.stringify(period.value));
    } catch (e) {}
};

const saveCart = () => {
    try {
        localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(items.value));
    } catch (e) {}
};

/**
 * Hitung jumlah hari sewa. Hari yang sama dihitung 1 hari (sewa 24 jam),
 * tanggal selesai sehari setelahnya juga 1 hari.
 */
const rentalDays = (startDate, endDate) => {
    if (!startDate || !endDate) return 1;

    const start = new Date(`${startDate}T00:00:00`);
    const end = new Date(`${endDate}T00:00:00`);

    if (Number.isNaN(start.getTime()) || Number.isNaN(end.getTime())) return 1;

    const diff = Math.round((end - start) / 86400000);

    return Math.max(1, diff);
};

/** Harga satuan per hari sesuai durasi (24 jam / 12 jam). */
const unitPrice = (item) => {
    return item.duration === '12_jam'
        ? Number(item.price_half_day || item.price_full_day || 0)
        : Number(item.price_full_day || 0);
};

const itemSubtotal = (item) => {
    return unitPrice(item) * clampQty(item.qty) * rentalDays(item.start_date, item.end_date);
};

/**
 * Perkiraan potongan promo untuk satu baris keranjang, mengikuti aturan invoice:
 * satu alat mendapat satu promo terbesar. Paket kombo sudah berharga khusus.
 */
const itemPromoDiscount = (item, promotions) => {
    if (String(item.id).startsWith('combo-')) return 0;

    const promo = promotions.find((p) => p.product_ids.length === 0 || p.product_ids.includes(Number(item.id)));
    if (!promo) return 0;

    const total = itemSubtotal(item);
    return Math.min(total, Math.round((total * promo.percentage) / 100));
};

/**
 * Stok untuk isi keranjang dari server: alat yang dipakai tiap baris dan unit
 * yang tersedia per alat. Status: 'loading', 'ready', atau 'error'.
 */
const stock = ref({ items: {}, products: {} });
const stockStatus = ref('loading');
let stockRequest = 0;

/** Ambil stok terbaru. Tanpa tanggal, yang dipakai adalah seluruh stok toko. */
const refreshStock = async (startDate = '', endDate = '') => {
    const request = ++stockRequest;

    if (items.value.length === 0) {
        stock.value = { items: {}, products: {} };
        stockStatus.value = 'ready';
        return;
    }

    stockStatus.value = 'loading';

    const params = new URLSearchParams();
    items.value.forEach((item) => params.append('ids[]', item.id));
    if (startDate && endDate) {
        params.set('start_date', startDate);
        params.set('end_date', endDate);
    }

    try {
        const response = await fetch(`/keranjang/stok?${params.toString()}`, { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        const data = await response.json();
        if (request !== stockRequest) return;

        stock.value = data;
        stockStatus.value = 'ready';
    } catch (e) {
        if (request === stockRequest) stockStatus.value = 'error';
    }
};

/**
 * Batas jumlah satu baris keranjang. Alat yang juga dipakai baris lain (misalnya
 * di dalam paket) dikurangi dulu. Null berarti stoknya belum diketahui.
 */
const stockLimit = (item) => {
    const productIds = stock.value.items[item.id];
    if (!productIds) return null;
    if (productIds.length === 0) return { max: 0, available: 0, gone: true };

    const limits = productIds.map((productId) => {
        const { name, available } = stock.value.products[productId];
        const usedByOthers = items.value
            .filter((other) => other.id !== item.id && stock.value.items[other.id]?.includes(productId))
            .reduce((sum, other) => sum + clampQty(other.qty), 0);

        return { name, available, max: Math.max(0, available - usedByOthers), shared: usedByOthers > 0 };
    });

    return limits.reduce((lowest, limit) => (limit.max < lowest.max ? limit : lowest));
};

/** Persentase tanpa nol di belakang koma, misalnya 20 atau 12,5. */
const formatPercent = (value) => (Number(value) || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });

export function useCart() {
    const cartCount = computed(() => items.value.length);

    /** Total unit fisik (menjumlahkan qty setiap baris). */
    const totalQty = computed(() => {
        return items.value.reduce((sum, item) => sum + clampQty(item.qty), 0);
    });

    /** Jumlah hari sewa yang berlaku. */
    const activeDays = computed(() => {
        return rentalDays(period.value.start_date, period.value.end_date);
    });

    /** Periode sewa yang dipakai bersama seluruh item keranjang. */
    const rentalPeriod = computed(() => {
        return {
            start_date: period.value.start_date || '',
            end_date: period.value.end_date || '',
            days: rentalDays(period.value.start_date, period.value.end_date),
        };
    });

    const subtotal = computed(() => {
        return items.value.reduce((total, item) => total + itemSubtotal(item), 0);
    });

    /** Total perkiraan potongan promo. `promotions` diurutkan dari yang terbesar. */
    const promoDiscount = (promotions) => {
        return items.value.reduce((sum, item) => sum + itemPromoDiscount(item, promotions), 0);
    };

    const addItem = (product, duration = '24_jam', qty = 1) => {
        const existingIndex = items.value.findIndex((i) => i.id === product.id);
        if (existingIndex > -1) {
            // update duration if already in cart
            items.value[existingIndex].duration = duration;
        } else {
            // Ikuti periode sewa yang sudah dipilih di keranjang.
            const period = rentalPeriod.value;

            items.value.push({
                id: product.id,
                name: product.name,
                model_code: product.model_code,
                brand: product.brand,
                category_name: product.category?.name || 'Gear',
                price_full_day: product.price_full_day,
                price_half_day: product.price_half_day,
                duration: duration,
                qty: clampQty(qty),
                start_date: period.start_date,
                end_date: period.end_date,
                image_path: product.primary_image?.thumb_path || product.images?.[0]?.thumb_path || '',
                specifications: product.specifications,
            });
        }
        saveCart();
    };

    const removeItem = (productId) => {
        items.value = items.value.filter((i) => i.id !== productId);
        saveCart();
    };

    const setDuration = (productId, duration) => {
        const item = items.value.find((i) => i.id === productId);
        if (item) {
            item.duration = duration;
            saveCart();
        }
    };

    const setQty = (productId, qty) => {
        const item = items.value.find((i) => i.id === productId);
        if (item) {
            const limit = stockLimit(item);
            const max = limit ? Math.max(MIN_QTY, limit.max) : MAX_QTY;
            item.qty = Math.min(max, clampQty(qty));
            saveCart();
        }
    };

    /** Jumlahnya melebihi stok, atau barangnya sudah tidak disewakan. */
    const isOverStock = (item) => {
        const limit = stockLimit(item);
        return limit !== null && clampQty(item.qty) > limit.max;
    };

    const hasOverStock = computed(() => items.value.some(isOverStock));

    /** Keterangan stok, hanya bila jumlahnya sudah di batas atau melebihinya. */
    const stockMessage = (item) => {
        const limit = stockLimit(item);
        if (!limit || clampQty(item.qty) < limit.max) return '';
        if (limit.gone) return 'Sudah tidak tersedia. Hapus dari keranjang untuk melanjutkan.';

        const onDates = period.value.start_date && period.value.end_date ? ' pada tanggal ini' : '';
        const isCombo = String(item.id).startsWith('combo-');
        const label = isCombo ? `Stok ${limit.name}` : 'Stok';

        if (limit.available === 0) return `${label} habis${onDates}.`;

        const shared = limit.shared ? ', termasuk yang dipakai barang lain di keranjang' : '';
        return `${label} tersedia hanya ${limit.available} unit${onDates}${shared}.`;
    };

    /**
     * Atur periode sewa. Diterapkan ke seluruh item agar satu pengajuan sewa
     * memakai rentang tanggal yang sama.
     */
    const setRentalPeriod = (startDate, endDate) => {
        period.value = {
            start_date: startDate || '',
            end_date: endDate || '',
        };
        savePeriod();

        items.value.forEach((item) => {
            item.start_date = period.value.start_date;
            item.end_date = period.value.end_date;
        });
        saveCart();
    };

    /** Validasi tanggal sesuai SRS 6.1-h-2 dan 6.2-h-2. */
    const validateRentalPeriod = (startDate, endDate) => {
        if (!startDate || !endDate) {
            return 'Tanggal mulai dan tanggal selesai sewa wajib diisi.';
        }

        const today = new Date();
        today.setHours(0, 0, 0, 0);

        const start = new Date(`${startDate}T00:00:00`);
        const end = new Date(`${endDate}T00:00:00`);

        if (Number.isNaN(start.getTime()) || Number.isNaN(end.getTime())) {
            return 'Format tanggal tidak valid.';
        }

        if (start < today) {
            return 'Tanggal mulai sewa tidak boleh lebih awal dari hari ini.';
        }

        if (end < start) {
            return 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.';
        }

        return null;
    };

    const clearCart = () => {
        items.value = [];
        saveCart();
    };

    /**
     * Normalisasi nomor WhatsApp: buang non-digit, ubah awalan 0 menjadi 62.
     * SRS 6.1-a-8.
     */
    const normalizeWhatsAppNumber = (value) => {
        let digits = String(value || '').replace(/\D/g, '');

        if (digits.startsWith('0')) {
            digits = '62' + digits.substring(1);
        } else if (digits.startsWith('8')) {
            digits = '62' + digits;
        }

        return digits;
    };

    /** Buat tautan wa.me beserta pesan yang sudah di-encode. */
    const buildWhatsAppUrl = (number, message) => {
        const target = normalizeWhatsAppNumber(number);
        return `https://wa.me/${target}?text=${encodeURIComponent(message || '')}`;
    };

    const formatCurrency = (amount) => {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0,
        }).format(amount);
    };

    const formatDate = (value) => {        if (!value) return '-';
        return new Date(`${value}T00:00:00`).toLocaleDateString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
        });
    };

    const generateWhatsAppText = (shopName = 'CinemaGear Hub', customerName = '[Nama Anda]', discount = 0) => {
        const period = rentalPeriod.value;

        let text = `*Halo Admin ${shopName},* Saya ingin sewa alat berikut:\n\n`;

        items.value.forEach((item, index) => {
            const durationLabel = item.duration === '12_jam' ? '12 Jam' : '24 Jam';
            const qty = clampQty(item.qty);
            text += `${index + 1}. ${item.name} - ${durationLabel} x${qty} (${formatCurrency(unitPrice(item))}/hari)\n`;
        });

        text += `\n*Total Unit:* ${totalQty.value} unit\n`;
        if (discount > 0) {
            text += `*Potongan Promo (perkiraan):* -${formatCurrency(discount)}\n`;
        }
        text += `*Total Estimasi:* ${formatCurrency(subtotal.value - discount)}\n`;

        if (period.start_date && period.end_date) {
            text += `*Periode Sewa:* ${formatDate(period.start_date)} s.d. ${formatDate(period.end_date)} (${period.days} hari)\n`;
        } else {
            text += `*Jadwal Sewa:* [Tuliskan Tanggal & Jam Pengambilan]\n`;
        }

        text += `*Nama Pemesan:* ${customerName}\n`;
        text += `*KTP/KTM Asli:* [Terlampir]`;

        return text;
    };

    return {
        items,
        cartCount,
        totalQty,
        activeDays,
        rentalPeriod,
        subtotal,
        addItem,
        removeItem,
        setDuration,
        setQty,
        stockStatus,
        refreshStock,
        stockLimit,
        isOverStock,
        hasOverStock,
        stockMessage,
        setRentalPeriod,
        validateRentalPeriod,
        clearCart,
        formatCurrency,
        formatDate,
        generateWhatsAppText,
        normalizeWhatsAppNumber,
        buildWhatsAppUrl,
        rentalDays,
        unitPrice,
        itemSubtotal,
        promoDiscount,
        formatPercent,
        MIN_QTY,
        MAX_QTY,
    };
}
