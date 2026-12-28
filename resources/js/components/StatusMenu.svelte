<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import Icon from '@/components/Icon.svelte';
    import Menu from '@/components/Menu.svelte';
    import type { Tone } from '@/types';

    let {
        id,
        url,
        field,
        label,
        value,
        text,
        tone = 'quiet',
        options,
    }: {
        /** The record to change. */
        id: string;
        /** The Route::crud() address; its controller must list the field in $bulkEditable. */
        url: string;
        field: string;
        /** What the field is called, e.g. "Status". */
        label: string;
        value: string;
        /** How the current value is shown. */
        text: string;
        tone?: Tone;
        options: Record<string, string>;
    } = $props();

    const change = (to: string): void =>
        router.post(
            `${url}/bulk`,
            { action: 'update', ids: [id], field, value: to },
            { preserveScroll: true, preserveState: true },
        );
</script>

<Menu label="Ubah {label.toLowerCase()}, sekarang {text}" class="tone quick {tone}">
    {#snippet trigger()}{text} <Icon name="down" />{/snippet}
    {#each Object.entries(options) as [key, option] (key)}
        <button type="button" disabled={key === value} onclick={() => change(key)}>
            {option}
            {#if key === value}<Icon name="check" />{/if}
        </button>
    {/each}
</Menu>

<style lang="scss">
    :global(.quick) {
        cursor: pointer;

        &:hover {
            border-color: var(--tone);
        }

        :global(.icon) {
            width: 0.75rem;
            height: 0.75rem;
        }
    }
</style>
