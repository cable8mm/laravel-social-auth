# PRODUCT_SPEC

## Purpose

- cable8mm/laravel-social-auth is a reusable Laravel package that adds Google, Kakao, Naver, Apple, and GitHub sign-in to an Application.
- Application: the Laravel project that installs the package.
- Provider: one of Google, Kakao, Naver, Apple, GitHub.

## Problem

- Each Provider has a different sign-in method, profile format, and disconnect method.
- An Application without the package implements each Provider separately.

## Product Goals

- The Visitor signs in to the Application with a Provider.
- The Visitor signs up to the Application with a Provider after accepting the Terms.
- The Member connects and disconnects Providers from the profile.
- The Member deletes the own account together with every Social Account.
- The Developer adds all five Providers to an Application through one package.

## Users

- Visitor: a person who is not signed in to the Application.
- Member: a person who is signed in to the Application.
- Developer: a person who installs and configures the package in an Application.

## Inputs

- Provider credentials: the keys that the Developer receives from each Provider.
- Provider Response: the credential, authorization code, access token, or error that a Provider returns after the Visitor or Member authenticates.
- Provider Notification: a message that a Provider sends to the Application about a change of a Provider account.
- Consent: the acceptance or non-acceptance of each Term by the Visitor.
- Term: one document the Visitor accepts or does not accept. The Terms are terms of service (required), privacy policy (required), and marketing (optional).
- Term label and Term URL: set by the Developer.
- Settings, set by the Developer:
  - Name mapping per Provider.
  - Nickname mapping per Provider.
  - Nickname Generator: the rule that creates a nickname.
  - Button order.
  - Email verification policy.
  - Token storage on or off.
  - Profile storage on or off.
  - Remote Revoke on or off.
  - Last login method protection on or off.
  - Account deletion endpoint on or off.
  - User deletion after a disconnect at Kakao on or off.
  - Google One Tap on or off.
  - Provider-Managed Consent for Naver on or off.
  - Destinations after sign-in, sign-up consent, connect, disconnect, failure, and account deletion.
  - Return to the Start Page after a failure on or off.

## Outputs

- User: the Application's record of a person, with name, nickname, email, email verification time, and Consent times.
- Social Account: the connection between one User and one Provider account, identified by Provider and Provider ID.
- Provider ID: the identifier of a person at a Provider.
- Events delivered to the Application:
  - Sign-in completed.
  - Sign-up completed.
  - Social Account connected.
  - Social Account disconnected, with the Remote Revoke result.
  - `SocialAccountStatusChanged`: a verified Provider Notification was received.
  - `SocialLoginFailed`: a sign-in or sign-up failed.
  - Account deleted, with the Remote Revoke result per Provider.
- Remote Revoke: the request that asks a Provider to end the connection between the Provider account and the Application.
- Consent Data: the list of Terms and the pending sign-up state, for an Application that builds its own consent screen.
- Sign-in functions: browser functions and a React button that start Kakao, Naver, and GitHub sign-in without package markup.

## Constraints

- The package MUST be reusable in any Application without changes to the package.
- The User name, email, and password MUST accept an empty value in the Application.
- Package messages and default UI copy MUST be available in English (`en`) and Korean (`ko`).

## External Systems

### Google Identity Services

- Shows the Google button and Google One Tap.
- Returns a signed credential with the Provider ID, email, and email verification state.

### Google RISC [UNVERIFIED]

- Sends signed security event notifications about a Google account.
- Delivery to a public HTTPS endpoint has not been observed.

### Kakao Login

- Authenticates in the KakaoTalk app on a mobile device that has the app, and on the web in every other case.
- Returns an authorization code that is exchanged for tokens and a profile.
- Returns `kakao_account.is_email_verified` and `kakao_account.is_email_valid`.
- Accepts an unlink request with a valid access token.

### Kakao Account Status Webhook

- Sends signed notifications about token revocation and account removal.
- Delivers a notification to a public HTTPS endpoint when a person disconnects the Application at Kakao.

### Naver Login

- Authenticates in the Naver app in a mobile environment that supports it, and on the web in every other case.
- Returns an access token that gives access to the profile.
- Accepts a token revocation request.
- Naver Login Plus returns the Terms that the Visitor accepted at Naver.

### Naver Disconnect Callback

- Sends a signed callback when a person disconnects the Application at Naver.

### Sign in with Apple [UNVERIFIED]

- Returns an authorization code and an identity token.
- Returns the name only at the first authentication.
- Returns a private relay email when the person hides the email.
- Accepts a revoke request with an access token.
- Live sign-in has not been observed.

### Apple Server-to-Server Notification [UNVERIFIED]

- Sends signed notifications with the events `consent-revoked` and `account-deleted`.
- The message format and delivery to a public HTTPS endpoint have not been observed.

### GitHub App User Authorization

- Shows the GitHub authorization screen and returns an authorization code.
- Returns a numeric `id`, a changeable `login`, a `name`, and an email list with `primary` and `verified` flags.
- Requires the account permission "Email addresses" (read) for the email list.
- Returns an access token valid for 8 hours and a refresh token valid for 6 months.
- Accepts a grant deletion request with a valid access token.

## User Interface

- Every screen is rendered inside the Application.
- Context: the purpose of a Provider button: sign-in, sign-up, or connect.
- Enabled Provider: a Provider whose Provider credentials are set.

### SCR-001 Provider Buttons

- Purpose: let the Visitor start sign-in or sign-up with a Provider on the Application's sign-in screen and sign-up screen.
- Elements:
  - EL-001: Provider button: one per Enabled Provider; the Visitor starts authentication at that Provider.
  - EL-002: Failure message: tells the Visitor that sign-in failed.
- Order:
  - EL-001 follows the button order setting; the default order is Naver, Kakao, Google, GitHub, Apple.
- States:
  - Populated: EL-001 is shown for every Enabled Provider.
  - Empty: nothing is shown when no Provider is an Enabled Provider.
  - Error: EL-002 is shown.
- Navigation:
  - EL-001 -> Provider authentication.
- Interactions:
  - Activate EL-001 -> authentication starts in the Context of the screen.

### SCR-002 Consent

- Purpose: let the Visitor review the Terms and complete sign-up.
- Elements:
  - EL-003: Select-all control: the Visitor accepts or clears every Term at once.
  - EL-004: Term control: one per Term, with the Term label and whether the Term is required; the Visitor accepts or clears the Term.
  - EL-005: Term link: the Visitor opens the Term URL; shown only when the Term URL is set.
  - EL-006: Submit control: the Visitor completes sign-up.
  - EL-007: Error message: tells the Visitor why sign-up was not completed.
- States:
  - Initial: no Term is accepted.
  - Partly selected: EL-003 shows that some Terms are accepted.
  - Error: EL-007 is shown and sign-up stays pending.
- Navigation:
  - Accepted submission -> the Intended Page.
  - Opening SCR-002 without a pending sign-up -> the failure destination.
- Interactions:
  - Select EL-003 -> every EL-004 is selected.
  - Clear EL-003 -> every EL-004 is cleared.
  - Clear one EL-004 while EL-003 is selected -> EL-003 is no longer selected.
  - Activate EL-006 with every required Term accepted -> sign-up completes.

### SCR-003 Connected Accounts

- Purpose: let the Member see, connect, and disconnect Providers on the Application's profile screen.
- Elements:
  - EL-008: Provider entry: one per Enabled Provider, with the Provider name and the connection state.
  - EL-009: Connect control: shown for a Provider that is not connected; the Member starts a connect.
  - EL-010: Disconnect control: shown for a connected Provider; the Member disconnects the Provider.
- Order:
  - EL-008 follows the button order setting.
- States:
  - Connected: EL-010 is shown in EL-008.
  - Not connected: EL-009 is shown in EL-008.
- Navigation:
  - Completed or failed connect -> the connect destination.
  - Completed or failed disconnect -> the disconnect destination.
- Interactions:
  - Activate EL-009 -> authentication starts in the Context connect.
  - Activate EL-010 -> the Provider is disconnected.

### SCR-004 Naver Return

- Purpose: complete a Naver authentication after Naver returns the browser to the Application.
- Elements:
  - EL-011: Status: tells the Visitor or Member that sign-in details are being checked, or that sign-in failed.
- States:
  - Loading: EL-011 shows that the check is in progress.
  - Error: EL-011 shows a general failure message.
- Navigation:
  - Naver response with an access token -> the result of FR-002, FR-003, or FR-044.

### SCR-005 Google One Tap

- Purpose: offer Google sign-in on any screen of the Application.
- Elements:
  - EL-012: One Tap prompt: the Visitor signs in with a Google account.
- States:
  - Shown: the User is not signed in, Google is an Enabled Provider, and the Google One Tap setting is on.
  - Hidden: every other case, and when Google does not show the prompt.
- Interactions:
  - Accept EL-012 -> the same result as Google sign-in from SCR-001.

## Design Brief

- Platform guideline: None stated.
- Concept: neutral, calm sign-in screens that fit into any Application.
- Tone of voice: short and polite, in easy words; a failure message tells the person what to do next.
- Visual mood: plain and achromatic; only Provider buttons carry brand colors.
- References: the official sign-in button guidelines of Google, Kakao, Naver, Apple, and GitHub.
- Avoid: decoration that stands out from the Application's design, and technical terms in copy.

## Functional Requirements

### Sign-in

- FR-001: The package MUST support sign-in with Google, Kakao, Naver, Apple, and GitHub.
- FR-002: A Provider Response whose Provider ID belongs to an existing Social Account MUST sign in the User of that Social Account.
- FR-003: A Provider Response whose Provider ID belongs to no Social Account MUST start a pending sign-up and MUST NOT create a User.
- FR-004: A successful sign-in or sign-up MUST open the Intended Page: the page the person requested before authentication.
- FR-005: SCR-002 MUST NOT become the Intended Page.
- FR-006: The package MUST reject a Provider Response that does not belong to the browser session that started the authentication.

### Google

- FR-007: Google sign-in MUST use the Google Identity Services button.
- FR-008: Google One Tap MUST be shown only to a Visitor and only when the Google One Tap setting is on.
- FR-009: An email that Google reports as verified MUST be treated as verified.
- FR-010: A verified Google RISC notification MUST be delivered to the Application as `SocialAccountStatusChanged`.
- FR-011: A Google RISC notification MUST NOT end a session or change a User.

### Kakao

- FR-012: Kakao sign-in MUST use KakaoTalk app authentication on a mobile device with the KakaoTalk app and web authentication in every other case.
- FR-013: A Kakao email MUST be treated as verified only when `is_email_verified` and `is_email_valid` are both true.
- FR-014: The Kakao nickname MUST NOT be stored as the User name.
- FR-015: Disconnect and account deletion MUST attempt the Kakao unlink.
- FR-016: An expired Kakao access token MUST be refreshed before the Kakao unlink.
- FR-017: A verified Kakao account status notification MUST be delivered to the Application as `SocialAccountStatusChanged`.
- FR-018: A Kakao token revocation notification MUST remove the stored tokens of the Social Account.
- FR-019: A Kakao account removal notification MUST delete the Social Account.
- FR-020: A Kakao account status notification MUST NOT delete a User unless the Application turns the user deletion after a disconnect on. It is off by default.
- FR-094: When it is on, a verified Kakao notification that a User disconnected the Application or closed the Kakao account MUST delete the User as FR-051 and FR-055 specify. A User with another login method MUST lose only the Kakao Social Account.
- FR-095: FR-094 MUST NOT apply to a disconnect that the Application itself requested.
- FR-096: A verified Kakao, Google, or Naver notification whose handling failed MUST be handled when the Provider sends it again.

### Naver

- FR-021: Naver sign-in MUST attempt Naver app authentication in a mobile environment that supports it and use web authentication in every other case.
- FR-022: An email in the Naver response MUST be treated as verified.
- FR-023: A verified Naver disconnect callback MUST delete the Naver Social Account.
- FR-024: A Naver disconnect callback MUST NOT delete a User.
- FR-025: Disconnect MUST attempt the Naver token revocation with the stored access token.

### Apple

- FR-026: Apple sign-in MUST use Sign in with Apple on the web.
- FR-027: The Apple `sub` MUST be the Provider ID.
- FR-028: A private relay email MUST be accepted unchanged.
- FR-029: A name that Apple returns at the first authentication MUST be stored at sign-up.
- FR-030: Disconnect MUST attempt the Apple revoke with the stored access token.
- FR-031: A verified Apple notification MUST be delivered to the Application as `SocialAccountStatusChanged`.
- FR-032: An Apple `consent-revoked` or `account-deleted` notification MUST delete the Apple Social Account.
- FR-033: An Apple notification MUST NOT delete a User or end a session.

### GitHub

- FR-034: GitHub sign-in MUST open the GitHub authorization screen of a GitHub App.
- FR-035: The numeric GitHub `id` MUST be the Provider ID.
- FR-036: The GitHub `login` MUST NOT be the Provider ID.
- FR-037: Only the GitHub email that is both `primary` and `verified` MUST be used, and it MUST be treated as verified.
- FR-038: GitHub sign-in and connect MUST store the access token, the refresh token, and the expiry time when the token storage setting is on.
- FR-039: Disconnect MUST attempt the GitHub grant deletion.
- FR-040: An expired GitHub access token MUST be refreshed before the GitHub grant deletion.

### Sign-up

- FR-041: Sign-up MUST complete only after every required Term is accepted.
- FR-042: Completed sign-up MUST store the acceptance time of each accepted Term and an empty value for each Term that is not accepted.
- FR-043: With Provider-Managed Consent, a Naver sign-up MUST complete without SCR-002 when Naver confirms every required Term. Provider-Managed Consent: the use of the Terms accepted at Naver Login Plus.

### Connect

- FR-044: The Member MUST be able to connect each of the five Providers from SCR-003.
- FR-045: The package MUST NOT connect a Provider account to a User because their emails are equal.
- FR-046: A connect MUST occur only when the Member starts it from the profile.
- FR-047: The Member MUST receive a message after a successful connect and after a failed connect.

### Disconnect

- FR-048: The Member MUST be able to disconnect a connected Provider from SCR-003.
- FR-049: Disconnect MUST delete the Social Account whether the Remote Revoke succeeds or fails.
- FR-050: With last login method protection on, the package MUST refuse to disconnect the only Social Account of a User without a password, whether or not the User has an email.

### Account deletion

- FR-051: Account deletion MUST delete the User and every Social Account of the User in one action.
- FR-052: Last login method protection MUST NOT apply to account deletion.
- FR-053: The Remote Revoke of each Provider MUST be attempted after the User and the Social Accounts are deleted.
- FR-054: The Remote Revoke result of each Provider MUST be delivered to the Application.
- FR-055: The Application MUST be able to refuse an account deletion.
- FR-056: The account deletion endpoint for Members MUST be off by default.
- FR-057: Account deletion MUST NOT delete the Application's own data of the User.

### Email

- FR-058: The User email MUST be empty when the Provider returns no email that the package accepts.
- FR-059: The package MUST NOT create a placeholder email.
- FR-060: With the default email verification policy, the email verification time MUST be set only when the email is treated as verified.
- FR-061: The Developer MUST be able to change the email verification policy.
- FR-062: The package MUST NOT require a separate verification email.

### Name and nickname

- FR-063: The Developer MUST be able to set the name mapping for Google, Naver, GitHub, and Apple.
- FR-064: The User name MUST be empty when the Provider returns no name.
- FR-065: The Developer MUST be able to turn the Provider nickname on or off per Provider.
- FR-066: By default, only the Naver nickname MUST be used.
- FR-067: The Nickname Generator MUST create the nickname when the Provider nickname is off or empty.

### Profile storage

- FR-068: Profile storage MUST be on by default.
- FR-069: With profile storage off, the package MUST keep only the Provider ID and the tokens, and MUST NOT keep email, name, nickname, picture, or the original response, including during a pending sign-up.

### Failure handling

- FR-070: A failed sign-in or sign-up MUST deliver `SocialLoginFailed` exactly once with the Provider, the reason, and the cause.
- FR-071: The `SocialLoginFailed` reason MUST be one of `existing_email_unlinked`, `invalid_credential`, `consent_rejected`, `provider_error`.
- FR-072: A failed connect MUST NOT deliver `SocialLoginFailed`.
- FR-073: The cause MUST contain the error details that the Provider returned.
- FR-074: The cause MUST NOT contain an access token, an authorization code, or a client secret.
- FR-075: `SocialLoginFailed` MUST NOT change the response code, the destination, or the message of the failure.
- FR-076: A failed sign-in or sign-up MUST open the failure destination by default.
- FR-077: With the return setting on, a failed sign-in or sign-up MUST open the Start Page: the page where the person started the authentication.
- FR-078: The Start Page and the Intended Page MUST be on the same host as the Application.

### Messages and translations

- FR-079: Every package message and every default UI text MUST follow the Application's locale.
- FR-080: The Developer MUST be able to replace each translation individually.
- FR-081: Provider names MUST be translated.
- FR-082: Provider button text MUST be replaceable per Provider and per Context.
- FR-083: A message shown to a Visitor or Member MUST NOT contain the technical cause of a failure.
- FR-084: The technical cause of a failure MUST be available to the Application.
- FR-085: Response codes of Provider Notification endpoints MUST NOT be translated.

### User interface ownership

- FR-086: The package MUST provide SCR-001, SCR-002, SCR-003, SCR-004, and SCR-005 as default UI.
- FR-087: The Developer MUST be able to replace each default screen.
- FR-088: A Provider that is not an Enabled Provider MUST NOT have a button.
- FR-089: The Developer MUST be able to change the button order.
- FR-090: The package MUST provide browser functions that start Kakao, Naver, and GitHub sign-in and draw the Google button without package markup.
- FR-091: The package MUST provide a React button for Kakao, Naver, Google, and GitHub.
- FR-097: The React Google button MUST NOT be shown inside another app, where Google does not support sign-in.
- FR-092: The package MUST provide the Consent Data to the Application.
- FR-093: The Consent Data MUST NOT contain the profile or the tokens.

## User Flows

- UF-001: Sign-in: EL-001 -> Provider authentication -> FR-002 -> the Intended Page.
- UF-002: Sign-up: EL-001 -> Provider authentication -> FR-003 -> SCR-002 -> EL-006 -> FR-042 -> the Intended Page.
- UF-003: Sign-up with Provider-Managed Consent: EL-001 -> Naver authentication -> FR-043 -> the Intended Page.
- UF-004: Connect: EL-009 -> Provider authentication -> FR-044 -> the connect destination.
- UF-005: Disconnect: EL-010 -> Remote Revoke -> FR-049 -> the disconnect destination.
- UF-006: Account deletion: deletion request -> FR-051 -> FR-053 -> the account deletion destination.
- UF-007: Google One Tap sign-in: EL-012 -> FR-002 or FR-003.

## Error Conditions

- ERR-001: The Provider email belongs to an existing User and the Provider ID belongs to no Social Account -> sign-up is refused, SCR-002 is not shown, a message is shown at the failure destination, and the reason is `existing_email_unlinked`.
- ERR-002: The Provider credential, the authorization code, or the session check of FR-006 is invalid -> sign-in fails with the reason `invalid_credential`.
- ERR-003: Naver does not confirm every required Term with Provider-Managed Consent -> sign-up is refused with the reason `consent_rejected`.
- ERR-004: A Provider server error or any other failure occurs -> sign-in fails with the reason `provider_error`.
- ERR-005: A required Term is not accepted on SCR-002 -> sign-up does not complete, EL-007 is shown, and the sign-up stays pending.
- ERR-006: The Provider account belongs to another User -> the connect is refused with a message.
- ERR-007: The User already has a Social Account of the same Provider -> the connect is refused with a message.
- ERR-008: The disconnect is refused by FR-050 -> the Social Account remains and a message is shown.
- ERR-009: The Remote Revoke or the token refresh fails -> the disconnect or the account deletion still completes.
- ERR-010: The Application refuses an account deletion -> the User, the sign-in state, and every Provider connection remain.
- ERR-011: A Provider Notification cannot be verified -> no event is delivered and no Social Account changes.
- ERR-012: The Start Page is unknown or is on another host -> the failure destination is opened.

## Non-Goals

- Remote Revoke for Google accounts.
- React buttons for Google and Apple.
- Receiving a GitHub authorization revocation notification.
- GitHub OAuth Apps.
- Automatic merge of a Provider account into an existing User.
- Deletion of Users, termination of all sessions, and account protection after a Provider Notification.
- Default names for Users without a Provider name.

## Acceptance Criteria

- AC-001: FR-001, FR-002: signing in with a connected account of each Provider signs in the User of that Social Account.
- AC-002: FR-003, FR-041: after authentication with an unknown Provider ID, no User exists until SCR-002 is submitted with every required Term accepted.
- AC-003: FR-004, FR-005: sign-in and sign-up started from a page open that page, and never SCR-002.
- AC-004: FR-006, ERR-002: a Provider Response with a missing or different session value is rejected.
- AC-005: FR-008: SCR-005 is not rendered for a Member or when the setting is off.
- AC-006: FR-009, FR-013, FR-022, FR-037, FR-060: the email verification time is set for a verified email and empty for an unverified email.
- AC-007: FR-058, FR-059: a sign-up without an accepted email creates a User with an empty email.
- AC-008: FR-014, FR-064, FR-066, FR-067: a Kakao sign-up creates a User with an empty name and a generated nickname.
- AC-009: FR-042: after sign-up with only the required Terms, both required acceptance times are set and the marketing acceptance time is empty.
- AC-010: FR-043, ERR-003: a Naver sign-up with Provider-Managed Consent completes without SCR-002 when every required Term is confirmed, and is refused when one is missing.
- AC-011: FR-045, ERR-001: a Provider email equal to an existing User's email creates no User and no Social Account.
- AC-012: FR-044, FR-046, FR-047: a connect from SCR-003 adds a Social Account to the Member, creates no User, and shows a message.
- AC-013: ERR-006, ERR-007: a connect of an account of another User and a second connect of the same Provider are refused.
- AC-014: FR-049, ERR-009: a disconnect with a failed Remote Revoke deletes the Social Account.
- AC-015: FR-050, ERR-008: the last Social Account of a User without a password is not disconnected when protection is on.
- AC-016: FR-016, FR-040: a disconnect with an expired Kakao or GitHub access token refreshes the token before the Remote Revoke.
- AC-017: FR-051, FR-052, FR-053, FR-054: an account deletion removes the User and every Social Account and reports a Remote Revoke result per Provider.
- AC-018: FR-055, ERR-010: a refused account deletion changes nothing.
- AC-019: FR-056: a Member's deletion request is not available with the default settings.
- AC-020: FR-069: with profile storage off, no profile value exists in the session or in the Social Account.
- AC-021: FR-070, FR-071, FR-072, FR-075: each failed sign-in delivers one `SocialLoginFailed` with the specified reason, and a failed connect delivers none.
- AC-022: FR-073, FR-074: the cause of a Provider error contains the error details and no secret value.
- AC-023: FR-076, FR-077, FR-078, ERR-012: a failure opens the failure destination by default and the Start Page when the return setting is on, never a page on another host.
- AC-024: FR-010, FR-011, FR-017, FR-018, FR-019, FR-020: verified Google RISC and Kakao notifications deliver `SocialAccountStatusChanged` and, without the setting of FR-094, change only the specified Social Account data.
- AC-025: FR-023, FR-024: a verified Naver disconnect callback deletes only the Naver Social Account.
- AC-026: FR-031, FR-032, FR-033: a verified Apple notification delivers `SocialAccountStatusChanged` and deletes only the Apple Social Account for the two specified events.
- AC-027: ERR-011: a notification with an invalid signature is rejected and changes nothing.
- AC-028: FR-079, FR-080, FR-081, FR-082, FR-083: every message and UI text follows the locale `en` and `ko`, and a replaced translation is shown.
- AC-029: FR-088, FR-089: SCR-001 shows only Enabled Providers in the configured order.
- AC-030: FR-090, FR-091: sign-in with Kakao, Naver, Google, and GitHub starts from a page without package markup.
- AC-031: FR-092, FR-093: the Consent Data contains the Terms and the pending state and no profile or token.
- AC-032: FR-086, FR-087: each default screen renders, and a replaced screen is shown in its place.
- AC-033: FR-026, FR-027, FR-028, FR-029: an Apple sign-up stores the `sub` as the Provider ID, the unchanged relay email, and the first-time name.
- AC-034: FR-034, FR-035, FR-036, FR-038: a GitHub sign-up stores the numeric `id`, both tokens, and the expiry time.
- AC-035: FR-015, FR-025, FR-030, FR-039: disconnecting Kakao, Naver, Apple, and GitHub sends the Remote Revoke to the Provider.
- AC-036: SCR-002: EL-003 selects and clears every Term and is no longer selected after one Term is cleared.
- AC-037: FR-007, FR-012, FR-021: authentication starts with the Google button, with Kakao app or web authentication, and with Naver app or web authentication.
- AC-038: FR-048: a disconnect from SCR-003 removes the Social Account and shows a message.
- AC-039: FR-057: an account deletion removes no data that the Application owns, except data that the Application itself ties to the User.
- AC-040: FR-061, FR-062: each email verification policy sets the email verification time as configured, and no verification email is sent.
- AC-041: FR-063, FR-065: a changed name mapping or nickname mapping changes the stored name or nickname of the next sign-up.
- AC-042: FR-068: with the default settings, the profile is stored in the Social Account.
- AC-043: FR-084, FR-085: the technical cause is available to the Application, and notification response codes are equal in every locale.
- AC-044: ERR-004: a Provider server error fails the sign-in with the reason `provider_error`.
- AC-045: ERR-005: submitting SCR-002 without a required Term creates no User and keeps the sign-up pending.
- AC-046: FR-094, FR-095: with the setting on, a disconnect at Kakao deletes a User without another login method, a disconnect that the Application requested changes nothing, and a forged notification changes nothing.
- AC-047: FR-096: a notification whose handling failed takes effect when it arrives again.
- AC-048: FR-097: the React Google button is absent in the browser of KakaoTalk.
