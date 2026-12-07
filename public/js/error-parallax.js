(() => {
    const scene = document.querySelector('[data-error-parallax]');
    const page = scene?.closest('.error-page');
    if (!page) return;

    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
    const current = { x: 0, y: 0 };
    const target = { x: 0, y: 0 };
    const passive = { passive: true };
    const clamp = value => Math.max(-1, Math.min(1, value));
    let activeTouch = null;
    let frame = 0;

    function schedule() {
        if (!frame) frame = requestAnimationFrame(update);
    }

    function update() {
        frame = 0;
        current.x += (target.x - current.x) * .17;
        current.y += (target.y - current.y) * .17;

        const distance = Math.hypot(target.x - current.x, target.y - current.y);
        if (distance < .06) Object.assign(current, target);

        scene.style.setProperty('--parallax-x', `${current.x.toFixed(2)}px`);
        scene.style.setProperty('--parallax-y', `${current.y.toFixed(2)}px`);
        if (distance >= .06) schedule();
    }

    function moveTo(event, bounds, reach) {
        target.x = clamp(2 * (event.clientX - bounds.left) / bounds.width - 1) * reach;
        target.y = clamp(2 * (event.clientY - bounds.top) / bounds.height - 1) * reach * .64;
        schedule();
    }

    function center() {
        target.x = 0;
        target.y = 0;
        if (!reducedMotion.matches) schedule();
    }

    page.addEventListener('pointerdown', event => {
        if (reducedMotion.matches || event.pointerType !== 'touch' || !event.isPrimary) return;

        const bounds = scene.getBoundingClientRect();
        if (event.clientY < bounds.top || event.clientY > bounds.bottom) return;

        activeTouch = event.pointerId;
        moveTo(event, bounds, 25);
    }, passive);

    page.addEventListener('pointermove', event => {
        if (reducedMotion.matches) return;

        if (event.pointerType === 'touch') {
            if (event.pointerId === activeTouch) moveTo(event, scene.getBoundingClientRect(), 25);
            return;
        }

        moveTo(event, page.getBoundingClientRect(), 35);
    }, passive);

    function release(event) {
        if (event.pointerId !== activeTouch) return;
        activeTouch = null;
        center();
    }

    page.addEventListener('pointerup', release, passive);
    page.addEventListener('pointercancel', release, passive);
    page.addEventListener('pointerleave', center, passive);

    reducedMotion.addEventListener('change', () => {
        if (!reducedMotion.matches) return;

        cancelAnimationFrame(frame);
        frame = 0;
        activeTouch = null;
        center();
        Object.assign(current, target);
        scene.style.removeProperty('--parallax-x');
        scene.style.removeProperty('--parallax-y');
    });
})();
