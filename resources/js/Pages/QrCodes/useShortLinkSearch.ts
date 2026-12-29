import { useHttp } from '@inertiajs/vue3';
import { onUnmounted, ref, watch, type Ref } from 'vue';

import { shortLinks as qrCodesShortLinks } from '@/routes/qr-codes';
import type { RouteDefinition } from '@/wayfinder';

import type { ShortLinkOption } from './types';

export type ShortLinkFetcher = (term: string) => Promise<ShortLinkOption[] | null>;

export const SHORT_LINK_SEARCH_DELAY = 250;

export function keepSelected(
  results: ShortLinkOption[],
  current: ShortLinkOption[],
  selectedId: string | number,
): ShortLinkOption[] {
  const selected = current.find((link) => link.id === Number(selectedId));

  return selected && !results.some((link) => link.id === selected.id) ? [selected, ...results] : results;
}

export function useShortLinkRequest(endpoint: RouteDefinition<'get'>): ShortLinkFetcher {
  const http = useHttp<{ search: string }, { data: ShortLinkOption[] }>({ search: '' });

  return async (term) => {
    http.search = term;
    const response = await http.submit(endpoint);

    return response?.data ?? null;
  };
}

export function createLatestOnly() {
  let latest = 0;

  return {
    next: () => ++latest,
    isLatest: (request: number) => request === latest,
  };
}

export function useShortLinkSearch(
  initial: ShortLinkOption[],
  selectedId: Ref<string | number>,
  fetcher: ShortLinkFetcher = useShortLinkRequest(qrCodesShortLinks()),
) {
  const search = ref('');
  const links = ref(initial);
  const requests = createLatestOnly();
  let timer: ReturnType<typeof setTimeout> | undefined;

  watch(search, (term) => {
    clearTimeout(timer);
    const request = requests.next();
    timer = setTimeout(async () => {
      if (!term.trim()) {
        links.value = keepSelected(initial, links.value, selectedId.value);
        return;
      }

      try {
        const results = await fetcher(term);
        if (results === null || !requests.isLatest(request)) return;
        links.value = keepSelected(results, links.value, selectedId.value);
      } catch {}
    }, SHORT_LINK_SEARCH_DELAY);
  });

  onUnmounted(() => clearTimeout(timer));

  return { search, links };
}
