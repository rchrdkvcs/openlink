import {
  BarChart3,
  Building2,
  Folder,
  Globe2,
  Home,
  KeyRound,
  LayoutList,
  Link2,
  Megaphone,
  QrCode,
  Server,
  ShieldCheck,
  User,
  Users,
} from '@lucide/vue';
import type { Component } from 'vue';

import { linkCountLabel } from '@/Components/Shell/folders';
import { dashboard } from '@/routes';
import { index as analyticsIndex } from '@/routes/analytics';
import { index as domainsIndex } from '@/routes/domains';
import { index as linkPagesIndex } from '@/routes/link-pages';
import { index as linksIndex } from '@/routes/links';
import { index as membersIndex } from '@/routes/members';
import { edit as profileEdit } from '@/routes/profile';
import { index as qrCodesIndex } from '@/routes/qr-codes';
import { index as settingsIndex, workspace as settingsWorkspace } from '@/routes/settings';
import { index as utmTemplatesIndex } from '@/routes/utm-templates';
import type { NavigationFolder } from '@/types';
import type { WorkspaceSummary } from '@/types/payloads';
import type { RouteDefinition } from '@/wayfinder';

export type Command = {
  id: string;
  group: string;
  label: string;
  hint?: string;
  icon?: Component;
  workspace?: Pick<WorkspaceSummary, 'name' | 'icon'>;
  keywords?: string;
  run: () => void;
};

export type CommandActions = {
  visit: (href: RouteDefinition<'get'>) => void;
  switchWorkspace: (workspaceId: number) => void;
  shorten: (url: string) => void;
};

export type CommandContext = {
  folders: NavigationFolder[];
  canManage: boolean;
  isInstanceAdmin: boolean;
  workspaces: WorkspaceSummary[];
  currentWorkspaceId?: number;
};

type SettingsCommand = Omit<Command, 'group'>;

function settings(commands: SettingsCommand[]): Command[] {
  return commands.map((command) => ({ ...command, group: 'Settings' }));
}

export function navigationCommands(context: CommandContext, actions: CommandActions): Command[] {
  const { visit } = actions;

  return [
    { id: 'home', group: 'Go to', label: 'Home', icon: Home, run: () => visit(dashboard()) },
    { id: 'links', group: 'Go to', label: 'All links', icon: Link2, run: () => visit(linksIndex()) },
    { id: 'qr', group: 'Go to', label: 'QR codes', icon: QrCode, run: () => visit(qrCodesIndex()) },
    {
      id: 'link-pages',
      group: 'Go to',
      label: 'Link pages',
      icon: LayoutList,
      keywords: 'publish short links',
      run: () => visit(linkPagesIndex()),
    },
    { id: 'analytics', group: 'Go to', label: 'Analytics', icon: BarChart3, run: () => visit(analyticsIndex()) },
    ...context.folders.map((folder) => ({
      id: `folder-${folder.id}`,
      group: 'Folders',
      label: folder.name,
      hint: linkCountLabel(folder.links_count),
      icon: Folder,
      run: () => visit(linksIndex({ query: { folder: folder.id } })),
    })),
    ...settings(
      context.canManage
        ? [
            {
              id: 'utm-templates',
              label: 'UTM templates',
              icon: Megaphone,
              keywords: 'source medium campaign term content',
              run: () => visit(utmTemplatesIndex()),
            },
            {
              id: 'ws-settings',
              label: 'Workspace settings',
              icon: Building2,
              keywords: 'name icon color preferred domain',
              run: () => visit(settingsWorkspace()),
            },
            {
              id: 'domains',
              label: 'Domains',
              icon: Globe2,
              keywords: 'dns hostname',
              run: () => visit(domainsIndex()),
            },
            {
              id: 'members',
              label: 'Members',
              icon: Users,
              keywords: 'invite team people roles',
              run: () => visit(membersIndex()),
            },
          ]
        : [],
    ),
    ...settings([
      { id: 'profile', label: 'Profile', icon: User, run: () => visit(profileEdit({ query: { tab: 'profile' } })) },
      {
        id: 'security',
        label: 'Security',
        icon: ShieldCheck,
        keywords: 'password two-factor 2fa',
        run: () => visit(profileEdit({ query: { tab: 'security' } })),
      },
      {
        id: 'tokens',
        label: 'API tokens',
        icon: KeyRound,
        run: () => visit(profileEdit({ query: { tab: 'api-tokens' } })),
      },
    ]),
    ...settings(
      context.isInstanceAdmin
        ? [
            {
              id: 'instance',
              label: 'Instance settings',
              icon: Server,
              keywords: 'registration updates reserved slugs',
              run: () => visit(settingsIndex()),
            },
          ]
        : [],
    ),
    ...context.workspaces
      .filter((item) => item.id !== context.currentWorkspaceId)
      .map((item) => ({
        id: `ws-${item.id}`,
        group: 'Switch workspace',
        label: item.name,
        workspace: item,
        run: () => actions.switchWorkspace(item.id),
      })),
  ];
}
