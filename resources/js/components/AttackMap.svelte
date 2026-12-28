<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import LocationMap from '@/components/LocationMap.svelte';
    import { dateTime, placeName } from '@/lib/format';
    import { show as showAttack } from '@/routes/admin/firewall-events';
    import type { AttackPlace } from '@/types';

    /** The page must also offer the optional prop "attackers", see DashboardService::attacksFrom(). */
    let { places }: { places: AttackPlace[] } = $props();

    // As text first: a search in the table sends the same places again, and that must not redraw the map.
    const sent = $derived(JSON.stringify(places));
    const spots = $derived(
        (JSON.parse(sent) as AttackPlace[]).map((place) => ({ ...place, name: placeName(place) })),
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
</script>

<LocationMap {spots} label="asal penyerang" inside={attacksFrom} />
