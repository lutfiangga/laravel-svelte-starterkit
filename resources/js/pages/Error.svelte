<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import LoginLayout from '@/layouts/LoginLayout.svelte';
    import { home } from '@/routes';

    const texts: Record<number, [string, string]> = {
        401: ['Kamu harus masuk dulu', 'Masuk ke panel, lalu buka lagi halamannya.'],
        403: [
            'Kamu tidak punya akses ke halaman ini',
            'Kalau seharusnya bisa, minta admin memeriksa izinmu.',
        ],
        404: [
            'Halaman ini tidak ada',
            'Alamatnya salah, atau datanya sudah dihapus.',
        ],
        413: [
            'File-nya terlalu besar',
            'Kecilkan ukurannya, lalu unggah lagi.',
        ],
        419: ['Halaman sudah kedaluwarsa', 'Buka lagi formulirnya, lalu kirim ulang.'],
        429: [
            'Terlalu banyak permintaan',
            'Tunggu satu menit, lalu coba lagi.',
        ],
        500: [
            'Ada yang rusak di server kami',
            'Coba lagi beberapa menit lagi. Perubahan terakhirmu mungkin belum tersimpan.',
        ],
        503: ['Sedang diperbarui', 'Coba lagi beberapa menit lagi.'],
    };
    const other: [string, string] = [
        'Permintaan ini tidak bisa diproses',
        'Kembali, lalu coba lagi.',
    ];

    const blocked: [string, string] = [
        'Kamu tidak bisa mengakses website ini',
        'Alamat IP kamu diblokir. Kalau ini keliru, hubungi pengelola website dan sebutkan IP di bawah.',
    ];

    /** One digit per box of 130 by 250, as a function of its left side. */
    const digits: Record<string, (x: number) => string> = {
        0: (x) => `M${x} 65A65 65 0 0 1 ${x + 130} 65V185A65 65 0 0 1 ${x} 185Z`,
        1: (x) => `M${x + 20} 35L${x + 75} 0V250`,
        2: (x) => `M${x} 65A65 65 0 0 1 ${x + 130} 65C${x + 130} 135 ${x} 165 ${x} 250H${x + 130}`,
        3: (x) => `M${x} 0H${x + 65}A60 60 0 0 1 ${x + 65} 120H${x + 35}M${x + 65} 120A65 65 0 0 1 ${x + 65} 250H${x}`,
        4: (x) => `M${x} 0V120A40 40 0 0 0 ${x + 40} 160H${x + 130}M${x + 130} 0V250`,
        5: (x) => `M${x + 125} 0H${x}V105H${x + 57.5}A72.5 72.5 0 0 1 ${x + 57.5} 250H${x}`,
        6: (x) => `M${x} 185A65 65 0 1 0 ${x + 65} 120H${x}M${x} 185V65A65 65 0 0 1 ${x + 65} 0H${x + 115}`,
        7: (x) => `M${x} 0H${x + 130}L${x + 45} 250`,
        8: (x) => `M${x + 65} 0A60 60 0 0 1 ${x + 65} 120A60 60 0 0 1 ${x + 65} 0ZM${x + 65} 120A65 65 0 0 1 ${x + 65} 250A65 65 0 0 1 ${x + 65} 120Z`,
        9: (x) => `M${x + 130} 65A65 65 0 1 0 ${x + 65} 130H${x + 130}M${x + 130} 65V185A65 65 0 0 1 ${x + 65} 250H${x + 15}`,
    };

    let { status, blockedIp }: { status: number; blockedIp: string | null } = $props();

    const [title, text] = $derived(
        blockedIp
            ? blocked
            : (texts[status === 405 ? 404 : status] ?? (status < 500 ? other : texts[500])),
    );
    const drawing = $derived(
        [...String(status)]
            .map((digit, index) => digits[digit](index * 200))
            .join(''),
    );
</script>

<LoginLayout
    {title}
    heading={title}
    {text}
    art={{ d: drawing, viewBox: '-70 -70 670 390' }}
>
    {#if blockedIp}
        <p>IP yang diblokir: <strong>{blockedIp}</strong></p>
    {:else}
        <div class="actions">
            {#if status >= 500}
                <button class="button" type="button" onclick={() => location.reload()}>
                    Coba lagi
                </button>
            {:else}
                <button class="button" type="button" onclick={() => history.back()}>
                    Kembali
                </button>
            {/if}
            <Link class="button outline" href={home()}>Ke beranda</Link>
        </div>
    {/if}
    <small>Kode {status}</small>
</LoginLayout>

<style>
    .actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.6rem;
    }

    small {
        display: block;
        margin-top: 1.5rem;
        color: var(--ink-soft);
    }
</style>
