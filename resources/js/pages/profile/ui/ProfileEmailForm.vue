<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { FormPassword, FormText } from '@/shared/ui';
import { useEmailChange } from '../model/email-change';

defineProps<{
    email: string;
    pendingEmail: string | null;
}>();

const page = usePage();
const { form, submit, resend, cancel, pendingAction } = useEmailChange();
</script>

<template>
    <div class="flex max-w-md flex-col gap-6">
        <Message v-if="page.flash.status" severity="success" :closable="false">
            {{ page.flash.status }}
        </Message>
        <Message v-if="page.flash.error" severity="error" :closable="false">
            {{ page.flash.error }}
        </Message>

        <div class="flex flex-col gap-1">
            <span class="text-sm text-[var(--p-text-muted-color)]">Поточний email</span>
            <span class="font-medium">{{ email }}</span>
        </div>

        <Message v-if="pendingEmail" severity="info" :closable="false">
            <div class="flex flex-col gap-3">
                <span>
                    Ми надіслали лист на <strong>{{ pendingEmail }}</strong>. Перейдіть за посиланням у ньому,
                    щоб підтвердити новий email. До підтвердження діє поточна адреса.
                </span>
                <div class="flex flex-wrap gap-2">
                    <Button
                        label="Надіслати ще раз"
                        icon="pi pi-send"
                        size="small"
                        :loading="pendingAction === 'resend'"
                        :disabled="pendingAction !== null"
                        @click="resend"
                    />
                    <Button
                        label="Скасувати"
                        icon="pi pi-times"
                        size="small"
                        severity="secondary"
                        outlined
                        :loading="pendingAction === 'cancel'"
                        :disabled="pendingAction !== null"
                        @click="cancel"
                    />
                </div>
            </div>
        </Message>

        <form class="flex flex-col gap-4" @submit.prevent="submit">
            <FormText
                v-model="form.email"
                name="email"
                type="email"
                label="Новий email"
                placeholder="name@example.com"
                :message="form.errors.email"
            />
            <FormPassword
                v-model="form.current_password"
                name="current_password"
                label="Поточний пароль"
                placeholder="••••••••"
                :message="form.errors.current_password"
            />

            <div>
                <Button type="submit" label="Змінити email" icon="pi pi-envelope" :loading="form.processing" />
            </div>
        </form>
    </div>
</template>
