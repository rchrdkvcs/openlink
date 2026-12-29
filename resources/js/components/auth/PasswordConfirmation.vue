<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { ref } from 'vue';

import Button from '@/components/ui/Button.vue';
import Dialog from '@/components/ui/Dialog.vue';
import Field from '@/components/ui/Field.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import { confirmation } from '@/routes/password';
import { store as confirmStore } from '@/routes/password/confirm';

const props = defineProps<{ required: boolean }>();

const open = ref(false);
const failed = ref(false);
const status = useHttp<Record<string, never>, { confirmed: boolean }>({});
const form = useHttp({ password: '' });

let resolvePending: ((confirmed: boolean) => void) | null = null;

async function ensureConfirmed(): Promise<boolean> {
  if (!props.required) return true;

  const { confirmed } = await status.submit(confirmation());
  if (confirmed) return true;

  settle(false);
  form.reset();
  form.clearErrors();
  failed.value = false;
  open.value = true;

  return new Promise((resolve) => (resolvePending = resolve));
}

function settle(confirmed: boolean) {
  open.value = false;
  form.reset();
  resolvePending?.(confirmed);
  resolvePending = null;
}

async function submit() {
  failed.value = false;

  try {
    await form.submit(confirmStore(), { onSuccess: () => settle(true) });
  } catch {
    failed.value = true;
  }
}

defineExpose({ ensureConfirmed });
</script>

<template>
  <Dialog
    :open="open"
    size="sm"
    title="Confirm your password"
    description="Enter your password to change how your account is protected."
    @update:open="!$event && settle(false)"
  >
    <form class="px-5 pt-4 pb-5" @submit.prevent="submit">
      <Field
        label="Password"
        :error="failed ? 'Couldn’t check your password. Wait a minute and try again.' : form.errors.password"
      >
        <PasswordInput
          id="confirm_password"
          v-model="form.password"
          autocomplete="current-password"
          autofocus
          :aria-invalid="failed || Boolean(form.errors.password)"
        />
      </Field>
      <div class="mt-5 flex justify-end gap-2">
        <Button variant="secondary" type="button" @click="settle(false)">Cancel</Button>
        <Button :loading="form.processing" :disabled="!form.password">Confirm</Button>
      </div>
    </form>
  </Dialog>
</template>
