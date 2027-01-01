// No JSX, so the host application's bundler needs no extra setup for files in vendor.
import { createElement, useEffect, useRef, useState } from 'react';
import { preload, renderGoogleButton, startLogin, supportsGoogle } from './client.js';

const BASE = 'inline-flex min-h-12 w-full items-center justify-center gap-2.5 rounded-xl px-4 py-3 text-[0.9375rem] font-bold leading-tight transition focus-visible:outline-3 focus-visible:outline-offset-2 disabled:opacity-60';

const BRANDS = {
    kakao: {
        className: 'bg-[#FEE500] text-black/85 hover:bg-[#F5DC00] focus-visible:outline-[#191919]/35',
        viewBox: '0 0 24 24',
        path: 'M12 3C6.477 3 2 6.582 2 11c0 2.835 1.87 5.32 4.69 6.72L5.5 21l4.04-2.05c.79.16 1.61.25 2.46.25 5.523 0 10-3.582 10-8.2S17.523 3 12 3Z',
    },
    naver: {
        className: 'bg-[#03A94D] text-white hover:bg-[#029344] focus-visible:outline-[#03A94D]/35',
        viewBox: '0 0 24 24',
        path: 'M4 4h5.5l5 7.1V4H20v16h-5.5l-5-7.1V20H4V4Z',
    },
    github: {
        className: 'bg-[#24292F] text-white hover:bg-[#32383F] focus-visible:outline-[#24292F]/35',
        viewBox: '0 0 16 16',
        path: 'M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27.68 0 1.36.09 2 .27 1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.013 8.013 0 0016 8c0-4.42-3.58-8-8-8Z',
    },
};

/**
 * Google draws this button itself, so it takes Google's button options in place of a class and children.
 * Renders nothing when Google is not enabled, and inside other apps, where Google does not support sign-in.
 */
export function GoogleLoginButton({ config, context = 'login', redirect, onError, button, className }) {
    const element = useRef(null);
    const report = useRef(onError);
    const [isSupported, setIsSupported] = useState(true);
    const isEnabled = isSupported && config.providers.some(item => item.name === 'google');
    const options = JSON.stringify(button ?? {});

    useEffect(() => {
        report.current = onError;
    });

    useEffect(() => {
        if (!isEnabled) return undefined;
        if (!supportsGoogle()) {
            setIsSupported(false);

            return undefined;
        }

        // Google takes a width from 200 to 400 pixels and does not follow its container.
        const width = Math.min(400, Math.max(200, Math.floor(element.current.clientWidth)));

        return renderGoogleButton(config, element.current, {
            context,
            redirect,
            button: { width, ...JSON.parse(options) },
            onError: error => (report.current ?? console.error)(error),
        });
    }, [isEnabled, context, redirect, options]);

    return isEnabled ? createElement('div', { ref: element, className, style: { minHeight: 44 } }) : null;
}

/** Renders nothing when the provider is not enabled. */
export function SocialLoginButton(props) {
    return props.provider === 'google'
        ? createElement(GoogleLoginButton, { config: props.config, context: props.context, redirect: props.redirect, onError: props.onError, className: props.className })
        : createElement(RedirectLoginButton, props);
}

function RedirectLoginButton({ config, provider: name, context = 'login', redirect, onError, className, children, ...props }) {
    const [pending, setPending] = useState(false);
    const provider = config.providers.find(item => item.name === name);
    const sdkUrl = provider?.sdk_url;

    useEffect(() => {
        // A failed preload is tried again, and reported, on the click.
        if (sdkUrl) preload(config, name).catch(() => {});
    }, [name, sdkUrl]);

    if (!provider) return null;

    const brand = BRANDS[name];

    async function start() {
        setPending(true);
        try {
            await startLogin(config, name, { context, redirect });
        } catch (error) {
            if (onError) onError(error);
            else console.error(error);
        } finally {
            // Also after success: the back button can restore this page as it was left.
            setPending(false);
        }
    }

    return createElement(
        'button',
        {
            ...props,
            type: 'button',
            disabled: pending || props.disabled,
            className: className ?? `${BASE} ${brand.className}`,
            onClick: start,
        },
        children ?? [
            createElement(
                'svg',
                { key: 'symbol', viewBox: brand.viewBox, className: 'size-[1.125rem] fill-current', 'aria-hidden': true, focusable: false },
                createElement('path', { d: brand.path }),
            ),
            createElement('span', { key: 'label' }, provider.button_labels[context]),
        ],
    );
}
