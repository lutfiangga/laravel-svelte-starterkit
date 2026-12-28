import type { Place } from '@/types';

export function dateTime(value: unknown): string {
    return typeof value === 'string'
        ? new Date(value).toLocaleString('id-ID', {
              dateStyle: 'medium',
              timeStyle: 'short',
          })
        : '-';
}

const countries = new Intl.DisplayNames('id', { type: 'region' });

/** "ID" becomes "Indonesia". */
export const countryName = (code: string): string => countries.of(code) ?? code;

/** "San Jose, California, Amerika Serikat", as far as it is known. Some cities carry the name of their region. */
export const placeName = (spot?: Place | null): string =>
    [
        ...new Set([
            spot?.city,
            spot?.region,
            spot?.country && countryName(spot.country),
        ]),
    ]
        .filter(Boolean)
        .join(', ');

/** "2026-12-25" becomes "Jumat, 25 Desember 2026". Read as a local date, or it could shift a day. */
export function fullDate(value: unknown): string {
    return typeof value === 'string'
        ? new Date(`${value}T00:00`).toLocaleDateString('id-ID', {
              dateStyle: 'full',
          })
        : '-';
}

/** "2026-12" becomes "Desember 2026". */
export const monthName = (month: string): string =>
    new Date(`${month}-01T00:00`).toLocaleDateString('id-ID', {
        month: 'long',
        year: 'numeric',
    });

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
