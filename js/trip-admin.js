/* Trek Ways: Trip page box in the Trip editor (wp-admin only). */
(function($) {
    'use strict';
    var L = window.twaL10n || {};
    var $box = $('#twa');
    if (!$box.length) { return; }
    var uid = 0;
    var key = function(p) { uid += 1; return p + Date.now().toString(36) + uid; };
    var esc = function(s) { return String(s).replace(/[&<>"']/g, function(c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };

    /* ---------- tabs ---------- */
    function tab(name) {
        $box.find('.twa-tabs button').each(function() { $(this).toggleClass('on', $(this).data('tab') === name); });
        $box.find('.twa-panel').each(function() { this.hidden = $(this).data('panel') !== name; });
        try { window.localStorage.setItem('twaTab', name); } catch (e) { /* storage off */ }
    }
    $box.on('click', '.twa-tabs button', function() { tab($(this).data('tab')); });
    try { var last = window.localStorage.getItem('twaTab'); if (last && $box.find('[data-panel="' + last + '"]').length) { tab(last); } } catch (e) { /* storage off */ }

    /* ---------- focal points ---------- */
    function thumb(a) {
        var src = (a.sizes && a.sizes.medium) ? a.sizes.medium.url : a.url;
        return '<div class="twa-pv" data-fid="' + a.id + '" title="' + esc(L.focal || '') + '"><img src="' + esc(src) + '" alt="" style="object-position:50% 50%"><span class="twa-dot" style="left:50%;top:50%"></span></div>';
    }

    function setFocal(id, x, y) {
        $box.find('.twa-pv[data-fid="' + id + '"]').each(function() {
            $(this).find('img').css('object-position', x + '% ' + y + '%');
            $(this).find('.twa-dot').css({ left: x + '%', top: y + '%' });
        });
        var $store = $('#twa-focal'),
            $in = $store.find('input[data-fid="' + id + '"]');
        if (!$in.length) { $in = $('<input type="hidden">').attr({ name: 'tw_focal[' + id + ']', 'data-fid': id }).appendTo($store); }
        $in.val(x + ' ' + y).trigger('change');
    }
    $box.on('click', '.twa-pv', function(e) {
        var r = this.getBoundingClientRect();
        var x = Math.max(0, Math.min(100, Math.round((e.clientX - r.left) / r.width * 100)));
        var y = Math.max(0, Math.min(100, Math.round((e.clientY - r.top) / r.height * 100)));
        setFocal($(this).data('fid'), x, y);
    });

    /* ---------- media frames ---------- */
    function pick(opts, done) {
        var frame = wp.media({ title: opts.title, button: { text: L.use || 'Use this' }, library: { type: opts.type || 'image' }, multiple: opts.multiple ? 'add' : false });
        frame.on('select', function() { done(frame.state().get('selection').toJSON()); });
        frame.open();
    }

    function changed() { $box.find('input').first().trigger('change'); }

    /* ---------- gallery ---------- */
    $('#twa-gal-add').on('click', function() {
        pick({ title: L.pickGal, multiple: true }, function(list) {
            list.forEach(function(a) {
                if ($('#twa-gal input[value="' + a.id + '"]').length) { return; }
                $('<div class="twa-pic">' + thumb(a) + '<button type="button" class="twa-x" aria-label="' + esc(L.remove || '') + '">&times;</button><input type="hidden" name="tw_gallery[]" value="' + a.id + '"></div>').insertBefore('#twa-gal-add');
            });
            changed();
        });
    });
    $('#twa-gal').sortable({ items: '.twa-pic', placeholder: 'twa-ph', tolerance: 'pointer', update: changed });

    $box.on('click', '.twa-x', function() {
        var $pics = $(this).closest('.twa-pics');
        $(this).closest('.twa-pic').remove();
        if ($pics.length) { dayPics($pics.closest('.twa-day')); }
        changed();
    });

    /* ---------- single file pickers ---------- */
    $box.on('click', '.twa-one__pick', function() {
        var $w = $(this).closest('.twa-one'),
            type = $w.data('type');
        pick({ title: L.pickOne, type: type }, function(list) {
            var a = list[0];
            if (!a) { return; }
            $w.find('input').val(a.id);
            $w.find('.twa-one__pv').html(type === 'image' ? '<img src="' + esc((a.sizes && a.sizes.medium) ? a.sizes.medium.url : a.url) + '" alt="">' : esc(a.filename || a.title));
            $w.find('.twa-one__clear').prop('hidden', false);
            changed();
        });
    });
    $box.on('click', '.twa-one__clear', function() {
        var $w = $(this).closest('.twa-one');
        $w.find('input').val('');
        $w.find('.twa-one__pv').empty();
        this.hidden = true;
        changed();
    });

    /* ---------- itinerary ---------- */
    var $days = $('#twa-days');

    function dayKey($d) { var m = /^tw_it\[([^\]]+)\]/.exec($d.find('.twa-title').attr('name') || ''); return m ? m[1] : ''; }

    function dayPics($d) {
        var n = $d.find('.twa-pics .twa-pic').length;
        $d.find('.twa-pic-add').prop('hidden', n >= 3);
        $d.find('.twa-day__c').text(n ? n + ' ' + (n === 1 ? L.photo : L.photos) : '');
    }

    function number() {
        $days.children('.twa-day').each(function(i) { $(this).find('.twa-day__n').text((L.day || 'Day') + ' ' + (i + 1)); });
        $('#twa-daycount').text($days.children('.twa-day').length);
    }

    function initDay($d) {
        $d.find('.twa-pics').sortable({ items: '.twa-pic', placeholder: 'twa-ph', tolerance: 'pointer', update: changed });
        $d.find('.twa-day__tog').text($d.hasClass('is-open') ? L.close : L.edit);
        dayPics($d);
    }

    function addDay(vals) {
        var html = $('#tmpl-twa-day').html().replace(/__K__/g, key('n'));
        var $d = $(html).appendTo($days);
        if (vals) {
            $d.find('[name$="[title]"]').val(vals.title);
            $d.find('[name$="[sub]"]').val(vals.sub || '');
            $d.find('[name$="[alt]"]').val(vals.alt || '');
            $d.find('.twa-day__t').text(vals.title);
            $d.removeClass('is-open');
        }
        initDay($d);
        number();
        return $d;
    }
    $days.children('.twa-day').each(function() { initDay($(this)); });
    number();
    $days.sortable({ items: '> .twa-day', handle: '.twa-grip', placeholder: 'twa-day-ph', axis: 'y', update: function() { number();
            changed(); } });

    $('#twa-day-add').on('click', function() {
        var $d = addDay();
        $d[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
        $d.find('.twa-title').trigger('focus');
    });
    $box.on('click', '.twa-day__tog', function() {
        var $d = $(this).closest('.twa-day').toggleClass('is-open');
        $(this).text($d.hasClass('is-open') ? L.close : L.edit);
    });
    $box.on('click', '.twa-day__h', function(e) {
        if ($(e.target).closest('button,.twa-grip').length) { return; }
        $(this).find('.twa-day__tog').trigger('click');
    });
    $('#twa-day-all').on('click', function() {
        var open = $days.children('.twa-day:not(.is-open)').length > 0;
        $days.children('.twa-day').toggleClass('is-open', open).find('.twa-day__tog').text(open ? L.close : L.edit);
        $(this).text(open ? L.closeAll : L.openAll);
    });
    $box.on('input', '.twa-title', function() { $(this).closest('.twa-day').find('.twa-day__t').text(this.value); });
    $days.on('click', '.twa-day__h .twa-del', function() {
        if (window.confirm(L.confirm)) { $(this).closest('.twa-day').remove();
            number();
            changed(); }
    });
    $days.on('click', '.twa-pic-add', function() {
        var $d = $(this).closest('.twa-day'),
            k = dayKey($d),
            room = 3 - $d.find('.twa-pics .twa-pic').length,
            $btn = $(this);
        pick({ title: L.pickDay, multiple: room > 1 }, function(list) {
            list.slice(0, room).forEach(function(a) {
                var n = 'tw_it[' + k + '][pics][' + key('p') + ']';
                $('<div class="twa-pic">' + thumb(a) + '<button type="button" class="twa-x" aria-label="' + esc(L.remove || '') + '">&times;</button>' +
                    '<input type="hidden" name="' + n + '[id]" value="' + a.id + '"><input type="text" name="' + n + '[cap]" value="" placeholder="' + esc(L.caption || '') + '"></div>').insertBefore($btn);
            });
            dayPics($d);
            changed();
        });
    });

    /* paste several days */
    $('#twa-paste-tog').on('click', function() { var p = document.getElementById('twa-paste');
        p.hidden = !p.hidden; if (!p.hidden) { $('#twa-paste-in').trigger('focus'); } });
    $('#twa-paste-go').on('click', function() {
        var lines = $('#twa-paste-in').val().split(/\r?\n/),
            n = 0;
        lines.forEach(function(line) {
            var c = line.split('|').map(function(s) { return s.trim(); });
            if (!c[0]) { return; }
            c[0] = c[0].replace(/^day\s*\d+\s*[:.\-]\s*/i, '');
            addDay({ title: c[0], sub: c[1], alt: (c[2] || '').replace(/[^\d]/g, '') });
            n += 1;
        });
        if (n) { $('#twa-paste-in').val('');
            document.getElementById('twa-paste').hidden = true;
            changed(); }
    });

    /* ---------- tiers + faq ---------- */
    $('#twa-tier-add').on('click', function() { $($('#tmpl-twa-tier').html()).appendTo('#twa-tiers').find('input').first().trigger('focus'); });
    $('#twa-faq-add').on('click', function() { $($('#tmpl-twa-faq').html()).appendTo('#twa-faq').find('input').first().trigger('focus'); });
    $box.on('click', '.twa-row .twa-del, .twa-q .twa-del', function() { $(this).closest('.twa-row, .twa-q').remove();
        changed(); });
    $('#twa-faq').sortable({ items: '> .twa-q', handle: '.twa-grip', placeholder: 'twa-day-ph', axis: 'y', update: changed });
}(jQuery));

/* =====================================================================
   Trip details + Fixed departures boxes (plain JS, no jQuery needed).
   ===================================================================== */
(function() {
    'use strict';
    var $ = function(id) { return document.getElementById(id); };
    var each = function(l, f) { Array.prototype.forEach.call(l, f); };
    var num = function(v) { return parseInt(String(v).replace(/[^\d]/g, ''), 10) || 0; };

    /* ---------- Trip details ---------- */
    var now = $('_trip_price'),
        was = $('_trip_price_was'),
        save = $('twd-save');

    function disc() {
        if (!now || !was || !save) { return; }
        var a = num(now.value),
            b = num(was.value);
        save.textContent = (a && b > a) ? 'Save ' + Math.round((b - a) / b * 100) + '%' : '';
        save.hidden = !save.textContent;
    }
    if (now && was) { now.addEventListener('input', disc);
        was.addEventListener('input', disc);
        disc(); }

    function count() {
        each(document.querySelectorAll('.twd [data-count]'), function(c) {
            var t = $(c.getAttribute('data-count'));
            var n = t ? t.value.split(/\n/).filter(function(l) { return l.trim(); }).length : 0;
            c.textContent = n + (n === 1 ? ' item' : ' items');
        });
    }
    each(document.querySelectorAll('.twd-list textarea'), function(t) { t.addEventListener('input', count); });
    count();

    var clear = $('twd-diff-clear');
    if (clear) {
        clear.addEventListener('click', function() { each(document.querySelectorAll('input[name="_trip_difficulty"]'), function(r) { r.checked = false; });
            clear.hidden = true; });
        each(document.querySelectorAll('input[name="_trip_difficulty"]'), function(r) { r.addEventListener('change', function() { clear.hidden = false; }); });
    }

    /* ---------- Fixed departures ---------- */
    var box = $('twf'),
        body = $('twf-body'),
        tpl = $('twf-tpl');
    if (!box || !body || !tpl) { return; }
    var MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    var DOW = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
    var p = function(s) { var a = String(s).split('-'); return new Date(+a[0], a[1] - 1, +a[2]); };
    var iso = function(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); };
    var add = function(d, n) { var x = new Date(d);
        x.setDate(x.getDate() + n); return x; };
    var today = p(box.getAttribute('data-today'));
    var next = 1000 + body.rows.length;
    var dur = $('_trip_duration');
    var days = function() { return num(dur ? dur.value : box.getAttribute('data-days')); };
    var v = function(tr, k) { var i = tr.querySelector('[data-k="' + k + '"]'); return i ? i.value : ''; };

    function upd(tr) {
        var d = v(tr, 'date'),
            seats = +v(tr, 'seats') || 0,
            booked = +v(tr, 'booked') || 0,
            min = Math.max(1, +v(tr, 'min') || 1);
        var end = tr.querySelector('[data-end]'),
            st = tr.querySelector('[data-status]'),
            bar = tr.querySelector('.twf-bar i');
        bar.style.width = seats ? Math.min(100, booked / seats * 100) + '%' : '0';
        bar.style.background = seats && booked >= seats ? '#8c8f94' : (booked >= min ? '#1f9d67' : '#8B6FE8');
        tr.classList.remove('is-past');
        if (!d) { end.textContent = '-';
            st.innerHTML = '<span class="twf-pill e">Pick a date</span>';
            tr.setAttribute('data-s', ''); return; }
        var n = days();
        if (n > 0) { var e = add(p(d), n - 1);
            end.innerHTML = '<b>' + e.getDate() + ' ' + MON[e.getMonth()] + ' ' + e.getFullYear() + '</b>' + DOW[p(d).getDay()] + ' to ' + DOW[e.getDay()]; } else { end.textContent = 'Set Duration'; }
        var left = seats ? Math.max(0, seats - booked) : null,
            c, l, line;
        if (p(d) < today) { c = 'p';
            l = 'Past, hidden';
            line = 'Not shown on the site';
            tr.classList.add('is-past'); } else if (left === 0) { c = 's';
            l = 'Sold out';
            line = 'Book button off'; } else if (left !== null && left <= 3) { c = 'l';
            l = 'Limited';
            line = 'Only ' + left + ' left' + (booked >= min ? ', guaranteed' : ''); } else if (booked >= min) { c = 'g';
            l = 'Guaranteed';
            line = left === null ? 'No seat limit' : left + ' seats left'; } else { c = 'a';
            l = 'Available';
            line = (left === null ? '' : left + ' left, ') + (min - booked) + ' more to guarantee'; }
        st.innerHTML = '<span class="twf-pill ' + c + '">' + l + '</span><span class="twf-line">' + line + '</span>';
        tr.setAttribute('data-s', c);
    }

    function sum() {
        var c = { a: 0, g: 0, l: 0, s: 0, p: 0 },
            up = 0;
        each(body.rows, function(tr) { var s = tr.getAttribute('data-s'); if (s) { c[s] += 1; if (s !== 'p') { up += 1; } } });
        var h = '<span class="twf-chip"><b>' + up + '</b> upcoming</span>';
        if (c.g) { h += '<span class="twf-chip g"><b>' + c.g + '</b> guaranteed</span>'; }
        if (c.l) { h += '<span class="twf-chip l"><b>' + c.l + '</b> limited</span>'; }
        if (c.s) { h += '<span class="twf-chip"><b>' + c.s + '</b> sold out</span>'; }
        if (c.p) { h += '<span class="twf-chip p"><b>' + c.p + '</b> past</span>'; }
        $('twf-sum').innerHTML = h;
        $('twf-clean').hidden = !c.p;
        $('twf-empty').hidden = body.rows.length > 0;
    }

    function all() { each(body.rows, upd);
        sum(); }

    function row(vals, after) {
        body.insertAdjacentHTML('beforeend', tpl.innerHTML.replace(/__i__/g, String(next++)));
        var tr = body.lastElementChild;
        Object.keys(vals || {}).forEach(function(k) { var i = tr.querySelector('[data-k="' + k + '"]'); if (i && vals[k] !== undefined) { i.value = vals[k]; } });
        if (after) { after.parentNode.insertBefore(tr, after.nextSibling); }
        upd(tr);
        sum();
        return tr;
    }

    body.addEventListener('input', function(e) { var tr = e.target.closest('tr'); if (tr) { upd(tr);
            sum(); } });
    body.addEventListener('click', function(e) {
        var tr = e.target.closest('tr');
        if (!tr) { return; }
        if (e.target.closest('.twf-del')) { tr.remove();
            sum(); return; }
        if (e.target.closest('.twf-dup')) {
            var vals = {};
            each(tr.querySelectorAll('[data-k]'), function(i) { vals[i.getAttribute('data-k')] = i.value; });
            vals.booked = '';
            if (vals.date) { vals.date = iso(add(p(vals.date), 7)); }
            row(vals, tr).querySelector('input').focus();
        }
    });
    if (dur) { dur.addEventListener('input', all); }
    $('twf-add').addEventListener('click', function() {
        var last = body.rows.length ? v(body.rows[body.rows.length - 1], 'date') : '';
        row({ date: last ? iso(add(p(last), 7)) : '' }).querySelector('input').focus();
    });
    $('twf-ser-tog').addEventListener('click', function() {
        var s = $('twf-series');
        s.hidden = !s.hidden;
        this.setAttribute('aria-expanded', s.hidden ? 'false' : 'true');
        if (!s.hidden && !$('twf-s-first').value) { $('twf-s-first').value = iso(add(today, 30)); }
    });
    $('twf-clean').addEventListener('click', function() { each(body.querySelectorAll('tr.is-past'), function(r) { r.remove(); });
        sum(); });
    $('twf-s-go').addEventListener('click', function() {
        var f = $('twf-s-first').value;
        if (!f) { $('twf-s-first').focus(); return; }
        var d = p(f),
            ev = $('twf-s-every').value,
            n = Math.min(52, +$('twf-s-n').value || 1),
            day = d.getDate();
        for (var i = 0; i < n; i++) {
            row({ date: iso(d), seats: $('twf-s-seats').value, min: $('twf-s-min').value });
            if (ev === 'm') { var m = new Date(d.getFullYear(), d.getMonth() + 1, 1);
                d = new Date(m.getFullYear(), m.getMonth(), Math.min(day, new Date(m.getFullYear(), m.getMonth() + 1, 0).getDate())); } else { d = add(d, +ev); }
        }
        $('twf-series').hidden = true;
        $('twf-ser-tog').setAttribute('aria-expanded', 'false');
    });
    all();
}());

/* =====================================================================
   Good to know topics + Reviews (tabs in the Trip page box).
   ===================================================================== */
(function($) {
    'use strict';
    var L = window.twaL10n || {};
    var $gks = $('#twa-gks'),
        $rvs = $('#twa-rvs');
    if (!$gks.length && !$rvs.length) { return; }
    var uid = 0;
    var key = function(p) { uid += 1; return p + Date.now().toString(36) + uid; };
    var changed = function() { $('#twa').find('input').first().trigger('change'); };

    /* ---------- Good to know ---------- */
    var edSettings = {
        tinymce: {
            wpautop: true,
            toolbar1: 'formatselect,bold,italic,bullist,numlist,link,unlink,undo,redo',
            block_formats: 'Paragraph=p;Sub-heading=h4',
            height: 220
        },
        quicktags: { buttons: 'strong,em,ul,ol,li,link' },
        mediaButtons: false
    };

    function edId($row) { return $row.find('.twa-gk__ed').attr('id'); }

    function edOn($row) {
        var id = edId($row);
        if ($row.data('ed') || !window.wp || !wp.editor || !wp.editor.initialize) { return; }
        wp.editor.initialize(id, edSettings);
        $row.data('ed', true);
    }

    function edOff($row) {
        var id = edId($row);
        if (!$row.data('ed')) { return; }
        if (window.tinymce && tinymce.get(id)) { tinymce.get(id).save(); }
        wp.editor.remove(id);
        $row.data('ed', false);
    }

    function addTopic(t, h, open) {
        var html = $('#tmpl-twa-gk').html().replace(/__K__/g, key('n'));
        var $row = $(html).appendTo($gks);
        if (t) { $row.find('.twa-gk__in').val(t);
            $row.find('.twa-gk__t').text(t); }
        if (h) { $row.find('.twa-gk__ed').val(h); }
        if (!open) { $row.removeClass('is-open').find('.twa-gk__tog').text(L.edit || 'Edit'); } else { edOn($row); }
        return $row;
    }
    $gks.children('.twa-gk.is-open').each(function() { edOn($(this)); });
    $('#twa-gk-add').on('click', function() { var $r = addTopic('', '', true);
        $r.find('.twa-gk__in').trigger('focus');
        changed(); });
    $gks.on('click', '.twa-gk__tog, .twa-gk__t', function() {
        var $row = $(this).closest('.twa-gk').toggleClass('is-open');
        $row.find('.twa-gk__tog').text($row.hasClass('is-open') ? (L.close || 'Close') : (L.edit || 'Edit'));
        if ($row.hasClass('is-open')) { edOn($row); }
    });
    $gks.on('input', '.twa-gk__in', function() { $(this).closest('.twa-gk').find('.twa-gk__t').text(this.value || L.newTopic || ''); });
    $gks.on('click', '.twa-gk__h .twa-del', function() {
        var $row = $(this).closest('.twa-gk');
        if (!window.confirm(L.confirmT || 'Remove?')) { return; }
        edOff($row);
        $row.remove();
        changed();
    });
    $gks.on('click', '.twa-up, .twa-down', function() {
        var $row = $(this).closest('.twa-gk'),
            up = $(this).hasClass('twa-up');
        var $to = up ? $row.prev('.twa-gk') : $row.next('.twa-gk');
        if (!$to.length) { return; }
        var was = $row.data('ed');
        edOff($row);
        if (up) { $row.insertBefore($to); } else { $row.insertAfter($to); }
        if (was) { edOn($row); }
        changed();
    });
    $('#twa-gk-copy').on('click', function() {
        var trip = $('#twa-gk-src').val(),
            $b = $(this);
        if (!trip) { $('#twa-gk-src').trigger('focus'); return; }
        $b.prop('disabled', true);
        $.post(window.ajaxurl, { action: 'trekways_gtk_copy', nonce: $b.data('nonce'), trip: trip }).done(function(r) {
            if (r && r.success && r.data) {
                r.data.forEach(function(s) { addTopic(s.t, s.h, false); });
                window.alert(r.data.length + ' ' + (L.copied || ''));
                changed();
            }
        }).always(function() { $b.prop('disabled', false); });
    });
    $('#post').on('submit', function() { if (window.tinymce) { tinymce.triggerSave(); } });

    /* ---------- Reviews ---------- */
    function rvCount() { $('#twa-rvcount').text($rvs.children('.twa-rv').length); }
    $('#twa-rv-add').on('click', function() {
        var $r = $($('#tmpl-twa-rv').html().replace(/__K__/g, key('n'))).appendTo($rvs);
        $r.find('input[type=text]').first().trigger('focus');
        rvCount();
        changed();
    });
    $rvs.on('click', '.twa-rv > .twa-del', function() { $(this).closest('.twa-rv').remove();
        rvCount();
        changed(); });
    $rvs.on('click', '.twa-rv__pick', function() {
        var $w = $(this).closest('.twa-rv__ph');
        var frame = wp.media({ title: L.pickPh || 'Choose a photo', button: { text: L.use || 'Use this' }, library: { type: 'image' }, multiple: false });
        frame.on('select', function() {
            var a = frame.state().get('selection').first().toJSON();
            var src = (a.sizes && a.sizes.thumbnail) ? a.sizes.thumbnail.url : a.url;
            $w.find('input').val(a.id);
            $w.find('.twa-rv__pick').html('<img src="' + src + '" alt="">');
            $w.find('.twa-rv__clear').prop('hidden', false);
            changed();
        });
        frame.open();
    });
    $rvs.on('click', '.twa-rv__clear', function() {
        var $w = $(this).closest('.twa-rv__ph');
        $w.find('input').val(0);
        $w.find('.twa-rv__pick').text(L.photoOpt || 'Photo');
        this.hidden = true;
        changed();
    });
    if ($.fn.sortable) { $rvs.sortable({ items: '> .twa-rv', handle: '.twa-grip', placeholder: 'twa-day-ph', axis: 'y', update: changed }); }
}(jQuery));