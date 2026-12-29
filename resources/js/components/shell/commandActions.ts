import { router } from '@inertiajs/vue3';

import type { CommandActions } from '@/components/shell/commands';
import { displayUrl } from '@/lib/links';
import { copyToClipboard, toast, writeClipboard } from '@/lib/toast';
import { index as linksIndex } from '@/routes/links';
import { store as shortLinksStore } from '@/routes/short-links';
import { switchMethod as workspacesSwitch } from '@/routes/workspaces';
import type { RouteDefinition } from '@/wayfinder';

function visit(href: RouteDefinition<'get'>) {
  router.visit(href);
}

function switchWorkspace(workspaceId: number) {
  router.post(workspacesSwitch(workspaceId), { destination: 'dashboard' }, { preserveState: false });
}

function shorten(url: string) {
  router.post(
    shortLinksStore(),
    { destination_url: url, is_enabled: true },
    {
      preserveScroll: true,
      preserveState: true,
      onSuccess: async (page) => {
        const link = (page.flash as { createdLink?: { id: number; short_url: string } }).createdLink;
        if (!link) return;
        const copied = await writeClipboard(link.short_url);
        toast({
          title: copied ? 'Short link created and copied' : 'Short link created',
          description: displayUrl(link.short_url),
          tone: 'success',
          duration: 6000,
          action: copied
            ? { label: 'Show', run: () => visit(linksIndex({ query: { link: link.id } })) }
            : { label: 'Copy', run: () => void copyToClipboard(link.short_url) },
        });
      },
      onError: (errors) => toast({ title: Object.values(errors)[0] ?? 'Could not create link', tone: 'danger' }),
    },
  );
}

export const commandActions: CommandActions = { visit, switchWorkspace, shorten };
