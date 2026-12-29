<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { LockKeyhole } from '@lucide/vue';

import AuthCard from '@/components/auth/AuthCard.vue';
import AuthIcon from '@/components/auth/AuthIcon.vue';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import { store as passwordConfirmStore } from '@/routes/password/confirm';

const form = useForm({
  password: '',
});

const submit = () => {
  form.submit(passwordConfirmStore(), {
    onFinish: () => {
      form.reset();
    },
  });
};
</script>

<template>
  <AuthCard title="Confirm your password" description="This is a secure area. Confirm your password to continue.">
    <Head title="Confirm your password" />

    <template #icon>
      <AuthIcon><LockKeyhole /></AuthIcon>
    </template>

    <form class="grid gap-5" @submit.prevent="submit">
      <Field label="Password" :error="form.errors.password">
        <PasswordInput
          id="password"
          v-model="form.password"
          size="lg"
          required
          autofocus
          autocomplete="current-password"
          :aria-invalid="Boolean(form.errors.password)"
        />
      </Field>

      <Button class="mt-1 w-full" size="lg" :loading="form.processing">Confirm</Button>
    </form>
  </AuthCard>
</template>
