<script lang="ts">
    let {
        legend,
        name,
        options,
        selected = [],
        error,
    }: {
        legend: string;
        /** Sent as a list, so without brackets: "roles". */
        name: string;
        options: { value: string; label: string }[];
        selected?: string[];
        error?: string;
    } = $props();
</script>

<fieldset>
    <legend>{legend}</legend>
    <div>
        {#each options as option (option.value)}
            <label>
                <input
                    type="checkbox"
                    name="{name}[]"
                    value={option.value}
                    checked={selected.includes(option.value)}
                />
                {option.label}
            </label>
        {/each}
    </div>
    {#if error}
        <p>{error}</p>
    {/if}
</fieldset>

<style lang="scss">
    @use '../../scss/mixins' as *;

    fieldset {
        min-width: 0;
        margin: 0;
        border: 0;
    }

    legend {
        // Floated, or the browser draws it on top of the fieldset's border.
        float: left;
        width: 100%;
        padding: 0;
        font-weight: 500;
    }

    div {
        clear: both;
        display: flex;
        flex-wrap: wrap;
        gap: 0.4rem;
        clear: both;
        padding-top: 0.5rem;
    }

    label {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        min-height: var(--control);
        padding: 0 0.75rem;
        border: 1px solid var(--line);
        border-radius: var(--radius);
        background: var(--raised);
        cursor: pointer;

        &:hover {
            border-color: var(--field);
        }

        &:has(:checked) {
            border-color: color-mix(in srgb, var(--primary) 60%, transparent);
            background: var(--tint);
        }
    }

    p {
        margin-top: 0.4rem;
        color: var(--danger);
        font-size: 0.8125rem;
    }

    // Di kartu pengaturan: judul di kiri, pilihan di kanan.
    @include from(48rem) {
        :global(.settings) {
            legend {
                float: left;
                width: 15rem;
                padding-top: 0.4rem;
            }

            div,
            p {
                clear: none;
                margin-left: 16.5rem;
                padding-top: 0;
            }
        }
    }
</style>
