// TEMPORARY, for planning #77: a header dropdown link that needs two taps in one
// person's Safari and nowhere else. With ?menudebug=1 in the address, lists on
// screen what the browser reports around a tap. Nothing is stored or sent, and
// without the parameter this does nothing. Delete this file and its import in
// app.js once the cause is known.
if (new URLSearchParams(window.location.search).get('menudebug') === '1') {
    const menu = document.querySelector('[data-docs-menu]');
    const box = document.createElement('pre');
    box.setAttribute('data-menu-debug', '');
    // pointer-events: none, so the box can never take a tap itself.
    box.style.cssText = 'position:fixed;left:8px;bottom:8px;z-index:2147483647;margin:0;padding:8px 10px;'
        + 'max-width:calc(100vw - 16px);max-height:60vh;overflow:hidden;pointer-events:none;'
        + 'background:#000;color:#fff;font:11px/1.35 ui-monospace,monospace;white-space:pre-wrap;';
    document.body.appendChild(box);

    const lines = [];
    const header = `${navigator.userAgent}\n${window.innerWidth}x${window.innerHeight} `
        + `hover=${window.matchMedia('(hover: hover) and (pointer: fine)').matches}`;
    const started = performance.now();

    const name = (node) => {
        if (!(node instanceof Element)) {
            return node === null ? 'none' : (node?.nodeName ?? 'window');
        }
        const text = node.childElementCount < 3 ? (node.textContent ?? '').trim().replace(/\s+/g, ' ').slice(0, 20) : '';
        const where = menu?.contains(node) ? 'menu' : 'page';
        return `${node.tagName.toLowerCase()}${text ? ` "${text}"` : ''} (${where})`;
    };

    const render = () => {
        box.textContent = `${header}\n${lines.slice(-28).join('\n')}`;
    };

    const log = (message) => {
        lines.push(`${((performance.now() - started) / 1000).toFixed(2)} ${message}`);
        render();
    };

    const describe = (event) => {
        let message = `${event.type} ${name(event.target)}`;
        if (event instanceof MouseEvent) {
            message += ` @${Math.round(event.clientX)},${Math.round(event.clientY)}`;
            const under = document.elementFromPoint(event.clientX, event.clientY);
            if (under !== event.target) {
                message += ` under=${name(under)}`;
            }
        }
        if ('pointerType' in event && event.pointerType) {
            message += ` ${event.pointerType}`;
        }
        if ('relatedTarget' in event && event.relatedTarget) {
            message += ` other=${name(event.relatedTarget)}`;
        }
        if (event.defaultPrevented) {
            message += ' prevented';
        }
        return message;
    };

    ['pointerdown', 'pointerup', 'pointercancel', 'mousedown', 'mouseup', 'click', 'focusin', 'focusout'].forEach((type) => {
        document.addEventListener(type, (event) => log(describe(event)), true);
    });

    ['pointerenter', 'pointerleave'].forEach((type) => {
        menu?.addEventListener(type, (event) => log(describe(event)));
    });

    if (menu) {
        new MutationObserver(() => log(menu.hasAttribute('data-open') ? 'MENU OPENED' : 'MENU CLOSED'))
            .observe(menu, { attributes: true, attributeFilter: ['data-open'] });
    }

    window.addEventListener('pagehide', () => log('leaving page'));
    render();
}
