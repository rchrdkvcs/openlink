import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SettingsLayout from '@/Layouts/SettingsLayout.vue';

export const settingsLayout = [[AuthenticatedLayout, { panels: true }], SettingsLayout];
