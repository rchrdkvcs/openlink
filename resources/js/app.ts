import '../css/app.css';
import { createInertiaApp, router } from '@inertiajs/vue3';

import { type ErrorReportingConfig, startErrorReporting } from '@/lib/errorReporting';

import { ZiggyVue } from '../../vendor/tightenco/ziggy';

const appName = import.meta.env.VITE_APP_NAME || 'Openlink';

router.on('success', () => router.flushAll());

void createInertiaApp({
  title: (title) => (title ? `${title} · ${appName}` : appName),
  withApp(app, { page }) {
    app.use(ZiggyVue);
    void startErrorReporting(app, page.props.errorReporting as ErrorReportingConfig | null | undefined);
  },
  progress: {
    color: 'hsl(234 60% 65%)',
  },
});
