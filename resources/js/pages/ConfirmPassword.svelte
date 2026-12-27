<script lang="ts">
    import { store } from '@/actions/App/Http/Controllers/ConfirmPasswordController';
    import BaseForm from '@/components/BaseForm.svelte';
    import FormField from '@/components/FormField.svelte';
    import LoginLayout from '@/layouts/LoginLayout.svelte';
</script>

<LoginLayout
    title="Konfirmasi kata sandi"
    heading="Pastikan ini kamu"
    text="Isi kata sandimu sekali lagi untuk membuka halaman ini."
>
    <BaseForm form={store.form()} submitLabel="Lanjutkan">
        {#snippet children(errors)}
            <FormField
                label="Kata sandi"
                name="password"
                type="password"
                autocomplete="current-password"
                required
                error={errors.password}
            />
        {/snippet}
    </BaseForm>
</LoginLayout>
