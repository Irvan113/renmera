import { reactive } from 'vue';

const confirmState = reactive({ isOpen: false, title: '', message: '', confirmLabel: '' });
let resolver = null;

/** Tutup jendela dan kembalikan jawaban pengguna. */
const settleConfirm = (answer) => {
    confirmState.isOpen = false;
    resolver?.(answer);
    resolver = null;
};

/** Satu jendela konfirmasi untuk semua aksi yang sulit dibatalkan. */
const confirmAction = (title, { message = '', confirmLabel = 'Ya, Lanjutkan' } = {}) => {
    settleConfirm(false);
    Object.assign(confirmState, { isOpen: true, title, message, confirmLabel });

    return new Promise((resolve) => {
        resolver = resolve;
    });
};

export function useConfirm() {
    return { confirmState, confirmAction, settleConfirm };
}
