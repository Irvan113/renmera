import { onMounted, onUnmounted } from 'vue';

/** Tutup jendela dengan tombol Esc. */
export function useEscape(close) {
    const onKeydown = (event) => {
        if (event.key === 'Escape') close();
    };

    onMounted(() => window.addEventListener('keydown', onKeydown));
    onUnmounted(() => window.removeEventListener('keydown', onKeydown));
}
