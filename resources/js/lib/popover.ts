/** The part of the screen that can be seen: above the phone keyboard, with a small margin. */
export function visibleArea(): { top: number; bottom: number } {
    const top = visualViewport?.offsetTop ?? 0;

    return {
        top: top + 8,
        bottom: top + (visualViewport?.height ?? innerHeight) - 8,
    };
}

/** The phone keyboard changes only the visible area; the window itself keeps its size. Returns how to stop. */
export function followKeyboard(position: () => void): () => void {
    visualViewport?.addEventListener('resize', position);
    visualViewport?.addEventListener('scroll', position);

    return () => {
        visualViewport?.removeEventListener('resize', position);
        visualViewport?.removeEventListener('scroll', position);
    };
}

/** Fixed to the screen, below the field or above it when that has no room. */
export function placeNear(field: HTMLElement, panel: HTMLElement): string {
    const box = field.getBoundingClientRect();
    const { offsetWidth: width, offsetHeight: height } = panel;
    const { top, bottom } = visibleArea();
    const below = box.bottom + 4;
    const wanted = below + height > bottom ? box.top - height - 4 : below;

    return `left:${Math.max(8, Math.min(box.left, innerWidth - width - 8))}px;top:${Math.max(top, Math.min(wanted, bottom - height))}px`;
}
