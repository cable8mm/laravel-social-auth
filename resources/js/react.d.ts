import type { ButtonHTMLAttributes, ReactElement, ReactNode } from 'react';
import type { SocialAuthConfig, SocialLoginContext, SocialProviderName } from './client';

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
