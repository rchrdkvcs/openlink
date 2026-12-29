import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { computed, reactive } from 'vue';

import { index as linksIndex } from '@/routes/links';
import { index as qrCodesIndex } from '@/routes/qr-codes';

import { useCurrentUrl } from './useCurrentUrl';

const page = reactive({ url: '/dashboard', props: {} });

vi.mock('@inertiajs/vue3', () => ({ usePage: () => page }));

beforeEach(() => {
  page.url = '/dashboard';
  vi.stubGlobal('window', { location: { origin: 'https://openlink.test' } });
});

describe('useCurrentUrl', () => {
  it('updates computed values in a persistent layout after a visit', () => {
    const { isCurrentUrl } = useCurrentUrl();
    const onLinks = computed(() => isCurrentUrl(linksIndex()));

    expect(onLinks.value).toBe(false);

    page.url = '/links?folder=3';

    expect(onLinks.value).toBe(true);
  });

  it('matches nested pages without matching sibling paths', () => {
    const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();

    page.url = '/qr-codes/poster';
    expect(isCurrentUrl(qrCodesIndex())).toBe(false);
    expect(isCurrentOrParentUrl(qrCodesIndex())).toBe(true);

    page.url = '/qr-codes-archive';
    expect(isCurrentOrParentUrl(qrCodesIndex())).toBe(false);
  });

  it('matches nothing before a page is available', () => {
    page.url = '';

    expect(useCurrentUrl().isCurrentOrParentUrl('/')).toBe(false);
  });
});
