// js/csrf.js — shared CSRF helper for every page that sends POST requests.
//
// Include it in <head> BEFORE any page script:
//     <script src="js/csrf.js"></script>
//
// What it does:
//  1. getCsrf()     — loads the per-session token (meta tag if the page has one, else api/csrf_token.php).
//  2. csrfPost()    — explicit helper for POSTs (used by Login.php).
//  3. fetch wrapper — every same-origin non-GET fetch() automatically gets the
//                     X-CSRF-Token header, so pages don't each need to remember it.
//                     If the server answers "Security check failed" (token went stale),
//                     the token is refreshed and the request is retried once.
//  4. cfLogout()    — POST logout (logout is state-changing, so it needs the token too).

let _csrf = null;

async function getCsrf(force) {
  if (force) _csrf = null;
  if (!_csrf) {
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta && meta.content && !force) {
      _csrf = meta.content;
    } else {
      const r = await _cfNativeFetch('api/csrf_token.php', { credentials: 'same-origin', cache: 'no-store' });
      if (!r.ok) throw new Error('Could not load security token (HTTP ' + r.status + ')');
      const j = await r.json();
      _csrf = j.token;
    }
  }
  return _csrf;
}

// data: FormData or a plain object. Sends the token both as header and body field.
async function csrfPost(url, data) {
  const token = await getCsrf();
  const body = (data instanceof FormData) ? data : new URLSearchParams(data || {});
  body.set('csrf_token', token);
  return fetch(url, {
    method: 'POST',
    body: body,
    credentials: 'same-origin',
    headers: { 'X-CSRF-Token': token }
  });
}

// ---- global fetch wrapper ---------------------------------------------------
const _cfNativeFetch = window.fetch.bind(window);

function _cfIsSameOrigin(url) {
  try { return new URL(url, window.location.href).origin === window.location.origin; }
  catch (e) { return false; }
}

function _cfBodyReusable(body) {
  return body == null || typeof body === 'string' ||
    body instanceof FormData || body instanceof URLSearchParams || body instanceof Blob;
}

window.fetch = async function (input, init) {
  // Only handle the usual fetch(url, {...}) form; Request objects pass straight through.
  if (typeof input !== 'string' && !(input instanceof URL)) return _cfNativeFetch(input, init);

  const url = String(input);
  const method = ((init && init.method) || 'GET').toUpperCase();
  if (method === 'GET' || method === 'HEAD' || method === 'OPTIONS' ||
      !_cfIsSameOrigin(url) || /(^|\/)csrf_token\.php(\?|$)/.test(url)) {
    return _cfNativeFetch(input, init);
  }

  init = Object.assign({}, init);
  const headers = new Headers(init.headers || {});
  if (!headers.has('X-CSRF-Token')) headers.set('X-CSRF-Token', await getCsrf());
  init.headers = headers;

  let res = await _cfNativeFetch(input, init);

  if (res.status === 403 && _cfBodyReusable(init.body)) {
    try {
      const j = await res.clone().json();
      if (j && typeof j.message === 'string' && j.message.indexOf('Security check failed') === 0) {
        headers.set('X-CSRF-Token', await getCsrf(true));
        res = await _cfNativeFetch(input, init);
      }
    } catch (e) { /* not a JSON 403 — hand the original response back */ }
  }
  return res;
};

// ---- logout -----------------------------------------------------------------
async function cfLogout() {
  try { await csrfPost('api/logout.php'); } catch (e) { /* session may already be gone */ }
  window.location.href = 'Login.php';
}
