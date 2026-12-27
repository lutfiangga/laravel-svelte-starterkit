<script lang="ts">
    import type { Snippet } from 'svelte';
    import LightField from '@/components/LightField.svelte';
    import SiteHeader from '@/components/SiteHeader.svelte';
    import Tracks from '@/components/Tracks.svelte';
    import BaseLayout from '@/layouts/BaseLayout.svelte';

    let {
        title,
        heading,
        text,
        art,
        children,
    }: {
        title: string;
        heading: string;
        /** One line under the heading. */
        text: string;
        /** A drawing that must stay whole, in place of the usual one that runs off the edges. */
        art?: { d: string; viewBox: string };
        children: Snippet;
    } = $props();
</script>

<BaseLayout {title}>
    <div class="split" data-theme="dark">
        <div class="side">
            <SiteHeader />
            <div class="box">
                <h1>{heading}</h1>
                <p class="intro">{text}</p>
                {@render children()}
            </div>
        </div>
        <div class="art">
            <LightField />
            {#if art}
                <Tracks {...art} whole />
            {:else}
                <Tracks
                    viewBox="0 0 400 500"
                    d="M-30 440H120A70 70 0 0 0 190 370V230A70 70 0 0 1 330 230V270A62 62 0 0 1 206 270M330 230V-30M64 530V130A66 66 0 0 1 196 130V-30"
                />
            {/if}
        </div>
    </div>
</BaseLayout>

<style lang="scss">
    @use '../../scss/mixins' as *;

    .split {
        display: grid;
        min-height: 100svh;
        background: var(--paper);
        color: var(--ink);

        @include from(60rem) {
            grid-template-columns: minmax(26rem, 34rem) 1fr;
        }
    }

    .side {
        display: grid;
        // Equal space above and below the form; the header sits in the upper part.
        grid-template-rows: 1fr auto 1fr;
        align-items: start;
    }

    .box {
        width: 100%;
        max-width: calc(22.5rem + 2 * var(--gutter));
        margin-inline: auto;
        padding: 1rem var(--gutter);

        .intro {
            margin: 0.4rem 0 1.75rem;
            color: var(--ink-soft);
        }

        :global(.back) {
            width: 100%;
            margin-top: 0.625rem;
        }

        :global(.other) {
            margin-top: 1.25rem;
            color: var(--ink-soft);
        }

        :global(.other a) {
            color: var(--ink);
        }

        :global(.submit) {
            margin-top: 0.25rem;
        }

        :global(.submit .button) {
            flex: 1;
        }
    }

    h1 {
        font-size: 1.625rem;
    }

    .art {
        --track: rgb(255 255 255 / 13%);
        --lit: #ff7a66;

        display: none;
        position: relative;
        border-left: 1px solid var(--line);

        @include from(60rem) {
            display: block;
        }

        // Out of the flow, or its own proportions make the page taller than the screen.
        :global(svg) {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
        }
    }
</style>
