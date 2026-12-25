<script lang="ts">
    import Modal from '@/components/Modal.svelte';

    let {
        title,
        text,
        action,
        onconfirm,
    }: {
        title: string;
        text: string;
        /** Label of the confirming button. */
        action: string;
        onconfirm: () => void;
    } = $props();

    let modal: Modal;

    export function open(): void {
        modal.open();
    }

    function confirm(): void {
        modal.close();
        onconfirm();
    }
</script>

<Modal bind:this={modal} {title}>
    <p>{text}</p>
    <div>
        <button class="button outline" type="button" onclick={() => modal.close()}>
            Batal
        </button>
        <button class="button" type="button" onclick={confirm}>{action}</button>
    </div>
</Modal>

<style lang="scss">
    p {
        color: var(--ink-soft);
    }

    // Garis atas selebar kotak dialog.
    div {
        display: flex;
        justify-content: flex-end;
        gap: 0.5rem;
        margin: 1.25rem -1.25rem -1.25rem;
        padding: 0.85rem 1.25rem;
        border-top: 1px solid var(--line);
    }
</style>
