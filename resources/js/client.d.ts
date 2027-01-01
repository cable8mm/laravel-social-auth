export type SocialProviderName = 'kakao' | 'naver' | 'github';
export type SocialLoginContext = 'login' | 'register' | 'connect';

export interface SocialProvider {
    name: SocialProviderName;
    label: string;
    button_labels: Record<SocialLoginContext, string>;
    client_id: string;
    sdk_url: string | null;
    authorize_url: string | null;
    redirect_url: string;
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
    name: SocialProviderName,
    options?: StartLoginOptions,
): Promise<void>;
