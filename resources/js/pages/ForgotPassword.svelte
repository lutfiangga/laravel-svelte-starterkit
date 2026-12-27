<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import { store } from '@/actions/App/Http/Controllers/PasswordResetController';
    import BaseForm from '@/components/BaseForm.svelte';
    import FormField from '@/components/FormField.svelte';
    import Icon from '@/components/Icon.svelte';
    import LoginLayout from '@/layouts/LoginLayout.svelte';
    import { login } from '@/routes';
</script>

<LoginLayout
    title="Lupa kata sandi"
    heading="Lupa kata sandi?"
    text="Isi email akunmu. Kami kirim link untuk membuat kata sandi baru."
>
    <BaseForm form={store.form()} submitLabel="Kirim link" captcha>
        {#snippet children(errors)}
            <FormField
                label="Email"
                name="email"
                type="email"
                autocomplete="username"
                maxlength={255}
                required
                error={errors.email}
            />
        {/snippet}
    </BaseForm>
    <Link class="button outline back" href={login()}>
        <Icon name="left" />
        Kembali
    </Link>
</LoginLayout>
