<script lang="ts">
    import type { Snippet } from 'svelte';

    let {
        d,
        viewBox,
        whole = false,
    }: {
        /** One path drawn as five parallel lines, with light running along every stroke. */
        d: string;
        viewBox: string;
        /** Fit the whole drawing instead of filling the space. */
        whole?: boolean;
    } = $props();

    const id = $props.id();
    /** Browsers restart a dash pattern at every "M", so each stroke gets its own light. */
    const strokes = $derived(d.split(/(?=M)/));
    /** Longest first; stacked, they fade out like a tail. */
    const TAIL = Array.from({ length: 12 }, (_, step) => 0.4 - step * 0.03);
</script>

{#snippet mask(part: string, content: Snippet)}
    <mask
        id="{id}-{part}"
        maskUnits="userSpaceOnUse"
        x="-200"
        y="-200"
        width="1200"
        height="1200"
    >
        {@render content()}
    </mask>
{/snippet}

<!-- White shows, black hides: the gaps are see-through, so any background works. -->
{#snippet lines()}
    {#each [44, 34, 24, 14, 4] as width, index (width)}
        <path
            {d}
            stroke-width={width}
            stroke={index % 2 ? '#000' : '#fff'}
        />
    {/each}
{/snippet}

{#snippet lights()}
    {#each strokes as stroke, index (stroke)}
        {#each TAIL as length (length)}
            <path
                class="light"
                d={stroke}
                pathLength="1"
                stroke-width="46"
                style:--length="{length}px"
                style:animation-delay="{index * 0.35}s"
            />
        {/each}
    {/each}
{/snippet}

<svg
    {viewBox}
    preserveAspectRatio="xMidYMid {whole ? 'meet' : 'slice'}"
    aria-hidden="true"
>
    {@render mask('lines', lines)}
    {@render mask('lights', lights)}
    <g mask="url(#{id}-lines)">
        <path {d} class="track" stroke-width="44" />
        <g mask="url(#{id}-lights)">
            <path {d} class="lit" stroke-width="44" />
        </g>
    </g>
</svg>

<style lang="scss">
    @use '../../scss/mixins' as *;

    path {
        fill: none;
        stroke-linejoin: round;
    }

    .track {
        stroke: var(--track, currentcolor);
    }

    .lit {
        stroke: var(--lit, var(--brand));
    }

    .light {
        stroke: #fff;
        stroke-opacity: 0.16;
        stroke-dasharray: var(--length) 3px;
        // With px: browsers cannot animate a calc() of bare numbers.
        stroke-dashoffset: var(--length);

        @include motion-ok {
            animation: run 4.5s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
    }

    @keyframes run {
        70%,
        100% {
            stroke-dashoffset: calc(var(--length) - 1.45px);
        }
    }
</style>
