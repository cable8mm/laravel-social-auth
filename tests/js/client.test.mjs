import assert from 'node:assert/strict';
import { beforeEach, test } from 'node:test';
import { renderGoogleButton, startLogin, supportsGoogle } from '../../resources/js/client.js';

const config = {
    state_url: '/social-auth/state',
    providers: [
        { name: 'kakao', client_id: 'js-key', sdk_url: 'https://sdk.test/kakao.js', redirect_url: 'https://app.test/social-auth/kakao/callback' },
        { name: 'google', client_id: 'google-id', sdk_url: 'https://sdk.test/google.js', nonce_url: '/social-auth/nonce', callback_url: '/social-auth/google/callback', connect_url: '/social-auth/google/connect' },
        { name: 'github', client_id: 'gh-id', sdk_url: null, authorize_url: 'https://github.com/login/oauth/authorize', redirect_url: 'https://app.test/social-auth/github/callback' },
    ],
};

let scripts;
let requests;
let authorized;
let assigned;
let scriptFails;

beforeEach(() => {
    requests = [];
    authorized = [];
    assigned = [];
    scripts ??= [];
    scriptFails = false;
    let initialized = false;

    globalThis.window = {
        location: { origin: 'https://app.test', pathname: '/series/1', search: '?a=1', assign: url => assigned.push(url) },
        Kakao: {
            isInitialized: () => initialized,
            init: key => { initialized = key; },
            Auth: { authorize: options => authorized.push({ ...options, key: initialized }) },
        },
    };
    globalThis.document = {
        cookie: 'theme=dark; XSRF-TOKEN=a%3Db',
        documentElement: { lang: 'ko' },
        createElement: () => ({ remove() {} }),
        head: {
            appendChild(script) {
                scripts.push(script.src);
                queueMicrotask(() => (scriptFails ? script.onerror() : script.onload()));
            },
        },
    };
    globalThis.fetch = async url => {
        requests.push(new URL(url));

        return { ok: true, json: async () => ({ state: 'issued-state' }) };
    };
});

test('a script that failed to load is tried again', async () => {
    scriptFails = true;
    await assert.rejects(startLogin(config, 'kakao'));
    assert.equal(requests.length, 0);

    scriptFails = false;
    await startLogin(config, 'kakao');
    assert.equal(authorized.length, 1);
});

test('kakao starts with the issued state and the current page, loading the SDK once', async () => {
    const loaded = scripts.length;
    await startLogin(config, 'kakao');

    assert.equal(scripts.length, loaded);
    assert.deepEqual(Object.fromEntries(requests[0].searchParams), { redirect: '/series/1?a=1', context: 'login', provider: 'kakao' });
    assert.deepEqual(authorized, [{ redirectUri: 'https://app.test/social-auth/kakao/callback', state: 'issued-state', throughTalk: true, key: 'js-key' }]);
});

test('connect and a chosen return page reach the state endpoint', async () => {
    await startLogin(config, 'kakao', { context: 'connect', redirect: '/account' });

    assert.equal(requests[0].searchParams.get('context'), 'connect');
    assert.equal(requests[0].searchParams.get('redirect'), '/account');
});

test('github is opened with the issued state', async () => {
    await startLogin(config, 'github');

    const url = new URL(assigned[0]);
    assert.equal(url.origin + url.pathname, 'https://github.com/login/oauth/authorize');
    assert.deepEqual(Object.fromEntries(url.searchParams), { client_id: 'gh-id', redirect_uri: 'https://app.test/social-auth/github/callback', state: 'issued-state' });
});

test('a refused state request never opens the provider', async () => {
    globalThis.fetch = async () => ({ ok: false, status: 419 });

    await assert.rejects(startLogin(config, 'kakao'), /419/);
    assert.equal(authorized.length, 0);
});

test('a provider that is not enabled is refused', async () => {
    await assert.rejects(startLogin(config, 'naver'), /not available/);
});

// The calls of google.accounts.id follow https://developers.google.com/identity/gsi/web/reference/js-reference.
function googlePage(answers = []) {
    const page = { setups: [], drawn: [], posts: [], nonces: 0, cleared: 0 };
    page.element = { replaceChildren: () => { page.cleared += 1; } };
    window.google = { accounts: { id: {
        initialize: options => page.setups.push(options),
        renderButton: (element, options) => page.drawn.push(options),
    } } };
    globalThis.fetch = async (url, options = {}) => {
        if (options.method === 'POST') {
            page.posts.push({ url, options });

            return answers.shift() ?? { ok: true, json: async () => ({ redirect: '/sign-up' }) };
        }
        requests.push(new URL(url));
        page.nonces += 1;

        return { ok: true, json: async () => ({ nonce: `nonce-${page.nonces}` }) };
    };

    return page;
}

const settled = () => new Promise(resolve => setTimeout(resolve, 5));

test('google draws its button with the issued nonce and the language of the page', async () => {
    const page = googlePage();
    renderGoogleButton(config, page.element, { redirect: '/account', button: { width: 300 } });
    await settled();

    assert.ok(scripts.includes('https://sdk.test/google.js?hl=ko'));
    assert.equal(requests[0].pathname + requests[0].search, '/social-auth/nonce?redirect=%2Faccount');
    assert.equal(page.setups[0].client_id, 'google-id');
    assert.equal(page.setups[0].nonce, 'nonce-1');
    assert.deepEqual([page.drawn[0].text, page.drawn[0].width], ['signin_with', 300]);
});

test('the google credential is sent with the csrf cookie and the answered page opens', async () => {
    const page = googlePage();
    renderGoogleButton(config, page.element);
    await settled();
    await page.setups[0].callback({ credential: 'signed' });

    assert.equal(page.posts[0].url, '/social-auth/google/callback');
    assert.equal(page.posts[0].options.headers['X-XSRF-TOKEN'], 'a=b');
    assert.equal(page.posts[0].options.body, '{"credential":"signed"}');
    assert.deepEqual(assigned, ['/sign-up']);
});

test('a connect sends the google credential to the connect address', async () => {
    const page = googlePage();
    renderGoogleButton(config, page.element, { context: 'connect' });
    await settled();
    await page.setups[0].callback({ credential: 'signed' });

    assert.equal(page.posts[0].url, '/social-auth/google/connect');
    assert.equal(page.drawn[0].text, 'continue_with');
});

test('a refused google sign-in is reported and the button gets a new nonce', async () => {
    const page = googlePage([{ ok: false, status: 422, json: async () => ({ error: 'refused' }) }]);
    const errors = [];
    renderGoogleButton(config, page.element, { onError: error => errors.push(error.message) });
    await settled();
    await page.setups[0].callback({ credential: 'signed' });
    await settled();

    assert.deepEqual(errors, ['refused']);
    assert.deepEqual(assigned, []);
    assert.equal(page.setups.at(-1).nonce, 'nonce-2');
});

test('a google button that was given up prepares nothing, and the last one holds the last nonce', async () => {
    const page = googlePage();
    renderGoogleButton(config, page.element)();
    renderGoogleButton(config, page.element);
    renderGoogleButton(config, page.element);
    await settled();

    assert.deepEqual(page.setups.map(({ nonce }) => nonce), ['nonce-1', 'nonce-2']);
});

test('google is not started like a redirect provider', async () => {
    await assert.rejects(startLogin(config, 'google'), /renderGoogleButton/);
});

test('google is not supported inside other apps', () => {
    const inside = userAgent => {
        window.navigator = { userAgent };

        return !supportsGoogle();
    };

    assert.ok(inside('Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 KAKAOTALK 11.0.0'));
    assert.ok(inside('Mozilla/5.0 (Linux; Android 15; Pixel 9; wv) AppleWebKit/537.36 Chrome/130.0 Mobile Safari/537.36'));
    assert.ok(!inside('Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 Version/18.0 Mobile/15E148 Safari/604.1'));
    assert.ok(!inside('Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 Chrome/130.0.0.0 Safari/537.36'));
});
