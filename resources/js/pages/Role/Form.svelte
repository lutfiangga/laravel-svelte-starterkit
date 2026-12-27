<script lang="ts">
    import CheckGroup from '@/components/CheckGroup.svelte';
    import CrudForm from '@/components/CrudForm.svelte';
    import FormField from '@/components/FormField.svelte';
    import { index } from '@/routes/admin/roles';

    let {
        item,
        modules,
    }: {
        item: { id: string; name: string; isDefault: boolean; permissions: string[] } | null;
        modules: {
            label: string;
            options: { value: string; label: string }[];
        }[];
    } = $props();
</script>

<CrudForm {item} url={index.url()} label="peran">
    {#snippet children(errors)}
        <FormField
            label="Nama peran"
            name="name"
            maxlength={50}
            required
            value={item?.name}
            error={errors.name}
        />
        <CheckGroup
            legend="Pendaftar baru"
            name="is_default"
            options={[
                { value: '1', label: 'Berikan peran ini otomatis' },
            ]}
            selected={item?.isDefault ? ['1'] : []}
            error={errors.is_default}
        />
        {#each modules as module (module.label)}
            <CheckGroup
                legend={module.label}
                name="permissions"
                options={module.options}
                selected={item?.permissions}
            />
        {/each}
    {/snippet}
</CrudForm>
