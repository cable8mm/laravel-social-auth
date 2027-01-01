import assert from 'node:assert/strict';
import { beforeEach, test } from 'node:test';
import { startLogin } from '../../resources/js/client.js';

const config = {
    state_url: '/social-auth/state',
    providers: [
        { name: 'kakao', client_id: 'js-key', sdk_url: 'https://sdk.test/kakao.js', redirect_url: 'https://app.test/social-auth/kakao/callback' },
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
