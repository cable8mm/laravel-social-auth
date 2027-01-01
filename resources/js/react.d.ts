import type { ButtonHTMLAttributes, ReactElement, ReactNode } from 'react';
import type { GoogleButtonOptions, SocialAuthConfig, SocialLoginContext, SocialProviderName } from './client';

export interface SocialLoginButtonProps
    extends Omit<ButtonHTMLAttributes<HTMLButtonElement>, 'type' | 'onClick' | 'onError'> {
    config: SocialAuthConfig;
    provider: SocialProviderName;
    context?: SocialLoginContext;
    /** The page to return to; the current page by default. */
    redirect?: string;
    /** The sign-in could not be started. Without it, the error goes to the console. */
    onError?: (error: unknown) => void;
    /** Replaces the brand styling. */
    className?: string;
    /** Replaces the symbol and the label. */
    children?: ReactNode;
}

export function SocialLoginButton(props: SocialLoginButtonProps): ReactElement | null;

export interface GoogleLoginButtonProps {
    config: SocialAuthConfig;
    context?: SocialLoginContext;
    /** The page to return to; the current page by default. */
    redirect?: string;
    onError?: (error: unknown) => void;
    /** Google's own button options. The width follows the container when it is left out. */
    button?: GoogleButtonOptions;
    /** The class of the element around the button. */
    className?: string;
}

export function GoogleLoginButton(props: GoogleLoginButtonProps): ReactElement | null;
