export type SocialProviderName = 'kakao' | 'naver' | 'google' | 'github';
export type SocialLoginContext = 'login' | 'register' | 'connect';

export interface SocialProvider {
    name: SocialProviderName;
    label: string;
    button_labels: Record<SocialLoginContext, string>;
    client_id: string;
    sdk_url: string | null;
    authorize_url: string | null;
    redirect_url: string;
    /** Google only. */
    nonce_url?: string;
    callback_url?: string;
    connect_url?: string;
}

/** SocialAuth::clientConfig() */
export interface SocialAuthConfig {
    state_url: string;
    providers: SocialProvider[];
}

/** SocialAuth::consentForm() */
export interface SocialConsentForm {
    provider: string;
    provider_label: string;
    terms: { key: string; label: string; url: string | null; required: boolean }[];
    submit_url: string;
}

export interface StartLoginOptions {
    context?: SocialLoginContext;
    /** The page to return to; the current page by default. */
    redirect?: string;
}

export function preload(config: SocialAuthConfig, name: SocialProviderName): Promise<void>;
export function startLogin(
    config: SocialAuthConfig,
    name: Exclude<SocialProviderName, 'google'>,
    options?: StartLoginOptions,
): Promise<void>;

/** https://developers.google.com/identity/gsi/web/reference/js-reference#GsiButtonConfiguration */
export interface GoogleButtonOptions {
    type?: 'standard' | 'icon';
    theme?: 'outline' | 'filled_blue' | 'filled_black';
    size?: 'large' | 'medium' | 'small';
    text?: 'signin_with' | 'signup_with' | 'continue_with' | 'signin';
    shape?: 'rectangular' | 'pill' | 'circle' | 'square';
    logo_alignment?: 'left' | 'center';
    width?: number;
    locale?: string;
}

export interface RenderGoogleButtonOptions extends StartLoginOptions {
    button?: GoogleButtonOptions;
    /** The button could not be drawn or the sign-in failed. Without it, the error goes to the console. */
    onError?: (error: unknown) => void;
}

/** False inside other apps, such as KakaoTalk, where Google does not support sign-in. */
export function supportsGoogle(): boolean;

/** Returns a function that gives the button up. One button works at a time: the one drawn last. */
export function renderGoogleButton(
    config: SocialAuthConfig,
    element: HTMLElement,
    options?: RenderGoogleButtonOptions,
): () => void;
