/* Trek Ways: single trip page. No libraries. */
(function() {
    'use strict';
    var T = window.twTrip || { days: 1, lead: 14, maxPax: 16, today: '', base: 0, tiers: [], fixed: [] };
    var $ = function(id) { return document.getElementById(id); };
    var each = function(list, fn) { Array.prototype.forEach.call(list, fn); };
    var MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    var DOW = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
    var money = function(n) { return 'USD ' + Number(n).toLocaleString('en-US'); };
    var ymd = function(s) { var p = String(s).split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); };
    var iso = function(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); };
    var add = function(d, n) { var x = new Date(d);
        x.setDate(x.getDate() + n); return x; };
    var same = function(a, b) { return !!(a && b) && a.toDateString() === b.toDateString(); };
    var fmt = function(d) { return d.getDate() + ' ' + MON[d.getMonth()] + ' ' + d.getFullYear(); };
    var today = T.today ? ymd(T.today) : new Date();
    var desk = window.matchMedia('(min-width: 1101px)');

    /* ---------- gallery progress (mobile) ---------- */
    var row = $('tw-sg'),
        bar = $('tw-sgbar');
    if (row && bar) {
        var prog = function() {
            var max = row.scrollWidth - row.clientWidth,
                vis = row.scrollWidth ? row.clientWidth / row.scrollWidth : 1,
                pos = max > 0 ? row.scrollLeft / max : 0;
            bar.style.width = (vis + (1 - vis) * pos) * 100 + '%';
        };
        row.addEventListener('scroll', prog, { passive: true });
        window.addEventListener('resize', prog);
        prog();
    }

    /* ---------- lightbox: sets built from the page ---------- */
    var lb = $('tw-lb'),
        lbi = $('tw-lbi'),
        set = [],
        cur = 0,
        lbLast = null;

    function setFrom(nodes) { return Array.prototype.map.call(nodes, function(n) { return { src: n.getAttribute('data-full'), cap: n.getAttribute('data-cap') || '' }; }); }

    function lbShow(i) {
        cur = (i + set.length) % set.length;
        lbi.src = set[cur].src;
        lbi.alt = set[cur].cap;
        $('tw-lbc').textContent = (set.length > 1 ? (cur + 1) + ' / ' + set.length + '   ' : '') + set[cur].cap;
        $('tw-lbp').hidden = $('tw-lbn').hidden = set.length < 2;
    }

    function lbOpen(i, s) {
        if (!lb || !s.length) { return; }
        set = s;
        lbLast = document.activeElement;
        lbShow(i);
        lb.hidden = false;
        document.documentElement.style.overflow = 'hidden';
        $('tw-lbx').focus();
    }

    function lbClose() { lb.hidden = true;
        lbi.removeAttribute('src');
        document.documentElement.style.overflow = ''; if (lbLast) { lbLast.focus(); } }
    if (lb) {
        $('tw-lbx').addEventListener('click', lbClose);
        $('tw-lbp').addEventListener('click', function() { lbShow(cur - 1); });
        $('tw-lbn').addEventListener('click', function() { lbShow(cur + 1); });
        lb.addEventListener('click', function(e) { if (e.target === lb) { lbClose(); } });
        document.addEventListener('keydown', function(e) {
            if (lb.hidden) { return; }
            if (e.key === 'Escape') { lbClose(); } else if (e.key === 'ArrowLeft') { lbShow(cur - 1); } else if (e.key === 'ArrowRight') { lbShow(cur + 1); } else if (e.key === 'Tab') { e.preventDefault();
                $('tw-lbx').focus(); }
        });
        var sx = null;
        lb.addEventListener('touchstart', function(e) { sx = e.touches[0].clientX; }, { passive: true });
        lb.addEventListener('touchend', function(e) { if (sx === null) { return; } var dx = e.changedTouches[0].clientX - sx; if (Math.abs(dx) > 50) { lbShow(cur + (dx < 0 ? 1 : -1)); }
            sx = null; });
    }

    /* ---------- itinerary: expand all + altitude chart ---------- */
    var it = $('tw-it'),
        allBtn = $('tw-it-all');
    if (it && allBtn) {
        allBtn.addEventListener('click', function() {
            var ds = it.querySelectorAll('details'),
                open = Array.prototype.some.call(ds, function(x) { return !x.open; });
            each(ds, function(x) { x.open = open; });
            allBtn.textContent = allBtn.getAttribute(open ? 'data-close' : 'data-open');
        });
    }
    var svg = document.querySelector('.tw-alt__svg');
    if (svg) {
        var go = function(n) {
            var d = $('tw-day-' + n);
            if (!d) { return; }
            d.open = true;
            d.scrollIntoView({ behavior: 'smooth', block: 'center' });
            each(svg.querySelectorAll('.pt'), function(c) { c.classList.toggle('on', c.getAttribute('data-d') === String(n)); });
        };
        svg.addEventListener('click', function(e) { var c = e.target.closest('.pt'); if (c) { go(c.getAttribute('data-d')); } });
        svg.addEventListener('keydown', function(e) { var c = e.target.closest('.pt'); if (c && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault();
                go(c.getAttribute('data-d')); } });
    }

    /* ---------- group prices: auto-close on desktop once you scroll into the page ---------- */
    var gp = $('tw-gp'),
        gpBtn = $('tw-gp-btn'),
        tl = document.querySelector('.tw-tl');
    if (gp && gpBtn) {
        var userSet = false,
            gpTick = false;
        var setGp = function(o) { gp.classList.toggle('open', o);
            gpBtn.setAttribute('aria-expanded', o ? 'true' : 'false'); };
        gpBtn.addEventListener('click', function() { userSet = true;
            setGp(!gp.classList.contains('open')); });
        window.addEventListener('scroll', function() {
            if (window.scrollY < 40) { userSet = false; }
            if (gpTick) { return; }
            gpTick = true;
            requestAnimationFrame(function() {
                gpTick = false;
                if (!userSet && desk.matches && tl) { setGp(tl.getBoundingClientRect().top > -300); }
            });
        }, { passive: true });
    }
    var tiers = T.tiers || [];
    var priceFor = function(n) {
        for (var i = 0; i < tiers.length; i++) { if (n >= tiers[i][0] && n <= tiers[i][1]) { return tiers[i][2]; } }
        return tiers.length ? tiers[tiers.length - 1][2] : T.base;
    };

    /* ---------- dates: month filter ---------- */
    var dm = $('tw-dm');
    if (dm) {
        dm.addEventListener('click', function(e) {
            var b = e.target.closest('button');
            if (!b) { return; }
            var m = b.getAttribute('data-m');
            each(dm.children, function(x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
            each(document.querySelectorAll('#tw-dl .tw-d'), function(li) { li.hidden = m !== 'all' && li.getAttribute('data-m') !== m; });
        });
    }

    /* ---------- dialogs ---------- */
    var dLast = null;

    function openDlg(d) {
        if (!d) { return; }
        dLast = document.activeElement;
        if (typeof d.showModal === 'function') { d.showModal(); } else { d.setAttribute('open', ''); }
    }
    each(document.querySelectorAll('.tw-dlg'), function(d) {
        d.addEventListener('click', function(e) { if (e.target === d || e.target.closest('[data-close]')) { d.close(); } });
        d.addEventListener('close', function() { if (dLast) { dLast.focus(); } });
        d.querySelector('form').addEventListener('submit', function(e) {
            var bad = this.querySelector(':invalid');
            if (bad) { e.preventDefault();
                bad.focus(); if (bad.reportValidity) { bad.reportValidity(); } return; }
            var btn = this.querySelector('[type="submit"]');
            if (btn) { btn.disabled = true; }
        });
    });

    /* ---------- booking: fixed departure or own dates ---------- */
    var bk = $('tw-dlg-bk'),
        title = document.querySelector('.tw-tt h1');
    var tripName = title ? title.textContent.trim() : '';
    var fixed = (T.fixed || []).map(ymd);
    var oc = { start: null, month: null, pax: 2 },
        minStart = add(today, T.lead || 14);
    var daysN = Math.max(1, T.days || 1);
    var paxIn = $('tw-bk-pax');

    function bookFixed(b) {
        $('tw-bk-t').textContent = 'Book the ' + fmt(ymd(b.getAttribute('data-book'))) + ' departure';
        $('tw-bk-sub').textContent = tripName + '. ' + b.getAttribute('data-status') + '.';
        $('tw-bk-own').hidden = true;
        $('tw-bk-datewrap').hidden = false;
        $('tw-bk-paxwrap').hidden = false;
        $('tw-bk-type').value = 'departure';
        $('tw-bk-date').value = b.getAttribute('data-range') + ', ' + b.getAttribute('data-price') + ' per person';
        $('tw-bk-dep').value = b.getAttribute('data-book');
        $('tw-bk-send').disabled = false;
        openDlg(bk);
    }

    function drawOc() {
        var m = oc.month,
            y = m.getFullYear(),
            mo = m.getMonth();
        $('tw-oc-title').textContent = MONTHS[mo] + ' ' + y;
        var lead = (new Date(y, mo, 1).getDay() + 6) % 7,
            n = new Date(y, mo + 1, 0).getDate(),
            end = oc.start ? add(oc.start, daysN - 1) : null;
        var h = ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'].map(function(d) { return '<span class="tw-ocal__dow" aria-hidden="true">' + d + '</span>'; }).join('');
        for (var i = 0; i < lead; i++) { h += '<span></span>'; }
        for (var d = 1; d <= n; d++) {
            var dt = new Date(y, mo, d);
            var isFixed = fixed.some(function(x) { return same(x, dt); });
            var cls = 'tw-ocal__d' + (same(dt, oc.start) ? ' start' : '') + (same(dt, end) ? ' end' : '') + (oc.start && dt > oc.start && dt < end ? ' in' : '') + (isFixed ? ' fd' : '');
            h += '<button type="button" class="' + cls + '" data-d="' + d + '"' + (dt < minStart ? ' disabled' : '') + ' aria-label="' + fmt(dt) + (isFixed ? ', group departure' : '') + '"' + (same(dt, oc.start) ? ' aria-pressed="true"' : '') + '>' + d + '</button>';
        }
        $('tw-oc-grid').innerHTML = h;
        $('tw-oc-prev').disabled = new Date(y, mo, 1) <= new Date(minStart.getFullYear(), minStart.getMonth(), 1);
        $('tw-oc-start').textContent = oc.start ? DOW[oc.start.getDay()] + ', ' + fmt(oc.start) : 'Pick a date';
        $('tw-oc-end').textContent = end ? DOW[end.getDay()] + ', ' + fmt(end) : '-';
        var pp = priceFor(oc.pax);
        $('tw-pax-o').textContent = oc.pax;
        paxIn.value = oc.pax;
        $('tw-oc-pp').textContent = pp ? money(pp) + ' per person' : '';
        $('tw-oc-tot').textContent = pp ? money(pp * oc.pax) : 'On request';
        $('tw-bk-dep').value = oc.start ? iso(oc.start) + ' to ' + iso(end) + ' (private)' : '';
        $('tw-bk-send').disabled = !oc.start;
        each(document.querySelectorAll('.tw-gp__row'), function(r) { r.classList.toggle('hit', oc.pax >= +r.getAttribute('data-from') && oc.pax <= +r.getAttribute('data-to')); });
    }

    function bookOwn() {
        $('tw-bk-t').textContent = 'Choose your own dates';
        $('tw-bk-sub').textContent = tripName + ', private departure. Pick a start date; the trip takes ' + daysN + ' days.';
        $('tw-bk-own').hidden = false;
        $('tw-bk-datewrap').hidden = true;
        $('tw-bk-paxwrap').hidden = true;
        $('tw-bk-type').value = 'custom';
        if (!oc.month) { oc.month = new Date(minStart.getFullYear(), minStart.getMonth(), 1); }
        drawOc();
        openDlg(bk);
    }
    if (bk) {
        $('tw-oc-grid').addEventListener('click', function(e) {
            var b = e.target.closest('button[data-d]');
            if (!b || b.disabled) { return; }
            oc.start = new Date(oc.month.getFullYear(), oc.month.getMonth(), +b.getAttribute('data-d'));
            drawOc();
        });
        $('tw-oc-prev').addEventListener('click', function() { oc.month = new Date(oc.month.getFullYear(), oc.month.getMonth() - 1, 1);
            drawOc(); });
        $('tw-oc-next').addEventListener('click', function() { oc.month = new Date(oc.month.getFullYear(), oc.month.getMonth() + 1, 1);
            drawOc(); });
        $('tw-pax-m').addEventListener('click', function() { oc.pax = Math.max(1, oc.pax - 1);
            drawOc(); });
        $('tw-pax-p').addEventListener('click', function() { oc.pax = Math.min(T.maxPax || 16, oc.pax + 1);
            drawOc(); });
    }

    /* ---------- one click handler for the page ---------- */
    document.addEventListener('click', function(e) {
        var t = e.target;
        var ph = t.closest('.tw-sg__ph');
        if (ph) { var all = document.querySelectorAll('.tw-sg__ph');
            lbOpen(Array.prototype.indexOf.call(all, ph), setFrom(all)); return; }
        if (t.closest('[data-lb]')) { lbOpen(0, setFrom(document.querySelectorAll('.tw-sg__ph'))); return; }
        var dp = t.closest('.tw-day__pic');
        if (dp) { var sib = dp.parentNode.querySelectorAll('.tw-day__pic');
            lbOpen(Array.prototype.indexOf.call(sib, dp), setFrom(sib)); return; }
        var mp = t.closest('.tw-map');
        if (mp) { lbOpen(0, setFrom([mp])); return; }
        if (t.closest('[data-inq]')) { e.preventDefault();
            openDlg($('tw-dlg-inq')); return; }
        var b = t.closest('[data-book]');
        if (b && bk) { bookFixed(b); return; }
        if (t.closest('[data-own]') && bk) { bookOwn(); }
    });


    /* ---------- Good to know: side tabs on desktop, details on phones ---------- */
    var gkTabs = Array.prototype.slice.call(document.querySelectorAll('.tw-gk__nav button'));
    var gkPanels = Array.prototype.slice.call(document.querySelectorAll('.tw-gk__p'));
    var gkDesk = window.matchMedia('(min-width: 761px)');

    function gkSel(i, focus) {
        gkTabs.forEach(function(t, k) { t.setAttribute('aria-selected', k === i ? 'true' : 'false');
            t.tabIndex = k === i ? 0 : -1; });
        gkPanels.forEach(function(p, k) { p.open = k === i; });
        if (focus) { gkTabs[i].focus(); }
    }
    gkTabs.forEach(function(t, i) {
        t.addEventListener('click', function() { gkSel(i); });
        t.addEventListener('keydown', function(e) {
            var n = (e.key === 'ArrowDown' || e.key === 'ArrowRight') ? i + 1 : (e.key === 'ArrowUp' || e.key === 'ArrowLeft') ? i - 1 : null;
            if (n === null) { return; }
            e.preventDefault();
            gkSel((n + gkTabs.length) % gkTabs.length, true);
        });
    });
    gkDesk.addEventListener && gkDesk.addEventListener('change', function() {
        if (gkDesk.matches) { var k = gkPanels.findIndex(function(p) { return p.open; });
            gkSel(k < 0 ? 0 : k); }
    });

    /* ---------- Reviews: read more, show all ---------- */
    function rvFit() {
        each(document.querySelectorAll('.tw-rv:not([hidden])'), function(r) {
            var t = r.querySelector('.tw-rv__t'),
                b = r.querySelector('.tw-rv__more');
            if (b && !r.classList.contains('open')) { b.hidden = t.scrollHeight <= t.clientHeight + 2; }
        });
    }
    each(document.querySelectorAll('.tw-rv__more'), function(b) {
        b.addEventListener('click', function() {
            var r = b.closest('.tw-rv');
            r.classList.toggle('open');
            b.textContent = b.getAttribute(r.classList.contains('open') ? 'data-less' : 'data-more');
        });
    });
    var rvAll = $('tw-rv-all');
    if (rvAll) { rvAll.addEventListener('click', function() { each(document.querySelectorAll('.tw-rv[hidden]'), function(r) { r.hidden = false; });
            rvAll.remove();
            rvFit(); }); }
    if (document.querySelector('.tw-rv')) { rvFit();
        window.addEventListener('resize', rvFit); }

    /* ---------- section tabs: scroll spy, hide header while tabs are stuck ---------- */
    var links = Array.prototype.slice.call(document.querySelectorAll('#tw-tn a'));
    var secs = links.map(function(a) { return document.querySelector(a.getAttribute('href')); });
    var tabs = document.querySelector('.tw-tn'),
        curS = -2,
        sTick = false;

    function spy() {
        sTick = false;
        var i = -1;
        secs.forEach(function(s, k) { if (s && s.getBoundingClientRect().top < 140) { i = k; } });
        if (tabs) { document.body.classList.toggle('tw-tabs-stuck', tabs.getBoundingClientRect().top <= 0.5 && window.scrollY > 10); }
        if (i === curS) { return; }
        curS = i;
        links.forEach(function(a, k) { a.classList.toggle('on', k === i); if (k === i) { a.setAttribute('aria-current', 'true'); } else { a.removeAttribute('aria-current'); } });
        if (i > -1) {
            var ul = links[i].closest('ul'),
                a = links[i];
            ul.scrollTo({ left: a.offsetLeft - (ul.clientWidth - a.offsetWidth) / 2, behavior: 'smooth' });
        }
    }
    window.addEventListener('scroll', function() { if (!sTick) { sTick = true;
            requestAnimationFrame(spy); } }, { passive: true });
    spy();

    /* ---------- mobile bar after the title scrolls away ---------- */
    var mbar = $('tw-mbar'),
        tt = $('tw-tt');
    if (mbar && tt && 'IntersectionObserver' in window) {
        new IntersectionObserver(function(es) { mbar.classList.toggle('show', !es[0].isIntersecting && es[0].boundingClientRect.top < 0); }).observe(tt);
    }
}());