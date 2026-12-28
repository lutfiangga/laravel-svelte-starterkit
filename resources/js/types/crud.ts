/** Props that BaseController::index() sends to every Index page. */
export type CrudIndex<T> = {
    items: {
        data: T[];
        meta: {
            current_page: number;
            last_page: number;
            per_page: number;
            from: number | null;
            to: number | null;
            total: number;
        };
    };
    options: {
        search?: string;
        sort?: string;
        direction?: 'asc' | 'desc';
        trashed?: string;
        filter?: Record<string, string>;
    };
    /** Hides buttons only; the server checks every action again. */
    can: {
        create: boolean;
        update: boolean;
        delete: boolean;
        restore: boolean;
        purge?: boolean;
        export?: boolean;
        import?: boolean;
    };
};

export type Column<T> = {
    key: keyof T & string;
    label: string;
    /** Must also be listed in the model's $sortable. */
    sortable?: boolean;
    format?: (value: unknown, row: T) => string;
    /** Right-align numbers so they can be compared. */
    numeric?: boolean;
    /** Show long text in full instead of cutting it off with "…". */
    wrap?: boolean;
    /** Hidden until the user turns it on under "Kolom". */
    optional?: boolean;
    /** Coloured label, for statuses. */
    tone?: (row: T) => Tone;
    /** What the value can be changed to right in the table; the controller must list the key in $bulkEditable. */
    change?: (row: T) => Record<string, string>;
};

export type Tone = 'good' | 'info' | 'busy' | 'bad' | 'quiet';

/** Props that BaseController::show() sends to every Show page. */
export type CrudShow<T> = { item: T; can: { update: boolean } };

/** A dropdown above the table; the key must also be in the model's $filterable. */
export type Filter = {
    key: string;
    label: string;
    /** value => label, as Laravel sends it. */
    options: Record<string, string>;
};

/** Roughly where an IP address is. */
export type Place = {
    country: string | null;
    region: string | null;
    city: string | null;
    latitude: number | null;
    longitude: number | null;
};

/** What IpLocationService found; comes a moment after the page. */
export type IpLookup = { found: (Place & { network: string | null }) | null };

/** One circle on the map of attackers, see DashboardService::attackPlaces(). */
export type AttackPlace = Place & { latitude: number; longitude: number; total: number };
