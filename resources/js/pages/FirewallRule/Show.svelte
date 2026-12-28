<script lang="ts">
    import DetailPage from '@/components/DetailPage.svelte';
    import LocationMap from '@/components/LocationMap.svelte';
    import { dateTime, placeName } from '@/lib/format';
    import { index } from '@/routes/admin/firewall-rules';
    import type { CrudShow, IpLookup, Place } from '@/types';

    let {
        item,
        can,
        seen,
        lookup,
    }: CrudShow<{
        id: string;
        ip: string;
        action: string;
        reason: string | null;
        expires_at: string | null;
        created_at: string;
    }> & {
        /** Where its last attack came from. */
        seen: Place | null;
        lookup?: IpLookup;
    } = $props();

    const spot = $derived(seen ?? lookup?.found);
    const place = $derived(placeName(spot));
    const unknown = $derived(lookup ? 'Tidak diketahui' : 'Mencari…');
</script>

<DetailPage
    {item}
    {can}
    url={index.url()}
    title={item.ip}
    rows={[
        {
            label: 'Tindakan',
            value: item.action === 'allow' ? 'Selalu diizinkan' : 'Diblokir',
        },
        { label: 'Perkiraan lokasi', value: place || unknown },
        { label: 'Jaringan', value: lookup?.found?.network ?? unknown },
        { label: 'Alasan', value: item.reason ?? '-' },
        {
            label: 'Berlaku sampai',
            value: item.expires_at ? dateTime(item.expires_at) : 'Seterusnya',
        },
        { label: 'Dibuat', value: dateTime(item.created_at) },
    ]}
>
    {#if spot && spot.latitude !== null && spot.longitude !== null}
        <LocationMap
            spots={[{ latitude: spot.latitude, longitude: spot.longitude }]}
            label={place}
        />
    {/if}
</DetailPage>
