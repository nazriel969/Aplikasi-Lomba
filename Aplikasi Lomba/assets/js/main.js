/* =====================================================
   Modern Education Platform — Interaksi & Motion Design
   Vanilla JS + CSS, tanpa library animasi.
   ===================================================== */
(function () {
  'use strict';

  var reduceMotion = window.matchMedia
    && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  document.addEventListener('DOMContentLoaded', function () {

    /* ---------- 1. Navbar: solid + blur saat scroll ---------- */
    var nav = document.querySelector('.pub-navbar');
    if (nav) {
      var onScroll = function () { nav.classList.toggle('scrolled', window.scrollY > 8); };
      onScroll();
      window.addEventListener('scroll', onScroll, { passive: true });
    }

    /* ---------- 2. Sidebar admin: toggle mobile + collapse desktop ---------- */
    var toggle = document.getElementById('sidebarToggle');
    var sidebar = document.getElementById('adminSidebar');
    if (toggle && sidebar) {
      toggle.addEventListener('click', function (e) {
        if (window.innerWidth < 992) sidebar.classList.toggle('show');
        else sidebar.classList.toggle('collapsed');
        e.preventDefault();
      });
      document.addEventListener('click', function (e) {
        if (window.innerWidth < 992 && sidebar.classList.contains('show')
          && !sidebar.contains(e.target) && !toggle.contains(e.target)) {
          sidebar.classList.remove('show');
        }
      });
    }

    /* ---------- 3. Scroll Reveal (IntersectionObserver) ---------- */
    // Elemen umum diberi animasi reveal otomatis; tanpa JS elemen tetap terlihat.
    if ('IntersectionObserver' in window && !reduceMotion) {
      var REVEAL_SEL = [
        '.section-title', '.eyebrow',
        '.stat-card', '.card-item', '.dashboard-card',
        '.leader-row', '.podium .step',
        'section .card', 'section .table-responsive',
        'section .detail-hero + section .card'
      ].join(',');

      var els = document.querySelectorAll(REVEAL_SEL);
      // Stagger: delay berurutan per kontainer (row/list)
      var groups = new Map();
      els.forEach(function (el) {
        if (el.closest('.hero')) return; // hero punya animasi sendiri
        var parent = el.parentElement;
        if (!groups.has(parent)) groups.set(parent, 0);
        var idx = groups.get(parent) % 4;
        groups.set(parent, groups.get(parent) + 1);
        el.classList.add('reveal');
        if (idx > 0) el.setAttribute('data-delay', String(idx));
      });

      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
          if (!en.isIntersecting) return;
          en.target.classList.add('revealed');
          io.unobserve(en.target); // hanya sekali
        });
      }, { threshold: 0.15, rootMargin: '0px 0px -30px 0px' });

      els.forEach(function (el) { io.observe(el); });

      // Pengaman: elemen yang entah kenapa tak terobservasi tetap muncul
      setTimeout(function () {
        document.querySelectorAll('.reveal:not(.revealed)').forEach(function (el) {
          var r = el.getBoundingClientRect();
          if (r.top < window.innerHeight) el.classList.add('revealed');
        });
      }, 1500);
    }

    /* ---------- 4. Animated counter (requestAnimationFrame) ---------- */
    var counters = document.querySelectorAll('[data-counter]');
    function formatID(n) { return new Intl.NumberFormat('id-ID').format(n); }
    function renderCounters() {
      // fallback tanpa JS: nilai asli sudah tercetak di atribut data-counter
      counters.forEach(function (el) {
        el.textContent = formatID(parseInt(el.getAttribute('data-counter'), 10) || 0);
      });
    }
    if (reduceMotion || !('IntersectionObserver' in window)) {
      renderCounters();
    } else if (counters.length) {
      var seen = new WeakSet();
      var cio = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
          if (!en.isIntersecting || seen.has(en.target)) return;
          seen.add(en.target);
          var el = en.target;
          var target = parseInt(el.getAttribute('data-counter'), 10) || 0;
          var dur = 1200, start = null;
          function step(ts) {
            if (!start) start = ts;
            var p = Math.min((ts - start) / dur, 1);
            var eased = 1 - Math.pow(1 - p, 3);
            el.textContent = formatID(Math.round(target * eased));
            if (p < 1) requestAnimationFrame(step);
            else el.textContent = formatID(target); // nilai final = nilai database
          }
          requestAnimationFrame(step);
        });
      }, { threshold: .4 });
      counters.forEach(function (c) { cio.observe(c); });
    }

    /* ---------- 5. Skeleton gambar ---------- */
    document.querySelectorAll('.img-skeleton img, img.img-skeleton').forEach(function (img) {
      var wrap = img.closest('.img-skeleton') || img;
      if (img.complete) { wrap.classList.add('loaded'); return; }
      img.addEventListener('load', function () { wrap.classList.add('loaded'); });
      img.addEventListener('error', function () { wrap.classList.add('loaded'); });
    });

    /* ---------- 6. Smooth scroll anchor + offset navbar ---------- */
    document.querySelectorAll('a[href^="#"]').forEach(function (a) {
      a.addEventListener('click', function (e) {
        var id = a.getAttribute('href');
        if (id.length < 2) return;
        var target = document.querySelector(id);
        if (!target) return;
        e.preventDefault();
        var navEl = document.querySelector('.pub-navbar');
        var offset = navEl ? navEl.offsetHeight + 12 : 0;
        var top = target.getBoundingClientRect().top + window.pageYOffset - offset;
        window.scrollTo({ top: top, behavior: reduceMotion ? 'auto' : 'smooth' });
      });
    });

    /* ---------- 7. Toast notification ---------- */
    var t = document.getElementById('toastData');
    if (t) {
      try {
        var data = JSON.parse(t.textContent);
        var cls = data.type === 'error' ? 'danger' : (data.type === 'warning' ? 'warning' : 'success');
        var icons = { danger: 'circle-x', warning: 'triangle-alert', success: 'circle-check' };
        var el = document.createElement('div');
        el.className = 'toast align-items-center text-white bg-' + cls;
        el.setAttribute('role', 'alert');
        el.innerHTML = '<div class="d-flex"><div class="toast-body d-flex align-items-center gap-2">' +
          '<i data-lucide="' + (icons[cls] || 'info') + '" style="width:20px;height:20px"></i>' +
          '<span>' + data.msg + '</span></div>' +
          '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>';
        var box = document.querySelector('.toast-container');
        if (!box) {
          box = document.createElement('div');
          box.className = 'toast-container position-fixed top-0 end-0 p-3';
          document.body.appendChild(box);
        }
        box.appendChild(el);
        if (window.lucide) lucide.createIcons();
        new bootstrap.Toast(el, { delay: 3800 }).show();
      } catch (err) { /* data toast tidak valid */ }
    }

    /* ---------- 8. Konfirmasi hapus ---------- */
    document.querySelectorAll('.form-delete').forEach(function (form) {
      form.addEventListener('submit', function (e) {
        if (!confirm('Yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.')) {
          e.preventDefault();
        }
      });
    });

    /* ---------- 9. Loading state tombol submit ---------- */
    document.querySelectorAll('form[method="post"]').forEach(function (form) {
      form.addEventListener('submit', function () {
        var btn = form.querySelector('button[type="submit"], button:not([type])');
        if (btn && !btn.classList.contains('btn-loading')) {
          setTimeout(function () { btn.classList.add('btn-loading'); }, 30);
          setTimeout(function () { btn.classList.remove('btn-loading'); }, 8000);
        }
      });
    });

    /* ---------- 10. Tombol "Tambah" mengosongkan form modal CRUD ---------- */
    var addBtn = document.querySelector('[data-bs-target="#crudModal"]');
    if (addBtn) {
      addBtn.addEventListener('click', function () {
        var form = document.querySelector('#crudModal form');
        if (!form) return;
        form.querySelectorAll('input:not([type=hidden]), textarea, select').forEach(function (el) {
          if (el.tagName === 'SELECT') el.selectedIndex = 0;
          else el.value = '';
        });
        // Re-render Lucide icons yang mungkin ada di dalam modal
        if (window.lucide) lucide.createIcons();
      });
    }

    /* ---------- SEARCHABLE SELECT (menggantikan <select> biasa di modal CRUD) ---------- */
    function initSearchableSelects(container) {
      container = container || document;
      container.querySelectorAll('.ss-wrap').forEach(function (wrap) {
        if (wrap.dataset.ssInit) return;
        wrap.dataset.ssInit = '1';

        var inp      = wrap.querySelector('.ss-input');
        var hidden   = wrap.querySelector('input[type=hidden]');
        var dropdown = wrap.querySelector('.ss-dropdown');
        var opts     = Array.from(wrap.querySelectorAll('.ss-opt'));
        var focused  = -1;

        function open() {
          wrap.classList.add('ss-open');
          inp.select();
          filterOpts(inp.value);
          scrollToSelected();
        }
        function close() {
          wrap.classList.remove('ss-open');
          focused = -1;
          if (hidden.value) {
            var sel = wrap.querySelector('.ss-opt.ss-selected');
            if (sel) inp.value = sel.dataset.label;
          } else {
            inp.value = '';
          }
        }
        function selectOpt(opt) {
          opts.forEach(function (o) { o.classList.remove('ss-selected', 'ss-focused'); });
          opt.classList.add('ss-selected');
          hidden.value = opt.dataset.value;
          inp.value    = opt.dataset.label || '';
          close();
          hidden.dispatchEvent(new Event('change', { bubbles: true }));
          inp.setCustomValidity('');
        }
        function filterOpts(q) {
          q = q.toLowerCase().trim();
          var visible = 0;
          opts.forEach(function (o) {
            var match = o.dataset.label.toLowerCase().includes(q);
            o.classList.toggle('ss-hidden', !match);
            if (match) visible++;
          });
          var noRes = dropdown.querySelector('.ss-no-result');
          if (!visible) {
            if (!noRes) {
              noRes = document.createElement('div');
              noRes.className = 'ss-no-result';
              dropdown.appendChild(noRes);
            }
            noRes.textContent = 'Tidak ada hasil untuk "' + q + '"';
            noRes.style.display = '';
          } else if (noRes) {
            noRes.style.display = 'none';
          }
          focused = -1;
        }
        function scrollToSelected() {
          var sel = wrap.querySelector('.ss-opt.ss-selected');
          if (sel) sel.scrollIntoView({ block: 'nearest' });
        }
        function moveFocus(dir) {
          var visible = opts.filter(function (o) { return !o.classList.contains('ss-hidden'); });
          if (!visible.length) return;
          opts.forEach(function (o) { o.classList.remove('ss-focused'); });
          focused = Math.max(0, Math.min(visible.length - 1, focused + dir));
          visible[focused].classList.add('ss-focused');
          visible[focused].scrollIntoView({ block: 'nearest' });
        }

        inp.addEventListener('focus', open);
        inp.addEventListener('click', open);
        inp.addEventListener('input', function () {
          if (!wrap.classList.contains('ss-open')) wrap.classList.add('ss-open');
          filterOpts(inp.value);
        });
        inp.addEventListener('keydown', function (e) {
          if (e.key === 'ArrowDown')  { e.preventDefault(); moveFocus(1); }
          if (e.key === 'ArrowUp')    { e.preventDefault(); moveFocus(-1); }
          if (e.key === 'Enter') {
            e.preventDefault();
            var vis = opts.filter(function (o) {
              return !o.classList.contains('ss-hidden') && !o.classList.contains('ss-opt-empty');
            });
            if (focused >= 0 && vis[focused]) selectOpt(vis[focused]);
            else if (vis.length === 1)        selectOpt(vis[0]);
          }
          if (e.key === 'Escape' || e.key === 'Tab') close();
        });
        opts.forEach(function (opt) {
          opt.addEventListener('mousedown', function (e) {
            e.preventDefault();
            selectOpt(opt);
          });
        });
        document.addEventListener('mousedown', function (e) {
          if (!wrap.contains(e.target)) close();
        });

        /* Validasi required */
        var form = wrap.closest('form');
        if (form && wrap.dataset.required === '1') {
          form.addEventListener('submit', function (e) {
            if (!hidden.value) {
              e.preventDefault();
              inp.setCustomValidity('Pilih salah satu opsi.');
              inp.reportValidity();
            }
          }, true);
          inp.addEventListener('change', function () { inp.setCustomValidity(''); });
        }
      });
    }

    /* Inisialisasi saat halaman load */
    initSearchableSelects(document);

    /* Inisialisasi ulang setiap modal dibuka */
    document.addEventListener('shown.bs.modal', function (e) {
      initSearchableSelects(e.target);
      if (window.lucide) lucide.createIcons();
    });

    /* Reset ss-wrap saat modal ditutup (form tambah baru) */
    document.addEventListener('hidden.bs.modal', function (e) {
      e.target.querySelectorAll('.ss-wrap').forEach(function (wrap) {
        var idInput = wrap.closest('form') ? wrap.closest('form').querySelector('input[name=id]') : null;
        if (idInput && parseInt(idInput.value) > 0) return;
        var inp    = wrap.querySelector('.ss-input');
        var hidden = wrap.querySelector('input[type=hidden]');
        if (inp)    inp.value = '';
        if (hidden) hidden.value = '';
        wrap.querySelectorAll('.ss-opt').forEach(function (o) {
          o.classList.remove('ss-selected', 'ss-focused', 'ss-hidden');
        });
        wrap.classList.remove('ss-open');
      });
    });

    /* ---------- Live search sekolah (form siswa) ---------- */
    // Ubah <select name="sekolah_id"> dalam modal menjadi searchable
    document.addEventListener('shown.bs.modal', function () {
      var modal = document.getElementById('crudModal');
      if (!modal) return;
      var sel = modal.querySelector('select[name="sekolah_id"]');
      if (!sel || sel.dataset.searchInit) return;
      sel.dataset.searchInit = '1';
      buildSekolahSearch(sel);
      if (window.lucide) lucide.createIcons();
    });

    function buildSekolahSearch(sel) {
      // Bungkus select asli dengan widget search
      var wrap = document.createElement('div');
      wrap.className = 'sekolah-search-wrap position-relative';

      var inp = document.createElement('input');
      inp.type = 'text';
      inp.className = 'form-control';
      inp.placeholder = 'Ketik nama sekolah atau kabupaten/kota...';
      inp.setAttribute('autocomplete', 'off');

      var hidden = document.createElement('input');
      hidden.type = 'hidden';
      hidden.name = sel.name;
      hidden.value = sel.value;

      var drop = document.createElement('div');
      drop.className = 'sekolah-dropdown shadow-soft';
      drop.style.cssText = 'display:none;position:absolute;left:0;right:0;top:100%;z-index:9999;background:#fff;border:1px solid var(--border);border-radius:var(--r-md);max-height:280px;overflow-y:auto';

      // Tampilkan nama sekolah saat ini di input jika ada
      var curOpt = sel.options[sel.selectedIndex];
      if (curOpt && curOpt.value) inp.value = curOpt.text;

      sel.style.display = 'none';
      sel.parentNode.insertBefore(wrap, sel.nextSibling);
      wrap.appendChild(inp);
      wrap.appendChild(hidden);
      wrap.appendChild(drop);

      var debounce;
      var BASE = inp.closest('[data-base-url]')
        ? inp.closest('[data-base-url]').dataset.baseUrl
        : window.location.origin + window.location.pathname.replace(/\/[^\/]*$/, '');

      inp.addEventListener('input', function () {
        clearTimeout(debounce);
        var q = inp.value.trim();
        if (q.length < 1) { drop.style.display = 'none'; hidden.value = ''; return; }
        debounce = setTimeout(function () {
          fetch('api_sekolah.php?q=' + encodeURIComponent(q))
            .then(function (r) { return r.json(); })
            .then(function (data) {
              drop.innerHTML = '';
              if (!data.length) {
                drop.innerHTML = '<div class="px-3 py-2 text-muted small">Tidak ada hasil.</div>';
              }
              data.forEach(function (s) {
                var item = document.createElement('div');
                item.className = 'sekolah-drop-item px-3 py-2 d-flex flex-column';
                item.style.cssText = 'cursor:pointer;border-bottom:1px solid var(--border);font-size:.88rem';
                item.innerHTML = '<span class="fw-600 text-navy">' + s.nama + '</span>' +
                  '<span class="text-muted" style="font-size:.74rem">' +
                  (s.kota || '') + (s.kategori ? ' &middot; ' + s.kategori : '') + '</span>';
                item.addEventListener('click', function () {
                  inp.value = s.nama + (s.kota ? ' — ' + s.kota : '');
                  hidden.value = s.id;
                  drop.style.display = 'none';
                });
                drop.appendChild(item);
              });
              drop.style.display = 'block';
            })
            .catch(function () { drop.style.display = 'none'; });
        }, 250);
      });

      inp.addEventListener('focus', function () {
        if (inp.value.trim().length > 0) inp.dispatchEvent(new Event('input'));
      });

      document.addEventListener('click', function (e) {
        if (!wrap.contains(e.target)) drop.style.display = 'none';
      });

      // hover style
      drop.addEventListener('mouseover', function (e) {
        var t = e.target.closest('.sekolah-drop-item');
        if (t) t.style.background = 'var(--royal-soft)';
      });
      drop.addEventListener('mouseout', function (e) {
        var t = e.target.closest('.sekolah-drop-item');
        if (t) t.style.background = '';
      });
    }

    /* ---------- Re-render Lucide setelah modal Bootstrap dibuka ---------- */
    document.addEventListener('shown.bs.modal', function () {
      if (window.lucide) lucide.createIcons();
    });

    /* ---------- 11. Preview nama file upload ---------- */
    document.querySelectorAll('input[type=file][data-preview]').forEach(function (inp) {
      inp.addEventListener('change', function () {
        var out = document.getElementById(inp.dataset.preview);
        if (out) out.textContent = inp.files.length ? inp.files[0].name : 'JPG/PNG/GIF/WEBP, maks 2 MB';
      });
    });
  });
})();
