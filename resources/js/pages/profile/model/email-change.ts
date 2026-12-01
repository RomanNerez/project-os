import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

type PendingEmailAction = 'resend' | 'cancel';

export function useEmailChange() {
    const form = useForm({
        email: '',
        current_password: '',
    });

    const pendingAction = ref<PendingEmailAction | null>(null);

    function submit(): void {
        form.put(route('profile.email.update'), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
            onError: () => form.reset('current_password'),
        });
    }

    function resend(): void {
        pendingAction.value = 'resend';
        router.post(route('profile.email.resend'), {}, {
            preserveScroll: true,
            onFinish: () => (pendingAction.value = null),
        });
    }

    function cancel(): void {
        pendingAction.value = 'cancel';
        router.delete(route('profile.email.cancel'), {
            preserveScroll: true,
            onFinish: () => (pendingAction.value = null),
        });
    }

    return { form, submit, resend, cancel, pendingAction };
}
