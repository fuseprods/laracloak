const navigation = document.querySelector('[data-panel-navigation]');
const menu = document.querySelector('[data-panel-menu]');

let backdropPointer = null;
document.addEventListener('pointerdown', event => {
    const dialog = event.target.closest('dialog[open]');
    if (!dialog) return;
    const box = dialog.getBoundingClientRect();
    backdropPointer = event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom ? dialog : null;
});
document.addEventListener('click', event => {
    const dialog = backdropPointer;
    backdropPointer = null;
    if (!dialog?.open || event.target !== dialog) return;
    const box = dialog.getBoundingClientRect();
    if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) dialog.close();
});

document.querySelectorAll('[data-application-search]').forEach(input => {
    const cards = document.querySelectorAll('[data-application-card]');
    const empty = document.querySelector('[data-application-empty]');
    input.addEventListener('input', () => {
        const normalize = value => value.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLocaleLowerCase().trim();
        const query = normalize(input.value);
        cards.forEach(card => { card.hidden = !normalize(card.textContent).includes(query); });
        empty.hidden = [...cards].some(card => !card.hidden);
    });
});

document.querySelectorAll('[data-open-dialog]').forEach(button => {
    button.addEventListener('click', () => {
        const dialog = document.getElementById(button.dataset.openDialog);
        if (!dialog) return;
        dialog.addEventListener('close', () => button.focus({ preventScroll: true }), { once: true });
        dialog.showModal();
    });
});

function setNavigation(open) {
    navigation.classList.toggle('is-open', open);
    menu.setAttribute('aria-expanded', String(open));
    if (open) navigation.querySelector('a')?.focus();
    else menu.focus();
}

if (navigation && menu) {
    menu.addEventListener('click', () => setNavigation(menu.getAttribute('aria-expanded') !== 'true'));
    document.querySelector('[data-close-navigation]')?.addEventListener('click', () => setNavigation(false));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && navigation.classList.contains('is-open')) setNavigation(false);
    });
}

const search = document.querySelector('[data-navigation-search]');
const searchOpen = document.querySelector('[data-open-search]');
if (search && searchOpen) {
    const input = search.querySelector('input');
    const entries = search.querySelectorAll('li');
    const empty = search.querySelector('[data-search-empty]');

    function openSearch() {
        if (search.open) return;
        input.value = '';
        input.dispatchEvent(new Event('input'));
        search.showModal();
        input.focus();
    }

    searchOpen.addEventListener('click', openSearch);
    search.addEventListener('close', () => searchOpen.focus({ preventScroll: true }));
    input.addEventListener('input', () => {
        const normalize = value => value.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLocaleLowerCase().trim();
        const query = normalize(input.value);
        let matches = 0;
        entries.forEach(entry => {
            entry.hidden = !normalize(entry.textContent).includes(query);
            if (!entry.hidden) matches++;
        });
        empty.hidden = matches > 0;
    });
    document.addEventListener('keydown', event => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k' && !document.querySelector('dialog[open]')) {
            event.preventDefault();
            openSearch();
        }
    });
}
