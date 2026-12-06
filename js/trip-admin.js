/* Trek Ways: Trip page box in the Trip editor (wp-admin only). */
(function ($) {
	'use strict';
	var L = window.twaL10n || {};
	var $box = $('#twa');
	if (!$box.length) { return; }
	var uid = 0;
	var key = function (p) { uid += 1; return p + Date.now().toString(36) + uid; };
	var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };

	/* ---------- tabs ---------- */
	function tab(name) {
		$box.find('.twa-tabs button').each(function () { $(this).toggleClass('on', $(this).data('tab') === name); });
		$box.find('.twa-panel').each(function () { this.hidden = $(this).data('panel') !== name; });
		try { window.localStorage.setItem('twaTab', name); } catch (e) { /* storage off */ }
	}
	$box.on('click', '.twa-tabs button', function () { tab($(this).data('tab')); });
	try { var last = window.localStorage.getItem('twaTab'); if (last && $box.find('[data-panel="' + last + '"]').length) { tab(last); } } catch (e) { /* storage off */ }

	/* ---------- focal points ---------- */
	function thumb(a) {
		var src = (a.sizes && a.sizes.medium) ? a.sizes.medium.url : a.url;
		return '<div class="twa-pv" data-fid="' + a.id + '" title="' + esc(L.focal || '') + '"><img src="' + esc(src) + '" alt="" style="object-position:50% 50%"><span class="twa-dot" style="left:50%;top:50%"></span></div>';
	}
	function setFocal(id, x, y) {
		$box.find('.twa-pv[data-fid="' + id + '"]').each(function () {
			$(this).find('img').css('object-position', x + '% ' + y + '%');
			$(this).find('.twa-dot').css({ left: x + '%', top: y + '%' });
		});
		var $store = $('#twa-focal'), $in = $store.find('input[data-fid="' + id + '"]');
		if (!$in.length) { $in = $('<input type="hidden">').attr({ name: 'tw_focal[' + id + ']', 'data-fid': id }).appendTo($store); }
		$in.val(x + ' ' + y).trigger('change');
	}
	$box.on('click', '.twa-pv', function (e) {
		var r = this.getBoundingClientRect();
		var x = Math.max(0, Math.min(100, Math.round((e.clientX - r.left) / r.width * 100)));
		var y = Math.max(0, Math.min(100, Math.round((e.clientY - r.top) / r.height * 100)));
		setFocal($(this).data('fid'), x, y);
	});

	/* ---------- media frames ---------- */
	function pick(opts, done) {
		var frame = wp.media({ title: opts.title, button: { text: L.use || 'Use this' }, library: { type: opts.type || 'image' }, multiple: opts.multiple ? 'add' : false });
		frame.on('select', function () { done(frame.state().get('selection').toJSON()); });
		frame.open();
	}
	function changed() { $box.find('input').first().trigger('change'); }

	/* ---------- gallery ---------- */
	$('#twa-gal-add').on('click', function () {
		pick({ title: L.pickGal, multiple: true }, function (list) {
			list.forEach(function (a) {
				if ($('#twa-gal input[value="' + a.id + '"]').length) { return; }
				$('<div class="twa-pic">' + thumb(a) + '<button type="button" class="twa-x" aria-label="' + esc(L.remove || '') + '">&times;</button><input type="hidden" name="tw_gallery[]" value="' + a.id + '"></div>').insertBefore('#twa-gal-add');
			});
			changed();
		});
	});
	$('#twa-gal').sortable({ items: '.twa-pic', placeholder: 'twa-ph', tolerance: 'pointer', update: changed });

	$box.on('click', '.twa-x', function () {
		var $pics = $(this).closest('.twa-pics');
		$(this).closest('.twa-pic').remove();
		if ($pics.length) { dayPics($pics.closest('.twa-day')); }
		changed();
	});

	/* ---------- single file pickers ---------- */
	$box.on('click', '.twa-one__pick', function () {
		var $w = $(this).closest('.twa-one'), type = $w.data('type');
		pick({ title: L.pickOne, type: type }, function (list) {
			var a = list[0]; if (!a) { return; }
			$w.find('input').val(a.id);
			$w.find('.twa-one__pv').html(type === 'image' ? '<img src="' + esc((a.sizes && a.sizes.medium) ? a.sizes.medium.url : a.url) + '" alt="">' : esc(a.filename || a.title));
			$w.find('.twa-one__clear').prop('hidden', false);
			changed();
		});
	});
	$box.on('click', '.twa-one__clear', function () {
		var $w = $(this).closest('.twa-one');
		$w.find('input').val(''); $w.find('.twa-one__pv').empty(); this.hidden = true; changed();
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
		$days.children('.twa-day').each(function (i) { $(this).find('.twa-day__n').text((L.day || 'Day') + ' ' + (i + 1)); });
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
		initDay($d); number();
		return $d;
	}
	$days.children('.twa-day').each(function () { initDay($(this)); });
	number();
	$days.sortable({ items: '> .twa-day', handle: '.twa-grip', placeholder: 'twa-day-ph', axis: 'y', update: function () { number(); changed(); } });

	$('#twa-day-add').on('click', function () {
		var $d = addDay();
		$d[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
		$d.find('.twa-title').trigger('focus');
	});
	$box.on('click', '.twa-day__tog', function () {
		var $d = $(this).closest('.twa-day').toggleClass('is-open');
		$(this).text($d.hasClass('is-open') ? L.close : L.edit);
	});
	$box.on('click', '.twa-day__h', function (e) {
		if ($(e.target).closest('button,.twa-grip').length) { return; }
		$(this).find('.twa-day__tog').trigger('click');
	});
	$('#twa-day-all').on('click', function () {
		var open = $days.children('.twa-day:not(.is-open)').length > 0;
		$days.children('.twa-day').toggleClass('is-open', open).find('.twa-day__tog').text(open ? L.close : L.edit);
		$(this).text(open ? L.closeAll : L.openAll);
	});
	$box.on('input', '.twa-title', function () { $(this).closest('.twa-day').find('.twa-day__t').text(this.value); });
	$days.on('click', '.twa-day__h .twa-del', function () {
		if (window.confirm(L.confirm)) { $(this).closest('.twa-day').remove(); number(); changed(); }
	});
	$days.on('click', '.twa-pic-add', function () {
		var $d = $(this).closest('.twa-day'), k = dayKey($d), room = 3 - $d.find('.twa-pics .twa-pic').length, $btn = $(this);
		pick({ title: L.pickDay, multiple: room > 1 }, function (list) {
			list.slice(0, room).forEach(function (a) {
				var n = 'tw_it[' + k + '][pics][' + key('p') + ']';
				$('<div class="twa-pic">' + thumb(a) + '<button type="button" class="twa-x" aria-label="' + esc(L.remove || '') + '">&times;</button>' +
					'<input type="hidden" name="' + n + '[id]" value="' + a.id + '"><input type="text" name="' + n + '[cap]" value="" placeholder="' + esc(L.caption || '') + '"></div>').insertBefore($btn);
			});
			dayPics($d); changed();
		});
	});

	/* paste several days */
	$('#twa-paste-tog').on('click', function () { var p = document.getElementById('twa-paste'); p.hidden = !p.hidden; if (!p.hidden) { $('#twa-paste-in').trigger('focus'); } });
	$('#twa-paste-go').on('click', function () {
		var lines = $('#twa-paste-in').val().split(/\r?\n/), n = 0;
		lines.forEach(function (line) {
			var c = line.split('|').map(function (s) { return s.trim(); });
			if (!c[0]) { return; }
			c[0] = c[0].replace(/^day\s*\d+\s*[:.\-]\s*/i, '');
			addDay({ title: c[0], sub: c[1], alt: (c[2] || '').replace(/[^\d]/g, '') }); n += 1;
		});
		if (n) { $('#twa-paste-in').val(''); document.getElementById('twa-paste').hidden = true; changed(); }
	});

	/* ---------- tiers + faq ---------- */
	$('#twa-tier-add').on('click', function () { $($('#tmpl-twa-tier').html()).appendTo('#twa-tiers').find('input').first().trigger('focus'); });
	$('#twa-faq-add').on('click', function () { $($('#tmpl-twa-faq').html()).appendTo('#twa-faq').find('input').first().trigger('focus'); });
	$box.on('click', '.twa-row .twa-del, .twa-q .twa-del', function () { $(this).closest('.twa-row, .twa-q').remove(); changed(); });
	$('#twa-faq').sortable({ items: '> .twa-q', handle: '.twa-grip', placeholder: 'twa-day-ph', axis: 'y', update: changed });
}(jQuery));
