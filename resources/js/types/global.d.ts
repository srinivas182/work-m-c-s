import type { PageProps as InertiaPageProps } from '@inertiajs/core';

export interface NavigationItem {
  label: string;
  href: string;
  icon: string;
  section: string;
  active: boolean;
  /** Things waiting on someone (122.5), shown as a small number; null = nothing. */
  count?: number | null;
}

export interface SharedProps extends Record<string, unknown> {
  app: {
    name: string;
    environment: string;
    surface?: string;
  };
  navigation: NavigationItem[];
  auth: { user: { name: string; email: string } | null };
  flash: { status: string | null; warning?: string | null; undo?: { url: string } | null };
  /** A page-wide notice from any module (e.g. Billing's payment reminder). */
  banner?: {
    tone: 'danger' | 'warning' | 'info';
    message: string;
    action?: { label: string; href: string };
  };
  /** "Ask WURK" in a business's back office (Sprint 16.2), when switched on. */
  assistant?: { url: string } | null;
  /** "Contact support" in a business's back office (Sprint 16.3). */
  support?: { url: string } | null;
}

declare module '@inertiajs/core' {
  interface PageProps extends InertiaPageProps, SharedProps {}
}
