/*
 * Mavira Health Web Push helper.
 *
 *   MaviraPush.supported()            -> true when this browser can receive Web Push
 *   MaviraPush.enable(opts)           -> Promise<{ok: true}>; asks permission, subscribes, saves
 *   MaviraPush.disable(opts)          -> Promise<{ok: true}>; unsubscribes and removes it on the server
 *   MaviraPush.isEnabled()            -> Promise<boolean>
 *
 * opts (all optional):
 *   vapidKey    VAPID public key (default: <meta name="mavira-vapid-key">)
 *   mode        'web' (default: session + CSRF, POST /care/push-subscriptions)
 *               'api' (Bearer token, POST {apiBase}/push-subscriptions)
 *   apiBase     API base URL for mode 'api' (default '/api/v1')
 *   token       Bearer token for mode 'api'
 *   deviceName  label shown in the user's device list
 *   swUrl       service worker URL (default '/mavira-sw.js')
 *
 * Errors are thrown as Error with .code: unsupported | denied | no_key | save_failed.
 */
(function () {
  'use strict';

  function meta(name) {
    var el = document.querySelector('meta[name="' + name + '"]');
    return el ? el.getAttribute('content') : '';
  }

  function fail(code, message) {
    var err = new Error(message);
    err.code = code;
    return err;
  }

  function urlBase64ToUint8Array(base64) {
    var padding = '='.repeat((4 - (base64.length % 4)) % 4);
    var raw = atob((base64 + padding).replace(/-/g, '+').replace(/_/g, '/'));
    var out = new Uint8Array(raw.length);
    for (var i = 0; i < raw.length; i++) out[i] = raw.charCodeAt(i);
    return out;
  }

  function supported() {
    return 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window && window.isSecureContext !== false;
  }

  function registration(opts) {
    return navigator.serviceWorker.register(opts.swUrl || '/mavira-sw.js', { scope: '/' })
      .then(function () { return navigator.serviceWorker.ready; });
  }

  function send(method, body, opts) {
    var headers = { 'Content-Type': 'application/json', Accept: 'application/json' };
    var url;
    var credentials = 'same-origin';

    if (opts.mode === 'api') {
      url = (opts.apiBase || '/api/v1').replace(/\/$/, '') + '/push-subscriptions';
      if (opts.token) headers.Authorization = 'Bearer ' + opts.token;
      credentials = 'omit';
    } else {
      url = '/care/push-subscriptions';
      headers['X-CSRF-TOKEN'] = meta('csrf-token');
      headers['X-Requested-With'] = 'XMLHttpRequest';
    }

    return fetch(url, { method: method, headers: headers, credentials: credentials, body: JSON.stringify(body) })
      .then(function (res) {
        if (!res.ok) throw fail('save_failed', 'Could not save notification settings (HTTP ' + res.status + ').');
        return res.json().catch(function () { return {}; });
      });
  }

  function encoding() {
    var list = (window.PushManager && PushManager.supportedContentEncodings) || [];
    return list.indexOf('aes128gcm') !== -1 || list.length === 0 ? 'aes128gcm' : list[0];
  }

  function enable(opts) {
    opts = opts || {};
    if (!supported()) return Promise.reject(fail('unsupported', 'This browser cannot show notifications. On iPhone, add Mavira Health to your Home Screen first.'));

    var key = opts.vapidKey || meta('mavira-vapid-key');
    if (!key) return Promise.reject(fail('no_key', 'Notifications are not set up on this server yet.'));

    return Notification.requestPermission().then(function (permission) {
      if (permission !== 'granted') throw fail('denied', 'Notifications are blocked. Allow them in your browser settings.');
      return registration(opts);
    }).then(function (reg) {
      return reg.pushManager.getSubscription().then(function (existing) {
        return existing || reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: urlBase64ToUint8Array(key) });
      });
    }).then(function (subscription) {
      var json = subscription.toJSON();
      return send('POST', {
        endpoint: json.endpoint,
        keys: json.keys,
        contentEncoding: encoding(),
        device_name: opts.deviceName || undefined,
      }, opts);
    }).then(function (data) {
      return { ok: true, data: data };
    });
  }

  function disable(opts) {
    opts = opts || {};
    if (!supported()) return Promise.resolve({ ok: true });

    return navigator.serviceWorker.getRegistration('/').then(function (reg) {
      return reg ? reg.pushManager.getSubscription() : null;
    }).then(function (subscription) {
      if (!subscription) return { ok: true };
      var endpoint = subscription.endpoint;
      return subscription.unsubscribe()
        .then(function () { return send('DELETE', { endpoint: endpoint }, opts).catch(function () { return null; }); })
        .then(function () { return { ok: true }; });
    });
  }

  function isEnabled() {
    if (!supported() || Notification.permission !== 'granted') return Promise.resolve(false);
    return navigator.serviceWorker.getRegistration('/').then(function (reg) {
      return reg ? reg.pushManager.getSubscription() : null;
    }).then(function (s) { return !!s; }).catch(function () { return false; });
  }

  window.MaviraPush = { supported: supported, enable: enable, disable: disable, isEnabled: isEnabled };
})();
