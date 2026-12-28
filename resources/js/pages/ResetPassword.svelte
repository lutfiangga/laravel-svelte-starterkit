<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import { update } from '@/actions/App/Http/Controllers/PasswordResetController';
    import BaseForm from '@/components/BaseForm.svelte';
    import FormField from '@/components/FormField.svelte';
    import Icon from '@/components/Icon.svelte';
    import LoginLayout from '@/layouts/LoginLayout.svelte';
    import { login } from '@/routes';

    let { token, email }: { token: string; email: string } = $props();
</script>

<LoginLayout
    title="Kata sandi baru"
    heading="Buat kata sandi baru"
    text="Setelah diganti, semua perangkat lain otomatis keluar."
>
    <BaseForm form={update.form()} submitLabel="Ganti kata sandi">
        {#snippet children(errors)}
            <input type="hidden" name="token" value={token} />
            <FormField
                label="Email"
                name="email"
                type="email"
                autocomplete="username"
                maxlength={255}
                required
                readonly
                value={email}
                error={errors.email}
            />
            <FormField
                label="Kata sandi baru"
                name="password"
                type="password"
                autocomplete="new-password"
                strict
                required
                error={errors.password}
            />
            <FormField
                label="Ulangi kata sandi baru"
                name="password_confirmation"
                type="password"
                autocomplete="new-password"
                required
            />
        {/snippet}
    </BaseForm>
    <Link class="button outline back" href={login()}>
        <Icon name="left" />
        Kembali
    </Link>
</LoginLayout>
