<script lang="ts">
    import type { Snippet } from 'svelte';

    let { title, children }: { title: string; children: Snippet } = $props();

    const id = $props.id();
    let dialog: HTMLDialogElement;

    export function open(): void {
        dialog.showModal();
    }

    export function close(): void {
        dialog.close();
    }
</script>

<dialog bind:this={dialog} aria-labelledby={id}>
    <h2 {id}>{title}</h2>
    {@render children()}
</dialog>

<style lang="scss">
    @use '../../scss/mixins' as *;

    dialog {
        width: min(27rem, calc(100vw - 2rem));
        padding: 1.25rem;
        border: 1px solid var(--line);
        border-radius: var(--radius-large);
        background: var(--paper);
        box-shadow: var(--shadow);
        color: var(--ink);

        &::backdrop {
            background: rgb(0 0 0 / 60%);
        }

        @include motion-ok {
            &[open] {
                animation: appear 0.14s ease-out;
            }
        }
    }

    h2 {
        margin-bottom: 0.4rem;
        font-size: 1rem;
    }

    @keyframes appear {
        from {
            opacity: 0;
            transform: scale(0.97);
        }
    }
</style>
