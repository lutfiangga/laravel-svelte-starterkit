import { dashboard } from '@/routes/admin';
import type { MenuGroup } from '@/types';

const isTrash = (url: string) => /[?&]trashed=1/.test(url);

export function isCurrent(
    menu: MenuGroup[],
    href: string,
    url: string,
): boolean {
    const path = href.split('?')[0];
    const current = url.split('?')[0];
    const inside =
        current === path ||
        (path !== dashboard.url() && current.startsWith(`${path}/`));

    // Modules without their own "Terhapus" link stay on their normal one.
    const hasTrashLink = menu.some((group) =>
        group.items.some(
            (item) => isTrash(item.href) && item.href.startsWith(`${path}?`),
        ),
    );

    return inside && (!hasTrashLink || isTrash(href) === isTrash(url));
}

/** The group and link that the address belongs to. */
export function findCurrent(menu: MenuGroup[], url: string) {
    for (const group of menu) {
        const item = group.items.find(({ href }) => isCurrent(menu, href, url));

        if (item) {
            return { group, item };
        }
    }

    return undefined;
}
