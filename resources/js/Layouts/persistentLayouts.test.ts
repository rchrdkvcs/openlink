import { describe, expect, it } from 'vitest';

const pages = import.meta.glob<string>('../Pages/**/*.vue', { eager: true, import: 'default', query: '?raw' });

describe('persistent layouts', () => {
  it('finds the page components', () => {
    expect(Object.keys(pages).length).toBeGreaterThan(0);
  });

  it.each(Object.entries(pages))('%s does not render a layout in its template', (_, source) => {
    expect(source).not.toMatch(/<(AuthenticatedLayout|SettingsLayout|GuestLayout)\b/);
  });
});
