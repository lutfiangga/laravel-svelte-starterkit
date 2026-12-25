<script lang="ts">
    import type { HTMLInputAttributes } from 'svelte/elements';
    import Combobox from '@/components/Combobox.svelte';
    import FileField from '@/components/FileField.svelte';
    import Icon from '@/components/Icon.svelte';

    let {
        label,
        name,
        error,
        hint,
        multiline = false,
        maxMegabytes,
        link,
        current,
        options,
        ...rest
    }: {
        label: string;
        name: string;
        error?: string;
        hint?: string;
        multiline?: boolean;
        /** File inputs: warn before uploading; the server still decides. */
        maxMegabytes?: number;
        /** File inputs: also accept a pasted address; see FileField. */
        link?: boolean;
        /** File inputs: address of the image that is already stored. */
        current?: string | null;
        /** Turns the field into a searchable dropdown: value => label, as Laravel sends it. */
        options?: Record<string, string>;
    } & Omit<HTMLInputAttributes, 'name'> = $props();

    let shown = $state(false);

    const id = $props.id();
    const field = $derived({
        id,
        name,
        'aria-invalid': error ? true : undefined,
        'aria-describedby':
            [hint && `${id}-hint`, error && `${id}-error`]
                .filter(Boolean)
                .join(' ') || undefined,
    });
</script>

<div class="field">
    <!-- The star is for the eye only; the field itself already says it is required. -->
    <label for={id}>
        {label}{#if rest.required}<span class="star" aria-hidden="true">*</span>{/if}
    </label>
    {#if options}
        <Combobox
            {...field}
            {label}
            {options}
            value={String(rest.value ?? '')}
            required={Boolean(rest.required)}
            empty={rest.required ? undefined : 'Tidak dipilih'}
        />
    {:else if rest.type === 'file'}
        <FileField
            {...field}
            accept={rest.accept ?? ''}
            required={Boolean(rest.required)}
            {maxMegabytes}
            {link}
            {current}
        />
    {:else if multiline}
        <textarea
            class="control"
            {...field}
            rows="5"
            required={rest.required}
            minlength={rest.minlength}
            maxlength={rest.maxlength}
            value={rest.value}
        ></textarea>
    {:else if rest.type === 'password'}
        <div class="password">
            <input
                class="control"
                {...rest}
                {...field}
                type={shown ? 'text' : 'password'}
                autocapitalize="none"
                spellcheck="false"
            />
            <button
                class="button ghost square"
                type="button"
                aria-label="{shown ? 'Sembunyikan' : 'Tampilkan'} {label.toLowerCase()}"
                aria-controls={id}
                onclick={() => (shown = !shown)}
            >
                <Icon name={shown ? 'eye-off' : 'eye'} />
            </button>
        </div>
    {:else}
        <input class="control" {...rest} {...field} />
    {/if}
    {#if hint}
        <p id="{id}-hint" class="hint">{hint}</p>
    {/if}
    {#if error}
        <p id="{id}-error" class="error">{error}</p>
    {/if}
</div>

<style lang="scss">
    @use '../../scss/mixins' as *;

    .field {
        display: grid;
        gap: 0.4rem;
        align-content: start;
        min-width: 0;
    }

    label {
        font-weight: 500;
    }

    .star {
        margin-left: 0.2rem;
        color: var(--danger);
    }

    textarea {
        padding-block: 0.5rem;
        resize: vertical;
    }

    .password {
        position: relative;

        input {
            padding-right: calc(var(--control) + 0.25rem);

            // Edge draws its own eye, which would sit next to ours.
            &::-ms-reveal {
                display: none;
            }
        }

        button {
            position: absolute;
            top: 0;
            right: 0;
        }
    }

    .hint,
    .error {
        font-size: 0.8125rem;
    }

    .hint {
        color: var(--ink-soft);
    }

    .error {
        overflow-wrap: anywhere;
        color: var(--danger);
        white-space: pre-line;
    }

    // Di kartu pengaturan: label di kiri, isian di kanan.
    @include from(48rem) {
        :global(.settings) .field {
            grid-template-columns: 15rem minmax(0, 1fr);
            column-gap: 1.5rem;

            label {
                padding-top: 0.4rem;
            }

            .hint,
            .error {
                grid-column: 2;
            }
        }
    }
</style>
