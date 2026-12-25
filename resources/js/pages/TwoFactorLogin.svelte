<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import { store } from '@/actions/App/Http/Controllers/TwoFactorLoginController';
    import BaseForm from '@/components/BaseForm.svelte';
    import FormField from '@/components/FormField.svelte';
    import Icon from '@/components/Icon.svelte';
    import LoginLayout from '@/layouts/LoginLayout.svelte';
    import { login } from '@/routes';

    let backup = $state(false);
</script>

<LoginLayout
    title="Login dua langkah"
    heading="Satu langkah lagi"
    text={backup
        ? 'Isi salah satu kode cadangan yang kamu simpan. Tiap kode hanya bisa dipakai sekali.'
        : 'Buka aplikasi authenticator di HP kamu, lalu isi 6 angkanya.'}
>
    <BaseForm form={store.form()} submitLabel="Masuk">
        {#snippet children(errors)}
            {#key backup}
                <!-- svelte-ignore a11y_autofocus -->
                <FormField
                    label={backup ? 'Kode cadangan' : 'Kode 6 angka'}
                    name="code"
                    autocomplete={backup ? 'off' : 'one-time-code'}
                    inputmode={backup ? 'text' : 'numeric'}
                    autocapitalize="characters"
                    spellcheck={false}
                    maxlength={30}
                    autofocus
                    required
                    error={errors.code}
                />
            {/key}
        {/snippet}
    </BaseForm>
    <button
        class="button ghost back"
        type="button"
        onclick={() => (backup = !backup)}
    >
        {backup ? 'Pakai kode dari aplikasi' : 'HP tidak ada? Pakai kode cadangan'}
    </button>
    <Link class="button outline back" href={login()}>
        <Icon name="left" />
        Kembali
    </Link>
</LoginLayout>
