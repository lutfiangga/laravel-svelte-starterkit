<script lang="ts">
    import CrudForm from '@/components/CrudForm.svelte';
    import FormField from '@/components/FormField.svelte';
    import { index } from '@/routes/admin/products';

    type Product = {
        id: string;
        category_id: string;
        sku: string;
        name: string;
        description: string | null;
        price: number;
        stock: number;
        status: string;
        image: string | null;
    };

    let {
        item,
        copy,
        categories,
        statuses,
    }: {
        item: Product | null;
        copy?: Product | null;
        categories: Record<string, string>;
        statuses: Record<string, string>;
    } = $props();

    const start = $derived(item ?? copy);
</script>

<CrudForm {item} url={index.url()} label="produk">
    {#snippet children(errors)}
        <FormField
            label="Nama"
            name="name"
            maxlength={150}
            required
            value={start?.name}
            error={errors.name}
        />
            <FormField
                label="Kode"
                name="sku"
                maxlength={30}
                required
                value={item?.sku}
                error={errors.sku}
            />
            <FormField
                label="Kategori"
                name="category_id"
                options={categories}
                required
                value={start?.category_id}
                error={errors.category_id}
            />
            <FormField
                label="Harga (Rp)"
                name="price"
                type="number"
                min={0}
                required
                value={start?.price}
                error={errors.price}
            />
            <FormField
                label="Stok"
                name="stock"
                type="number"
                min={0}
                required
                value={start?.stock ?? 0}
                error={errors.stock}
            />
        <FormField
            label="Status"
            name="status"
            options={statuses}
            required
            value={start?.status ?? 'active'}
            error={errors.status}
        />
        <FormField
            label="Keterangan (opsional)"
            name="description"
            multiline
            maxlength={5000}
            value={start?.description}
            error={errors.description}
        />
        <FormField
            label="Gambar (opsional)"
            name="image"
            type="file"
            accept=".jpg,.jpeg,.png,.webp"
            maxMegabytes={2}
            link
            current={item?.image}
            hint="JPG, PNG, atau WebP. Maksimal 2 MB."
            error={errors.image}
        />
    {/snippet}
</CrudForm>
