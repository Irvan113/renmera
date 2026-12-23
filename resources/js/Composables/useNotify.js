import { reactive } from 'vue';

const toast = reactive({ type: '', text: '' });
let timer = null;

const dismissToast = () => {
    clearTimeout(timer);
    toast.type = '';
    toast.text = '';
};

/** Notifikasi melayang. Pesan gagal tetap tampil sampai ditutup. */
const notify = (type, text) => {
    dismissToast();
    toast.type = type;
    toast.text = text;
    if (type === 'success') timer = setTimeout(dismissToast, 8000);
};

export function useNotify() {
    return { toast, notify, dismissToast };
}
