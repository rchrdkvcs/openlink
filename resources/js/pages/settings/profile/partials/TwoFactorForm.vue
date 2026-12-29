<script setup lang="ts">
import { useForm, useHttp } from '@inertiajs/vue3';
import { Copy, ExternalLink } from '@lucide/vue';
import { ref } from 'vue';

import PasswordConfirmation from '@/components/auth/PasswordConfirmation.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Input from '@/components/ui/Input.vue';
import SettingsGroup from '@/components/ui/SettingsGroup.vue';
import SettingsRow from '@/components/ui/SettingsRow.vue';
import { confirmAction } from '@/lib/confirm';
import { copyToClipboard, toast, writeClipboard } from '@/lib/toast';
import {
  confirm as twoFactorConfirm,
  disable as twoFactorDisable,
  enable as twoFactorEnable,
  qrCode as twoFactorQrCode,
  recoveryCodes as twoFactorRecoveryCodes,
  regenerateRecoveryCodes as twoFactorRegenerateRecoveryCodes,
  secretKey as twoFactorSecretKey,
} from '@/routes/two-factor';

defineProps<{
  twoFactor: {
    enabled: boolean;
    requiresPassword: boolean;
  };
}>();

const passwordConfirmation = ref<InstanceType<typeof PasswordConfirmation> | null>(null);
const setup = ref<{ qrCode: string; url: string; secretKey: string } | null>(null);
const recoveryCodes = ref<string[] | null>(null);
const busy = ref(false);

const action = useHttp({});
const qrCodeRequest = useHttp<Record<string, never>, { svg: string; url: string }>({});
const secretKeyRequest = useHttp<Record<string, never>, { secretKey: string }>({});
const recoveryCodesRequest = useHttp<Record<string, never>, string[]>({});
const confirmForm = useForm({ code: '' });
const disableForm = useForm({});

async function protectedAction(run: () => Promise<unknown>) {
  if (busy.value) return;
  busy.value = true;

  try {
    if (await passwordConfirmation.value?.ensureConfirmed()) await run();
  } catch {
    toast({ title: 'Something went wrong', description: 'Try again in a moment.', tone: 'danger' });
  } finally {
    busy.value = false;
  }
}

function startSetup() {
  return protectedAction(async () => {
    await action.submit(twoFactorEnable());
    const [{ svg, url }, { secretKey }] = await Promise.all([
      qrCodeRequest.submit(twoFactorQrCode()),
      secretKeyRequest.submit(twoFactorSecretKey()),
    ]);
    setup.value = { qrCode: `data:image/svg+xml;utf8,${encodeURIComponent(svg)}`, url, secretKey };
  });
}

async function loadRecoveryCodes() {
  recoveryCodes.value = await recoveryCodesRequest.submit(twoFactorRecoveryCodes());
}

function finishSetup() {
  confirmForm.submit(twoFactorConfirm(), {
    errorBag: 'confirmTwoFactorAuthentication',
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      confirmForm.reset();
      setup.value = null;
      toast({ title: 'Two-factor authentication enabled', tone: 'success' });
      void protectedAction(loadRecoveryCodes);
    },
  });
}

async function regenerateRecoveryCodes() {
  const confirmed = await confirmAction({
    title: 'Generate new recovery codes?',
    message: 'Your current recovery codes stop working immediately.',
    confirmLabel: 'Generate codes',
  });
  if (!confirmed) return;

  await protectedAction(async () => {
    await action.submit(twoFactorRegenerateRecoveryCodes());
    await loadRecoveryCodes();
  });
}

async function copyRecoveryCodes() {
  const copied = await writeClipboard((recoveryCodes.value ?? []).join('\n'));
  toast(
    copied
      ? { title: 'Recovery codes copied', tone: 'success' }
      : { title: 'Copy blocked by the browser', tone: 'danger' },
  );
}

async function turnOff() {
  const confirmed = await confirmAction({
    title: 'Turn off two-factor authentication?',
    message: 'Signing in will no longer require a code from your authenticator app.',
    confirmLabel: 'Turn off',
    destructive: true,
  });
  if (!confirmed) return;

  await protectedAction(async () => {
    disableForm.submit(twoFactorDisable(), {
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => {
        recoveryCodes.value = null;
        toast({ title: 'Two-factor authentication turned off', tone: 'success' });
      },
    });
  });
}
</script>

<template>
  <SettingsGroup title="Two-factor authentication">
    <SettingsRow
      label="Authenticator app"
      :description="
        twoFactor.enabled
          ? 'A code from your authenticator app is required when you sign in.'
          : 'Require a one-time code from an authenticator app when you sign in.'
      "
    >
      <div class="flex items-center gap-3 sm:justify-end">
        <template v-if="twoFactor.enabled">
          <Badge variant="success" dot>On</Badge>
          <Button variant="secondary" size="sm" type="button" :loading="disableForm.processing" @click="turnOff">
            Turn off
          </Button>
        </template>
        <Badge v-else-if="setup" variant="warning" dot>Setup in progress</Badge>
        <Button v-else variant="secondary" size="sm" type="button" :loading="busy" @click="startSetup">Set up</Button>
      </div>
    </SettingsRow>

    <div v-if="!twoFactor.enabled && setup" class="space-y-5 px-4 py-4 sm:px-5">
      <div>
        <p class="text-sm font-medium text-foreground">1. Add Openlink to your authenticator app</p>
        <p class="mt-0.5 text-[13px] text-muted">Scan the QR code, or enter the setup key manually.</p>
        <img :src="setup.qrCode" alt="Two-factor setup QR code" class="mt-3 h-48 w-48 rounded-lg bg-white p-3" />
        <div class="mt-3 flex items-center gap-2">
          <code
            class="min-w-0 flex-1 truncate rounded-lg border bg-background px-3 py-2 font-mono text-[13px] tracking-wider text-foreground"
            >{{ setup.secretKey }}</code
          >
          <Button
            variant="secondary"
            type="button"
            aria-label="Copy setup key"
            @click="copyToClipboard(setup.secretKey, 'Setup key copied')"
          >
            <Copy class="h-4 w-4" /> Copy
          </Button>
        </div>
        <a
          :href="setup.url"
          class="mt-2 inline-flex items-center gap-1.5 rounded-md text-[13px] font-medium text-accent underline-offset-4 hover:underline focus-visible:ring-2 focus-visible:ring-accent/40 focus-visible:outline-none"
        >
          <ExternalLink class="h-3.5 w-3.5" /> Open in authenticator app
        </a>
      </div>

      <form @submit.prevent="finishSetup">
        <p class="text-sm font-medium text-foreground">2. Enter the 6-digit code</p>
        <p class="mt-0.5 text-[13px] text-muted">Confirm the app is set up correctly.</p>
        <div class="mt-3 flex items-start gap-2">
          <div class="w-40">
            <Input
              id="two_factor_code"
              v-model="confirmForm.code"
              inputmode="numeric"
              autocomplete="one-time-code"
              placeholder="123456"
              aria-label="Authentication code"
              class="font-mono tracking-widest"
            />
          </div>
          <Button :loading="confirmForm.processing" :disabled="!confirmForm.code.trim()">Turn on</Button>
        </div>
        <p v-if="confirmForm.errors.code" class="mt-1.5 text-xs text-danger">{{ confirmForm.errors.code }}</p>
      </form>
    </div>

    <template v-if="twoFactor.enabled">
      <SettingsRow
        label="Recovery codes"
        description="Each code signs you in once if you lose access to your authenticator app."
      >
        <div class="flex items-center gap-2 sm:justify-end">
          <Button
            v-if="recoveryCodes === null"
            variant="secondary"
            size="sm"
            type="button"
            :loading="busy"
            @click="protectedAction(loadRecoveryCodes)"
          >
            Show codes
          </Button>
          <template v-else>
            <Button variant="secondary" size="sm" type="button" :loading="busy" @click="regenerateRecoveryCodes">
              Generate new codes
            </Button>
            <Button variant="secondary" size="sm" type="button" @click="recoveryCodes = null">Hide</Button>
          </template>
        </div>
      </SettingsRow>

      <div v-if="recoveryCodes" class="px-4 py-4 sm:px-5">
        <template v-if="recoveryCodes.length">
          <p class="text-[13px] text-muted">Store these codes in a password manager.</p>
          <ul
            class="mt-3 grid gap-x-6 gap-y-1.5 rounded-lg border bg-background px-3 py-3 font-mono text-[13px] text-foreground sm:grid-cols-2"
          >
            <li v-for="code in recoveryCodes" :key="code">{{ code }}</li>
          </ul>
          <Button class="mt-3" variant="secondary" size="sm" type="button" @click="copyRecoveryCodes">
            <Copy class="h-4 w-4" /> Copy codes
          </Button>
        </template>
        <p v-else class="text-[13px] text-muted">You have no recovery codes yet. Generate new codes to get some.</p>
      </div>
    </template>
  </SettingsGroup>

  <PasswordConfirmation ref="passwordConfirmation" :required="twoFactor.requiresPassword" />
</template>
