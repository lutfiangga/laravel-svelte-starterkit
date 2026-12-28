<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import AreaChart from '@/components/AreaChart.svelte';
    import LocationMap from '@/components/LocationMap.svelte';
    import AdminLayout from '@/layouts/AdminLayout.svelte';
    import { countryName, dateTime, number, placeName, rupiah } from '@/lib/format';
    import { orderTones } from '@/lib/tones';
    import { dashboard } from '@/routes/admin';
    import {
        index as messagesIndex,
        show as showMessage,
    } from '@/routes/admin/contact-messages';
    import { index as attacksIndex, show as showAttack } from '@/routes/admin/firewall-events';
    import { index as blockedIndex } from '@/routes/admin/firewall-rules';
    import { index as ordersIndex, show as showOrder } from '@/routes/admin/orders';
    import type { Place } from '@/types';

    type Metric = {
        key: string;
        label: string;
        money: boolean;
        total: number;
        previous: number;
        daily: { date: string; total: number }[];
    };

    let {
        days,
        ranges,
        metrics,
        orders,
        messages,
        attacks,
        places,
        blocked,
    }: {
        days: number;
        ranges: number[];
        metrics: Metric[];
        orders:
            | {
                  id: string;
                  number: string;
                  customer: string;
                  total: number;
                  status: string;
                  status_label: string;
                  created_at: string | null;
              }[]
            | null;
        messages:
            | {
                  id: string;
                  name: string;
                  message: string;
                  created_at: string | null;
              }[]
            | null;
        attacks: Record<string, number> | null;
        places:
            | (Place & { latitude: number; longitude: number; total: number })[]
            | null;
        /** Without a country: never attacked, or nobody said where from. */
        blocked: { country: string | null; total: number }[] | null;
    } = $props();

    let picked = $state(0);
    const metric = $derived(metrics[picked]);
    const reasons = $derived(Object.entries(attacks ?? {}));
    const most = $derived(Math.max(...reasons.map(([, total]) => total), 1));

    const mostBlocked = $derived(
        Math.max(...(blocked ?? []).map(({ total }) => total), 1),
    );
    const spots = $derived(
        places?.map((place) => ({ ...place, name: placeName(place) })),
    );

    type Attack = {
        id: string;
        ip: string;
        reason: string;
        method: string;
        path: string;
        device: string;
        created_at: string;
    };

    const attacksFrom = ({ latitude, longitude }: { latitude: number; longitude: number }) =>
        new Promise<Attack[]>((resolve) =>
            router.reload({
                only: ['attackers'],
                data: { latitude, longitude },
                preserveUrl: true,
                onSuccess: ({ props }) => resolve(props.attackers as Attack[]),
                onFinish: () => resolve([]),
            }),
        ).then((attacks) =>
            attacks.map((attack) => ({
                title: `${attack.reason}, ${attack.ip}`,
                rows: [
                    { label: 'Perangkat', value: attack.device || 'Tidak diketahui' },
                    { label: 'Permintaan', value: `${attack.method} ${attack.path}` },
                    { label: 'Waktu', value: dateTime(attack.created_at) },
                ],
                url: showAttack.url(attack.id),
            })),
        );

    const write = (of: Metric) => (of.money ? rupiah : number);

    function change({ total, previous }: Metric): string | undefined {
        if (!previous) {
            return undefined;
        }

        const percent = Math.round(((total - previous) / previous) * 100);

        return `${percent > 0 ? '+' : ''}${percent}%`;
    }
</script>

<AdminLayout
    title="Dashboard"
    description="Halo {page.props.auth.user?.name}, ini yang terjadi {days} hari terakhir."
>
    {#snippet actions()}
        {#if metrics.length}
            <div class="ranges" role="group" aria-label="Rentang waktu">
                {#each ranges as range (range)}
                    <Link
                        href={dashboard({ query: { days: range } })}
                        preserveState
                        preserveScroll
                        aria-current={range === days ? 'true' : undefined}
                    >
                        {range} hari
                    </Link>
                {/each}
            </div>
        {/if}
    {/snippet}

    {#if metric}
        <section class="card panel" aria-label="Grafik">
            <div class="metrics">
                {#each metrics as option, index (option.key)}
                    <button
                        type="button"
                        aria-pressed={index === picked}
                        onclick={() => (picked = index)}
                    >
                        <span>{option.label}</span>
                        <b>{write(option)(option.total)}</b>
                        <small>
                            {#if change(option)}
                                <em>{change(option)}</em> dari {days} hari sebelumnya
                            {:else}
                                Belum ada pembanding
                            {/if}
                        </small>
                    </button>
                {/each}
            </div>
            <div class="chart">
                <AreaChart
                    data={metric.daily}
                    caption={metric.label}
                    format={write(metric)}
                />
            </div>
        </section>
    {:else}
        <p class="card">
            Akunmu belum punya akses ke menu apa pun. Minta admin memberikan
            peran untukmu.
        </p>
    {/if}

    <div class="lists">
        {#if orders}
            <section class="card list wide">
                <header>
                    <h2>Pesanan terbaru</h2>
                    <Link href={ordersIndex()}>Lihat semua</Link>
                </header>
                {#each orders as order (order.id)}
                    <Link class="row order" href={showOrder(order.id)}>
                        <span class="two">
                            <b>{order.customer}</b>
                            <small>{order.number}</small>
                        </span>
                        <span class={['tone', orderTones[order.status]]}>
                            {order.status_label}
                        </span>
                        <span class="amount">{rupiah(order.total)}</span>
                    </Link>
                {:else}
                    <p>Belum ada pesanan.</p>
                {/each}
            </section>
        {/if}
        {#if attacks}
            <section class="card list">
                <header>
                    <h2>Serangan ditahan</h2>
                    <Link href={attacksIndex()}>Lihat semua</Link>
                </header>
                {#each reasons as [reason, total] (reason)}
                    <div class="row reason">
                        <span>{reason}</span>
                        <b>{number(total)}</b>
                        <i style:width="{(total / most) * 100}%"></i>
                    </div>
                {:else}
                    <p>Tidak ada serangan dalam {days} hari terakhir.</p>
                {/each}
            </section>
        {/if}
        {#if spots}
            <section class="card list wide">
                <header>
                    <h2>Asal penyerang</h2>
                    <Link href={attacksIndex()}>Lihat semua</Link>
                </header>
                {#if spots.length}
                    <div class="places">
                        <LocationMap {spots} label="asal penyerang" inside={attacksFrom} />
                    </div>
                {:else}
                    <p>
                        Belum ada serangan yang diketahui asalnya dalam {days} hari
                        terakhir. Asalnya dikirim oleh Cloudflare.
                    </p>
                {/if}
            </section>
        {/if}
        {#if blocked}
            <section class="card list">
                <header>
                    <h2>IP diblokir per negara</h2>
                    <Link href={blockedIndex()}>Lihat semua</Link>
                </header>
                {#each blocked as { country, total } (country)}
                    <div class="row reason">
                        <span>{country ? countryName(country) : 'Tidak diketahui'}</span>
                        <b>{number(total)}</b>
                        <i style:width="{(total / mostBlocked) * 100}%"></i>
                    </div>
                {:else}
                    <p>Tidak ada IP yang sedang diblokir.</p>
                {/each}
            </section>
        {/if}
        {#if messages}
            <section class="card list full">
                <header>
                    <h2>Pesan terbaru</h2>
                    <Link href={messagesIndex()}>Lihat semua</Link>
                </header>
                {#each messages as message (message.id)}
                    <Link class="row message" href={showMessage(message.id)}>
                        <b>{message.name}</b>
                        <span>{message.message}</span>
                        <time>{dateTime(message.created_at)}</time>
                    </Link>
                {:else}
                    <p>Belum ada pesan. Pesan dari halaman kontak muncul di sini.</p>
                {/each}
            </section>
        {/if}
    </div>
</AdminLayout>

<style lang="scss">
    @use '../../scss/mixins' as *;

    .ranges {
        display: flex;
        padding: 2px;
        border: 1px solid var(--field);
        border-radius: var(--radius);
        background: var(--raised);

        :global(a) {
            display: flex;
            align-items: center;
            min-height: calc(var(--control) - 6px);
            padding: 0 0.75rem;
            border-radius: 0.25rem;
            color: var(--ink-soft);
            text-decoration: none;
        }

        :global(a:hover) {
            color: var(--ink);
        }

        :global(a[aria-current]) {
            background: var(--field);
            color: var(--ink);
        }
    }

    .panel {
        padding: 0;
        overflow: hidden;
    }

    // Tiap angka adalah tab untuk grafik di bawahnya.
    .metrics {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1px;
        border-bottom: 1px solid var(--line);
        background: var(--line);

        @include from(64rem) {
            grid-auto-flow: column;
            grid-auto-columns: minmax(0, 1fr);
            grid-template-columns: none;
        }

        button {
            position: relative;
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 0.2rem;
            align-content: start;
            padding: 0.95rem clamp(0.85rem, 2vw, 1.25rem);
            border: 0;
            background: var(--canvas);
            color: var(--ink-soft);
            text-align: left;
            overflow-wrap: anywhere;
            cursor: pointer;

            &:last-child:nth-child(odd) {
                @media (max-width: 63.99rem) {
                    grid-column: 1 / -1;
                }
            }

            &:hover {
                background: var(--hover);
            }

            &:focus-visible {
                z-index: 1;
                outline-offset: -2px;
            }

            &[aria-pressed='true'] {
                background: var(--paper);

                &::before {
                    position: absolute;
                    inset: 0 0 auto;
                    height: 2px;
                    background: var(--brand);
                    content: '';
                }
            }
        }

        b {
            color: var(--ink);
            font-size: clamp(1.125rem, 2.2vw, 1.5rem);
            letter-spacing: -0.025em;
            font-variant-numeric: tabular-nums;
        }

        small {
            font-size: 0.75rem;
        }

        em {
            color: var(--ink);
            font-style: normal;
            font-weight: 500;
        }
    }

    .chart {
        padding: 1.75rem clamp(0.85rem, 2vw, 1.25rem) 0.5rem;
    }

    .lists {
        display: grid;
        gap: 1rem;
        margin-top: 1rem;

        @include from(64rem) {
            grid-template-columns: repeat(3, minmax(0, 1fr));

            .wide {
                grid-column: span 2;
            }

            .full {
                grid-column: 1 / -1;
            }
        }
    }

    .list {
        padding: 0 0 0.35rem;

        header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.85rem 1.25rem;
            border-bottom: 1px solid var(--line);

            :global(a) {
                color: var(--ink-soft);
                font-size: 0.8125rem;
                text-decoration: none;
            }

            :global(a:hover) {
                color: var(--ink);
                text-decoration: underline;
            }
        }

        h2 {
            font-size: 0.875rem;
            letter-spacing: 0;
        }

        p {
            padding: 1.25rem;
            color: var(--ink-soft);
        }

        :global(.row) {
            display: grid;
            gap: 0.15rem 1rem;
            align-items: center;
            padding: 0.55rem 1.25rem;
            text-decoration: none;
        }

        :global(a.row:hover) {
            background: var(--hover);
        }

        :global(a.row:focus-visible) {
            outline-offset: -2px;
        }

        :global(.order) {
            grid-template-columns: minmax(0, 1fr) auto;

            @include from(40rem) {
                grid-template-columns: minmax(0, 1fr) 10rem 7.5rem;
            }
        }

        :global(.message) {
            @include from(48rem) {
                grid-template-columns: 13rem minmax(0, 1fr) auto;
            }
        }
    }

    .places {
        padding: 1rem 1.25rem 0;
    }

    .tone {
        justify-self: start;

        @media (max-width: 39.99rem) {
            grid-row: 2;
        }
    }

    .two {
        display: grid;
        min-width: 0;

        small {
            color: var(--ink-soft);
            font: 0.75rem var(--mono);
        }
    }

    .amount {
        font-variant-numeric: tabular-nums;
        text-align: right;
    }

    .reason {
        grid-template-columns: 1fr auto;

        i {
            grid-column: 1 / -1;
            height: 0.25rem;
            border-radius: 99px;
            background: var(--brand);
        }
    }

    :global(.message) {
        span {
            overflow: hidden;
            color: var(--ink-soft);
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        time {
            color: var(--ink-soft);
            font-size: 0.8125rem;
        }
    }
</style>
