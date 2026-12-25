<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import BaseForm from '@/components/BaseForm.svelte';
    import AdminLayout from '@/layouts/AdminLayout.svelte';

    let {
        item,
        url,
        label,
        children,
    }: {
        /** The record being edited, or null when adding one. */
        item: { id: string } | null;
        /** The Route::crud() address, e.g. "/produk". */
        url: string;
        /** What one record is called, e.g. "produk". */
        label: string;
        /** The fields; gets the validation errors. */
        children: Snippet<[Record<string, string | undefined>]>;
    } = $props();
</script>

<AdminLayout title="{item ? 'Ubah' : 'Tambah'} {label}" back={url}>
    <div class="card settings">
        <BaseForm
            form={{
                action: item ? `${url}/${item.id}?_method=PUT` : url,
                method: 'post',
            }}
            submitLabel={item ? 'Simpan perubahan' : `Tambah ${label}`}
            onCancel={() => router.visit(url)}
            {children}
        />
    </div>
</AdminLayout>
