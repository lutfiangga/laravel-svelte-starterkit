/** One icon in the sidebar and the links beside it, from config/admin.php. */
export type MenuGroup = {
    label: string;
    icon: string;
    items: { label: string; href: string }[];
};
