import { http } from '@inertiajs/vue3';
import { describe, expect, it, vi } from 'vite-plus/test';
import { ref } from 'vue';

import type { ReadabilityRequest, ReadabilityResult } from '../qrReadability';
import { useReadabilityCheck, useReadabilityRequest } from './useReadabilityCheck';

function request(url: string): ReadabilityRequest {
  return { url, body: { size: 1024 }, version: 0 };
}

function result(decoded: string): ReadabilityResult {
  return {
    size: 1024,
    formats: { png: { status: 'readable', decoded }, svg: { status: 'readable', decoded } },
    warnings: [],
    summary: {} as ReadabilityResult['summary'],
  };
}

function deferred() {
  const calls: {
    request: ReadabilityRequest;
    resolve: (value: ReadabilityResult) => void;
    reject: (error: unknown) => void;
  }[] = [];
  const fetcher = (checked: ReadabilityRequest) =>
    new Promise<ReadabilityResult>((resolve, reject) => {
      calls.push({ request: checked, resolve, reject });
    });

  return { calls, fetcher };
}

describe('useReadabilityCheck', () => {
  it('shows a result only while the checked draft is unchanged', async () => {
    const url = ref(request('/check?v=1'));
    const { calls, fetcher } = deferred();
    const { state, check } = useReadabilityCheck(url, ref(null), fetcher);

    expect(state.value.status).toBe('idle');
    const running = check();
    expect(state.value.status).toBe('checking');
    calls[0].resolve(result('a'));
    await running;

    expect(state.value).toEqual({ status: 'ready', result: result('a') });

    url.value = request('/check?v=2');
    expect(state.value.status).toBe('stale');
  });

  it('never presents a late response for an earlier draft as valid', async () => {
    const url = ref(request('/check?margin=2'));
    const { calls, fetcher } = deferred();
    const { state, check } = useReadabilityCheck(url, ref(null), fetcher);

    const first = check();
    url.value = request('/check?margin=0');
    const second = check();

    calls[0].resolve(result('old'));
    await first;
    expect(state.value.status).toBe('checking');

    calls[1].resolve(result('new'));
    await second;
    expect(state.value).toEqual({ status: 'ready', result: result('new') });
  });

  it('marks an in-flight result stale when the draft changes before it arrives', async () => {
    const url = ref(request('/check?size=1024'));
    const { calls, fetcher } = deferred();
    const { state, check } = useReadabilityCheck(url, ref(null), fetcher);

    const running = check();
    url.value = request('/check?size=512');
    calls[0].resolve(result('a'));
    await running;

    expect(state.value.status).toBe('stale');
  });

  it('reports blocked drafts and failures as distinct states', async () => {
    const url = ref(request('/check'));
    const blocked = ref<string | null>('Save the logo change to check it.');
    const { calls, fetcher } = deferred();
    const { state, check } = useReadabilityCheck(url, blocked, fetcher);

    await check();
    expect(calls).toHaveLength(0);
    expect(state.value).toEqual({ status: 'blocked', reason: 'Save the logo change to check it.' });

    blocked.value = null;
    const running = check();
    calls[0].reject(new Error('The check failed.'));
    await running;

    expect(state.value).toEqual({ status: 'failed', message: 'The check failed.' });
  });
});

describe('useReadabilityRequest', () => {
  function respondWith(status: number, body: unknown) {
    const send = vi.fn(async (_config: { method: string; url: string; data?: unknown }) => ({
      status,
      data: JSON.stringify(body),
      headers: {},
    }));
    http.setClient({ request: send });

    return send;
  }

  it('sends the draft as a JSON POST body instead of a query string', async () => {
    const send = respondWith(200, result('a'));
    const body = { payload: { password: 'secret' } };

    await expect(useReadabilityRequest()({ url: '/qr-codes/abc/readability', body, version: 2 })).resolves.toEqual(
      result('a'),
    );
    expect(send).toHaveBeenCalledWith(
      expect.objectContaining({ method: 'post', url: '/qr-codes/abc/readability', data: JSON.stringify(body) }),
    );
  });

  it('explains validation, throttling and server failures', async () => {
    respondWith(422, { errors: { size: ['The size must be at least 128.'] } });
    await expect(useReadabilityRequest()(request('/check'))).rejects.toThrow('The size must be at least 128.');

    respondWith(429, null);
    await expect(useReadabilityRequest()(request('/check'))).rejects.toThrow(/Too many checks/);

    respondWith(500, null);
    await expect(useReadabilityRequest()(request('/check'))).rejects.toThrow(/unavailable right now/);
  });
});
