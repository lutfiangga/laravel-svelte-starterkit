import type { Tone } from '@/types';

export const orderTones: Record<string, Tone> = {
    pending: 'busy',
    paid: 'info',
    shipped: 'info',
    done: 'good',
    cancelled: 'bad',
};
