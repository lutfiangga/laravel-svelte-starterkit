<script lang="ts">
    import CrudForm from '@/components/CrudForm.svelte';
    import FormField from '@/components/FormField.svelte';
    import { index } from '@/routes/admin/orders';

    let {
        item,
        statuses,
    }: {
        item: {
            id: string;
            number: string;
            status: string;
            note: string | null;
        };
        statuses: Record<string, string>;
    } = $props();
</script>

<CrudForm {item} url={index.url()} label="pesanan {item.number}">
    {#snippet children(errors)}
        <FormField
            label="Status"
            name="status"
            options={statuses}
            required
            value={item.status}
            error={errors.status}
        />
        <FormField
            label="Catatan (opsional)"
            name="note"
            maxlength={255}
            value={item.note}
            error={errors.note}
        />
    {/snippet}
</CrudForm>
