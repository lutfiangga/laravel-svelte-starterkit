<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import { store } from '@/actions/App/Http/Controllers/LoginController';
    import BaseForm from '@/components/BaseForm.svelte';
    import FormField from '@/components/FormField.svelte';
    import Icon from '@/components/Icon.svelte';
    import LoginLayout from '@/layouts/LoginLayout.svelte';
    import { home } from '@/routes';
</script>

<LoginLayout
    title="Masuk"
    heading="Masuk ke {page.props.name}"
    text="Pakai email dan kata sandi akun panelmu."
>
    <BaseForm form={store.form()} submitLabel="Masuk" captcha>
        {#snippet children(errors)}
            <FormField
                label="Email"
                name="email"
                type="email"
                autocomplete="username"
                required
                error={errors.email}
            />
            <FormField
                label="Kata sandi"
                name="password"
                type="password"
                autocomplete="current-password"
                required
                error={errors.password}
            />
            <label class="remember">
                <input type="checkbox" name="remember" value="1" />
                Tetap masuk di perangkat ini
            </label>
        {/snippet}
    </BaseForm>
    <Link class="button outline back" href={home()}>
        <Icon name="left" />
        Kembali
    </Link>
</LoginLayout>

<style>
    .remember {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        min-height: 1.75rem;
        cursor: pointer;
    }
</style>
