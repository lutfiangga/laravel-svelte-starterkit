<script lang="ts">
    import { tick } from 'svelte';
    import Icon from '@/components/Icon.svelte';
    import { followKeyboard, visibleArea } from '@/lib/popover';

    let {
        label,
        options,
        value = '',
        name,
        id,
        placeholder = 'Pilih',
        empty,
        required = false,
        onchange,
        ...rest
    }: {
        /** Read aloud together with the current choice. */
        label: string;
        /** value => label, as Laravel sends it. */
        options: Record<string, string>;
        value?: string;
        /** Sends the choice along with the form around it. */
        name?: string;
        id?: string;
        /** Shown while nothing is chosen. */
        placeholder?: string;
        /** Adds a first row with this text that clears the choice. */
        empty?: string;
        required?: boolean;
        onchange?: (value: string) => void;
        'aria-invalid'?: boolean;
        'aria-describedby'?: string;
    } = $props();

    /** More rows than anyone scrolls through; typing narrows them down. */
    const LIMIT = 100;

    const uid = $props.id();
    let selected = $derived(value);
    let open = $state(false);
    let missing = $state(false);
    let search = $state('');
    let active = $state(0);
    let place = $state('');
    let trigger: HTMLButtonElement;
    let panel: HTMLElement;
    let input = $state<HTMLInputElement>();

    const matches = $derived.by(() => {
        const words = search.toLowerCase().split(/\s+/).filter(Boolean);
        const found = Object.entries(options).filter(([, text]) =>
            words.every((word) => text.toLowerCase().includes(word)),
        );

        return empty !== undefined && !words.length
            ? [['', empty], ...found]
            : found;
    });
    const rows = $derived(matches.slice(0, LIMIT));

    /** Fixed to the screen, on the side with the most room; the phone keyboard counts as used room. */
    function position(): void {
        const box = trigger.getBoundingClientRect();
        const { top, bottom } = visibleArea();
        const up = bottom - box.bottom < 260 && box.top - top > bottom - box.bottom;
        const edge = up
            ? Math.min(box.top - 4, bottom)
            : Math.max(box.bottom + 4, top);
        const width = Math.min(Math.max(box.width, 224), innerWidth - 16);
        const left = Math.max(8, Math.min(box.left, innerWidth - width - 8));

        place = `left:${left}px;width:${width}px;max-height:${Math.max(160, Math.min(352, up ? edge - top : bottom - edge))}px;top:${edge}px;translate:0 ${up ? '-100%' : '0'}`;
    }

    async function toggled(event: ToggleEvent): Promise<void> {
        open = event.newState === 'open';

        if (!open) {
            // The search box is about to disappear; do not let the keyboard's place go with it.
            if (panel.contains(document.activeElement)) {
                trigger.focus({ preventScroll: true });
            }

            return;
        }

        search = '';
        position();
        active = Math.max(
            0,
            rows.findIndex(([key]) => key === selected),
        );
        // Only once it is on screen: nothing hidden can take the focus or scroll.
        await new Promise(requestAnimationFrame);
        reveal();

        // On a phone this would bring up the keyboard over the list.
        if (matchMedia('(pointer: fine)').matches) {
            input?.focus({ preventScroll: true });
        }
    }

    $effect(() => (open ? followKeyboard(position) : undefined));

    function reveal(): void {
        document
            .getElementById(`${uid}-${active}`)
            ?.scrollIntoView({ block: 'nearest' });
    }

    function choose(key: string): void {
        selected = key;
        missing = false;
        panel.hidePopover();
        onchange?.(key);
    }

    async function move(event: KeyboardEvent): Promise<void> {
        const step = { ArrowDown: 1, ArrowUp: -1 }[event.key];

        if (step && rows.length) {
            event.preventDefault();
            active = (active + step + rows.length) % rows.length;
            await tick();
            reveal();
        } else if (event.key === 'Enter') {
            // Never send the form from the search box.
            event.preventDefault();

            if (rows[active]) {
                choose(rows[active][0]);
            }
        } else if (event.key === 'Tab') {
            panel.hidePopover();
        }
    }

    function openByKey(event: KeyboardEvent): void {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            panel.showPopover();
        }
    }
</script>

<svelte:window
    onscrollcapture={() => open && position()}
    onresize={() => open && position()}
/>

<div class="combobox">
    <button
        bind:this={trigger}
        {id}
        type="button"
        role="combobox"
        class={['control', { blank: !options[selected] }]}
        popovertarget="{uid}-panel"
        aria-haspopup="listbox"
        aria-controls="{uid}-panel"
        aria-expanded={open}
        aria-label="{label}: {options[selected] ?? placeholder}"
        {...rest}
        aria-invalid={missing || rest['aria-invalid']}
        onkeydown={openByKey}
    >
        <span>{options[selected] ?? placeholder}</span>
        <Icon name="down" />
    </button>
    {#if name}
        <!-- Not type="hidden": the browser checks "required" only on fields that can be filled in. -->
        <input
            {name}
            {required}
            value={selected}
            tabindex="-1"
            aria-hidden="true"
            oninvalid={(event) => {
                event.preventDefault();
                missing = true;

                if (event.currentTarget.form?.querySelector(':invalid') === event.currentTarget) {
                    trigger.focus();
                }
            }}
        />
    {/if}
    {#if missing}
        <p role="alert">Pilih salah satu.</p>
    {/if}

    <div
        bind:this={panel}
        id="{uid}-panel"
        class="panel"
        popover="auto"
        style={place}
        onbeforetoggle={toggled}
    >
        {#if open}
            <div class="search">
                <Icon name="search" />
                <input
                    bind:this={input}
                    bind:value={search}
                    type="text"
                    role="combobox"
                    placeholder="Cari…"
                    autocomplete="off"
                    spellcheck="false"
                    aria-label="Cari {label.toLowerCase()}"
                    aria-expanded="true"
                    aria-controls="{uid}-list"
                    aria-activedescendant={rows.length
                        ? `${uid}-${active}`
                        : undefined}
                    oninput={() => (active = 0)}
                    onkeydown={move}
                />
            </div>
            <ul id="{uid}-list" role="listbox" aria-label={label}>
                {#each rows as [key, text], index (key)}
                    <!-- The keyboard is handled by the search box. -->
                    <!-- svelte-ignore a11y_click_events_have_key_events -->
                    <li
                        id="{uid}-{index}"
                        role="option"
                        aria-selected={key === selected}
                        class={{ active: index === active }}
                        onclick={() => choose(key)}
                        onpointermove={() => (active = index)}
                    >
                        <span>{text}</span>
                        {#if key === selected}<Icon name="check" />{/if}
                    </li>
                {/each}
            </ul>
            {#if !rows.length}
                <p class="note">Tidak ada yang cocok.</p>
            {:else if matches.length > LIMIT}
                <p class="note">
                    {matches.length - LIMIT} lagi. Ketik untuk mencari.
                </p>
            {/if}
        {/if}
    </div>
</div>

<style lang="scss">
    .combobox {
        position: relative;
        min-width: 0;

        > input {
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 1px;
            height: 1px;
            padding: 0;
            border: 0;
            opacity: 0;
            pointer-events: none;
        }

        > p {
            margin-top: 0.4rem;
            color: var(--danger);
            font-size: 0.8125rem;
        }
    }

    button {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        padding-right: 0.45rem;
        text-align: left;
        cursor: pointer;

        &.blank {
            color: var(--ink-soft);
        }

        span {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        :global(.icon) {
            color: var(--ink-soft);
        }
    }

    .panel {
        position: fixed;
        inset: auto;
        margin: 0;
        padding: 0;
        overflow: hidden;
        border: 1px solid var(--line);
        border-radius: var(--radius-large);
        background: var(--raised);
        box-shadow: var(--shadow);
        color: var(--ink);

        &:is(:popover-open, :global(.popover-open)) {
            display: flex;
            flex-direction: column;
        }
    }

    .search {
        display: flex;
        flex: none;
        align-items: center;
        gap: 0.5rem;
        padding: 0 0.75rem;
        border-bottom: 1px solid var(--line);
        color: var(--ink-soft);

        input {
            flex: 1;
            min-width: 0;
            height: 2.5rem;
            padding: 0;
            border: 0;
            outline: 0;
            background: none;
            color: var(--ink);

            @media (pointer: coarse) {
                font-size: 1rem;
            }
        }
    }

    ul {
        // Not "1": with only a max-height around it, some Safari versions make that zero high.
        flex: 0 1 auto;
        min-height: 0;
        margin: 0;
        padding: 0.25rem;
        overflow-y: auto;
        overscroll-behavior: contain;
        list-style: none;
    }

    li {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        min-height: calc(var(--control) - 0.125rem);
        padding: 0.25rem 0.5rem;
        border-radius: var(--radius);
        overflow-wrap: anywhere;
        cursor: pointer;

        &.active {
            background: var(--hover);
        }

        :global(.icon) {
            color: var(--accent);
        }
    }

    .note {
        padding: 0.5rem 0.75rem 0.75rem;
        color: var(--ink-soft);
        font-size: 0.8125rem;
    }
</style>
