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
    if (sdkUrl) await loadScript(sdkUrl);
}

/**
 * Send the browser to the provider. It comes back to the package's callback.
 * context: 'login', 'register', or 'connect' (adds the account to the signed-in user).
 * redirect: the page to return to; the current page by default.
 */
export async function startLogin(config, name, { context = 'login', redirect } = {}) {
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
