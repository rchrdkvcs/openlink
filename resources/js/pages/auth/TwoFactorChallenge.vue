<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ShieldCheck } from '@lucide/vue';
import { computed, ref } from 'vue';

import AuthCard from '@/components/auth/AuthCard.vue';
import AuthIcon from '@/components/auth/AuthIcon.vue';
import AuthLink from '@/components/auth/AuthLink.vue';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import Input from '@/components/ui/Input.vue';
import { login } from '@/routes';
import { store as twoFactorLoginStore } from '@/routes/two-factor/login';

const usesRecoveryCode = ref(false);

const form = useForm({
  code: '',
  recovery_code: '',
});

const description = computed(() =>
  usesRecoveryCode.value
    ? 'Enter one of the recovery codes you saved when you turned on two-factor authentication.'
    : 'Enter the 6-digit code from your authenticator app.',
);

const submit = () => {
  form.submit(twoFactorLoginStore(), {
    onFinish: () => form.reset(),
  });
};

const toggleRecoveryCode = () => {
  usesRecoveryCode.value = !usesRecoveryCode.value;
  form.reset();
  form.clearErrors();
};
</script>

<template>
  <AuthCard title="Two-factor authentication" :description="description">
    <Head title="Two-factor authentication" />

    <template #icon>
      <AuthIcon tone="accent"><ShieldCheck /></AuthIcon>
    </template>

    <form class="grid gap-5" @submit.prevent="submit">
      <Field v-if="usesRecoveryCode" label="Recovery code" :error="form.errors.recovery_code">
        <Input
          id="recovery_code"
          v-model="form.recovery_code"
          size="lg"
          type="text"
          class="font-mono"
          required
          autofocus
          autocomplete="off"
          :aria-invalid="Boolean(form.errors.recovery_code)"
        />
      </Field>

      <Field v-else label="Authentication code" :error="form.errors.code">
        <Input
          id="code"
          v-model="form.code"
          size="lg"
          type="text"
          inputmode="numeric"
          class="h-12 text-center font-mono text-lg tracking-[0.4em]"
          placeholder="000000"
          maxlength="6"
          required
          autofocus
          autocomplete="one-time-code"
          :aria-invalid="Boolean(form.errors.code)"
        />
      </Field>

      <Button class="mt-1 w-full" size="lg" :loading="form.processing">Verify</Button>

      <button
        type="button"
        class="mx-auto rounded-sm text-[13px] text-muted underline-offset-4 transition-colors hover:text-foreground hover:underline focus-visible:ring-2 focus-visible:ring-accent/25 focus-visible:outline-none"
        @click="toggleRecoveryCode"
      >
        {{ usesRecoveryCode ? 'Use an authentication code' : 'Use a recovery code' }}
      </button>
    </form>

    <template #footer> Not your account? <AuthLink :href="login()">Back to sign in</AuthLink> </template>
  </AuthCard>
</template>
