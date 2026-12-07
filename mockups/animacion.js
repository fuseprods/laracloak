const art = document.querySelector('.vector-art');
const replay = document.querySelector('[data-replay]');
const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
const timing = { duration: 3800, easing: 'ease-in-out' };

const tracks = [
    ['.vector-cloak', [
        { opacity: 1, transform: 'translateY(0)' },
        { opacity: 1, transform: 'translateY(-21px) rotate(3deg)', offset: .36 },
        { opacity: .06, transform: 'translateY(-30px) scale(.96)', offset: .58 },
        { opacity: .12, transform: 'translateY(-28px) scale(.98)', offset: .70 },
        { opacity: 1, transform: 'translateY(0)' },
    ]],
    ['.vector-ribbons', [
        { opacity: 1, transform: 'rotate(0)' },
        { opacity: 1, transform: 'translateY(-20px) rotate(7deg)', offset: .39 },
        { opacity: .08, transform: 'translateY(-29px) rotate(-4deg)', offset: .62 },
        { opacity: 1, transform: 'rotate(0)' },
    ]],
    ['.vector-echo', [
        { opacity: 0, transform: 'translateY(-14px)' },
        { opacity: 0, transform: 'translateY(-22px)', offset: .38 },
        { opacity: .79, transform: 'translateY(-29px)', offset: .59 },
        { opacity: .62, transform: 'translateY(-27px)', offset: .67 },
        { opacity: 0, transform: 'translateY(0)' },
    ]],
    ['.vector-orbit', [
        { opacity: 1, transform: 'rotate(0)' },
        { opacity: .62, transform: 'rotate(18deg)', offset: .59 },
        { opacity: 1, transform: 'rotate(0)' },
    ]],
    ['.vector-particles', [
        { opacity: .8, transform: 'scale(1)' },
        { opacity: .46, transform: 'translateY(-9px) scale(1.05)', offset: .35 },
        { opacity: 1, transform: 'translateY(-30px) scale(1.27)', offset: .60 },
        { opacity: .29, transform: 'translateY(-42px) scale(1.32)', offset: .77 },
        { opacity: .8, transform: 'scale(1)' },
    ]],
].map(([selector, keyframes]) => ({ element: art.querySelector(selector), keyframes }));

let active = [];

function stop() {
    for (const animation of active) animation.cancel();
    active = [];
}

function play() {
    if (reducedMotion.matches) return;
    stop();
    active = tracks.map(({ element, keyframes }) => element.animate(keyframes, timing));
}

function updateMotionPreference() {
    replay.hidden = reducedMotion.matches || typeof art.animate !== 'function';
    if (replay.hidden) stop();
}

replay.addEventListener('click', play);
reducedMotion.addEventListener('change', updateMotionPreference);
updateMotionPreference();
if (!replay.hidden) play();
