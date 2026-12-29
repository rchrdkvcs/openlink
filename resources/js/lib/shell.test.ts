import { beforeEach, describe, expect, it, vi } from 'vitest';
import { computed, reactive } from 'vue';

import { useShell } from './shell';

const page = reactive({ url: '/dashboard', props: {} });
let currentRoute = 'dashboard';

vi.mock('@inertiajs/vue3', () => ({ usePage: () => page }));

beforeEach(() => {
  page.url = '/dashboard';
  currentRoute = 'dashboard';
  vi.stubGlobal('route', () => ({ current: (pattern: string) => pattern === currentRoute }));
});

describe('isCurrentRoute', () => {
  it('updates computed values in a persistent layout after a visit', () => {
    const { isCurrentRoute } = useShell();
    const onLinks = computed(() => isCurrentRoute('links.index'));

    expect(onLinks.value).toBe(false);

    currentRoute = 'links.index';
    page.url = '/links';

    expect(onLinks.value).toBe(true);
  });
});
