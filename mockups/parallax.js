const page = document.querySelector('[data-parallax]');
const tourButton = page.querySelector('[data-tour]');
const pointerHint = page.querySelector('[data-pointer-hint]');
const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
const finePointer = matchMedia('(any-pointer: fine)');
const layers = Array.from(page.querySelectorAll('[data-depth]'), element => ({
    element,
    depth: Number(element.dataset.depth),
}));

const current = { x: 0, y: 0 };
const target = { x: 0, y: 0 };
let frame = 0;
let sweepStart = null;

function paint() {
    const reach = finePointer.matches ? 35 : 25;

    for (const { element, depth } of layers) {
        const x = (current.x * depth * reach).toFixed(2);
        const y = (current.y * depth * reach * .64).toFixed(2);
        element.style.transform = `translate3d(${x}px, ${y}px, 0)`;
    }
}

function schedule() {
    if (!frame) frame = requestAnimationFrame(update);
}

function update(time) {
    frame = 0;

    if (sweepStart !== null) {
        const progress = Math.min((time - sweepStart) / 2500, 1);
        const envelope = Math.sin(Math.PI * progress);
        target.x = Math.sin(2 * Math.PI * progress) * envelope * 1.15;
        target.y = -envelope * .7;

        if (progress === 1) sweepStart = null;
    }

    current.x += (target.x - current.x) * .17;
    current.y += (target.y - current.y) * .17;
    const distance = Math.hypot(target.x - current.x, target.y - current.y);

    if (distance < .001 && sweepStart === null) Object.assign(current, target);
    paint();
    if (distance >= .001 || sweepStart !== null) schedule();
}

function center() {
    target.x = 0;
    target.y = 0;
    schedule();
}

function updateMotionPreference() {
    tourButton.hidden = reducedMotion.matches;
    pointerHint.hidden = reducedMotion.matches || !finePointer.matches;

    if (reducedMotion.matches) {
        cancelAnimationFrame(frame);
        frame = 0;
        sweepStart = null;
        Object.assign(target, { x: 0, y: 0 });
        Object.assign(current, target);
        paint();
    }
}

page.addEventListener('pointermove', event => {
    if (reducedMotion.matches || event.pointerType === 'touch' || sweepStart !== null) return;

    const bounds = page.getBoundingClientRect();
    target.x = 2 * (event.clientX - bounds.left) / bounds.width - 1;
    target.y = 2 * (event.clientY - bounds.top) / bounds.height - 1;
    schedule();
}, { passive: true });

page.addEventListener('pointerleave', () => {
    if (!reducedMotion.matches && sweepStart === null) center();
});

tourButton.addEventListener('click', () => {
    if (reducedMotion.matches) return;
    sweepStart = performance.now();
    schedule();
});

reducedMotion.addEventListener('change', updateMotionPreference);
finePointer.addEventListener('change', updateMotionPreference);
updateMotionPreference();
