<script lang="ts">
    import CrudForm from '@/components/CrudForm.svelte';
    import FormField from '@/components/FormField.svelte';
    import { index } from '@/routes/admin/categories';

    let {
        item,
    }: {
        item: { id: string; name: string; description: string | null } | null;
    } = $props();
</script>

<CrudForm {item} url={index.url()} label="kategori">
    {#snippet children(errors)}
        <FormField
            label="Nama"
            name="name"
            maxlength={100}
            required
            value={item?.name}
            error={errors.name}
        />
        <FormField
            label="Keterangan (opsional)"
            name="description"
            maxlength={255}
            value={item?.description}
            error={errors.description}
        />
    {/snippet}
</CrudForm>
