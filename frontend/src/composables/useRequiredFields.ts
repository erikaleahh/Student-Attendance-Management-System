import { ref } from 'vue';

export function useRequiredFields(
    form: Record<string, any>,
    required: Record<string, string>,
) {
    const missing = ref<string[]>([]);
    const message = ref('');

    const check = () => {
        missing.value = Object.keys(required).filter((k) => {
            const v = form[k];
            return v === null || v === undefined || String(v).trim() === '';
        });
        message.value = missing.value.length
            ? 'Please fill in: ' + missing.value.map((k) => required[k]).join(', ')
            : '';
        return !missing.value.length;
    };

    const err = (field: string, serverError?: string | string[]) => {
        if (serverError) return serverError;
        const v = form[field];
        const empty = v === null || v === undefined || String(v).trim() === '';
        return missing.value.includes(field) && empty ? `${required[field]} is required.` : undefined;
    };

    const reset = () => {
        missing.value = [];
        message.value = '';
    };

    return { message, check, err, reset };
}
