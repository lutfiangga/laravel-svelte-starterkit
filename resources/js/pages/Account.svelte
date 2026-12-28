<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import { update } from '@/actions/App/Http/Controllers/AccountController';
    import BaseForm from '@/components/BaseForm.svelte';
    import FormField from '@/components/FormField.svelte';
    import TwoFactor from '@/components/TwoFactor.svelte';
    import AdminLayout from '@/layouts/AdminLayout.svelte';
    import type { ComponentProps } from 'svelte';

    let { twoFactor }: { twoFactor: ComponentProps<typeof TwoFactor> } =
        $props();
</script>

<AdminLayout title="Akun saya">
    <div class="card settings">
        <BaseForm form={update.form()} submitLabel="Simpan perubahan">
            {#snippet children(errors)}
                <FormField
                    label="Nama"
                    name="name"
                    autocomplete="name"
                    maxlength={100}
                    required
                    value={page.props.auth.user?.name}
                    error={errors.name}
                />
                <FormField
                    label="Email"
                    name="email"
                    type="email"
                    autocomplete="email"
                    maxlength={255}
                    required
                    value={page.props.auth.user?.email}
                    error={errors.email}
                />
                <FormField
                    label="Kata sandi baru"
                    name="password"
                    type="password"
                    autocomplete="new-password"
                    strict
                    hint="Kosongkan kalau tidak diganti. Kalau diganti, perangkat lain otomatis keluar."
                    error={errors.password}
                />
                <FormField
                    label="Ulangi kata sandi baru"
                    name="password_confirmation"
                    type="password"
                    autocomplete="new-password"
                />
                <FormField
                    label="Kata sandi sekarang"
                    name="current_password"
                    type="password"
                    autocomplete="current-password"
                    hint="Diperlukan untuk mengganti email atau kata sandi."
                    error={errors.current_password}
                />
            {/snippet}
        </BaseForm>
    </div>
    <TwoFactor {...twoFactor} />
</AdminLayout>
