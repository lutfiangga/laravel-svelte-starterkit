<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import DetailPage from '@/components/DetailPage.svelte';
    import LocationMap from '@/components/LocationMap.svelte';
    import { dateTime, placeName } from '@/lib/format';
    import { index } from '@/routes/admin/firewall-events';
    import { create } from '@/routes/admin/firewall-rules';
    import type { CrudShow, IpLookup, Place } from '@/types';

    let {
        item,
        can,
        lookup,
    }: CrudShow<
        Place & {
            id: string;
            ip: string;
            reason: string;
            method: string;
            path: string;
            device: string;
            created_at: string;
        }
    > & {
        lookup?: IpLookup;
    } = $props();

    const unknown = $derived(lookup ? 'Tidak diketahui' : 'Mencari…');
    /** What Cloudflare said at the time, or else what the address says now. */
    const spot = $derived<Place>(item.latitude === null ? (lookup?.found ?? item) : item);
    const place = $derived(placeName(spot));
</script>

<DetailPage
    {item}
    {can}
    url={index.url()}
    title={item.reason}
    rows={[
        { label: 'Waktu', value: dateTime(item.created_at) },
        { label: 'Alamat IP', value: item.ip },
        { label: 'Perkiraan lokasi', value: place || unknown },
        { label: 'Jaringan', value: lookup?.found?.network ?? unknown },
        { label: 'Permintaan', value: `${item.method} ${item.path}` },
        { label: 'Perangkat', value: item.device || '-' },
    ]}
>
    {#snippet actions()}
        <Link class="button" href={create({ query: { ip: item.ip } })}>
            Blokir IP ini
        </Link>
    {/snippet}
    {#if spot.latitude !== null && spot.longitude !== null}
        <LocationMap
            spots={[{ latitude: spot.latitude, longitude: spot.longitude }]}
            label={place}
        />
    {/if}
</DetailPage>
