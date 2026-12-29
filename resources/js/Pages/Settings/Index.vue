<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Lock } from '@lucide/vue';
import { computed } from 'vue';

import SettingsPage from '@/Components/Settings/SettingsPage.vue';
import EmptyState from '@/Components/ui/EmptyState.vue';
import Input from '@/Components/ui/Input.vue';
import SaveBar from '@/Components/ui/SaveBar.vue';
import SegmentedControl from '@/Components/ui/SegmentedControl.vue';
import SettingsGroup from '@/Components/ui/SettingsGroup.vue';
import SettingsRow from '@/Components/ui/SettingsRow.vue';
import StepperInput from '@/Components/ui/StepperInput.vue';
import Switch from '@/Components/ui/Switch.vue';
import { settingsLayout } from '@/Layouts/settingsLayout';
import { domainEdge } from '@/lib/domains';
import { useShell } from '@/lib/shell';
import { toast } from '@/lib/toast';
import { update as instanceSettingsUpdate } from '@/routes/instance-settings';

import { instanceSettingsFields, registrationDescription, registrationModes, retentionHint } from './instanceSettings';
import type { UpdateStatus } from './instanceUpdates';
import ShortLinkRulesGroup from './ShortLinkRulesGroup.vue';
import UnavailablePageGroup from './UnavailablePageGroup.vue';
import UpdatesGroup from './UpdatesGroup.vue';

defineOptions({ layout: settingsLayout });

const props = defineProps<{
  settings: Record<string, any>;
  updateStatus: UpdateStatus | null;
  managedDnsTarget?: string | null;
}>();

const { domainEdge: edgeMode } = useShell();
const dnsTargetIsManaged = computed(() => domainEdge(edgeMode.value).managesDnsTarget);

const isInstanceAdmin = computed(() => Object.keys(props.settings).length > 0);

const settingsForm = useForm(instanceSettingsFields(props.settings));

function updateSettings() {
  settingsForm.submit(instanceSettingsUpdate(), {
    preserveScroll: true,
    onSuccess: () => {
      settingsForm.defaults();
      toast({ title: 'Instance settings saved', tone: 'success' });
    },
  });
}

function discardChanges() {
  settingsForm.reset();
  settingsForm.clearErrors();
}
</script>

<template>
  <Head title="Instance settings" />

  <SettingsPage title="Instance settings" description="Behaviour for everyone on this Openlink installation.">
    <SettingsGroup v-if="!isInstanceAdmin">
      <EmptyState
        title="Reserved for instance administrators"
        description="Only an instance administrator can view and change these settings. Workspace options live in workspace settings."
      >
        <template #icon><Lock class="h-5 w-5" /></template>
      </EmptyState>
    </SettingsGroup>

    <template v-else>
      <UpdatesGroup :update-status="updateStatus" />

      <form class="space-y-8" @submit.prevent="updateSettings">
        <SettingsGroup title="Access">
          <SettingsRow
            label="Registration"
            :description="registrationDescription(settingsForm.registration_mode)"
            :error="settingsForm.errors.registration_mode"
            stacked
          >
            <SegmentedControl
              v-model="settingsForm.registration_mode"
              :options="registrationModes"
              label="Registration"
              class="w-full sm:w-auto"
            />
          </SettingsRow>
          <SettingsRow
            label="Require email verification"
            description="Unverified users cannot use the dashboard or API. Needs a working mail server."
            :error="settingsForm.errors.require_email_verification"
          >
            <div class="flex sm:justify-end">
              <Switch v-model="settingsForm.require_email_verification" aria-label="Require email verification" />
            </div>
          </SettingsRow>
        </SettingsGroup>

        <SettingsGroup title="Domains and DNS">
          <SettingsRow
            label="Default domain"
            description="Available to every workspace without DNS setup."
            for="default-domain"
            :error="settingsForm.errors.default_domain"
          >
            <Input id="default-domain" v-model="settingsForm.default_domain" placeholder="localhost" />
          </SettingsRow>
          <SettingsRow
            v-if="dnsTargetIsManaged"
            label="DNS target"
            description="Managed by Cloudflare: workspace domains point to the fallback origin of your Cloudflare zone."
          >
            <p
              class="truncate rounded-lg border bg-elevated/60 px-3 py-2 font-mono text-[13px] text-foreground"
              :title="managedDnsTarget ?? undefined"
            >
              {{ managedDnsTarget || 'Not available' }}
            </p>
          </SettingsRow>
          <SettingsRow
            v-else
            label="DNS target"
            description="Where workspace domains should point. Empty uses the default domain."
            for="dns-target"
            :error="settingsForm.errors.dns_target"
          >
            <Input id="dns-target" v-model="settingsForm.dns_target" placeholder="203.0.113.10 or app.example.com" />
          </SettingsRow>
        </SettingsGroup>

        <ShortLinkRulesGroup :form="settingsForm" />

        <SettingsGroup title="Analytics">
          <SettingsRow
            label="Retention in days"
            :description="retentionHint(settingsForm.analytics_retention_days)"
            :error="settingsForm.errors.analytics_retention_days"
          >
            <div class="sm:ml-auto sm:w-40">
              <StepperInput v-model="settingsForm.analytics_retention_days" :step="30" :min="30" />
            </div>
          </SettingsRow>
        </SettingsGroup>

        <UnavailablePageGroup :form="settingsForm" />

        <SaveBar
          :dirty="settingsForm.isDirty"
          :processing="settingsForm.processing"
          :has-errors="settingsForm.hasErrors"
          @discard="discardChanges"
          @save="updateSettings"
        />
      </form>
    </template>
  </SettingsPage>
</template>
