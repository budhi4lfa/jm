// Test carousel event/timer behavior with a disposable DOM model, without a browser or libraries.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync('public/assets/js/promo-carousel.js', 'utf8');
function setup({count = 3, autoplay = false, reduced = false, interval = 5000} = {}) {
    const eventNode = () => ({listeners: {}, hidden: false, attributes: {}, dataset: {},
        matches() { return true; },
        addEventListener(name, fn) { (this.listeners[name] ??= []).push(fn); },
        emit(name, data = {}) { for (const fn of this.listeners[name] ?? []) fn(data); },
        setAttribute(k, v) { this.attributes[k] = v; }, removeAttribute(k) { delete this.attributes[k]; }});
    const document = eventNode(); document.hidden = false; document.activeElement = null;
    const slides = Array.from({length: count}, (_, index) => {
        const slide = eventNode(); slide.hidden = index !== 0;
        slide.anchor = {matches: () => true, focus(options) { document.activeElement = this; this.focusOptions = options; }};
        slide.contains = element => element === slide.anchor;
        slide.querySelector = () => slide.anchor;
        return slide;
    });
    const root = eventNode(); root.dataset = {autoplay: autoplay ? '1' : '0', interval: String(interval)};
    const selectors = Object.fromEntries(['controls', 'prev', 'next', 'pause', 'status'].map(key => [`[data-carousel-${key}]`, eventNode()]));
    selectors['[data-carousel-controls]'].hidden = true;
    const dots = slides.map(() => eventNode());
    root.querySelectorAll = selector => selector === '[data-carousel-slide]' ? slides : selector === '[data-carousel-index]' ? dots : [];
    root.querySelector = selector => selectors[selector];
    root.contains = element => slides.some(slide => slide.contains(element)) || Object.values(selectors).includes(element) || dots.includes(element);
    document.querySelectorAll = () => [root];
    const motion = eventNode(); motion.matches = reduced;
    const timers = new Map(); let sequence = 0;
    vm.runInNewContext(source, {document, window: {matchMedia: () => motion},
        setTimeout(fn, delay) { const id = ++sequence; timers.set(id, {fn, delay}); return id; },
        clearTimeout(id) { timers.delete(id); }, queueMicrotask(fn) { fn(); }});
    return {root, document, slides, dots, motion, selectors, timers,
        current: () => slides.findIndex(slide => !slide.hidden),
        tick() { const entry = timers.entries().next().value; assert.ok(entry, 'timer scheduled'); timers.delete(entry[0]); entry[1].fn(); }};
}
let ui = setup();
assert.equal(ui.selectors['[data-carousel-controls]'].hidden, false);
assert.equal(ui.timers.size, 0, 'autoplay off by default');
ui.selectors['[data-carousel-next]'].emit('click'); assert.equal(ui.current(), 1);
assert.equal(ui.slides[0].inert, true); assert.equal(ui.slides[1].inert, false);
assert.equal(ui.dots[1].attributes['aria-current'], 'true');
ui.dots[2].emit('click'); assert.equal(ui.current(), 2);
ui.selectors['[data-carousel-next]'].emit('click'); assert.equal(ui.current(), 0, 'wrap next');
ui.selectors['[data-carousel-prev]'].emit('click'); assert.equal(ui.current(), 2, 'wrap previous');
let prevented = false;
ui.document.activeElement = ui.slides[2].anchor;
ui.root.emit('keydown', {key: 'ArrowRight', preventDefault() { prevented = true; }});
assert.equal(prevented, true); assert.equal(ui.current(), 0);
assert.equal(ui.document.activeElement, ui.slides[0].anchor);
assert.equal(ui.slides[0].anchor.focusOptions.preventScroll, true);
ui.root.emit('pointerdown', {pointerType: 'touch', clientX: 220, clientY: 100});
ui.root.emit('pointerup', {clientX: 100, clientY: 105}); assert.equal(ui.current(), 1, 'swipe left');
ui.root.emit('pointerdown', {pointerType: 'touch', clientX: 100, clientY: 100});
ui.root.emit('pointerup', {clientX: 230, clientY: 105}); assert.equal(ui.current(), 0, 'swipe right');
ui.root.emit('pointerdown', {pointerType: 'touch', clientX: 100, clientY: 100});
ui.root.emit('pointerup', {clientX: 130, clientY: 300}); assert.equal(ui.current(), 0, 'vertical scroll ignored');
ui.root.emit('pointerdown', {pointerType: 'touch', clientX: 220, clientY: 100}); ui.root.emit('pointercancel');
ui.root.emit('pointerup', {clientX: 100, clientY: 100}); assert.equal(ui.current(), 0, 'cancelled gesture ignored');
ui = setup({count: 1, autoplay: true}); assert.equal(ui.selectors['[data-carousel-controls]'].hidden, true); assert.equal(ui.timers.size, 0);
ui = setup({autoplay: true}); assert.equal(ui.timers.size, 1); assert.equal([...ui.timers.values()][0].delay, 5000);
ui.tick(); assert.equal(ui.current(), 1);
assert.equal(ui.selectors['[data-carousel-status]'].textContent, undefined, 'autoplay does not repeatedly announce');
ui.root.emit('pointerenter', {pointerType: 'mouse'}); assert.equal(ui.timers.size, 0, 'pause on hover');
ui.root.emit('pointerleave', {pointerType: 'mouse'}); assert.equal(ui.timers.size, 1);
ui.root.emit('touchstart', {touches: [{}]}); assert.equal(ui.timers.size, 0, 'pause while touched');
ui.root.emit('touchend', {touches: []}); assert.equal(ui.timers.size, 1, 'resume after touch');
ui.root.emit('pointerenter', {pointerType: 'touch'}); assert.equal(ui.timers.size, 1, 'a tap is not a hover');
ui.root.emit('focusin', {target: {matches: () => false}}); assert.equal(ui.timers.size, 1, 'a tapped button does not stop autoplay');
ui.document.activeElement = ui.slides[1].anchor; ui.root.emit('focusin', {target: ui.slides[1].anchor}); assert.equal(ui.timers.size, 0, 'pause on focus');
ui.document.activeElement = null; ui.root.emit('focusout'); assert.equal(ui.timers.size, 1);
ui.selectors['[data-carousel-pause]'].emit('click'); assert.equal(ui.timers.size, 0, 'manual pause');
ui.selectors['[data-carousel-pause]'].emit('click'); assert.equal(ui.timers.size, 1, 'manual resume');
ui.document.hidden = true; ui.document.emit('visibilitychange'); assert.equal(ui.timers.size, 0, 'background tab paused');
ui.document.hidden = false; ui.document.emit('visibilitychange'); assert.equal(ui.timers.size, 1);
ui.motion.matches = true; ui.motion.emit('change'); assert.equal(ui.timers.size, 0, 'reduced motion stops rotation');
assert.equal(ui.selectors['[data-carousel-pause]'].disabled, true);
for (const [interval, delay] of [[3000, 3000], [15000, 15000], [1000, 3000], [60000, 15000], ['x', 5000]]) {
    ui = setup({autoplay: true, interval}); assert.equal([...ui.timers.values()][0].delay, delay, 'configured duration');
}
ui = setup({autoplay: true}); ui.slides[1].dataset.duration = '9000';
ui.tick(); assert.equal([...ui.timers.values()][0].delay, 9000, 'own slide duration');
ui.tick(); assert.equal([...ui.timers.values()][0].delay, 5000, 'shared duration when the slide has none');
ui = setup({autoplay: true, reduced: true}); assert.equal(ui.timers.size, 0, 'reduced motion at startup');
console.log('PASS: carousel arrows, indicators, keyboard/focus, swipe thresholds/cancellation, single slide, autoplay/pause/hover/focus/background tab and reduced motion.');
