<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import { store } from '@/actions/App/Http/Controllers/RegisterController';
    import BaseForm from '@/components/BaseForm.svelte';
    import FormField from '@/components/FormField.svelte';
    import LoginLayout from '@/layouts/LoginLayout.svelte';
    import { login } from '@/routes';
</script>

<LoginLayout
    title="Daftar"
    heading="Buat akun"
    text="Daftar untuk membuat akun."
>
    <BaseForm form={store.form()} submitLabel="Daftar" honeypot captcha>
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
                autocomplete="username"
                maxlength={255}
                required
                error={errors.email}
            />
            <FormField
                label="Kata sandi"
                name="password"
                type="password"
                autocomplete="new-password"
                strict
                required
                error={errors.password}
            />
            <FormField
                label="Ulangi kata sandi"
                name="password_confirmation"
                type="password"
                autocomplete="new-password"
                required
            />
        {/snippet}
    </BaseForm>
    <p class="other">Sudah punya akun? <Link href={login()}>Masuk</Link></p>
</LoginLayout>
