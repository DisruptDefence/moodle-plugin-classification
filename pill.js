// local_classification: keeps the marking clear of the top bar's own items, and opens its details.
(function () {
    'use strict';
    var box = document.getElementById('local-classification');
    if (!box) { return; }
    var body = document.body;
    // A page framed inside a page of this site that already carries the marking does not repeat it.
    try {
        if (window.parent !== window && window.parent.document.getElementById('local-classification')) {
            Array.prototype.forEach.call(document.querySelectorAll('.lc'), function (n) { n.style.display = 'none'; });
            body.style.paddingTop = '0';
            return;
        }
    } catch (e) { /* another origin: keep ours */ }

    var anchor = box.querySelector('.lc-anchor');
    var nav = null, right = null, space = null, queued = false;

    function place() {
        queued = false;
        nav = document.querySelector('nav.navbar.fixed-top');
        right = nav && (nav.querySelector('#usernavigation') || nav.querySelector('.container-fluid > .ms-auto'));
        anchor.style.transform = '';
        var phone = window.matchMedia('(max-width: 767.98px)').matches;
        var width = anchor.offsetWidth + 16;
        var strip = false;
        if (!phone && right) {
            if (!space) { space = document.createElement('div'); space.className = 'lc-space'; space.setAttribute('aria-hidden', 'true'); }
            right.parentNode.insertBefore(space, right);
            space.style.flexBasis = space.style.minWidth = width + 'px';
            var s = space.getBoundingClientRect();
            if (right.getBoundingClientRect().right > document.documentElement.clientWidth + 1 || s.width < width - 1) {
                strip = true;
            } else {
                // The centre of the page when it is free, else the nearest free place.
                var mid = document.documentElement.clientWidth / 2;
                var x = Math.min(Math.max(mid, s.left + width / 2), s.right - width / 2);
                anchor.style.transform = 'translateX(' + Math.round(x - mid) + 'px)';
            }
        }
        if (strip || phone || !right) {
            if (space && space.parentNode) { space.parentNode.removeChild(space); }
        }
        body.classList.toggle('lc-strip', strip);
        if (strip || phone) {
            body.style.setProperty('--lc-h', Math.max(28, anchor.offsetHeight + 8) + 'px');
        }
    }
    function later() {
        if (!queued) { queued = true; window.requestAnimationFrame(place); }
    }
    window.addEventListener('resize', later);
    window.addEventListener('load', later);
    if (document.fonts && document.fonts.ready) { document.fonts.ready.then(later); }
    // Moodle's menus lay themselves out after this runs.
    window.setTimeout(later, 400);
    window.setTimeout(later, 1500);
    later();

    var trigger = box.querySelector('.lc-trigger');
    if (!trigger) { return; }
    box.classList.add('lc-js');
    var timer = null, pointer = 'mouse';
    function set(open) {
        window.clearTimeout(timer);
        box.classList.toggle('lc-open', open);
        trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    function after(open, ms) {
        window.clearTimeout(timer);
        timer = window.setTimeout(function () { set(open); }, ms);
    }
    [anchor, box.querySelector('.lc-pop')].forEach(function (n) {
        n.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse') { after(true, 120); } });
        n.addEventListener('pointerleave', function (e) { if (e.pointerType === 'mouse') { after(false, 160); } });
    });
    trigger.addEventListener('pointerdown', function (e) { pointer = e.pointerType || 'mouse'; });
    trigger.addEventListener('focus', function () { if (pointer === 'mouse' && trigger.matches(':focus-visible')) { set(true); } });
    trigger.addEventListener('blur', function () { after(false, 160); });
    trigger.addEventListener('click', function () {
        // A mouse or the keyboard opens it; a tap toggles it (touch has no hover).
        set(pointer === 'mouse' ? true : !box.classList.contains('lc-open'));
        pointer = 'mouse';
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && box.classList.contains('lc-open')) { set(false); e.stopPropagation(); }
    }, true);
    document.addEventListener('pointerdown', function (e) { if (!box.contains(e.target)) { set(false); } });
}());
