<script lang="ts">
    import { tick } from 'svelte';
    import Icon from '@/components/Icon.svelte';
    import { fullDate, monthName } from '@/lib/format';
    import { placeNear } from '@/lib/popover';

    let {
        label,
        value = '',
        name,
        id,
        required = false,
        clock = false,
        onchange,
        ...rest
    }: {
        /** Read aloud together with the current choice. */
        label: string;
        /** "2026-12-25", or "2026-12-25T09:30" with a clock. */
        value?: string;
        name: string;
        id?: string;
        required?: boolean;
        /** Asks for the hour too. */
        clock?: boolean;
        onchange?: (value: string) => void;
        'aria-invalid'?: boolean;
        'aria-describedby'?: string;
    } = $props();

    const WEEKDAYS = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    const MONTHS = Array.from({ length: 12 }, (_, month) =>
        new Date(2000, month).toLocaleDateString('id-ID', { month: 'long' }),
    );

    const uid = $props.id();
    const pad = (part: number): string => String(part).padStart(2, '0');
    const keyOf = (date: Date): string =>
        `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
    const dateOf = (key: string): Date => new Date(`${key}T00:00`);

    /** The value can come from the address bar, so anything that is not a date counts as empty. */
    let date = $derived.by(() => {
        const key = value.slice(0, 10);

        return /^\d{4}-\d\d-\d\d$/.test(key) && !isNaN(+dateOf(key)) ? key : '';
    });
    let time = $derived(value.slice(11, 16));
    let open = $state(false);
    let missing = $state(false);
    let today = $state('');
    /** The day the keyboard is on; its month is the one on screen. */
    let active = $state(keyOf(new Date()));
    let place = $state('');
    let trigger: HTMLButtonElement;
    let panel: HTMLElement;

    const shownMonth = $derived(dateOf(active).getMonth());
    const shownYear = $derived(dateOf(active).getFullYear());
    /** Ten years either way, and further when the date itself is. */
    const years = $derived.by(() => {
        const now = new Date().getFullYear();
        const first = Math.min(now - 10, shownYear);

        return Array.from(
            { length: Math.max(now + 10, shownYear) - first + 1 },
            (_, index) => first + index,
        );
    });

    /** Always six weeks from a Monday, so the panel never changes height. */
    const weeks = $derived.by(() => {
        const at = dateOf(active);
        const [year, month] = [at.getFullYear(), at.getMonth()];
        const before = (new Date(year, month, 1).getDay() + 6) % 7;

        return Array.from({ length: 6 }, (_, week) =>
            Array.from({ length: 7 }, (_, day) =>
                keyOf(new Date(year, month, 1 - before + week * 7 + day)),
            ),
        );
    });

    const position = (): void => {
        place = placeNear(trigger, panel);
    };

    async function toggled(event: ToggleEvent): Promise<void> {
        open = event.newState === 'open';

        if (!open) {
            // The day is about to disappear; do not let the keyboard's place go with it.
            if (panel.contains(document.activeElement)) {
                trigger.focus({ preventScroll: true });
            }

            return;
        }

        today = keyOf(new Date());
        active = date || today;
        // Only once it is on screen: nothing hidden has a size or can take the focus.
        await new Promise(requestAnimationFrame);
        position();
        focusDay();
    }

    const focusDay = (): void =>
        panel
            .querySelector<HTMLElement>('[tabindex="0"]')
            ?.focus({ preventScroll: true });

    /** The same day in another month, or the last one there is. */
    function turn(months: number): void {
        const at = dateOf(active);
        const last = new Date(at.getFullYear(), at.getMonth() + months + 1, 0);

        last.setDate(Math.min(at.getDate(), last.getDate()));
        active = keyOf(last);
    }

    function step(days: number): void {
        const at = dateOf(active);
        at.setDate(at.getDate() + days);
        active = keyOf(at);
    }

    async function move(event: KeyboardEvent): Promise<void> {
        const weekday = (dateOf(active).getDay() + 6) % 7;
        const days = {
            ArrowLeft: -1,
            ArrowRight: 1,
            ArrowUp: -7,
            ArrowDown: 7,
            Home: -weekday,
            End: 6 - weekday,
        }[event.key];
        const months = { PageUp: -1, PageDown: 1 }[event.key];

        if (days === undefined && months === undefined) {
            return;
        }

        event.preventDefault();

        if (days !== undefined) {
            step(days);
        } else if (months !== undefined) {
            turn(event.shiftKey ? months * 12 : months);
        }

        await tick();
        focusDay();
    }

    const sent = $derived(date && clock ? `${date}T${time}` : date);

    function choose(key: string): void {
        date = key;
        time = key && (time || '23:59');
        missing = false;
        panel.hidePopover();
        onchange?.(sent);
    }
</script>

<svelte:window
    onscrollcapture={() => open && position()}
    onresize={() => open && position()}
/>

<div class={['date', { clock }]}>
    <button
        bind:this={trigger}
        {id}
        type="button"
        class={['control', { blank: !date }]}
        popovertarget="{uid}-panel"
        role="combobox"
        aria-haspopup="dialog"
        aria-controls="{uid}-panel"
        aria-expanded={open}
        aria-label="{label}: {date ? fullDate(date) : 'pilih tanggal'}"
        {...rest}
        aria-invalid={missing || rest['aria-invalid']}
        onkeydown={(event) => {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                panel.showPopover();
            }
        }}
    >
        <span>{date ? fullDate(date) : 'Pilih tanggal'}</span>
        <Icon name="calendar" />
    </button>
    {#if clock}
        <input
            class="control"
            type="time"
            aria-label="Jam, {label.toLowerCase()}"
            required={Boolean(date)}
            disabled={!date}
            bind:value={time}
            onchange={() => onchange?.(sent)}
        />
    {/if}
    <!-- Not type="hidden": the browser checks "required" only on fields that can be filled in. -->
    <input
        class="sent"
        {name}
        {required}
        value={sent}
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
    {#if missing}
        <p role="alert">Pilih tanggalnya.</p>
    {/if}

    <div
        bind:this={panel}
        id="{uid}-panel"
        class="panel"
        popover="auto"
        role="dialog"
        aria-label={label}
        style={place}
        onbeforetoggle={toggled}
    >
        {#if open}
            <header>
                <button
                    class="button ghost square"
                    type="button"
                    aria-label="Bulan sebelumnya"
                    onclick={() => turn(-1)}
                >
                    <Icon name="left" />
                </button>
                <select
                    class="control"
                    aria-label="Bulan"
                    value={shownMonth}
                    onchange={(event) => turn(Number(event.currentTarget.value) - shownMonth)}
                >
                    {#each MONTHS as month, index (month)}
                        <option value={index}>{month}</option>
                    {/each}
                </select>
                <select
                    class="control"
                    aria-label="Tahun"
                    value={shownYear}
                    onchange={(event) => turn((Number(event.currentTarget.value) - shownYear) * 12)}
                >
                    {#each years as year (year)}
                        <option value={year}>{year}</option>
                    {/each}
                </select>
                <button
                    class="button ghost square"
                    type="button"
                    aria-label="Bulan berikutnya"
                    onclick={() => turn(1)}
                >
                    <Icon name="right" />
                </button>
            </header>
            <table role="grid" aria-label={monthName(active.slice(0, 7))}>
                <thead>
                    <tr>
                        {#each WEEKDAYS as weekday (weekday)}
                            <th scope="col" abbr={weekday}>{weekday.slice(0, 3)}</th>
                        {/each}
                    </tr>
                </thead>
                <tbody>
                    {#each weeks as week (week[0])}
                        <tr>
                            {#each week as key (key)}
                                <td role="gridcell" aria-selected={key === date}>
                                    <button
                                        type="button"
                                        class={{
                                            other: key.slice(0, 7) !== active.slice(0, 7),
                                            today: key === today,
                                            chosen: key === date,
                                        }}
                                        tabindex={key === active ? 0 : -1}
                                        aria-label={fullDate(key)}
                                        aria-current={key === today ? 'date' : undefined}
                                        onclick={() => choose(key)}
                                        onkeydown={move}
                                    >
                                        {Number(key.slice(8))}
                                    </button>
                                </td>
                            {/each}
                        </tr>
                    {/each}
                </tbody>
            </table>
            <footer>
                <button class="button ghost" type="button" onclick={() => choose(today)}>
                    Hari ini
                </button>
                {#if !required && date}
                    <button class="button ghost" type="button" onclick={() => choose('')}>
                        Kosongkan
                    </button>
                {/if}
            </footer>
        {/if}
    </div>
</div>

<style lang="scss">
    .date {
        position: relative;
        min-width: 0;

        > p {
            margin-top: 0.4rem;
            color: var(--danger);
            font-size: 0.8125rem;
        }

        &.clock {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 7.5rem;
            gap: 0.5rem;

            > p {
                grid-column: 1 / -1;
                margin-top: 0;
            }
        }
    }

    .sent {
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

    button.control {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        padding-right: 0.55rem;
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

    input:disabled {
        opacity: 0.5;
    }

    .panel {
        position: fixed;
        inset: auto;
        width: min(19rem, calc(100vw - 1rem));
        max-height: calc(100dvh - 1rem);
        margin: 0;
        padding: 0.5rem;
        overflow-y: auto;
        border: 1px solid var(--line);
        border-radius: var(--radius-large);
        background: var(--raised);
        box-shadow: var(--shadow);
        color: var(--ink);
    }

    header,
    footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    header {
        gap: 0.25rem;
        margin-bottom: 0.25rem;

        // Narrow, so "September" fits on a phone.
        .button {
            flex: none;
            width: 2rem;
        }

        select {
            min-width: 0;
            padding: 0 1.6rem 0 0.5rem;

            &:last-of-type {
                flex: 0 0 5rem;
            }
        }
    }

    footer {
        margin-top: 0.25rem;
        padding-top: 0.25rem;
        border-top: 1px solid var(--line);
    }

    table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }

    th {
        height: 1.75rem;
        padding: 0;
        color: var(--ink-soft);
        font-size: 0.75rem;
        font-weight: 500;
        text-align: center;
    }

    td {
        padding: 1px;

        button {
            width: 100%;
            height: var(--control);
            padding: 0;
            border: 1px solid transparent;
            border-radius: var(--radius);
            background: none;
            color: var(--ink);
            font: inherit;
            font-variant-numeric: tabular-nums;
            cursor: pointer;

            &:hover {
                background: var(--hover);
            }

            &:focus-visible {
                border-color: var(--accent);
                outline: 3px solid var(--tint);
                outline-offset: 0;
            }

            &.other {
                color: var(--ink-soft);
            }

            &.today {
                color: var(--accent);
                font-weight: 600;
            }

            &.chosen {
                background: var(--primary);
                color: #fff;
                font-weight: 600;
            }
        }
    }
</style>
