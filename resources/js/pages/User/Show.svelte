<script lang="ts">
    import { page, router } from '@inertiajs/svelte';
    import ConfirmDialog from '@/components/ConfirmDialog.svelte';
    import DetailPage from '@/components/DetailPage.svelte';
    import { dateTime } from '@/lib/format';
    import { index } from '@/routes/admin/users';
    import { reset } from '@/routes/admin/users/two-factor';
    import type { CrudShow } from '@/types';

    let {
        item,
        can,
    }: CrudShow<{
        id: string;
        name: string;
        email: string;
        roles: string[];
        two_factor: boolean;
        created_at: string;
    }> = $props();

    let confirmReset: ConfirmDialog;
</script>

<DetailPage
    {item}
    {can}
    url={index.url()}
    title={item.name}
    rows={[
        { label: 'Email', value: item.email },
        { label: 'Peran', value: item.roles.join(', ') || 'Belum ada' },
        {
            label: 'Login dua langkah',
            value: item.two_factor ? 'Aktif' : 'Belum aktif',
        },
        { label: 'Dibuat', value: dateTime(item.created_at) },
    ]}
>
    {#snippet actions()}
        {#if item.two_factor && can.update && item.id !== page.props.auth.user?.id}
            <button
                class="button outline"
                type="button"
                onclick={() => confirmReset.open()}
            >
                Matikan login dua langkah
            </button>
        {/if}
    {/snippet}
</DetailPage>

<ConfirmDialog
    bind:this={confirmReset}
    title="Matikan login dua langkah?"
    text="Pakai ini kalau {item.name} kehilangan HP dan kode cadangannya. Pastikan dulu yang meminta memang orangnya."
    action="Matikan"
    onconfirm={() => router.delete(reset(item.id))}
/>
