import '../css/app.css';
import { createInertiaApp, router } from '@inertiajs/vue3';

import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { type ErrorReportingConfig, startErrorReporting } from '@/lib/errorReporting';

const appName = import.meta.env.VITE_APP_NAME || 'Openlink';

router.on('success', () => router.flushAll());

void createInertiaApp({
  title: (title) => (title ? `${title} · ${appName}` : appName),
  layout: (name) => {
    switch (true) {
      case name === 'Error':
      case name === 'auth/RegistrationUnavailable':
      case name.startsWith('onboarding/'):
      case name.startsWith('public/'):
        return null;
      case name === 'Join':
      case name.startsWith('auth/'):
        return AuthLayout;
      case name.startsWith('settings/'):
        return [[AppLayout, { panels: true }], SettingsLayout];
      case name === 'links/Index':
      case name === 'links/Routing':
      case name === 'qr-codes/Show':
        return [AppLayout, { panels: true }];
      default:
        return AppLayout;
    }
  },
  withApp(app, { page }) {
    void startErrorReporting(app, page.props.errorReporting as ErrorReportingConfig | null | undefined);
  },
  progress: {
    color: 'hsl(234 60% 65%)',
  },
});
