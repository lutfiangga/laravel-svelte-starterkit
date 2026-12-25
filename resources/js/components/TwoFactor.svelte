<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import {
        codes,
        destroy,
        store,
        update,
    } from '@/actions/App/Http/Controllers/TwoFactorController';
    import BaseForm from '@/components/BaseForm.svelte';
    import FormField from '@/components/FormField.svelte';
    import Modal from '@/components/Modal.svelte';

    let {
        enabled,
        required,
        codesLeft,
        setup,
    }: {
        enabled: boolean;
        /** Set in .env: nobody can switch it off. */
        required: boolean;
        codesLeft: number;
        /** While setting up: what the authenticator app needs. */
        setup: { secret: string; uri: string; qr: string } | null;
    } = $props();

    /** Everything here asks for the password first. */
    const actions = {
        start: {
            title: 'Pasang login dua langkah',
            button: 'Lanjut',
            form: store.form(),
        },
        renew: {
            title: 'Buat kode cadangan baru?',
            button: 'Buat kode baru',
            form: codes.form(),
        },
        stop: {
            title: 'Matikan login dua langkah?',
            button: 'Matikan',
            form: destroy.form(),
        },
    };

    let modal: Modal;
    let chosen = $state<keyof typeof actions>('start');
    let copied = $state(false);
    const action = $derived(actions[chosen]);
    const backupCodes = $derived(page.flash.backupCodes);

    function ask(name: keyof typeof actions): void {
        chosen = name;
        modal.open();
    }

    async function copy(): Promise<void> {
        await navigator.clipboard.writeText((backupCodes ?? []).join('\n'));
        copied = true;
    }
</script>

<section class="card settings" aria-labelledby="two-factor">
    <div class="head">
        <div>
            <h2 id="two-factor">
                Login dua langkah
                <span class={['state', { on: enabled }]}>
                    {enabled ? 'Aktif' : 'Belum aktif'}
                </span>
            </h2>
            <p>
                {#if enabled}
                    Setiap masuk, kamu diminta kode dari HP. Sisa kode cadangan: {codesLeft}.
                {:else if required}
                    Wajib dipasang sebelum kamu bisa membuka menu lain.
                {:else}
                    Kata sandi yang bocor saja tidak cukup untuk masuk ke akunmu.
                {/if}
            </p>
        </div>
        {#if enabled}
            <button class="button outline" type="button" onclick={() => ask('renew')}>
                Kode cadangan baru
            </button>
            {#if !required}
                <button class="button outline" type="button" onclick={() => ask('stop')}>
                    Matikan
                </button>
            {/if}
        {:else if !setup}
            <button class="button" type="button" onclick={() => ask('start')}>
                Pasang
            </button>
        {/if}
    </div>

    {#if backupCodes}
        <div class="codes" role="status">
            <h3>Simpan kode cadangan ini sekarang</h3>
            <p>
                Dipakai kalau HP kamu hilang. Tiap kode berlaku sekali, dan
                daftar ini tidak akan ditampilkan lagi.
            </p>
            <ul>
                {#each backupCodes as code (code)}
                    <li>{code}</li>
                {/each}
            </ul>
            <button class="button outline" type="button" onclick={copy}>
                {copied ? 'Tersalin' : 'Salin semua'}
            </button>
        </div>
    {/if}

    {#if setup}
        <div class="setup">
            <img src={setup.qr} width="200" height="200" alt="Kode QR untuk aplikasi authenticator" />
            <div>
                <p>
                    Pindai dengan Google Authenticator, Authy, atau aplikasi
                    serupa. Di HP ini juga? <a href={setup.uri}>Buka aplikasinya</a>.
                </p>
                <p>Tidak bisa memindai? Ketik kunci ini:</p>
                <code>{setup.secret.match(/.{1,4}/g)?.join(' ')}</code>
            </div>
        </div>
        <BaseForm form={update.form()} submitLabel="Aktifkan">
            {#snippet children(errors)}
                <FormField
                    label="Kode 6 angka"
                    name="code"
                    autocomplete="one-time-code"
                    inputmode="numeric"
                    maxlength={20}
                    hint="Isi angka yang muncul di aplikasi setelah memindai."
                    required
                    error={errors.code}
                />
            {/snippet}
        </BaseForm>
    {/if}
</section>

<Modal bind:this={modal} title={action.title}>
    {#key chosen}
        <BaseForm
            form={action.form}
            submitLabel={action.button}
            onSuccess={() => {
                copied = false;
                modal.close();
            }}
            onCancel={() => modal.close()}
        >
            {#snippet children(errors)}
                <FormField
                    label="Kata sandi kamu"
                    name="current_password"
                    type="password"
                    autocomplete="current-password"
                    hint={chosen === 'renew'
                        ? 'Kode cadangan yang lama langsung tidak berlaku.'
                        : 'Untuk memastikan ini memang kamu.'}
                    required
                    error={errors.current_password}
                />
            {/snippet}
        </BaseForm>
    {/key}
</Modal>

<style lang="scss">
    section {
        margin-top: 1.25rem;

        > :global(* + *) {
            border-top: 1px solid var(--line);
        }
    }

    .head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
        padding: 1.1rem 1.25rem;

        > div {
            flex: 1 1 18rem;
        }
    }

    h2 {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        font-size: 1rem;
    }

    h3 {
        font-size: 0.9375rem;
    }

    p {
        margin-top: 0.25rem;
        color: var(--ink-soft);
    }

    .state {
        padding: 0.1rem 0.5rem;
        border: 1px solid var(--line);
        border-radius: 99px;
        color: var(--ink-soft);
        font-size: 0.75rem;
        font-weight: 500;

        &.on {
            border-color: currentcolor;
            color: var(--good);
        }
    }

    .codes {
        padding: 1.1rem 1.25rem;
    }

    ul {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(12.5rem, 1fr));
        gap: 0.35rem 1.25rem;
        margin: 0.9rem 0;
        padding: 0;
        list-style: none;
    }

    li,
    code {
        font-family: var(--mono);
    }

    .setup {
        display: flex;
        flex-wrap: wrap;
        gap: 1.25rem;
        padding: 1.1rem 1.25rem;

        > div {
            flex: 1 1 16rem;
        }

        p + p {
            margin-top: 0.9rem;
        }
    }

    // Always on white: many phones cannot read a QR code on a dark background.
    img {
        border-radius: var(--radius);
        background: #fff;
    }

    code {
        display: block;
        margin-top: 0.35rem;
        overflow-wrap: anywhere;
    }
</style>
