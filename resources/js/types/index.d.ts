import type { ErrorReportingConfig } from '@/lib/errorReporting';

import type { DomainEdgeMode, Folder, WorkspaceSummary } from './payloads';

export interface User {
  id: number;
  name: string;
  email: string;
  email_verified_at?: string;
  is_instance_admin?: boolean;
  profile_avatar_url?: string | null;
}

export type ShellWorkspace = WorkspaceSummary & { pivot?: { role?: string } };

export type NavigationFolder = Folder & { links_count: number };

export type Navigation = {
  folders: NavigationFolder[];
  links_count: number;
  unfiled_count: number;
  archived_count: number;
  destination_issues_count: number;
};

export type PageProps<T extends Record<string, unknown> = Record<string, unknown>> = T & {
  auth: {
    user: User;
  };
  currentWorkspace?: ShellWorkspace | null;
  workspaces?: ShellWorkspace[];
  role?: string | null;
  sidebarOpen: boolean;
  canManageWorkspace?: boolean;
  canEditWorkspace?: boolean;
  navigation?: Navigation | null;
  errorReporting?: ErrorReportingConfig | null;
  domainEdge?: DomainEdgeMode;
};
