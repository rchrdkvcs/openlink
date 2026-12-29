<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { BarChart3, Home, LayoutList, Link2, Megaphone, QrCode, Search, TriangleAlert } from '@lucide/vue';
import { computed, onMounted, onUnmounted } from 'vue';

import SidebarFolders from '@/components/shell/SidebarFolders.vue';
import SidebarItem from '@/components/shell/SidebarItem.vue';
import UserMenu from '@/components/shell/UserMenu.vue';
import WorkspaceMenu from '@/components/shell/WorkspaceMenu.vue';
import Kbd from '@/components/ui/Kbd.vue';
import {
  SidebarContent,
  SidebarFooter,
  SidebarHeader,
  SidebarMenu,
  SidebarTrigger,
  useSidebar,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { isMac, useShell } from '@/composables/useShell';
import { dashboard } from '@/routes';
import { index as analyticsIndex } from '@/routes/analytics';
import { index as destinationIssuesIndex } from '@/routes/destination-issues';
import { index as linkPagesIndex } from '@/routes/link-pages';
import { index as linksIndex } from '@/routes/links';
import { index as qrCodesIndex } from '@/routes/qr-codes';
import { index as utmTemplatesIndex } from '@/routes/utm-templates';

const emit = defineEmits<{ search: []; createWorkspace: [] }>();

const { setOpenMobile } = useSidebar();
let removeNavigateListener: (() => void) | undefined;
onMounted(() => {
  removeNavigateListener = router.on('navigate', () => setOpenMobile(false));
});
onUnmounted(() => removeNavigateListener?.());

function search() {
  setOpenMobile(false);
  emit('search');
}

function createWorkspace() {
  setOpenMobile(false);
  emit('createWorkspace');
}

const { navigation, query, canManage } = useShell();
const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();

const allLinksActive = computed(
  () => isCurrentUrl(linksIndex()) && !query.value.get('folder') && query.value.get('status') !== 'archived',
);

const modifier = isMac() ? '⌘' : 'Ctrl';
</script>

<template>
  <div class="flex h-full flex-col">
    <SidebarHeader class="gap-2 px-3 pt-3">
      <div class="flex items-center gap-1 group-data-[collapsible=icon]:flex-col">
        <div class="min-w-0 flex-1 group-data-[collapsible=icon]:flex-none">
          <WorkspaceMenu @create="createWorkspace" />
        </div>
        <SidebarTrigger class="shrink-0" />
      </div>

      <button
        type="button"
        class="flex h-8 w-full items-center gap-2 rounded-lg bg-elevated/60 pr-1.5 pl-2.5 text-left text-[13px] text-faint transition-colors group-data-[collapsible=icon]:w-8 group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:p-0 hover:bg-elevated hover:text-muted focus-visible:ring-2 focus-visible:ring-accent/40 focus-visible:outline-none"
        aria-label="Search or paste a URL"
        title="Search or paste a URL"
        @click="search"
      >
        <Search class="h-3.5 w-3.5 shrink-0" />
        <span class="min-w-0 flex-1 truncate group-data-[collapsible=icon]:hidden">Search or paste a URL</span>
        <Kbd class="group-data-[collapsible=icon]:hidden">{{ modifier }} K</Kbd>
      </button>
    </SidebarHeader>

    <SidebarContent class="gap-0">
      <nav class="mt-4 min-h-0 flex-1 px-3 pb-3" aria-label="Main">
        <SidebarMenu class="gap-px">
          <SidebarItem :href="dashboard()" :icon="Home" label="Home" :active="isCurrentUrl(dashboard())" />
          <SidebarItem
            :href="linksIndex()"
            :icon="Link2"
            label="Links"
            :count="navigation?.links_count ?? null"
            :active="allLinksActive"
          />
          <SidebarItem
            v-if="navigation?.destination_issues_count"
            :href="destinationIssuesIndex()"
            :icon="TriangleAlert"
            label="Issues"
            :count="navigation.destination_issues_count"
            :active="isCurrentUrl(destinationIssuesIndex())"
          />
          <SidebarItem
            :href="qrCodesIndex()"
            :icon="QrCode"
            label="QR codes"
            :active="isCurrentOrParentUrl(qrCodesIndex())"
          />
          <SidebarItem
            :href="linkPagesIndex()"
            :icon="LayoutList"
            label="Link pages"
            :active="isCurrentOrParentUrl(linkPagesIndex())"
          />
          <SidebarItem
            v-if="canManage"
            :href="utmTemplatesIndex()"
            :icon="Megaphone"
            label="UTM templates"
            :active="isCurrentOrParentUrl(utmTemplatesIndex())"
          />
          <SidebarItem
            :href="analyticsIndex()"
            :icon="BarChart3"
            label="Analytics"
            :active="isCurrentOrParentUrl(analyticsIndex())"
          />
        </SidebarMenu>

        <SidebarFolders v-if="navigation" class="mt-5" />
      </nav>
    </SidebarContent>

    <SidebarFooter class="px-3 pt-2 pb-3">
      <UserMenu />
    </SidebarFooter>
  </div>
</template>
