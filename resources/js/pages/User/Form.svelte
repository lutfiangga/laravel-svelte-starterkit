<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import CheckGroup from '@/components/CheckGroup.svelte';
    import CrudForm from '@/components/CrudForm.svelte';
    import FormField from '@/components/FormField.svelte';
    import { edit } from '@/routes/admin/account';
    import { index } from '@/routes/admin/users';

    let {
        item,
        roles,
        isSelf,
    }: {
        item: {
            id: string;
            name: string;
            email: string;
            roles: string[];
        } | null;
        roles: string[];
        isSelf: boolean;
    } = $props();
</script>

<CrudForm {item} url={index.url()} label="pengguna">
    {#snippet children(errors)}
        <FormField
            label="Nama"
            name="name"
            autocomplete="off"
            maxlength={100}
            required
            value={item?.name}
            error={errors.name}
        />
        {#if isSelf}
            <p>
                Ganti email dan kata sandimu lewat <Link href={edit()}>Akun saya</Link>.
                Peranmu sendiri hanya bisa diubah oleh admin lain.
            </p>
        {:else}
            <FormField
                label="Email"
                name="email"
                type="email"
                autocomplete="off"
                maxlength={255}
                required
                value={item?.email}
                error={errors.email}
            />
            <FormField
                label={item ? 'Kata sandi baru' : 'Kata sandi'}
                name="password"
                type="password"
                autocomplete="new-password"
                strict
                required={!item}
                hint={item
                    ? 'Kosongkan kalau tidak diganti. Kalau diganti, perangkat lain otomatis keluar.'
                    : undefined}
                error={errors.password}
            />
        {/if}
        {#if !isSelf && roles.length}
            <CheckGroup
                legend="Peran"
                name="roles"
                options={roles.map((role) => ({ value: role, label: role }))}
                selected={item?.roles}
                error={errors['roles.0']}
            />
        {/if}
    {/snippet}
</CrudForm>
