import type { Auth } from '@/types/auth';
import type { CaptchaWidget } from '@/types/captcha';
import type { MenuGroup } from '@/types/menu';

// Extend ImportMeta interface for Vite...
declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(
            pattern: string,
            options?: { eager?: boolean },
        ) => Record<string, T>;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        flashDataType: { success?: string; backupCodes?: string[] };
        sharedPageProps: {
            name: string;
            auth: Auth;
            menu: MenuGroup[];
            captcha: CaptchaWidget | null;
            [key: string]: unknown;
        };
    }
}
