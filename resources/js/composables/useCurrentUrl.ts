import { type InertiaLinkProps, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import { toUrl } from '@/lib/utils';

type Href = NonNullable<InertiaLinkProps['href']>;

function pathOf(href: Href) {
  return new URL(toUrl(href), window.location.origin).pathname;
}

export function useCurrentUrl() {
  const page = usePage();
  const currentUrl = computed(() => (page.url === '' ? null : pathOf(page.url)));

  function isCurrentUrl(href: Href) {
    return currentUrl.value === pathOf(href);
  }

  function isCurrentOrParentUrl(href: Href) {
    return isCurrentUrl(href) || Boolean(currentUrl.value?.startsWith(`${pathOf(href)}/`));
  }

  return { currentUrl, isCurrentUrl, isCurrentOrParentUrl };
}
