<script lang="ts">
    import { Form, page } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import Captcha from '@/components/Captcha.svelte';
    import Honeypot from '@/components/Honeypot.svelte';
    import type { RouteFormDefinition } from '@/wayfinder';

    let {
        form,
        submitLabel,
        honeypot = false,
        captcha = false,
        onSuccess,
        onCancel,
        children,
    }: {
        form: RouteFormDefinition<'post'>;
        submitLabel: string;
        /** Turn on for forms that guests can send. */
        honeypot?: boolean;
        /** Asks for a captcha once its keys are in .env; pair with captchaRules(). */
        captcha?: boolean;
        onSuccess?: () => void;
        /** Adds a "Batal" button. */
        onCancel?: () => void;
        children: Snippet<[Record<string, string | undefined>]>;
    } = $props();

    let captchaField = $state<Captcha>();
</script>

<Form
    action={form.action}
    method={form.method}
    resetOnSuccess
    {onSuccess}
    onFinish={() => captchaField?.reset()}
    options={{ preserveScroll: true }}
>
    {#snippet children({
        errors,
        processing,
    }: {
        errors: Record<string, string | undefined>;
        processing: boolean;
    })}
        <div class="fields">
            {#if honeypot}
                <Honeypot />
            {/if}

            {@render fields(errors)}

            {#if captcha && page.props.captcha}
                <Captcha bind:this={captchaField} widget={page.props.captcha} error={errors.captcha} />
            {/if}

            <div class="submit">
                <div role="alert">
                    {#if errors.website}
                        <p class="error">
                            Formulir ditolak. Muat ulang halaman, lalu coba lagi.
                        </p>
                    {/if}
                </div>
                {#if onCancel}
                    <button
                        class="button outline"
                        type="button"
                        onclick={onCancel}
                    >
                        Batal
                    </button>
                {/if}
                <button class="button" type="submit" disabled={processing}>
                    {processing ? 'Mengirim…' : submitLabel}
                </button>
            </div>
        </div>
    {/snippet}
</Form>

{#snippet fields(errors: Record<string, string | undefined>)}
    {@render children(errors)}
{/snippet}

<style lang="scss">
    .fields {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 1.1rem;
    }

    .submit {
        display: flex;
        gap: 0.5rem;
    }

    [role='alert']:not(:has(p)) {
        display: none;
    }

    // Kartu pengaturan: tiap isian satu baris bergaris, tombol di kaki kartu.
    :global(.settings) {
        max-width: 60rem;
        padding: 0;

        .fields {
            gap: 0;
        }

        .fields > :global(*) {
            padding: 1.1rem 1.25rem;
        }

        .fields > :global(* + *) {
            border-top: 1px solid var(--line);
        }

        .submit {
            align-items: center;
            justify-content: flex-end;
            padding-block: 0.85rem;
        }

        [role='alert'] {
            flex: 1;
        }
    }

    .error {
        color: var(--danger);
    }
</style>
