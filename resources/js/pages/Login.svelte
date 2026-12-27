<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import { store } from '@/actions/App/Http/Controllers/LoginController';
    import BaseForm from '@/components/BaseForm.svelte';
    import FormField from '@/components/FormField.svelte';
    import Icon from '@/components/Icon.svelte';
    import LoginLayout from '@/layouts/LoginLayout.svelte';
    import { home, register } from '@/routes';
    import { request } from '@/routes/password';
</script>

<LoginLayout
    title="Masuk"
    heading="Masuk ke {page.props.name}"
    text="Masuk pakai akun yang terdaftar."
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
            <div class="options">
                <label>
                    <input type="checkbox" name="remember" value="1" />
                    Tetap masuk
                </label>
                <Link href={request()}>Lupa kata sandi?</Link>
            </div>
        {/snippet}
    </BaseForm>
    <Link class="button outline back" href={home()}>
        <Icon name="left" />
        Kembali
    </Link>
    <p class="other">Belum punya akun? <Link href={register()}>Daftar</Link></p>
</LoginLayout>

<style>
    .options {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.25rem 1rem;
    }

    label {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        min-height: 1.75rem;
        cursor: pointer;
    }
</style>
