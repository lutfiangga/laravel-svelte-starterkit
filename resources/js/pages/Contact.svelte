<script lang="ts">
    import { store } from '@/actions/App/Http/Controllers/ContactMessageController';
    import BaseForm from '@/components/BaseForm.svelte';
    import FormField from '@/components/FormField.svelte';
    import SiteHeader from '@/components/SiteHeader.svelte';
    import BaseLayout from '@/layouts/BaseLayout.svelte';
</script>

<BaseLayout title="Kirim pesan" heading="Kirim pesan">
    {#snippet header()}
        <SiteHeader />
    {/snippet}

    <div class="form">
        <BaseForm form={store.form()} submitLabel="Kirim pesan" honeypot captcha>
            {#snippet children(errors)}
                <FormField
                    label="Nama"
                    name="name"
                    autocomplete="name"
                    maxlength={100}
                    required
                    error={errors.name}
                />
                <FormField
                    label="Email"
                    name="email"
                    type="email"
                    autocomplete="email"
                    maxlength={255}
                    required
                    error={errors.email}
                />
                <FormField
                    label="Pesan"
                    name="message"
                    multiline
                    minlength={10}
                    maxlength={3000}
                    required
                    error={errors.message}
                />
                <FormField
                    label="Lampiran (opsional)"
                    name="attachment"
                    type="file"
                    accept=".pdf,.jpg,.jpeg,.png"
                    maxMegabytes={2}
                    hint="PDF, JPG, atau PNG. Maksimal 2 MB."
                    error={errors.attachment}
                />
            {/snippet}
        </BaseForm>
    </div>
</BaseLayout>

<style>
    .form {
        max-width: 36rem;
    }
</style>
