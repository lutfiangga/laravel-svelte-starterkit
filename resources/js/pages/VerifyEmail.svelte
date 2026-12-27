<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import { store } from '@/actions/App/Http/Controllers/EmailVerificationController';
    import BaseForm from '@/components/BaseForm.svelte';
    import LoginLayout from '@/layouts/LoginLayout.svelte';
    import { logout } from '@/routes';
    import { edit } from '@/routes/admin/account';
</script>

<LoginLayout
    title="Verifikasi email"
    heading="Cek email kamu"
    text="Buka link yang kami kirim ke {page.props.auth.user?.email}. Belum ada? Cek folder spam, atau kirim ulang."
>
    <BaseForm form={store.form()} submitLabel="Kirim ulang link">
        {#snippet children()}{/snippet}
    </BaseForm>
    <Link class="button outline back" href={edit()}>Ganti alamat email</Link>
    <Link class="button ghost back" href={logout()}>Keluar</Link>
</LoginLayout>
