// Starts a provider sign-in without any package markup on the page.
// `config` is the array from SocialAuth::clientConfig().

const scripts = new Map();

function findProvider(config, name) {
    const provider = config.providers.find(item => item.name === name);
    if (!provider) throw new Error(`Social provider [${name}] is not available.`);

    return provider;
}

function loadScript(src) {
    if (!scripts.has(src)) {
        scripts.set(src, new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = src;
            script.async = true;
            script.onload = () => resolve();
            script.onerror = () => {
                // Forget the failure so the next attempt loads it again.
                scripts.delete(src);
                script.remove();
                reject(new Error(`Could not load ${src}`));
            };
            document.head.appendChild(script);
        }));
    }

    return scripts.get(src);
}

async function fetchState(config, provider, context, redirect) {
    const url = new URL(config.state_url, window.location.origin);
    url.searchParams.set('redirect', redirect || window.location.pathname + window.location.search);
    url.searchParams.set('context', context);
    url.searchParams.set('provider', provider);

    const response = await fetch(url, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
    });
    if (!response.ok) throw new Error(`Could not start the sign-in (HTTP ${response.status}).`);

    return (await response.json()).state;
}

/** Load the provider's SDK ahead of the click. */
export async function preload(config, name) {
    const { sdk_url: sdkUrl } = findProvider(config, name);
    if (!sdkUrl) return;
    // Google writes its button in the language of the page only when its script is loaded with it.
    const language = name === 'google' && document.documentElement.lang;
    await loadScript(language ? `${sdkUrl}?hl=${encodeURIComponent(language)}` : sdkUrl);
}

/**
 * Send the browser to the provider. It comes back to the package's callback.
 * context: 'login', 'register', or 'connect' (adds the account to the signed-in user).
 * redirect: the page to return to; the current page by default.
 */
export async function startLogin(config, name, { context = 'login', redirect } = {}) {
    if (name === 'google') throw new Error('Google draws its own button. Use renderGoogleButton().');

    const provider = findProvider(config, name);
    await preload(config, name);
    const state = await fetchState(config, name, context, redirect);

    if (name === 'kakao') {
        const { Kakao } = window;
        if (!Kakao.isInitialized()) Kakao.init(provider.client_id);
        Kakao.Auth.authorize({ redirectUri: provider.redirect_url, state, throughTalk: true });

        return;
    }

    if (name === 'naver') {
        const login = new window.naver.LoginWithNaverId({
            clientId: provider.client_id,
            callbackUrl: provider.redirect_url,
            isPopup: false,
            loginButton: null,
        });
        // The SDK makes its own state; the server only accepts the one it issued.
        login.generateState = () => {
            login.state = state;

            return state;
        };
        login.init();
        login.authorize();

        return;
    }

    const url = new URL(provider.authorize_url);
    url.searchParams.set('client_id', provider.client_id);
    url.searchParams.set('redirect_uri', provider.redirect_url);
    url.searchParams.set('state', state);
    window.location.assign(url.toString());
}

/** Google does not support sign-in inside other apps, such as KakaoTalk, where its button would lead nowhere. */
export function supportsGoogle() {
    return !/KAKAOTALK|NAVER\(inapp|DaumApps|Line\/|Instagram|FBAN|FBAV|; wv\)/i.test(window.navigator.userAgent);
}

const currentPage = () => window.location.pathname + window.location.search;

async function fetchNonce(provider, redirect) {
    const url = new URL(provider.nonce_url, window.location.origin);
    url.searchParams.set('redirect', redirect || currentPage());

    const response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
    if (!response.ok) throw new Error(`Could not start the sign-in (HTTP ${response.status}).`);

    return (await response.json()).nonce;
}

/** Laravel renews this cookie with every answer, so it also fits a page that was delivered from a cache. */
function csrfHeaders() {
    const cookie = document.cookie.split('; ').find(item => item.startsWith('XSRF-TOKEN='));
    if (cookie) return { 'X-XSRF-TOKEN': decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) };

    const token = document.querySelector('meta[name="csrf-token"]')?.content;

    return token ? { 'X-CSRF-TOKEN': token } : {};
}

async function sendCredential(url, credential) {
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', ...csrfHeaders() },
        body: JSON.stringify({ credential }),
    });
    const answer = await response.json().catch(() => ({}));
    if (!response.ok || !answer.redirect) {
        throw new Error(answer.error || `Could not finish the sign-in (HTTP ${response.status}).`);
    }

    return answer.redirect;
}

// The session keeps one nonce and Google one setup per page, so two buttons must not prepare at the same time.
let googleSetup = Promise.resolve();

/**
 * Let Google draw its button into `element`. Returns a function that gives the button up.
 * One button works at a time: the one drawn last.
 * button: Google's own button options, such as theme, size, shape, and width.
 * onError: the button could not be drawn or the sign-in failed. The button can then be used again.
 */
export function renderGoogleButton(config, element, { context = 'login', redirect, button = {}, onError = console.error } = {}) {
    let active = true;

    async function draw() {
        if (!active) return;
        const provider = findProvider(config, 'google');
        await preload(config, 'google');
        if (!active) return;
        const nonce = await fetchNonce(provider, redirect);
        if (!active) return;

        const { id } = window.google.accounts;
        id.initialize({
            client_id: provider.client_id,
            nonce,
            callback: async ({ credential }) => {
                if (!active) return;
                try {
                    window.location.assign(await sendCredential(context === 'connect' ? provider.connect_url : provider.callback_url, credential));
                } catch (error) {
                    if (!active) return;
                    onError(error);
                    // The server used the nonce up.
                    prepare();
                }
            },
        });
        element.replaceChildren();
        id.renderButton(element, {
            theme: 'outline',
            size: 'large',
            text: { register: 'signup_with', connect: 'continue_with' }[context] ?? 'signin_with',
            ...(document.documentElement.lang ? { locale: document.documentElement.lang } : {}),
            ...button,
        });
    }

    function prepare() {
        googleSetup = googleSetup.then(draw).catch(error => {
            if (active) onError(error);
        });
    }

    prepare();

    return () => {
        active = false;
    };
}
