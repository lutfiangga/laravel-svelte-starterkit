/**
 * Popovers for iOS 15 and 16, which came before them: the menus, pickers and the drawer would never open there.
 * Does only what this app uses: popovertarget, showPopover, hidePopover, "beforetoggle", and closing by a tap
 * outside or Escape. An open one has the class "popover-open"; the styles are in _base.scss.
 */
export function supportPopovers(): void {
    if (Reflect.has(HTMLElement.prototype, 'popover')) {
        return;
    }

    const OPEN = 'popover-open';
    /** Oldest first: a menu inside the drawer comes after the drawer. */
    let stack: { panel: HTMLElement; invoker?: HTMLElement }[] = [];

    const tell = (panel: HTMLElement, newState: 'open' | 'closed'): boolean =>
        panel.dispatchEvent(
            Object.assign(new Event('beforetoggle'), { newState }),
        );

    const invokerAt = (target: EventTarget | null): HTMLElement | null =>
        target instanceof Element ? target.closest('[popovertarget]') : null;

    /** Closes everything opened after the popover that holds this node, or all of them. */
    function closeOutside(node: Node | null): void {
        const keep = stack.findIndex(({ panel }) => panel.contains(node));

        for (const { panel } of stack.slice(keep + 1).reverse()) {
            panel.hidePopover();
        }
    }

    function show(panel: HTMLElement, invoker?: HTMLElement): void {
        // Another page may have taken an open one along.
        stack = stack.filter((entry) => entry.panel.isConnected);

        if (!panel.classList.contains(OPEN)) {
            closeOutside(panel.parentElement);
            tell(panel, 'open');
            panel.classList.add(OPEN);
            stack.push({ panel, invoker });
        }
    }

    HTMLElement.prototype.showPopover = function (): void {
        show(this);
    };

    HTMLElement.prototype.hidePopover = function (): void {
        const at = stack.findIndex(({ panel }) => panel === this);

        if (at < 0) {
            return;
        }

        const [{ invoker }] = stack.splice(at, 1);
        const hadFocus = this.contains(document.activeElement);
        tell(this, 'closed');
        this.classList.remove(OPEN);

        if (hadFocus) {
            invoker?.focus({ preventScroll: true });
        }
    };

    // On the document, so the button's own click handler has already run, as with real popovers.
    document.addEventListener('click', (event) => {
        const invoker = invokerAt(event.target);
        const panel = document.getElementById(
            invoker?.getAttribute('popovertarget') ?? '',
        );

        if (invoker && panel?.classList.contains(OPEN)) {
            panel.hidePopover();
        } else if (invoker && panel) {
            show(panel, invoker);
        }
    });

    // Not "click": iOS sends none for a tap on plain text. Scrolling ends in "pointercancel" and closes nothing.
    document.addEventListener(
        'pointerup',
        (event) => {
            const id = invokerAt(event.target)?.getAttribute('popovertarget');

            if (!stack.some(({ panel }) => panel.id === id)) {
                closeOutside(event.target as Node);
            }
        },
        true,
    );

    document.addEventListener(
        'keydown',
        (event) => {
            const last = stack.at(-1);

            if (event.key === 'Escape' && last) {
                event.preventDefault();
                event.stopPropagation();
                last.panel.hidePopover();
            }
        },
        true,
    );
}
