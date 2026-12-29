import { useHttp } from '@inertiajs/vue3';
import { computed, ref, shallowRef, type Ref } from 'vue';

import type { ReadabilityRequest, ReadabilityResult } from '../qrReadability';
import { createLatestOnly } from '../useShortLinkSearch';

export type ReadabilityFetcher = (request: ReadabilityRequest) => Promise<ReadabilityResult>;

export type ReadabilityState =
  | { status: 'blocked'; reason: string }
  | { status: 'idle' }
  | { status: 'checking' }
  | { status: 'stale'; result: ReadabilityResult }
  | { status: 'failed'; message: string }
  | { status: 'ready'; result: ReadabilityResult };

type Settled = { key: string; result: ReadabilityResult } | { key: string; message: string };

export function useReadabilityRequest(): ReadabilityFetcher {
  const http = useHttp<object, ReadabilityResult>({});

  return async ({ url, body }) => {
    let failure = 'The readability check is unavailable right now. Try again in a moment.';

    const result = await http
      .transform(() => body)
      .post(url, {
        onError: (errors) => {
          failure = Object.values(errors)[0] ?? 'Fix the highlighted settings before checking.';
        },
        onHttpException: ({ status }) => {
          if (status === 429) failure = 'Too many checks. Wait a minute and try again.';
        },
      })
      .catch(() => null);

    if (!result) throw new Error(failure);

    return result;
  };
}

export function useReadabilityCheck(
  request: Ref<ReadabilityRequest>,
  blocked: Ref<string | null>,
  fetcher: ReadabilityFetcher = useReadabilityRequest(),
) {
  const key = computed(() => JSON.stringify(request.value));
  const settled = shallowRef<Settled | null>(null);
  const pendingKey = ref<string | null>(null);
  const requests = createLatestOnly();

  const state = computed<ReadabilityState>(() => {
    if (blocked.value) return { status: 'blocked', reason: blocked.value };
    if (pendingKey.value === key.value) return { status: 'checking' };

    const last = settled.value;
    if (!last) return { status: 'idle' };
    if ('message' in last) {
      return last.key === key.value ? { status: 'failed', message: last.message } : { status: 'idle' };
    }

    return last.key === key.value ? { status: 'ready', result: last.result } : { status: 'stale', result: last.result };
  });

  async function check() {
    if (blocked.value) return;

    const target = request.value;
    const targetKey = key.value;
    const sequence = requests.next();
    pendingKey.value = targetKey;

    try {
      const result = await fetcher(target);
      if (requests.isLatest(sequence)) settled.value = { key: targetKey, result };
    } catch (error) {
      if (requests.isLatest(sequence)) settled.value = { key: targetKey, message: (error as Error).message };
    } finally {
      if (requests.isLatest(sequence)) pendingKey.value = null;
    }
  }

  return { state, check };
}
