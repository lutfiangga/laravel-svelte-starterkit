<script lang="ts">
    import BaseForm from '@/components/BaseForm.svelte';
    import FormField from '@/components/FormField.svelte';
    import Modal from '@/components/Modal.svelte';

    let { url, label }: { url: string; label: string } = $props();

    let modal: Modal;

    export function open(): void {
        modal.open();
    }
</script>

<Modal bind:this={modal} title="Impor {label}">
    <p>
        Isi <a href="{url}/import" download>contoh file CSV</a>, lalu unggah di
        sini. Kalau ada baris yang salah, tidak ada yang disimpan.
    </p>
    <BaseForm
        form={{ action: `${url}/import`, method: 'post' }}
        submitLabel="Impor"
        onSuccess={() => modal.close()}
        onCancel={() => modal.close()}
    >
        {#snippet children(errors)}
            <FormField
                label="File CSV"
                name="file"
                type="file"
                accept=".csv,.txt"
                maxMegabytes={2}
                hint="Maksimal 1.000 baris atau 2 MB."
                required
                error={errors.file}
            />
        {/snippet}
    </BaseForm>
</Modal>

<style>
    p {
        margin-bottom: 1.25rem;
        color: var(--ink-soft);
    }
</style>
