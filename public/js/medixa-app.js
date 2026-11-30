/*
 * Medixa mobile web app (/care/app). Vanilla JS, no build step.
 * Talks to the JSON API (/api/v1, see docs/api.md) with a Sanctum Bearer token kept in
 * localStorage. Views (hash routes): #/people, #/p/{id}, #/p/{id}/notes, #/scan, #/alerts, #/account.
 */
(function () {
  'use strict';

  var API = (document.querySelector('meta[name="medixa-api"]') || {}).content || '/api/v1';
  var TOKEN_KEY = 'medixa.app.token';
  var USER_KEY = 'medixa.app.user';
  var state = { token: null, user: null, pending: null, useRecovery: false, photoCache: {}, scanStop: null, searchTimer: null };

  // ------------------------------------------------------------------ helpers

  function $(id) { return document.getElementById(id); }

  /** el('div', {class: 'x', onclick: fn}, [children or text]) - never uses innerHTML for data. */
  function el(tag, attrs, children) {
    var node = document.createElement(tag);
    Object.keys(attrs || {}).forEach(function (k) {
      var v = attrs[k];
      if (v === null || v === undefined || v === false) return;
      if (k.indexOf('on') === 0 && typeof v === 'function') node.addEventListener(k.slice(2), v);
      else if (k === 'class') node.className = v;
      else node.setAttribute(k, v === true ? '' : v);
    });
    [].concat(children === undefined ? [] : children).forEach(function (c) {
      if (c === null || c === undefined || c === false) return;
      node.appendChild(typeof c === 'string' || typeof c === 'number' ? document.createTextNode(String(c)) : c);
    });
    return node;
  }

  function store(key, value) {
    try {
      if (value === null) localStorage.removeItem(key); else localStorage.setItem(key, value);
    } catch (e) { /* private mode: keep it in memory only */ }
  }
  function load(key) {
    try { return localStorage.getItem(key); } catch (e) { return null; }
  }

  function message(kind, text) { return el('div', { class: 'msg ' + kind, role: kind === 'err' ? 'alert' : 'status' }, text); }
  function spinner() { return el('div', { class: 'spinner', 'aria-label': 'Loading' }); }

  function when(iso) {
    if (!iso) return '';
    var d = new Date(iso);
    return isNaN(d) ? '' : d.toLocaleString(undefined, { day: 'numeric', month: 'short', year: 'numeric', hour: 'numeric', minute: '2-digit' });
  }

  function deviceName() {
    var ua = navigator.userAgent;
    var os = /iPhone|iPad/.test(ua) ? 'iOS' : /Android/.test(ua) ? 'Android' : /Mac/.test(ua) ? 'Mac' : /Windows/.test(ua) ? 'Windows' : 'Device';
    return 'Medixa web app (' + os + ')';
  }

  /** JSON request to the API. Rejects with {status, data}; a 401 signs the user out. */
  function api(method, path, body) {
    var headers = { Accept: 'application/json' };
    if (state.token) headers.Authorization = 'Bearer ' + state.token;
    if (body !== undefined) headers['Content-Type'] = 'application/json';

    return fetch(API + path, { method: method, headers: headers, body: body === undefined ? undefined : JSON.stringify(body), credentials: 'omit' })
      .then(function (res) {
        return res.json().catch(function () { return {}; }).then(function (data) {
          if (res.ok) return data;
          if (res.status === 401 && state.token) signOut(true);
          if (res.status === 403 && data && (data.error === 'email_unverified' || data.error === 'two_factor_setup_required') && state.token) {
            signOut(true, data.message);
          }
          throw { status: res.status, data: data || {} };
        });
      }, function () {
        throw { status: 0, data: { message: 'No connection. Check your internet and try again.' } };
      });
  }

  function errorText(err, fallback) {
    var d = (err && err.data) || {};
    if (d.errors) {
      var first = Object.keys(d.errors)[0];
      if (first) return d.errors[first][0];
    }
    return d.message || fallback || 'Something went wrong.';
  }

  /** Photo endpoint needs the Bearer token, so fetch it into a blob URL. */
  function avatar(p, large) {
    var box = el('div', { class: 'avatar' + (large ? ' lg' : ''), 'aria-hidden': 'true' }, p.initials || '?');
    if (!p.photo_url) return box;

    var show = function (src) { box.textContent = ''; box.appendChild(el('img', { src: src, alt: '' })); };
    if (state.photoCache[p.photo_url]) { show(state.photoCache[p.photo_url]); return box; }

    fetch(p.photo_url, { headers: { Authorization: 'Bearer ' + state.token }, credentials: 'omit' })
      .then(function (r) { if (!r.ok) throw r; return r.blob(); })
      .then(function (blob) { var src = URL.createObjectURL(blob); state.photoCache[p.photo_url] = src; show(src); })
      .catch(function () { /* keep the initials */ });
    return box;
  }

  // ------------------------------------------------------------------ login

  function showLogin(note) {
    stopScanner();
    $('app').hidden = true;
    $('login').hidden = false;
    state.pending = null;
    state.useRecovery = false;
    $('login-step-1').hidden = false;
    $('login-step-2').hidden = true;
    $('login-submit').textContent = 'Sign in';
    var box = $('login-msg');
    box.textContent = '';
    if (note) box.appendChild(message('info', note));
  }

  function loginError(err) {
    var box = $('login-msg');
    box.textContent = '';
    var d = err.data || {};
    var text = errorText(err, 'Could not sign in.');
    var node = message('err', text);

    if (d.error === 'email_unverified') {
      node.appendChild(el('div', {}, [el('a', { href: '/care/verify-email' }, 'Open Medixa on the website')]));
    } else if (d.error === 'two_factor_setup_required') {
      node.appendChild(el('div', {}, [el('a', { href: '/care/settings/two-factor' }, 'Set up two-factor on the website')]));
    }
    box.appendChild(node);
  }

  function onLoginSubmit(e) {
    e.preventDefault();
    var email = $('email').value.trim();
    var password = $('password').value;
    if (!email || !password) { loginError({ data: { message: 'Enter your email and password.' } }); return; }

    var body = { email: email, password: password, device_name: deviceName() };
    if (state.pending) {
      var code = $('code').value.trim();
      if (!code) { loginError({ data: { message: 'Enter the code.' } }); return; }
      body[state.useRecovery ? 'recovery_code' : 'code'] = code;
    }

    var button = $('login-submit');
    button.disabled = true;
    api('POST', '/auth/token', body).then(function (data) {
      state.token = data.token;
      state.user = data.user;
      store(TOKEN_KEY, data.token);
      store(USER_KEY, JSON.stringify(data.user));
      $('password').value = '';
      $('code').value = '';
      startApp();
    }).catch(function (err) {
      if (err.data && err.data.error === 'two_factor_required') {
        var first = !state.pending;
        state.pending = true;
        $('login-step-1').hidden = true;
        $('login-step-2').hidden = false;
        $('login-submit').textContent = 'Verify';
        $('code').focus();
        if (first) { $('login-msg').textContent = ''; $('login-msg').appendChild(message('info', err.data.message)); return; }
      }
      loginError(err);
    }).then(function () { button.disabled = false; });
  }

  function signOut(local, note) {
    var token = state.token;
    state.token = null;
    state.user = null;
    store(TOKEN_KEY, null);
    store(USER_KEY, null);
    Object.keys(state.photoCache).forEach(function (k) { URL.revokeObjectURL(state.photoCache[k]); });
    state.photoCache = {};
    if (!local && token) {
      fetch(API + '/auth/logout', { method: 'POST', headers: { Accept: 'application/json', Authorization: 'Bearer ' + token } }).catch(function () {});
    }
    showLogin(note || (local ? 'Please sign in again.' : 'You are signed out.'));
  }

  // ------------------------------------------------------------------ shell / routing

  function startApp() {
    $('login').hidden = true;
    $('app').hidden = false;
    if (!location.hash || location.hash === '#') location.hash = '#/people'; else route();
    refreshAlertBadge();
  }

  function setChrome(title, backHash, tab) {
    $('title').textContent = title;
    $('top-logo').hidden = !!backHash;
    var back = $('back');
    back.hidden = !backHash;
    back.onclick = backHash ? function () { location.hash = backHash; } : null;
    document.querySelectorAll('.tabs button').forEach(function (b) {
      b.classList.toggle('on', b.getAttribute('data-tab') === tab);
      if (b.getAttribute('data-tab') === tab) b.setAttribute('aria-current', 'page'); else b.removeAttribute('aria-current');
    });
    document.title = title ? title + ' - Medixa' : 'Medixa';
  }

  function view() { var v = $('view'); v.textContent = ''; window.scrollTo(0, 0); return v; }

  function route() {
    if (!state.token) return;
    stopScanner();
    var h = location.hash.replace(/^#\/?/, '');
    var m;
    if ((m = h.match(/^p\/(\d+)\/notes$/))) return renderNotes(+m[1]);
    if ((m = h.match(/^p\/(\d+)$/))) return renderParticipant(+m[1]);
    if (h === 'scan') return renderScan();
    if (h === 'alerts') return renderAlerts();
    if (h === 'account') return renderAccount();
    return renderPeople();
  }

  // ------------------------------------------------------------------ people

  function renderPeople() {
    setChrome('', null, 'people');
    var v = view();
    var search = el('input', { type: 'search', placeholder: 'Search participants', 'aria-label': 'Search participants', value: state.lastQuery || '' });
    var results = el('div');
    v.appendChild(el('div', { style: 'margin-bottom:12px' }, search));
    v.appendChild(results);

    var run = function () {
      state.lastQuery = search.value.trim();
      results.textContent = '';
      results.appendChild(spinner());
      api('GET', '/participants?per_page=100' + (state.lastQuery ? '&q=' + encodeURIComponent(state.lastQuery) : '')).then(function (data) {
        results.textContent = '';
        if (!data.data.length) {
          results.appendChild(el('div', { class: 'card center muted' }, state.lastQuery ? 'No participants match your search.' : 'You do not have access to any participants yet. Ask a provider to invite you.'));
          return;
        }
        var list = el('div', { class: 'list' });
        data.data.forEach(function (p) {
          list.appendChild(el('button', { type: 'button', class: 'row', onclick: function () { location.hash = '#/p/' + p.id; } }, [
            avatar(p),
            el('div', { class: 'main' }, [
              el('div', { class: 'name' }, p.name),
              el('div', { class: 'sub' }, [el('span', { class: 'pill ' + (p.status || '') }, p.status_label || p.status || ''), p.level_label || '']),
            ]),
          ]));
        });
        results.appendChild(list);
      }).catch(function (err) { results.textContent = ''; results.appendChild(message('err', errorText(err))); });
    };

    search.addEventListener('input', function () { clearTimeout(state.searchTimer); state.searchTimer = setTimeout(run, 300); });
    run();
  }

  function renderParticipant(id) {
    setChrome('Participant', '#/people', 'people');
    var v = view();
    v.appendChild(spinner());

    api('GET', '/participants/' + id).then(function (res) {
      var p = res.data;
      setChrome(p.name, '#/people', 'people');
      v.textContent = '';

      v.appendChild(el('div', { class: 'card hero' }, [
        avatar(p, true),
        el('div', {}, [
          el('h2', {}, p.name),
          el('div', {}, [el('span', { class: 'pill ' + (p.status || '') }, p.status_label || ''), p.id_active ? null : el('span', { class: 'pill inactive' }, 'ID inactive')]),
          el('div', { class: 'muted' }, (p.level_label || '') + (p.date_of_birth ? ' · Born ' + p.date_of_birth : '')),
        ]),
      ]));

      if (!p.sections.length) v.appendChild(el('div', { class: 'card muted' }, 'There is no information you can see for this participant.'));

      p.sections.forEach(function (s) {
        if (s.records) {
          v.appendChild(el('div', { class: 'card' }, [
            el('h2', {}, s.label),
            el('button', { type: 'button', class: 'btn secondary', onclick: function () { location.hash = '#/p/' + p.id + '/notes'; } },
              s.actions.indexOf('create') !== -1 ? 'View and add care notes' : 'View care notes'),
          ]));
          return;
        }
        var filled = s.fields.filter(function (f) { return f.display !== null && f.display !== ''; });
        var card = el('div', { class: 'card' }, el('h2', {}, s.label));
        if (!filled.length) card.appendChild(el('div', { class: 'muted' }, 'Nothing recorded yet.'));
        filled.forEach(function (f) {
          var value;
          if (f.type === 'files') {
            value = el('div', { class: 'v' }, f.value.map(function (file) {
              return el('div', {}, file.download_url ? el('a', { href: file.download_url, target: '_blank', rel: 'noopener' }, file.name) : file.name);
            }));
          } else if (f.type === 'phone' && f.value) {
            value = el('div', { class: 'v' }, el('a', { href: 'tel:' + String(f.value).replace(/[^\d+]/g, '') }, f.display));
          } else if (f.type === 'email' && f.value) {
            value = el('div', { class: 'v' }, el('a', { href: 'mailto:' + f.value }, f.display));
          } else {
            value = el('div', { class: 'v' }, f.display);
          }
          card.appendChild(el('div', { class: 'field' }, [el('div', { class: 'l' }, f.label), value]));
        });
        v.appendChild(card);
      });

      if (p.web_url) {
        v.appendChild(el('p', { class: 'center muted' }, [el('a', { href: p.web_url }, 'Open on the website'), ' to edit (files open there too).']));
      }
    }).catch(function (err) {
      v.textContent = '';
      v.appendChild(message('err', err.status === 403 ? 'You do not have access to this participant.' : errorText(err)));
    });
  }

  function renderNotes(id) {
    setChrome('Care notes', '#/p/' + id, 'people');
    var v = view();
    v.appendChild(spinner());

    api('GET', '/participants/' + id + '/care-notes?per_page=50').then(function (res) {
      v.textContent = '';

      if (res.can_create) {
        var category = el('select', { id: 'note-category' }, Object.keys(res.categories).map(function (k) { return el('option', { value: k }, res.categories[k]); }));
        var body = el('textarea', { id: 'note-body', maxlength: '5000', placeholder: 'What happened?' });
        var out = el('div');
        var form = el('form', { class: 'card' }, [
          el('h2', {}, 'Add a care note'), out,
          el('label', { for: 'note-category' }, 'Category'), category,
          el('label', { for: 'note-body' }, 'Note'), body,
          el('button', { class: 'btn', type: 'submit' }, 'Save note'),
        ]);
        form.addEventListener('submit', function (e) {
          e.preventDefault();
          out.textContent = '';
          var btn = form.querySelector('button[type=submit]');
          btn.disabled = true;
          api('POST', '/participants/' + id + '/care-notes', { category: category.value, body: body.value.trim() })
            .then(function () { renderNotes(id); })
            .catch(function (err) { out.appendChild(message('err', errorText(err))); btn.disabled = false; });
        });
        v.appendChild(form);
      }

      var list = el('div', { class: 'card' }, el('h2', {}, 'Recent notes'));
      if (!res.data.length) list.appendChild(el('div', { class: 'muted' }, 'No care notes yet.'));
      res.data.forEach(function (n) {
        list.appendChild(el('div', { class: 'note' }, [
          el('div', { class: 'meta' }, [el('span', { class: 'pill' }, n.category_label), when(n.created_at) + (n.author ? ' · ' + n.author.name : '')]),
          el('div', { class: 'body' }, n.body),
        ]));
      });
      v.appendChild(list);
    }).catch(function (err) {
      v.textContent = '';
      v.appendChild(message('err', err.status === 403 ? 'You may not view care notes for this participant.' : errorText(err)));
    });
  }

  // ------------------------------------------------------------------ scan (camera QR, NFC, typed)

  function resolveScan(input, source, out) {
    out.textContent = '';
    out.appendChild(spinner());
    api('POST', '/scan', /^https?:|\/m\//.test(input) ? { url: input, source: source } : { token: input, source: source })
      .then(function (res) { location.hash = '#/p/' + res.participant_id; })
      .catch(function (err) { out.textContent = ''; out.appendChild(message('err', errorText(err, 'Could not read this ID.'))); });
  }

  function stopScanner() {
    if (state.scanStop) { state.scanStop(); state.scanStop = null; }
  }

  function renderScan() {
    setChrome('Scan an ID', null, 'scan');
    var v = view();
    var out = el('div');
    v.appendChild(out);

    // Camera QR scanning (BarcodeDetector: Chrome on Android, Safari 17+ behind a flag on some versions).
    var camCard = el('div', { class: 'card' }, el('h2', {}, 'Scan the QR code'));
    if ('BarcodeDetector' in window && navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
      var wrap = el('div', { class: 'video-wrap', hidden: true }, [el('video', { playsinline: true, muted: true, autoplay: true }), el('div', { class: 'frame' })]);
      var start = el('button', { type: 'button', class: 'btn' }, 'Start camera');
      camCard.appendChild(wrap);
      camCard.appendChild(start);
      start.addEventListener('click', function () {
        var video = wrap.querySelector('video');
        var detector;
        try { detector = new window.BarcodeDetector({ formats: ['qr_code'] }); } catch (e) { out.appendChild(message('err', 'QR scanning is not available in this browser.')); return; }
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false }).then(function (stream) {
          var running = true;
          video.srcObject = stream;
          wrap.hidden = false;
          start.hidden = true;
          state.scanStop = function () { running = false; stream.getTracks().forEach(function (t) { t.stop(); }); };
          var tick = function () {
            if (!running) return;
            if (video.readyState < 2) { requestAnimationFrame(tick); return; }
            detector.detect(video).then(function (codes) {
              if (!running) return;
              if (codes.length && codes[0].rawValue) {
                stopScanner();
                wrap.hidden = true;
                start.hidden = false;
                if (navigator.vibrate) navigator.vibrate(60);
                resolveScan(codes[0].rawValue, 'qr', out);
              } else {
                setTimeout(tick, 200);
              }
            }).catch(function () { setTimeout(tick, 400); });
          };
          tick();
        }).catch(function () {
          out.textContent = '';
          out.appendChild(message('err', 'Camera access was blocked. Allow the camera for this site, or type the code below.'));
        });
      });
    } else {
      camCard.appendChild(el('p', { class: 'muted' }, 'This browser cannot scan QR codes in the app. Use your phone camera app (it opens the Medixa page), or type the code below.'));
    }
    v.appendChild(camCard);

    // Web NFC (Chrome on Android). Tags hold the scan URL + ?t=nfc.
    if ('NDEFReader' in window) {
      var nfcBtn = el('button', { type: 'button', class: 'btn secondary' }, 'Tap an NFC wristband');
      var nfcCard = el('div', { class: 'card' }, [el('h2', {}, 'NFC'), el('p', { class: 'muted' }, 'Press the button, then hold the wristband to the back of your phone.'), nfcBtn]);
      nfcBtn.addEventListener('click', function () {
        var controller = new AbortController();
        var reader = new window.NDEFReader();
        reader.scan({ signal: controller.signal }).then(function () {
          nfcBtn.textContent = 'Waiting for tag...';
          nfcBtn.disabled = true;
          var prev = state.scanStop;
          state.scanStop = function () { controller.abort(); if (prev) prev(); };
          reader.onreading = function (event) {
            var found = null;
            (event.message.records || []).forEach(function (r) {
              if (found || (r.recordType !== 'url' && r.recordType !== 'absolute-url' && r.recordType !== 'text')) return;
              try { found = new TextDecoder(r.encoding || 'utf-8').decode(r.data); } catch (e) { /* skip */ }
            });
            controller.abort();
            nfcBtn.textContent = 'Tap an NFC wristband';
            nfcBtn.disabled = false;
            if (found) resolveScan(found, 'nfc', out);
            else { out.textContent = ''; out.appendChild(message('err', 'This tag does not hold a Medixa ID.')); }
          };
          reader.onreadingerror = function () { out.textContent = ''; out.appendChild(message('err', 'Could not read the tag. Try again.')); };
        }).catch(function (e) {
          out.textContent = '';
          out.appendChild(message('err', e && e.name === 'NotAllowedError' ? 'NFC permission was denied.' : 'NFC is not available. Turn NFC on in your phone settings.'));
        });
      });
      v.appendChild(nfcCard);
    }

    // Typed / pasted code fallback.
    var input = el('input', { type: 'text', id: 'manual-code', placeholder: 'https://.../m/... or the code', autocomplete: 'off', autocapitalize: 'off' });
    var form = el('form', { class: 'card' }, [
      el('h2', {}, 'Type or paste the code'),
      el('label', { for: 'manual-code' }, 'Scan link or code printed under the QR'), input,
      el('button', { class: 'btn secondary', type: 'submit' }, 'Open'),
    ]);
    form.addEventListener('submit', function (e) { e.preventDefault(); if (input.value.trim()) resolveScan(input.value.trim(), 'manual', out); });
    v.appendChild(form);
  }

  // ------------------------------------------------------------------ alerts

  function refreshAlertBadge() {
    api('GET', '/alerts?per_page=1').then(function (res) {
      var b = $('alert-badge');
      b.hidden = !res.unread_count;
      b.textContent = res.unread_count > 99 ? '99+' : String(res.unread_count || '');
    }).catch(function () {});
  }

  function renderAlerts() {
    setChrome('Alerts', null, 'alerts');
    var v = view();
    v.appendChild(spinner());

    api('GET', '/alerts?per_page=50').then(function (res) {
      v.textContent = '';
      if (res.unread_count) {
        v.appendChild(el('button', { type: 'button', class: 'btn secondary', style: 'margin:0 0 12px', onclick: function () {
          api('POST', '/alerts/read-all').then(function () { renderAlerts(); refreshAlertBadge(); });
        } }, 'Mark all as read'));
      }
      if (!res.data.length) v.appendChild(el('div', { class: 'card center muted' }, 'No alerts yet.'));
      res.data.forEach(function (a) {
        v.appendChild(el('button', { type: 'button', class: 'row' + (a.read ? '' : ' unread'), onclick: function () {
          var go = function () { if (a.participant_id) location.hash = '#/p/' + a.participant_id; else renderAlerts(); };
          if (a.read) go(); else api('POST', '/alerts/' + encodeURIComponent(a.id) + '/read').then(function () { refreshAlertBadge(); go(); }, go);
        } }, [
          el('div', { class: 'main' }, [
            el('div', { class: 'name' }, a.title),
            a.body ? el('div', { class: 'sub', style: 'white-space:pre-wrap' }, a.body) : null,
            el('div', { class: 'sub' }, when(a.created_at)),
          ]),
        ]));
      });
      refreshAlertBadge();
    }).catch(function (err) { v.textContent = ''; v.appendChild(message('err', errorText(err))); });
  }

  // ------------------------------------------------------------------ account

  function renderAccount() {
    setChrome('Account', null, 'account');
    var v = view();
    var u = state.user || {};
    v.appendChild(el('div', { class: 'card' }, [el('h2', {}, u.name || ''), el('div', { class: 'muted' }, u.email || '')]));

    var pushOut = el('div');
    var pushCard = el('div', { class: 'card' }, [el('h2', {}, 'Notifications'), el('p', { class: 'muted' }, 'Get alerts on this phone when a participant is scanned or a care note needs attention.'), pushOut]);
    v.appendChild(pushCard);

    var push = window.MedixaPush;
    var opts = { mode: 'api', apiBase: API, token: state.token, deviceName: deviceName() };
    if (!push || !push.supported()) {
      pushOut.appendChild(message('info', /iPhone|iPad/.test(navigator.userAgent)
        ? 'On iPhone: tap Share, then "Add to Home Screen", open Medixa from there and turn notifications on.'
        : 'This browser cannot show notifications.'));
    } else {
      var btn = el('button', { type: 'button', class: 'btn' }, 'Enable notifications');
      var off = el('button', { type: 'button', class: 'btn secondary', hidden: true }, 'Turn off notifications');
      pushCard.appendChild(btn);
      pushCard.appendChild(off);
      var sync = function () { push.isEnabled().then(function (on) { btn.hidden = on; off.hidden = !on; }); };
      btn.addEventListener('click', function () {
        btn.disabled = true;
        pushOut.textContent = '';
        push.enable(opts).then(function () { pushOut.appendChild(message('ok', 'Notifications are on for this device.')); sync(); })
          .catch(function (e) { pushOut.appendChild(message('err', e.message || 'Could not turn on notifications.')); })
          .then(function () { btn.disabled = false; });
      });
      off.addEventListener('click', function () {
        pushOut.textContent = '';
        push.disable(opts).then(function () { pushOut.appendChild(message('ok', 'Notifications are off for this device.')); sync(); });
      });
      sync();
    }

    v.appendChild(el('div', { class: 'card' }, [
      el('a', { class: 'btn secondary', href: '/care' }, 'Open the full website'),
      el('button', { type: 'button', class: 'btn danger', onclick: function () { signOut(false); } }, 'Sign out'),
    ]));
  }

  // ------------------------------------------------------------------ boot

  function boot() {
    $('login-form').addEventListener('submit', onLoginSubmit);
    $('use-recovery').addEventListener('click', function () {
      state.useRecovery = !state.useRecovery;
      $('code-label').textContent = state.useRecovery ? 'Recovery code' : 'Authenticator code';
      $('code').setAttribute('inputmode', state.useRecovery ? 'text' : 'numeric');
      this.textContent = state.useRecovery ? 'Use the authenticator code instead' : 'Use a recovery code instead';
      $('code').value = '';
      $('code').focus();
    });
    document.querySelectorAll('.tabs button').forEach(function (b) {
      b.addEventListener('click', function () { location.hash = '#/' + b.getAttribute('data-tab'); });
    });
    window.addEventListener('hashchange', route);
    document.addEventListener('visibilitychange', function () { if (document.hidden) stopScanner(); else if (state.token) refreshAlertBadge(); });

    // The service worker caches the shell and shows push alerts.
    if ('serviceWorker' in navigator) navigator.serviceWorker.register('/medixa-sw.js', { scope: '/' }).catch(function () {});

    state.token = load(TOKEN_KEY);
    try { state.user = JSON.parse(load(USER_KEY) || 'null'); } catch (e) { state.user = null; }

    if (!state.token) { showLogin(); return; }

    api('GET', '/me').then(function (me) {
      state.user = me.user;
      store(USER_KEY, JSON.stringify(me.user));
      startApp();
    }).catch(function (err) {
      if (err.status === 0 && state.user) startApp(); // offline: show what we can
      else if (state.token) signOut(true);
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
