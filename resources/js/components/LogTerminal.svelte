<script lang="ts">
    import { usePoll } from '@inertiajs/svelte';
    import type { Tone } from '@/types';

    let {
        label,
        lines: rows,
    }: {
        /** What the lines are, for screen readers. */
        label: string;
        lines: {
            id: string;
            created_at: string;
            tag: string;
            tone: Tone;
            text: string;
        }[];
    } = $props();

    // Like a real terminal: the newest line is at the bottom, and new lines appear by themselves.
    // Lists arrive newest first, so turning them around also settles lines from the same second.
    const lines = $derived(
        // Not toReversed() and toSorted(): iOS 15 has neither.
        [...rows]
            .reverse()
            .sort((a, b) => Date.parse(a.created_at) - Date.parse(b.created_at)),
    );
    let screen: HTMLElement;

    usePoll(5000, { only: ['items'] });

    $effect(() => {
        if (lines.length) {
            screen.scrollTop = screen.scrollHeight;
        }
    });
</script>

<!-- svelte-ignore a11y_no_noninteractive_tabindex -->
<div bind:this={screen} role="log" aria-label={label} tabindex="0">
    {#each lines as line (line.id)}
        <p>
            <time>{line.created_at.slice(0, 19).replace('T', ' ')}</time>
            <b class={line.tone}>{line.tag}</b>
            <span>{line.text}</span>
        </p>
    {:else}
        <p>Tidak ada yang cocok.</p>
    {/each}
</div>

<style lang="scss">
    @use '../../scss/mixins' as *;

    div {
        @include from(48rem) {
            display: grid;
            grid-template-columns: auto auto 1fr;
            align-content: start;
            column-gap: 1.5rem;
        }

        height: min(38rem, 65svh);
        padding: 1rem 1.25rem;
        overflow: auto;
        border: 1px solid var(--line);
        border-radius: var(--radius-large);
        background: #0a0a0a;
        color: #ededed;
        font-family: var(--mono);
        font-size: 0.8125rem;
        line-height: 1.7;
    }

    p {
        overflow-wrap: anywhere;

        @include from(48rem) {
            display: grid;
            grid-column: 1 / -1;
            grid-template-columns: subgrid;
        }
    }

    time {
        color: #9a9a9a;
    }

    b {
        margin-inline: 0.5rem;

        @include from(48rem) {
            margin: 0;
        }
    }

    span {
        display: block;
    }

    .good {
        color: #7fdc9a;
    }

    .info {
        color: #8ab8ff;
    }

    .busy {
        color: #ffcf66;
    }

    .bad {
        color: #ff8a80;
    }

    .quiet {
        color: #9a9a9a;
    }
</style>
