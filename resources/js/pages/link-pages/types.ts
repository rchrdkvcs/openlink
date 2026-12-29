import type { LinkPageDisplay } from '@/components/link-pages/types';

import type { ShortLinkOption } from '../qr-codes/types';

export type LinkPageAvailability = 'active' | 'scheduled' | 'expired' | 'disabled' | 'archived' | 'domain_unavailable';

export type LinkPageItem = {
  short_link_id: number;
  label: string | null;
  short_url: string;
  destination_url: string;
  display_label: string;
  availability: LinkPageAvailability;
  icon: string | null;
};

export type LinkPageShortLinkOption = ShortLinkOption & { availability: LinkPageAvailability; icon: string | null };

export type LinkPageSummary = {
  id: number;
  name: string;
  path: string;
  title: string;
  is_published: boolean;
  public_url: string;
  items_count: number;
  updated_at?: string | null;
};

export type LinkPageRecord = LinkPageSummary & {
  description: string | null;
  display: LinkPageDisplay;
  has_logo: boolean;
  logo: string | null;
  published_at: string | null;
  items: LinkPageItem[];
};
