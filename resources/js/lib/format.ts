export function dateTime(value: unknown): string {
    return typeof value === 'string'
        ? new Date(value).toLocaleString('id-ID', {
              dateStyle: 'medium',
              timeStyle: 'short',
          })
        : '-';
}

const rupiahFormat = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

export function rupiah(value: unknown): string {
    return rupiahFormat.format(Number(value));
}

/** 1.250.000 becomes "1,3 jt": for chart axes. */
const compactFormat = new Intl.NumberFormat('id-ID', {
    notation: 'compact',
    maximumFractionDigits: 1,
});

export const compact = (value: number): string => compactFormat.format(value);

export const number = (value: number): string => value.toLocaleString('id-ID');
