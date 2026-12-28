<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import Icon from '@/components/Icon.svelte';
    import { number } from '@/lib/format';

    type Spot = {
        latitude: number;
        longitude: number;
        name?: string;
        total?: number;
    };

    type Dot = {
        title: string;
        rows: { label: string; value: string }[];
        url: string;
    };

    let {
        spots,
        label,
        inside,
    }: {
        /** With a total, the circle shows it and grows with it. */
        spots: Spot[];
        label: string;
        /** Makes circles open into dots: what is in this one. */
        inside?: (spot: Spot) => Promise<Dot[]>;
    } = $props();

    let failed = $state(false);
    /** The name of the open circle. */
    let opened = $state('');
    let close = () => {};
    let back = $state.raw(() => {});

    /** Built by hand, because the map library places it. Only textContent: attackers choose these words. */
    function describe({ title, rows, url }: Dot): HTMLElement {
        const box = document.createElement('div');
        const heading = document.createElement('b');
        heading.textContent = title;
        const list = document.createElement('dl');

        for (const row of rows) {
            const term = document.createElement('dt');
            const value = document.createElement('dd');
            term.textContent = row.label;
            value.textContent = row.value;
            list.append(term, value);
        }

        const link = document.createElement('a');
        link.href = url;
        link.textContent = 'Lihat detail';
        link.addEventListener('click', (event) => {
            if (!event.metaKey && !event.ctrlKey && !event.shiftKey) {
                event.preventDefault();
                router.visit(url);
            }
        });
        box.append(heading, list, link);

        return box;
    }

    const style = () =>
        `https://tiles.openfreemap.org/styles/${document.documentElement.dataset.theme === 'light' ? 'positron' : 'dark'}`;

    /** Loaded here and not with the page: the library is larger than the rest of the panel. */
    function draw(container: HTMLElement): () => void {
        // Read here and not in the callbacks, so other spots draw the map again.
        const shown = spots;
        const most = Math.max(...shown.map(({ total }) => total ?? 0));
        const longitudes = shown.map(({ longitude }) => longitude);
        const latitudes = shown.map(({ latitude }) => latitude);
        let stop = () => {};
        let gone = false;
        opened = '';

        const load = () => Promise.all([
            import('maplibre-gl'),
            // The strict CSP refuses the worker that the library makes up by itself.
            import('maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url'),
            import('maplibre-gl/dist/maplibre-gl.css'),
        ])
            .then(([{ Map, Marker, NavigationControl, Popup, setWorkerUrl }, worker]) => {
                if (gone) {
                    return;
                }

                setWorkerUrl(worker.default);
                const bounds: [[number, number], [number, number]] = [
                    [Math.min(...longitudes), Math.min(...latitudes)],
                    [Math.max(...longitudes), Math.max(...latitudes)],
                ];
                const fitBoundsOptions = { padding: 56, maxZoom: 8 };
                const map = new Map({
                    container,
                    style: style(),
                    bounds,
                    fitBoundsOptions,
                    // The credits are below the map, where they cover nothing.
                    attributionControl: false,
                    maxZoom: 12,
                    cooperativeGestures: true,
                    locale: {
                        'Popup.Close': 'Tutup',
                        'NavigationControl.ZoomIn': 'Perbesar',
                        'NavigationControl.ZoomOut': 'Perkecil',
                        'CooperativeGesturesHandler.WindowsHelpText':
                            'Tahan Ctrl sambil menggulir untuk memperbesar peta',
                        'CooperativeGesturesHandler.MacHelpText':
                            'Tahan ⌘ sambil menggulir untuk memperbesar peta',
                        'CooperativeGesturesHandler.MobileHelpText':
                            'Pakai dua jari untuk menggeser peta',
                    },
                });
                map.addControl(new NavigationControl({ showCompass: false }));

                const open = async (spot: Spot, circle: HTMLElement): Promise<void> => {
                    if (!inside || circle.ariaBusy === 'true') {
                        return;
                    }

                    circle.ariaBusy = 'true';
                    const dots = await inside(spot).catch(() => []);
                    circle.ariaBusy = null;

                    if (gone || !dots.length) {
                        return;
                    }

                    close();

                    let popup: InstanceType<typeof Popup> | undefined;
                    const at: [number, number] = [spot.longitude, spot.latitude];
                    const markers = dots.map((dot, index) => {
                        // Turning by the golden angle keeps them all equally far apart.
                        const distance = 14 * Math.sqrt(index);
                        const angle = index * 2.39996;
                        const offset: [number, number] = [
                            distance * Math.cos(angle),
                            distance * Math.sin(angle),
                        ];
                        const element = document.createElement('button');
                        element.type = 'button';
                        element.className = 'dot';
                        element.ariaLabel = dot.title;
                        element.addEventListener('click', (event) => {
                            event.stopPropagation();
                            popup?.remove();
                            popup = new Popup({ offset: [offset[0], offset[1] - 8], closeOnClick: false, maxWidth: '17rem' })
                                .setLngLat(at)
                                .setDOMContent(describe(dot))
                                .addTo(map);
                        });

                        return new Marker({ element, offset }).setLngLat(at).addTo(map);
                    });

                    circle.hidden = true;
                    opened = `${spot.name}: ${dots.length < (spot.total ?? 0) ? `${number(dots.length)} terbaru dari ${number(spot.total ?? 0)}` : number(dots.length)} serangan`;
                    map.easeTo({ center: at, zoom: Math.max(map.getZoom(), 8), duration: 800 });
                    markers[0].getElement().focus({ preventScroll: true });

                    close = () => {
                        popup?.remove();
                        markers.forEach((marker) => marker.remove());
                        circle.hidden = false;
                        opened = '';
                        close = () => {};
                    };
                };

                back = () => {
                    close();
                    map.fitBounds(bounds, { ...fitBoundsOptions, duration: 800 });
                };

                // The largest first, so the small ones stay on top.
                for (const place of shown) {
                    const { latitude, longitude, name, total } = place;
                    const spot = document.createElement(inside ? 'button' : 'div');
                    spot.className = 'spot';

                    if (inside) {
                        spot.addEventListener('click', () => void open(place, spot));
                    }

                    if (total) {
                        const size = `${1.75 + 2.25 * Math.sqrt(total / most)}rem`;
                        spot.style.width = size;
                        spot.style.height = size;
                        spot.textContent = number(total);
                        spot.title = `${name}: ${number(total)}`;
                        spot.ariaLabel = spot.title;
                    }

                    new Marker({ element: spot }).setLngLat([longitude, latitude]).addTo(map);
                }

                const theme = new MutationObserver(() => map.setStyle(style()));
                theme.observe(document.documentElement, { attributeFilter: ['data-theme'] });

                stop = () => {
                    theme.disconnect();
                    map.remove();
                };
            })
            .catch(() => (failed = true));

        // Further down a page it may never be looked at.
        const near = new IntersectionObserver(
            ([entry]) => {
                if (entry.isIntersecting) {
                    near.disconnect();
                    void load();
                }
            },
            { rootMargin: '200px' },
        );
        near.observe(container);

        return () => {
            gone = true;
            near.disconnect();
            stop();
        };
    }
</script>

<figure>
    {#if failed}
        <p>Peta tidak bisa dimuat di browser ini.</p>
    {:else}
        <div class="frame">
            <div class="map" role="region" aria-label="Peta {label}" {@attach draw}></div>
            {#if opened}
                <div class="opened">
                    <button class="button" type="button" onclick={back}>
                        <Icon name="left" /> Semua lokasi
                    </button>
                    <span role="status">{opened}</span>
                </div>
            {/if}
        </div>
    {/if}
    <figcaption>
        Perkiraan dari alamat IP, bukan posisi orangnya. Bisa meleset ke kota lain, dan VPN
        menampilkan lokasi VPN-nya.
        {#if inside}
            Klik lingkaran untuk melihat tiap serangan. Titiknya disebar supaya tidak bertumpuk.
        {/if}
        <!-- Required by the licences of the map. -->
        <small>
            Peta © <a href="https://openmaptiles.org/" target="_blank" rel="noopener noreferrer">OpenMapTiles</a>,
            data ©
            <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a>
        </small>
    </figcaption>
</figure>

<style>
    figure {
        max-width: 60rem;
        margin: 0 0 1rem;
    }

    .map {
        height: clamp(16rem, 45vh, 24rem);
        /* The map has z-indexes of its own; they must not end up above the menus. */
        isolation: isolate;
        overflow: hidden;
        border: 1px solid var(--line);
        border-radius: var(--radius-large);
        background: var(--raised);
    }

    .frame {
        position: relative;
    }

    .opened {
        position: absolute;
        top: 0.6rem;
        left: 0.6rem;
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        align-items: center;
        max-width: calc(100% - 4rem);

        span {
            padding: 0.25rem 0.6rem;
            border-radius: var(--radius);
            background: var(--raised);
            font-size: 0.8125rem;
        }
    }

    figcaption small {
        display: block;
        margin-top: 0.25rem;
        font-size: 0.75rem;
    }

    figcaption a {
        color: inherit;
    }

    figcaption {
        margin-top: 0.5rem;
        color: var(--ink-soft);
        font-size: 0.8125rem;
    }

    /* A circle and not a pin: a pin looks exact. */
    .map :global(.spot) {
        display: grid;
        place-items: center;
        width: 5rem;
        height: 5rem;
        border: 1.5px solid var(--brand);
        border-radius: 50%;
        background: rgb(255 45 32 / 22%);
        color: var(--ink);
        font-size: 0.75rem;
        font-weight: 600;
        pointer-events: none;
    }

    .map :global(.spot[title]) {
        pointer-events: auto;
    }

    .map :global(button.spot) {
        padding: 0;
        font-family: inherit;
        cursor: pointer;
    }

    .map :global(button.spot:hover) {
        background: rgb(255 45 32 / 40%);
    }

    .map :global(.spot[hidden]) {
        display: none;
    }

    .map :global(.spot[aria-busy='true']) {
        cursor: progress;
        opacity: 0.6;
    }

    .map :global(.dot) {
        width: 1.25rem;
        height: 1.25rem;
        padding: 0;
        border: 3px solid var(--paper);
        border-radius: 50%;
        background: var(--brand);
        cursor: pointer;
    }

    .map :global(.dot:hover) {
        background: var(--ink);
    }

    .map :global(:is(.dot, .spot):focus-visible) {
        z-index: 1;
        outline: 2px solid var(--ink);
    }

    .map :global(.maplibregl-popup) {
        z-index: 2;
    }

    .map :global(.maplibregl-popup-content) {
        padding: 0.8rem 1rem;
        border: 1px solid var(--line);
        border-radius: var(--radius);
        background: var(--raised);
        box-shadow: var(--shadow);
        color: var(--ink);
        font: inherit;
        font-size: 0.8125rem;
    }

    .map :global(.maplibregl-popup-tip) {
        display: none;
    }

    .map :global(.maplibregl-popup-close-button) {
        width: 1.75rem;
        height: 1.75rem;
        color: var(--ink);
        font-size: 1.125rem;
    }

    .map :global(.maplibregl-popup b) {
        display: block;
        padding-right: 1.25rem;
    }

    .map :global(.maplibregl-popup dl) {
        display: grid;
        grid-template-columns: auto minmax(0, 1fr);
        gap: 0.2rem 0.75rem;
        max-height: 9rem;
        margin: 0.4rem 0;
        overflow-y: auto;
    }

    .map :global(.maplibregl-popup dt) {
        color: var(--ink-soft);
    }

    .map :global(.maplibregl-popup dd) {
        margin: 0;
        overflow-wrap: anywhere;
    }

    .map :global(.maplibregl-popup a) {
        color: var(--ink);
    }
</style>
