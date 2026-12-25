<script lang="ts">
    import { compact } from '@/lib/format';

    let {
        data,
        caption,
        format,
    }: {
        data: { date: string; total: number }[];
        /** What is drawn, for screen readers and the tooltip. */
        caption: string;
        /** How one value is written in the tooltip. */
        format: (value: number) => string;
    } = $props();

    const id = $props.id();
    let picked = $state<number>();

    /** Rounds the top of the scale up to 1, 2, 4, 5 or 10 times a power of ten, so halves stay round too. */
    const top = $derived.by(() => {
        const max = Math.max(...data.map((point) => point.total), 2);
        const power = 10 ** Math.floor(Math.log10(max));
        const step = [1, 2, 4, 5, 10].find((times) => times * power >= max);

        return (step ?? 10) * power;
    });
    const x = (index: number) => (index / Math.max(data.length - 1, 1)) * 100;
    const y = (total: number) => 100 - (total / top) * 100;
    const line = $derived(
        data.map((point, index) => `${x(index)} ${y(point.total)}`).join('L'),
    );
    const labels = $derived(
        data.filter(
            (_, index) =>
                (data.length - 1 - index) % Math.ceil(data.length / 5) === 0,
        ),
    );
    const point = $derived(picked === undefined ? undefined : data[picked]);

    const day = (date: string) =>
        new Date(`${date}T00:00`).toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'short',
        });

    function pick(event: PointerEvent & { currentTarget: HTMLElement }): void {
        const box = event.currentTarget.getBoundingClientRect();
        const share = (event.clientX - box.left) / box.width;
        picked = Math.min(
            data.length - 1,
            Math.max(0, Math.round(share * (data.length - 1))),
        );
    }
</script>

<figure>
    <div class="scale" aria-hidden="true">
        {#each [top, top / 2, 0] as value (value)}
            <span>{compact(value)}</span>
        {/each}
    </div>
    <div
        class="plot"
        role="presentation"
        onpointermove={pick}
        onpointerdown={pick}
        onpointerleave={() => (picked = undefined)}
    >
        <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
            <linearGradient id="{id}-fill" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="var(--brand)" stop-opacity="0.32" />
                <stop offset="1" stop-color="var(--brand)" stop-opacity="0" />
            </linearGradient>
            <path d="M0 0H100M0 50H100M0 100H100" class="grid" />
            <path d="M0 100L{line}L100 100Z" fill="url(#{id}-fill)" />
            <path d="M{line}" class="line" />
        </svg>
        {#if point && picked !== undefined}
            <i class="cross" style:left="{x(picked)}%"></i>
            <i
                class="dot"
                style:left="{x(picked)}%"
                style:top="{y(point.total)}%"
            ></i>
            <div
                class={['tip', { flip: x(picked) > 55 }]}
                style:left="{x(picked)}%"
            >
                <span>{day(point.date)}</span>
                <b>{format(point.total)}</b>
            </div>
        {/if}
    </div>
    <div class="days" aria-hidden="true">
        {#each labels as label (label.date)}
            <span style:left="{x(data.indexOf(label))}%">{day(label.date)}</span>
        {/each}
    </div>
    <table class="visually-hidden">
        <caption>{caption} per hari</caption>
        <thead>
            <tr><th scope="col">Tanggal</th><th scope="col">{caption}</th></tr>
        </thead>
        <tbody>
            {#each data as row (row.date)}
                <tr><td>{day(row.date)}</td><td>{format(row.total)}</td></tr>
            {/each}
        </tbody>
    </table>
</figure>

<style lang="scss">
    figure {
        display: grid;
        grid-template-columns: 2.75rem 1fr;
        margin: 0;
        color: var(--ink-soft);
        font-size: 0.75rem;
    }

    .scale {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        margin-block: -0.6rem;
        white-space: nowrap;
    }

    .plot {
        position: relative;
        height: clamp(12rem, 30vw, 17rem);
        touch-action: pan-y;
        cursor: crosshair;
    }

    svg {
        display: block;
        width: 100%;
        height: 100%;
        overflow: visible;
    }

    path {
        vector-effect: non-scaling-stroke;
    }

    .grid {
        stroke: var(--line);
    }

    .line {
        fill: none;
        stroke: var(--brand);
        stroke-width: 2;
        stroke-linejoin: round;
        stroke-linecap: round;
    }

    .cross,
    .dot,
    .tip {
        position: absolute;
        pointer-events: none;
    }

    .cross {
        top: 0;
        bottom: 0;
        border-left: 1px solid var(--field);
    }

    .dot {
        width: 0.7rem;
        height: 0.7rem;
        border: 2px solid var(--paper);
        border-radius: 50%;
        background: var(--brand);
        translate: -50% -50%;
    }

    .tip {
        top: 0;
        display: grid;
        padding: 0.45rem 0.7rem;
        border: 1px solid var(--field);
        border-radius: var(--radius);
        background: var(--raised);
        box-shadow: var(--shadow);
        white-space: nowrap;
        translate: 0.75rem;

        &.flip {
            translate: calc(-100% - 0.75rem);
        }

        b {
            color: var(--ink);
            font-size: 0.875rem;
        }
    }

    .days {
        position: relative;
        grid-column: 2;
        height: 1.75rem;

        span {
            position: absolute;
            top: 0.6rem;
            white-space: nowrap;
            translate: -50%;

            &:last-child {
                translate: -100%;
            }
        }
    }
</style>
