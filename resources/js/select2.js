// Select2 on every drop-down. Livewire and Alpine keep working with the real <select> underneath:
// a choice made in Select2 is passed on as a normal change, and a value changed from outside is shown again.
import $ from 'jquery';
import select2 from 'select2';
import 'select2/dist/css/select2.css';

select2(window, $);
window.jQuery = window.$ = $;

const keep = ['select2-hidden-accessible'];
const ready = (el) => el.classList.contains('select2-hidden-accessible') && el.nextElementSibling?.classList.contains('select2');

function build(el) {
    if (el.closest('template') || el.multiple || el.dataset.native !== undefined) return;
    try { if ($(el).data('select2')) $(el).select2('destroy'); } catch (e) { /* a copy left by a page change */ }
    el.nextElementSibling?.classList.contains('select2') && el.nextElementSibling.remove();
    const classes = [...el.classList].filter((c) => !keep.includes(c));
    $(el).select2({
        width: '100%',
        dir: document.documentElement.dir || 'ltr',
        minimumResultsForSearch: 8,                      // a search box only on long lists
        dropdownAutoWidth: true,
        dropdownParent: $(document.body),
    });
    const box = el.nextElementSibling;
    if (!box?.classList.contains('select2')) return;
    // the box takes the place and the size the <select> had
    box.classList.add('s2', ...classes.filter((c) => c !== 'select'));
    if (el.getAttribute('aria-label')) box.querySelector('.select2-selection')?.setAttribute('aria-label', el.getAttribute('aria-label'));
    $(el).off('.atlas').on('select2:select.atlas select2:clear.atlas', () => {
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
    });
    el._s2shown = el.value;
}

// a value set by Alpine or Livewire (not by the user) has to be shown in the box too
function sync(el) {
    const box = el.nextElementSibling;
    if (!box) return;
    const text = el.selectedOptions[0]?.textContent?.trim() ?? '';
    if (el._s2shown !== el.value || el._s2text !== text) {
        el._s2shown = el.value; el._s2text = text;
        $(el).trigger('change.select2');
    }
    if (el.dataset.v !== undefined) box.dataset.v = el.dataset.v || el.value;
    box.classList.toggle('s2-disabled', el.disabled);
}

let queued = false;
function refresh() {
    queued = false;
    document.querySelectorAll('select').forEach((el) => { if (!ready(el)) build(el); if (ready(el)) sync(el); });
    // boxes whose <select> is gone (a row removed, a page changed)
    document.querySelectorAll('span.select2.s2').forEach((box) => { const prev = box.previousElementSibling; if (!prev || prev.tagName !== 'SELECT') box.remove(); });
}
const later = () => { if (!queued) { queued = true; requestAnimationFrame(refresh); } };

new MutationObserver((list) => {
    for (const m of list) {
        if (m.type === 'attributes' ? m.target.tagName === 'SELECT' : true) { later(); return; }
    }
}).observe(document.documentElement, { childList: true, subtree: true, attributes: true, attributeFilter: ['class', 'disabled', 'data-v'] });
['click', 'change', 'input', 'keyup', 'livewire:navigated', 'alpine:initialized'].forEach((name) => document.addEventListener(name, () => setTimeout(later, 0), true));
setInterval(later, 700);       // the last net: a value changed with no event at all
document.addEventListener('livewire:navigating', () => { document.querySelectorAll('.select2-container--open').forEach((c) => c.remove()); });
later();
