<script lang="ts">
    import CrudForm from '@/components/CrudForm.svelte';
    import FormField from '@/components/FormField.svelte';
    import { index } from '@/routes/admin/firewall-rules';

    let {
        item,
        ip,
        yours,
        actions,
    }: {
        item: {
            id: string;
            ip: string;
            action: string;
            reason: string | null;
            expires_at: string | null;
        } | null;
        /** Filled in when coming from an attack. */
        ip: string;
        /** The address this request came from. */
        yours: string;
        actions: Record<string, string>;
    } = $props();
</script>

<CrudForm {item} url={index.url()} label="IP">
    {#snippet children(errors)}
        <FormField
            label="Alamat IP"
            name="ip"
            maxlength={50}
            hint="Satu alamat, atau satu rentang seperti 203.0.113.0/24. IP kamu sekarang: {yours}."
            required
            value={item?.ip ?? ip}
            error={errors.ip}
        />
        <FormField
            label="Tindakan"
            name="action"
            options={actions}
            required
            value={item?.action ?? 'block'}
            error={errors.action}
        />
        <FormField
            label="Alasan (opsional)"
            name="reason"
            maxlength={255}
            value={item?.reason}
            error={errors.reason}
        />
        <FormField
            label="Berlaku sampai (opsional)"
            name="expires_at"
            type="datetime-local"
            hint="Kosongkan supaya berlaku seterusnya."
            value={item?.expires_at?.slice(0, 16)}
            error={errors.expires_at}
        />
    {/snippet}
</CrudForm>
