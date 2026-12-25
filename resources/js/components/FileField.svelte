<script lang="ts">
    import Icon from '@/components/Icon.svelte';

    let {
        id,
        name,
        accept = '',
        maxMegabytes,
        required = false,
        link = false,
        current,
        ...rest
    }: {
        id: string;
        name: string;
        /** Extensions, e.g. ".jpg,.png". */
        accept?: string;
        /** Warns before uploading; the server still decides. */
        maxMegabytes?: number;
        required?: boolean;
        /** Also takes an address, sent as "{name}_link"; pair with $fileLinks in the request class. */
        link?: boolean;
        /** Address of the image that is already stored. */
        current?: string | null;
        'aria-invalid'?: boolean;
        'aria-describedby'?: string;
    } = $props();

    let input: HTMLInputElement;
    let file = $state<File>();
    let address = $state('');
    let over = $state(false);
    let problem = $state('');

    const preview = $derived(
        file?.type.startsWith('image/') ? URL.createObjectURL(file) : undefined,
    );

    $effect(() => {
        const url = preview;

        return () => url && URL.revokeObjectURL(url);
    });

    // A form that was sent successfully empties its fields without telling them.
    $effect(() => {
        const form = input.form;
        const clear = () => setTimeout(() => (file = input.files?.[0]));
        form?.addEventListener('reset', clear);

        return () => form?.removeEventListener('reset', clear);
    });

    const size = (bytes: number): string =>
        bytes < 1024 * 1024
            ? `${Math.max(1, Math.round(bytes / 1024))} KB`
            : `${(bytes / 1024 / 1024).toFixed(1).replace('.', ',')} MB`;

    /** A dropped file skips the "accept" filter of the file picker, so it is checked here. */
    function picked(): void {
        const chosen = input.files?.[0];
        const allowed = accept.split(',').filter(Boolean);
        problem = '';

        if (
            chosen &&
            allowed.length &&
            !allowed.some((end) => chosen.name.toLowerCase().endsWith(end))
        ) {
            problem = `File harus berupa ${allowed.map((end) => end.slice(1).toUpperCase()).join(', ')}.`;
        } else if (
            chosen &&
            maxMegabytes &&
            chosen.size > maxMegabytes * 1024 * 1024
        ) {
            problem = `Ukuran file maksimal ${maxMegabytes} MB, yang ini ${size(chosen.size)}.`;
        }

        if (problem) {
            input.value = '';
        }

        file = input.files?.[0];

        if (file) {
            address = '';
        }
    }

    function remove(): void {
        input.value = '';
        picked();
        input.focus();
    }

    /** An image dragged from another site arrives as an address, not as a file. */
    function dropped(event: DragEvent): void {
        over = false;
        const url = event.dataTransfer?.getData('text/uri-list');

        if (link && url && !event.dataTransfer?.files.length) {
            event.preventDefault();
            input.value = '';
            picked();
            address = url.split('\n')[0].trim();
        }
    }

    /** Missing the box would otherwise open the file and lose everything typed so far. */
    function guard(event: DragEvent): void {
        if (
            event.dataTransfer?.types.includes('Files') &&
            !(event.target as Element).matches('input[type=file]')
        ) {
            event.preventDefault();
        }
    }
</script>

<svelte:window ondragover={guard} ondrop={guard} />

<div class="file">
    <div class={['drop', { over, filled: file }]}>
        <!-- The input covers the whole box, so clicking and dropping both work without extra code. -->
        <input
            bind:this={input}
            {id}
            {name}
            {accept}
            {...rest}
            type="file"
            required={required && !address}
            onchange={picked}
            ondragenter={() => (over = true)}
            ondragleave={() => (over = false)}
            ondrop={dropped}
        />
        {#if preview ?? (file ? undefined : current)}
            <img src={preview ?? current} alt="" />
        {:else}
            <span class="sign"><Icon name="upload" /></span>
        {/if}
        <span class="text">
            {#if file}
                <b>{file.name}</b>
                <small>{size(file.size)}</small>
            {:else}
                <span><b>Pilih file</b> atau seret ke sini</span>
                {#if current}<small>Menggantikan gambar yang sekarang.</small>{/if}
            {/if}
        </span>
        {#if file}
            <button
                class="button ghost square"
                type="button"
                aria-label="Batalkan {file.name}"
                onclick={remove}
            >
                <Icon name="close" />
            </button>
        {/if}
    </div>
    {#if link && !file}
        <input
            class="control"
            type="url"
            name="{name}_link"
            bind:value={address}
            placeholder="Atau tempel link, https://…"
            aria-label="Link file"
            pattern="https://.+"
            title="Link harus diawali https://"
            maxlength="2000"
            autocomplete="off"
        />
    {/if}
    {#if problem}
        <p role="alert">{problem}</p>
    {/if}
</div>

<style lang="scss">
    .file {
        display: grid;
        gap: 0.5rem;
        min-width: 0;
    }

    .drop {
        position: relative;
        display: flex;
        align-items: center;
        gap: 0.85rem;
        min-height: 5rem;
        padding: 0.75rem 1rem;
        border: 1px dashed var(--field);
        border-radius: var(--radius-large);
        background: var(--raised);
        color: var(--ink-soft);

        &:hover {
            border-color: var(--ink-soft);
        }

        &:focus-within {
            border-color: var(--accent);
        }

        &.over {
            border-color: var(--accent);
            background: var(--tint);
        }

        &.filled {
            border-style: solid;
        }

        &:has([aria-invalid='true']) {
            border-color: var(--danger);
        }

        input {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;

            &::file-selector-button {
                cursor: pointer;
            }
        }

        // Above the input, or it could not be clicked.
        .button {
            position: relative;
            margin-left: auto;
        }
    }

    .sign,
    img {
        flex: none;
        width: 3rem;
        height: 3rem;
        border-radius: var(--radius);
    }

    .sign {
        display: grid;
        place-items: center;
        background: var(--hover);
    }

    img {
        object-fit: cover;
    }

    .text {
        display: grid;
        gap: 0.1rem;
        min-width: 0;
        overflow-wrap: anywhere;

        b {
            color: var(--ink);
        }
    }

    small {
        font-size: 0.8125rem;
    }

    p {
        color: var(--danger);
        font-size: 0.8125rem;
    }
</style>
