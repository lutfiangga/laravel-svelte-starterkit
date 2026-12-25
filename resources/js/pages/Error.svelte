<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import BaseLayout from '@/layouts/BaseLayout.svelte';
    import { home } from '@/routes';

    const texts: Record<number, [string, string]> = {
        403: [
            'Kamu tidak punya akses ke halaman ini',
            'Minta admin menambahkan izinnya ke peranmu.',
        ],
        404: [
            'Halaman ini tidak ada',
            'Alamatnya salah, atau datanya sudah dihapus.',
        ],
        500: [
            'Ada yang rusak di server kami',
            'Coba lagi beberapa menit lagi. Perubahan terakhirmu mungkin belum tersimpan.',
        ],
        503: ['Sedang diperbarui', 'Coba lagi beberapa menit lagi.'],
    };

    let { status }: { status: number } = $props();

    const [title, text] = $derived(texts[status] ?? texts[500]);
</script>

<BaseLayout {title}>
    <div>
        <span>{status}</span>
        <h1>{title}</h1>
        <p>{text}</p>
        <button class="button" type="button" onclick={() => history.back()}>
            Kembali
        </button>
        <Link class="button outline" href={home()}>Ke beranda</Link>
    </div>
</BaseLayout>

<style lang="scss">
    div {
        display: flex;
        flex-wrap: wrap;
        align-content: center;
        gap: 0.6rem;
        max-width: 32rem;
        min-height: 100svh;
        margin-inline: auto;
        padding: 2rem var(--gutter);
    }

    span,
    h1,
    p {
        width: 100%;
    }

    span {
        color: var(--accent);
        font: 500 0.875rem var(--mono);
    }

    h1 {
        font-size: 1.75rem;
    }

    p {
        margin-bottom: 1rem;
        color: var(--ink-soft);
    }
</style>
