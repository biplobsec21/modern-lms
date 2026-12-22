import { createInertiaApp } from '@inertiajs/react';
import { NavigationAccessibility } from '@/components/a11y/navigation-accessibility';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import SettingsLayout from '@/layouts/settings/layout';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'welcome':
                return null;
            case name.startsWith('auth/'):
            case name === 'no-organization':
            case name === 'organizations/unavailable':
                return AuthLayout;
            case name.startsWith('settings/'):
            case name === 'organizations/settings':
            case name === 'organizations/support-access':
            case name === 'organizations/features':
            case name.startsWith('organizations/periods/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp(app, { page }) {
        return (
            <TooltipProvider delayDuration={0}>
                {/* Skip link + route announcer: first in the DOM, mounted once. */}
                <NavigationAccessibility initialPage={page} />
                {app}
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on load...
initializeTheme();
