<script lang="ts">
    import CrudForm from '@/components/CrudForm.svelte';
    import FormField from '@/components/FormField.svelte';
    import { index } from '@/routes/admin/waf-rules';

    let {
        item,
        targets,
        types,
        actions,
        statuses,
    }: {
        item: {
            id: string;
            name: string;
            target: string;
            type: string;
            pattern: string;
            action: string;
            status: string;
        } | null;
        targets: Record<string, string>;
        types: Record<string, string>;
        actions: Record<string, string>;
        statuses: Record<string, string>;
    } = $props();
</script>

<CrudForm {item} url={index.url()} label="aturan WAF">
    {#snippet children(errors)}
        <FormField
            label="Nama"
            name="name"
            maxlength={100}
            hint="Muncul sebagai alasan di halaman Serangan."
            required
            value={item?.name}
            error={errors.name}
        />
        <FormField
            label="Yang diperiksa"
            name="target"
            options={targets}
            required
            value={item?.target ?? 'address'}
            error={errors.target}
        />
        <FormField
            label="Cara mencocokkan"
            name="type"
            options={types}
            required
            value={item?.type ?? 'contains'}
            error={errors.type}
        />
        <FormField
            label="Pola"
            name="pattern"
            maxlength={500}
            autocomplete="off"
            autocapitalize="none"
            spellcheck={false}
            hint="Huruf besar dan kecil dianggap sama. Contoh teks: /backup.zip. Contoh regex: \.(sql|bak)$"
            required
            value={item?.pattern}
            error={errors.pattern}
        />
        <FormField
            label="Tindakan"
            name="action"
            options={actions}
            hint="Permintaannya selalu ditolak. Kalau IP-nya diblokir, ia masuk ke Daftar hitam IP dengan sendirinya."
            required
            value={item?.action ?? 'block'}
            error={errors.action}
        />
        <FormField
            label="Status"
            name="status"
            options={statuses}
            required
            value={item?.status ?? 'active'}
            error={errors.status}
        />
    {/snippet}
</CrudForm>
