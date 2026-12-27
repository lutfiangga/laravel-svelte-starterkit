<script lang="ts">
    import Icon from '@/components/Icon.svelte';

    const MIN = 80;
    const MAX = 150;
    const presets = [
        { label: 'Kecil', value: 90 },
        { label: 'Normal', value: 100 },
        { label: 'Besar', value: 115 },
        { label: 'Sangat besar', value: 130 },
    ];

    const id = $props.id();
    let size = $state(Number(localStorage.getItem('font-size')) || 100);
    let place = $state({ top: 0, right: 0 });

    /** Every size in the app is in rem, so this one number scales all of it. app.blade.php restores it. */
    function apply(value: number): void {
        size = Math.min(MAX, Math.max(MIN, Math.round(value) || 100));
        document.documentElement.style.fontSize = `${size}%`;
        localStorage.setItem('font-size', String(size));
    }

    /** Half-typed numbers ("1" of "120") wait until they are finished. */
    function typed(event: Event & { currentTarget: HTMLInputElement }): void {
        const value = event.currentTarget.valueAsNumber;

        if (value >= MIN && value <= MAX) {
            apply(value);
        }
    }

    function finished(event: Event & { currentTarget: HTMLInputElement }): void {
        apply(event.currentTarget.valueAsNumber);
        event.currentTarget.value = String(size);
    }

    function position(event: MouseEvent & { currentTarget: HTMLElement }): void {
        const box = event.currentTarget.getBoundingClientRect();
        const width = document.documentElement.clientWidth;

        place = {
            top: box.bottom + 8,
            right: Math.max(8, Math.min(width - box.right, width - 296)),
        };
    }
</script>

<button
    class="button ghost square"
    type="button"
    aria-label="Ukuran huruf"
    title="Ukuran huruf"
    popovertarget={id}
    onclick={position}
>
    <Icon name="text" />
</button>

<div
    {id}
    class="panel"
    popover="auto"
    role="group"
    aria-label="Ukuran huruf"
    style:top={`${place.top}px`}
    style:right={`${place.right}px`}
>
    <div class="presets">
        {#each presets as preset (preset.value)}
            <label>
                <input
                    class="visually-hidden"
                    type="radio"
                    name={`${id}-preset`}
                    checked={size === preset.value}
                    onchange={() => apply(preset.value)}
                />
                <span aria-hidden="true" style:font-size={`${preset.value * 0.18}px`}>
                    Aa
                </span>
                {preset.label}
            </label>
        {/each}
    </div>
    <div class="custom">
        <input
            type="range"
            aria-label="Atur sendiri ukuran huruf"
            min={MIN}
            max={MAX}
            value={size}
            oninput={typed}
        />
        <input
            type="number"
            aria-label="Ukuran huruf dalam persen"
            min={MIN}
            max={MAX}
            value={size}
            oninput={typed}
            onchange={finished}
        />
        <span aria-hidden="true">%</span>
    </div>
</div>

<style lang="scss">
    // In px on purpose: a panel that grew along would pull the slider away from under the finger.
    .panel {
        position: fixed;
        inset: auto;
        width: 288px;
        margin: 0;
        padding: 12px;
        border: 1px solid var(--line);
        border-radius: 12px;
        background: var(--raised);
        box-shadow: var(--shadow);
        color: var(--ink);
        font-size: 14px;
    }

    .presets {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 6px;
    }

    label {
        display: grid;
        place-items: center;
        align-content: end;
        height: 64px;
        padding-bottom: 8px;
        border: 1px solid var(--line);
        border-radius: 8px;
        cursor: pointer;

        &:hover {
            background: var(--hover);
        }

        &:has(:checked) {
            border-color: var(--accent);
            background: var(--tint);
        }

        &:has(:focus-visible) {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
        }

        span {
            font-weight: 500;
            line-height: 1.3;
        }
    }

    .custom {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 12px;
    }

    [type='range'] {
        flex: 1;
        min-width: 0;
        height: 32px;
        margin: 0;
        accent-color: var(--primary);
        cursor: pointer;
    }

    [type='number'] {
        width: 60px;
        height: 36px;
        padding: 0 8px;
        border: 1px solid var(--field);
        border-radius: 6px;
        background: var(--paper);
        // Safari on iPhone zooms the page in on anything smaller.
        font-size: 16px;
        text-align: right;
        appearance: textfield;

        &::-webkit-inner-spin-button {
            display: none;
        }
    }
</style>
