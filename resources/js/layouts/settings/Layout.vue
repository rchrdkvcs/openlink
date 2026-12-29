<script setup lang="ts">
import { type InertiaLinkProps, Link } from '@inertiajs/vue3';
import {
  Activity,
  Building2,
  Globe2,
  KeyRound,
  Mail,
  Link as LinkIcon,
  Server,
  ShieldCheck,
  TriangleAlert,
  User,
  Users,
  Webhook,
} from '@lucide/vue';
import { computed } from 'vue';

import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { useShell } from '@/composables/useShell';
import { index as domainsIndex } from '@/routes/domains';
import { index as membersIndex } from '@/routes/members';
import { edit as profileEdit } from '@/routes/profile';
import {
  diagnostics as settingsDiagnostics,
  index as settingsIndex,
  summaries as settingsSummaries,
  webhooks as settingsWebhooks,
  workspace as settingsWorkspace,
} from '@/routes/settings';

const { user, canManage, query } = useShell();
const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();

type NavItem = { label: string; href: NonNullable<InertiaLinkProps['href']>; icon: unknown; active: boolean };

const accountTab = computed(() => (isCurrentUrl(profileEdit()) ? (query.value.get('tab') ?? 'profile') : null));

const groups = computed(() => {
  const result: { label: string; items: NavItem[] }[] = [];

  if (canManage.value) {
    result.push({
      label: 'Workspace',
      items: [
        {
          label: 'General',
          href: settingsWorkspace(),
          icon: Building2,
          active: isCurrentUrl(settingsWorkspace()),
        },
        { label: 'Domains', href: domainsIndex(), icon: Globe2, active: isCurrentOrParentUrl(domainsIndex()) },
        { label: 'Members', href: membersIndex(), icon: Users, active: isCurrentOrParentUrl(membersIndex()) },
        {
          label: 'Webhooks',
          href: settingsWebhooks(),
          icon: Webhook,
          active: isCurrentUrl(settingsWebhooks()),
        },
        {
          label: 'Weekly summary',
          href: settingsSummaries(),
          icon: Mail,
          active: isCurrentUrl(settingsSummaries()),
        },
      ],
    });
  }

  result.push({
    label: 'Account',
    items: [
      {
        label: 'Profile',
        href: profileEdit({ query: { tab: 'profile' } }),
        icon: User,
        active: accountTab.value === 'profile',
      },
      {
        label: 'Sign-in methods',
        href: profileEdit({ query: { tab: 'connected-identities' } }),
        icon: LinkIcon,
        active: accountTab.value === 'connected-identities',
      },
      {
        label: 'Security',
        href: profileEdit({ query: { tab: 'security' } }),
        icon: ShieldCheck,
        active: accountTab.value === 'security',
      },
      {
        label: 'API tokens',
        href: profileEdit({ query: { tab: 'api-tokens' } }),
        icon: KeyRound,
        active: accountTab.value === 'api-tokens',
      },
      {
        label: 'Delete account',
        href: profileEdit({ query: { tab: 'danger-zone' } }),
        icon: TriangleAlert,
        active: accountTab.value === 'danger-zone',
      },
    ],
  });

  if (user.value.is_instance_admin) {
    result.push({
      label: 'Instance',
      items: [
        {
          label: 'Instance settings',
          href: settingsIndex(),
          icon: Server,
          active: isCurrentUrl(settingsIndex()),
        },
        {
          label: 'Diagnostics',
          href: settingsDiagnostics(),
          icon: Activity,
          active: isCurrentUrl(settingsDiagnostics()),
        },
      ],
    });
  }

  return result;
});
</script>

<template>
  <div class="flex flex-col gap-8 px-4 py-6 sm:px-6 lg:h-full lg:flex-row lg:gap-2 lg:p-0">
    <nav
      class="shrink-0 lg:w-60 lg:overflow-y-auto lg:overscroll-contain lg:rounded-xl lg:border lg:bg-canvas lg:px-3 lg:py-6"
      aria-label="Settings"
    >
      <p class="mb-4 hidden px-2 text-[22px] font-semibold tracking-[-0.015em] lg:block">Settings</p>
      <div class="flex gap-6 overflow-x-auto pb-1 lg:block lg:space-y-6 lg:overflow-visible lg:pb-0">
        <div v-for="group in groups" :key="group.label" class="shrink-0">
          <p class="mb-1 truncate px-2 text-xs font-medium text-faint">{{ group.label }}</p>
          <div class="flex gap-px lg:block lg:space-y-px">
            <Link
              v-for="item in group.items"
              :key="item.label"
              :href="item.href"
              prefetch
              :aria-current="item.active ? 'page' : undefined"
              class="group flex h-8 shrink-0 items-center gap-2.5 rounded-lg px-2 text-[13px] font-medium whitespace-nowrap transition-colors duration-100 focus-visible:ring-2 focus-visible:ring-accent/40 focus-visible:outline-none"
              :class="
                item.active ? 'bg-elevated text-foreground' : 'text-muted hover:bg-elevated/50 hover:text-foreground'
              "
            >
              <component
                :is="item.icon"
                class="h-4 w-4 shrink-0"
                :class="item.active ? 'text-foreground' : 'text-faint group-hover:text-muted'"
              />
              {{ item.label }}
            </Link>
          </div>
        </div>
      </div>
    </nav>

    <div
      scroll-region
      class="min-w-0 flex-1 [scrollbar-gutter:stable] lg:overflow-y-auto lg:overscroll-contain lg:rounded-xl lg:border lg:bg-canvas lg:px-8 lg:py-8"
    >
      <slot />
    </div>
  </div>
</template>
