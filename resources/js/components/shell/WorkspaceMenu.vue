<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Check, ChevronsUpDown, Globe2, Plus, Settings, UserPlus } from '@lucide/vue';
import { computed } from 'vue';

import Menu from '@/components/ui/Menu.vue';
import MenuItem from '@/components/ui/MenuItem.vue';
import MenuLabel from '@/components/ui/MenuLabel.vue';
import MenuSeparator from '@/components/ui/MenuSeparator.vue';
import WorkspaceAvatar from '@/components/WorkspaceAvatar.vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { useShell } from '@/composables/useShell';
import { index as analyticsIndex } from '@/routes/analytics';
import { index as destinationIssuesIndex } from '@/routes/destination-issues';
import { index as domainsIndex } from '@/routes/domains';
import { index as linksIndex } from '@/routes/links';
import { index as membersIndex } from '@/routes/members';
import { index as qrCodesIndex } from '@/routes/qr-codes';
import {
  index as settingsIndex,
  webhooks as settingsWebhooks,
  workspace as settingsWorkspace,
} from '@/routes/settings';
import { index as utmTemplatesIndex } from '@/routes/utm-templates';
import { switchMethod as workspacesSwitch } from '@/routes/workspaces';

const emit = defineEmits<{ create: [] }>();

const { workspace, workspaces, canManage } = useShell();
const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();

const switchDestination = computed(() => {
  if (isCurrentUrl(settingsIndex())) return 'settings.index';

  const sections = [
    { href: destinationIssuesIndex(), destination: 'dashboard' },
    { href: linksIndex(), destination: 'links.index' },
    { href: qrCodesIndex(), destination: 'qr-codes.index' },
    { href: utmTemplatesIndex(), destination: 'utm-templates.index' },
    { href: analyticsIndex(), destination: 'analytics.index' },
    { href: domainsIndex(), destination: 'domains.index' },
    { href: membersIndex(), destination: 'members.index' },
    { href: settingsWorkspace(), destination: 'settings.workspace' },
    { href: settingsWebhooks(), destination: 'settings.webhooks' },
  ];

  return sections.find(({ href }) => isCurrentOrParentUrl(href))?.destination ?? 'dashboard';
});

function switchTo(id: number) {
  if (id === workspace.value?.id) return;
  router.post(workspacesSwitch(id), { destination: switchDestination.value }, { preserveState: false });
}
</script>

<template>
  <Menu align="start" width="w-64">
    <template #trigger>
      <button
        type="button"
        :aria-label="workspace?.name ?? 'Openlink'"
        :title="workspace?.name ?? 'Openlink'"
        class="group flex h-10 w-full items-center gap-2.5 rounded-lg px-2 text-left transition-colors duration-150 group-data-[collapsible=icon]:h-8 group-data-[collapsible=icon]:w-8 group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:p-0 hover:bg-elevated/70 focus-visible:ring-2 focus-visible:ring-accent/40 focus-visible:outline-none data-[state=open]:bg-elevated/70"
      >
        <WorkspaceAvatar :name="workspace?.name" :icon="workspace?.icon" />
        <span
          class="min-w-0 flex-1 truncate text-sm font-semibold tracking-[-0.01em] group-data-[collapsible=icon]:hidden"
          >{{ workspace?.name ?? 'Openlink' }}</span
        >
        <ChevronsUpDown
          class="h-3.5 w-3.5 shrink-0 text-faint transition-colors group-hover:text-muted group-data-[collapsible=icon]:hidden"
        />
      </button>
    </template>

    <MenuLabel>Workspaces</MenuLabel>
    <MenuItem v-for="item in workspaces" :key="item.id" @select="switchTo(item.id)">
      <span class="flex items-center gap-2.5">
        <WorkspaceAvatar :name="item.name" :icon="item.icon" size="sm" />
        <span class="min-w-0 flex-1 truncate" :class="item.id === workspace?.id ? 'font-medium' : ''">{{
          item.name
        }}</span>
        <Check v-if="item.id === workspace?.id" class="h-3.5 w-3.5 shrink-0 text-accent" />
      </span>
    </MenuItem>
    <MenuItem :icon="Plus" @select="emit('create')">New workspace</MenuItem>
    <template v-if="canManage">
      <MenuSeparator />
      <MenuItem :icon="Settings" @select="router.visit(settingsWorkspace())">Workspace settings</MenuItem>
      <MenuItem :icon="Globe2" @select="router.visit(domainsIndex())">Domains</MenuItem>
      <MenuItem :icon="UserPlus" @select="router.visit(membersIndex())">Members &amp; invites</MenuItem>
    </template>
  </Menu>
</template>
