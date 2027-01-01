import { useState } from 'react';
import { createRoot } from 'react-dom/client';
import { startLogin } from '../../../resources/js/client.js';
import { SocialLoginButton } from '../../../resources/js/react.js';

function Login({ config, context }) {
    const [error, setError] = useState(null);
    const report = reason => setError(reason.message);

    return (
        <div className="grid gap-3">
            {config.providers.map(({ name }) => (
                <SocialLoginButton key={name} config={config} provider={name} context={context} onError={report} />
            ))}
            {config.providers.some(({ name }) => name === 'kakao') && (
                <button
                    type="button"
                    className="workbench-secondary-button"
                    onClick={() => startLogin(config, 'kakao', { context }).catch(report)}
                >
                    startLogin() 함수로 카카오 시작
                </button>
            )}
            {error && <p role="alert" className="workbench-alert workbench-alert--error">{error}</p>}
        </div>
    );
}

function Consent({ form, csrf }) {
    return (
        <form method="POST" action={form.submit_url} className="workbench-form">
            <input type="hidden" name="_token" value={csrf} />
            <p className="workbench-muted">{form.provider_label} 계정으로 가입해요.</p>
            {form.terms.map(term => (
                <label key={term.key} className="workbench-checkbox">
                    <input type="checkbox" name={term.key} value="1" />
                    <span>{term.label} ({term.required ? '필수' : '선택'})</span>
                </label>
            ))}
            <button type="submit" className="workbench-primary-button">동의하고 가입</button>
        </form>
    );
}

const views = { login: Login, consent: Consent };

document.querySelectorAll('[data-react]').forEach(element => {
    const View = views[element.dataset.react];
    createRoot(element).render(<View {...JSON.parse(element.dataset.props)} />);
});
