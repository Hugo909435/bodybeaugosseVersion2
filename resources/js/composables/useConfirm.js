import { ref, reactive } from 'vue';

const state = reactive({
    open: false,
    title: '',
    message: '',
    confirmText: 'Confirmer',
    confirmColor: '#FF4444',
});

let resolveFn = null;

export function useConfirm() {
    function openConfirm(title, message, confirmText = 'Confirmer', confirmColor = '#FF4444') {
        state.open = true;
        state.title = title;
        state.message = message;
        state.confirmText = confirmText;
        state.confirmColor = confirmColor;
        return new Promise((resolve) => {
            resolveFn = resolve;
        });
    }

    function doConfirm() {
        state.open = false;
        resolveFn?.(true);
        resolveFn = null;
    }

    function doCancel() {
        state.open = false;
        resolveFn?.(false);
        resolveFn = null;
    }

    return { state, openConfirm, doConfirm, doCancel };
}
