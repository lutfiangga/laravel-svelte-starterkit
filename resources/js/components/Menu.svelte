<script lang="ts">
    import type { Snippet } from 'svelte';

    let {
        label,
        trigger,
        class: style = 'button outline',
        beside = false,
        children,
    }: {
        /** Read aloud for the button; also its tooltip. */
        label: string;
        /** What the button shows. */
        trigger: Snippet;
        class?: string;
        /** Open to the right of the button instead of under it. */
        beside?: boolean;
        /** Links, buttons, or labels with a checkbox. */
        children: Snippet;
    } = $props();

    const id = $props.id();
    let panel: HTMLElement;
    let open = $state(false);
    let place = $state<Record<'top' | 'bottom' | 'left' | 'right', string>>();

    function hide(): void {
        if (panel?.matches(':is(:popover-open, .popover-open)')) {
            panel.hidePopover();
        }
    }

    /** Fixed to the screen, so a scrolling table never cuts the menu off. */
    function position(event: MouseEvent & { currentTarget: HTMLElement }) {
        const box = event.currentTarget.getBoundingClientRect();
        const low = box.bottom > innerHeight * 0.65;

        if (beside) {
            place = {
                top: low ? 'auto' : `${box.top}px`,
                bottom: low ? `${innerHeight - box.bottom}px` : 'auto',
                left: `${box.right + 8}px`,
                right: 'auto',
            };

            return;
        }

        const toLeft = box.left + box.width / 2 > innerWidth / 2;

        place = {
            top: low ? 'auto' : `${box.bottom + 4}px`,
            bottom: low ? `${innerHeight - box.top + 4}px` : 'auto',
            left: toLeft ? 'auto' : `${box.left}px`,
            right: toLeft
                ? `${document.documentElement.clientWidth - box.right}px`
                : 'auto',
        };
    }

    function toggled(event: ToggleEvent): void {
        open = event.newState === 'open';

        if (open) {
            addEventListener('scroll', hide, { capture: true, once: true });
        }
    }

    /** Ticking a box keeps the menu open; choosing an action closes it. */
    function chosen(event: MouseEvent): void {
        if ((event.target as HTMLElement).closest('a, button')) {
            hide();
        }
    }
</script>

<button
    type="button"
    class={style}
    popovertarget={id}
    aria-label={label}
    title={label}
    aria-expanded={open}
    onclick={position}
>
    {@render trigger()}
</button>
<!-- svelte-ignore a11y_click_events_have_key_events, a11y_no_static_element_interactions -->
<div
    {id}
    bind:this={panel}
    popover="auto"
    class="menu"
    style:top={place?.top}
    style:bottom={place?.bottom}
    style:left={place?.left}
    style:right={place?.right}
    onbeforetoggle={toggled}
    onclick={chosen}
>
    {#if open}
        {@render children()}
    {/if}
</div>

<style lang="scss">
    .menu {
        position: fixed;
        min-width: 12rem;
        max-width: calc(100vw - 2rem);
        margin: 0;
        padding: 0.25rem;
        border: 1px solid var(--line);
        border-radius: var(--radius-large);
        background: var(--raised);
        box-shadow: var(--shadow);
        color: var(--ink);

        :global(:is(a, button, label)) {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            width: 100%;
            min-height: calc(var(--control) - 0.125rem);
            padding: 0 0.6rem;
            border: 0;
            border-radius: var(--radius);
            background: none;
            text-align: left;
            text-decoration: none;
            cursor: pointer;
        }

        :global(:is(a, button, label):hover) {
            background: var(--hover);
        }

        :global(:focus-visible) {
            outline-offset: -2px;
        }

        :global(.icon) {
            color: var(--ink-soft);
        }

        :global(:is(.danger, .danger .icon)) {
            color: var(--danger);
        }

        :global(hr) {
            margin: 0.25rem -0.25rem;
            border: 0;
            border-top: 1px solid var(--line);
        }
    }
</style>
