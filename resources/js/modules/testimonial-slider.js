// The Testimonial slider block: previous and next arrows over a row that scrolls and snaps. The row
// already swipes and scrolls from the keyboard; this adds the arrows, which stay hidden until there
// is more than one screenful, and disables each at its end.
document.querySelectorAll('[data-testimonial-slider]').forEach((root) => {
    const track = root.querySelector('[data-testimonial-track]');
    const arrows = root.querySelector('[data-testimonial-arrows]');
    const prev = root.querySelector('[data-testimonial-prev]');
    const next = root.querySelector('[data-testimonial-next]');

    if (!(track instanceof HTMLElement) || !(arrows instanceof HTMLElement) || !(prev instanceof HTMLButtonElement) || !(next instanceof HTMLButtonElement)) {
        return;
    }

    const step = () => {
        const card = track.querySelector('[data-testimonial-card]');
        const gap = parseFloat(getComputedStyle(track).columnGap) || 0;

        return card instanceof HTMLElement ? card.offsetWidth + gap : track.clientWidth;
    };

    const update = () => {
        const overflow = track.scrollWidth - track.clientWidth > 1;

        arrows.hidden = !overflow;
        prev.disabled = track.scrollLeft <= 1;
        next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 1;
    };

    const move = (direction) => {
        track.scrollBy({ left: direction * step(), behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    };

    prev.addEventListener('click', () => move(-1));
    next.addEventListener('click', () => move(1));
    track.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    update();
});
