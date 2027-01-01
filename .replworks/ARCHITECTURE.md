# ARCHITECTURE

## Purpose

- Define the components of the package, their responsibilities, the data that flows between them, and the rules that always hold.
- Terms defined in PRODUCT_SPEC.md have the same meaning here.

## Core Concepts

- Provider Identity (`ProviderUser`): the normalized result of a verified Provider Response: Provider, Provider ID, email, email verification state, name, nickname, picture, tokens, token expiry, original response without secrets, and Provider-Managed Consent values.
- Pending Registration: a Provider Identity kept in the session between authentication and completed sign-up.
- State: a one-time random value issued to the session and returned by Kakao, Naver, GitHub, and Apple.
- Nonce: a one-time random value issued to the session and returned inside the signed credential of Google and Apple.
- Connect Intent: a session record of one Provider and one State value that marks an authentication as a connect.
- Intended Page and Start Page: two separate session values. The Intended Page can require sign-in, so the Start Page is kept apart from it.
- Provider Error Details (`ProviderError`): the redacted error information of a failed Provider call.
- Delivery Record: the remembered identifier of a verified Provider Notification.

## System Flow

- Sign-in: C14 or C15 starts authentication -> C9 issues State or Nonce -> Provider -> C9 -> C3 -> C4 -> C5 verifies -> C3 finds the Social Account through C6 -> the User is signed in.
- Sign-up: the same path without a Social Account -> C3 stores the Pending Registration -> C10 -> C7 validates Consent -> C3 creates the User and the Social Account -> the User is signed in.
- Connect: C14 or C15 -> Provider -> C9 or C11 -> C3 -> C4 -> C6 creates the Social Account.
- Disconnect: C14 -> C11 -> C3 -> C4 attempts the Remote Revoke -> C6 deletes the Social Account.
- Account deletion: C12 or the Application -> C3 -> C6 deletes every Social Account and C3 deletes the User -> C4 attempts each Remote Revoke.
- Provider Notification: Provider -> C13 -> C16 verifies -> C13 records the delivery, publishes the event, and changes the Social Account through C6 or ends the connection through C3.

## Components

- SocialAuthServiceProvider (C1)
- InstallCommand (C2)
- SocialLoginManager (C3)
- Provider Adapters (C4)
- Credential Verifiers (C5)
- SocialAccountService (C6)
- RegistrationConsentService (C7)
- DefaultNicknameGenerator (C8)
- SocialLoginController (C9)
- SocialRegistrationController (C10)
- SocialLinkController (C11)
- SocialUserController (C12)
- SocialWebhookController (C13)
- Default UI (C14)
- Headless Client (C15)
- Notification Verifiers (C16)
- Messages and Errors (C17)

## Component Responsibilities

### C1. SocialAuthServiceProvider

- Code names: `SocialAuthServiceProvider`
- Responsibilities:
  - Registers C3, C6, C7, and C8.
  - Loads translations, then validates the settings, then loads routes, views, and migrations.
  - Makes settings, views, translations, and migrations available for publishing.
- Inputs: settings.
- Outputs: a ready package, or a translated configuration error.
- Ownership boundaries: owns the validation of setting combinations. Does not run authentication.

### C2. InstallCommand

- Code names: `InstallCommand`
- Responsibilities:
  - Publishes the settings and the migrations that make User columns accept an empty value.
- Inputs: the install command.
- Outputs: published files.
- Ownership boundaries: does not run migrations. Does not change the Application's own User migration.

### C3. SocialLoginManager

- Code names: `SocialLoginManager`, also available as `SocialAuth`
- Responsibilities:
  - Orchestrates sign-in, sign-up, connect, disconnect, and account deletion.
  - Issues State and Nonce.
  - Owns the Pending Registration, the Intended Page, and the Start Page.
  - Reduces the Provider Identity to Provider, Provider ID, tokens, and consents when profile storage is off.
  - Creates the User: name mapping, nickname, email verification policy, and Consent times.
  - Provides the Consent Data and the public client settings.
  - Publishes `SocialUserLoggedIn`, `SocialUserRegistered`, `SocialAccountConnected`, `SocialAccountDisconnected`, and `SocialUserDeleted`.
- Inputs: Provider Response, Consent, the signed-in User, settings.
- Outputs: a result with a status and a destination, events, Consent Data, public client settings.
- Ownership boundaries: the only component that creates or deletes a User and the only component that signs a User in. Does not call a Provider directly and does not query Social Accounts directly.

### C4. Provider Adapters

- Code names: `ProviderContract`, `AbstractProvider`, `GoogleProvider`, `KakaoProvider`, `NaverProvider`, `AppleProvider`, `GitHubProvider`
- Responsibilities:
  - One adapter per Provider: Google, Kakao, Naver, Apple, GitHub.
  - Reports whether the Provider is an Enabled Provider and gives its public settings.
  - Checks State for Kakao, Naver, GitHub, and Apple, and Nonce for Google and Apple.
  - Converts the verified response into a Provider Identity.
  - Maps the name and nickname according to the settings of the Provider.
  - Attempts the Remote Revoke for a stored Social Account.
  - The Naver adapter adds Provider-Managed Consent values when that setting is on.
- Inputs: Provider Response, session State and Nonce, Social Account, Provider settings.
- Outputs: Provider Identity, Remote Revoke result.
- Ownership boundaries: owns everything that is specific to one Provider. Does not create a User or a Social Account. Receives the whole Social Account for a Remote Revoke, because the refresh token and the expiry are needed.

### C5. Credential Verifiers

- Code names: `GoogleCredentialVerifier`, `KakaoTokenVerifier`, `NaverTokenVerifier`, `AppleTokenVerifier`, `GitHubTokenVerifier`
- Responsibilities:
  - Google: verifies signature, issuer, audience, expiry, subject, and Nonce of the credential.
  - Kakao: exchanges the authorization code, reads the profile, refreshes the token, and unlinks.
  - Naver: reads the profile, checks its result code, reads the accepted Terms, and revokes the token. The revocation of the access token also revokes the refresh token.
  - Apple: creates the client secret, exchanges the authorization code, verifies the identity token, and revokes the token.
  - GitHub: exchanges the authorization code, reads the user and the email list, refreshes the token, and deletes the grant. A successful transport status with an `error` body is a failure.
  - Attaches Provider Error Details to a failure.
- Inputs: credential, authorization code, or token.
- Outputs: verified Provider data, or a failure.
- Ownership boundaries: the only components that call a Provider for authentication and Remote Revoke. Do not read or write the session or Social Accounts.

### C6. SocialAccountService

- Code names: `SocialAccountService`, `SocialAccount`
- Responsibilities:
  - Finds, creates, updates, and deletes Social Accounts.
  - Decides whether tokens are stored.
  - Checks whether a Provider account belongs to another User.
  - Applies the last login method rule.
- Inputs: User, Provider Identity, Social Account, settings.
- Outputs: Social Account, or a refusal.
- Ownership boundaries: the only component that reads and writes Social Accounts.

### C7. RegistrationConsentService

- Code names: `RegistrationConsentContract`, `RegistrationConsentService`
- Responsibilities:
  - Gives the required and optional Terms.
  - Validates that every required Term is accepted.
- Inputs: Term settings, Consent.
- Outputs: Terms, validation result.
- Ownership boundaries: replaceable by the Application. Does not store Consent.

### C8. DefaultNicknameGenerator

- Code names: `NicknameGeneratorContract`, `DefaultNicknameGenerator`
- Responsibilities:
  - Creates a nickname from a Provider Identity. The default is `user_` followed by 8 random characters.
- Inputs: Provider Identity.
- Outputs: nickname.
- Ownership boundaries: replaceable by the Application. Called only by C3.

### C9. SocialLoginController

- Code names: `SocialLoginController`
- Responsibilities:
  - Gives a State or a Nonce and passes the current page to C3.
  - Records the Connect Intent when a State is requested for a connect.
  - Receives the Provider Response and decides between connect and sign-in.
  - Renders SCR-004 when Naver returns the browser.
  - Publishes `SocialLoginFailed`.
- Inputs: Provider Response, State or Nonce request.
- Outputs: a redirect or a structured response.
- Ownership boundaries: owns the Connect Intent. Delegates every other decision to C3.

### C10. SocialRegistrationController

- Code names: `SocialRegistrationController`
- Responsibilities:
  - Shows SCR-002 or gives the Consent Data.
  - Opens the Application's own consent page when one is configured.
  - Receives Consent and asks C3 to complete the sign-up.
- Inputs: Consent.
- Outputs: SCR-002, Consent Data, or a redirect.
- Ownership boundaries: does not create a User.

### C11. SocialLinkController

- Code names: `SocialLinkController`
- Responsibilities:
  - Receives a connect whose credential arrives on the profile page.
  - Receives a disconnect.
- Inputs: the signed-in User, Provider, Provider Response.
- Outputs: a redirect with a message or a structured response.
- Ownership boundaries: available only to a Member. Delegates to C3.

### C12. SocialUserController

- Code names: `SocialUserController`
- Responsibilities:
  - Receives the account deletion request of a Member.
- Inputs: the signed-in User.
- Outputs: a redirect with a message or a structured response.
- Ownership boundaries: exists only when the account deletion endpoint setting is on. Delegates to C3.

### C13. SocialWebhookController

- Code names: `SocialWebhookController`
- Responsibilities:
  - Receives Kakao, Google RISC, Apple, and Naver notifications.
  - Ignores a repeated Kakao, Google, or Naver delivery.
  - Publishes `SocialAccountStatusChanged`.
  - Removes tokens or the Social Account, or has C3 delete the User, as PRODUCT_SPEC.md specifies.
- Inputs: Provider Notification.
- Outputs: a machine-readable response, events.
- Ownership boundaries: owns Delivery Records. Does not change a User or a session itself.

### C14. Default UI

- Code names: components `buttons`, `button`, `one-tap`, `connected-accounts`; views `consent`, `naver-callback`; browser script `social-auth`
- Responsibilities:
  - Renders SCR-001, SCR-002, SCR-003, SCR-004, and SCR-005.
  - Loads Provider browser code and starts authentication in the browser.
  - Sends a credential obtained on the page to C9 or, for a connect, to C11.
- Inputs: Enabled Providers, Terms, Social Accounts, translations.
- Outputs: screens, authentication requests.
- Ownership boundaries: replaceable by the Application. Makes no account decision.

### C15. Headless Client

- Code names: browser scripts `client`, `react`
- Responsibilities:
  - Starts Kakao, Naver, and GitHub sign-in in the browser from the public client settings of C3.
  - Has Google draw its button, and sends the credential to C9 or, for a connect, to C11.
  - Provides a button on top of these functions.
- Inputs: public client settings, Context, destination.
- Outputs: a Provider authentication request.
- Ownership boundaries: needs no package markup. Receives no secret value.

### C16. Notification Verifiers

- Code names: `KakaoAccountStatusWebhookVerifier`, `GoogleRiscWebhookVerifier`, `AppleServerNotificationVerifier`, `NaverDisconnectCallbackVerifier`
- Responsibilities:
  - Kakao and Google: verify signature, issuer, audience, and event structure.
  - Apple: verifies signature, issuer, audience, and event type.
  - Naver: verifies the client ID, the signature, and the time window, then decrypts the user identifier.
- Inputs: raw Provider Notification.
- Outputs: verified event data, or a failure.
- Ownership boundaries: do not change data and do not publish events.

### C17. Messages and Errors

- Code names: `SocialAuthException`, `ProviderError`, `ProviderLabel`, translations
- Responsibilities:
  - Gives translated messages and translated Provider names. An unknown Provider name is shown with its first letter in upper case.
  - Classifies each failure with a `SocialLoginFailed` reason.
  - Keeps the technical cause and the Provider Error Details apart from the message.
  - Removes secret values from Provider Error Details.
- Inputs: failure, Provider, locale.
- Outputs: message, reason, technical cause, Provider Error Details.
- Ownership boundaries: the only component that creates user-facing failure messages.

## Responsibility Boundaries

- Package and Application: the package owns Social Accounts, the sign-in flow, and default screens. The Application owns the User record structure, its own User data, session termination, account protection, and default names.
- C3 and C4: C3 owns rules that apply to every Provider. C4 owns rules of one Provider.
- C4 and C5: C4 reads the session and maps data. C5 calls the Provider.
- C9 and C11: a Provider that returns the browser to the Application connects through C9. Google, whose credential arrives on the profile page, connects through C11. Both use the same connect operation of C3.
- C13 and C16: C16 decides whether a notification is genuine. C13 decides what it changes.

## Data Flow

### Stored data

- Social Account: User, Provider, Provider ID, email, name, nickname, picture, access token, refresh token, token expiry, original response.
- Provider and Provider ID together are unique. User and Provider together are unique.
- User: name, email, and password accept an empty value. Consent times are stored on the User.
- The User name is the mapped Provider name or empty.
- The User nickname is the mapped Provider nickname or the output of C8.

### Sign-in and sign-up

- C14 or C15 requests a State or a Nonce with the current page. C3 stores that page as the Start Page and the Intended Page.
- When access control already stored a requested page, that page is the Intended Page.
- C3 does not store the consent page as the Start Page or the Intended Page, because content rendered on that page also requests a Nonce.
- C4 returns a Provider Identity. C3 searches the Social Account through C6.
- Found: C6 updates the profile and tokens, C3 signs the User in, the session identifier is renewed, and the Intended Page is consumed.
- Not found: C3 checks the email against existing Users, then stores the Pending Registration. No User exists yet.
- Completed Consent: the User and the Social Account are created in one atomic operation, then the User is signed in and the Intended Page is consumed.
- Provider-Managed Consent: C3 compares the values from C4 with every required Term and completes the sign-up without SCR-002. The acceptance times of the Provider are stored.
- With profile storage off, the next sign-in clears a profile that was stored before.

### Apple callback [UNVERIFIED]

- Apple returns the browser with a cross-site form submission that does not carry the session, so the State and Nonce checks cannot succeed.
- The approach is not decided: a popup that posts to C9, or a callback that does not depend on the session.

### Connect

- For Kakao, Naver, GitHub, and Apple, C9 stores the Connect Intent together with the issued State.
- C9 connects only when a User is signed in and the Provider Response carries the State of the Connect Intent for the same Provider. C9 clears the Connect Intent afterwards.
- A later State request replaces the State and the Connect Intent together. A Nonce request changes neither.
- For Google, C14 sends the credential to C11.

### Disconnect

- C6 applies the last login method rule -> C4 attempts the Remote Revoke when an access token is stored -> C6 deletes the Social Account -> C3 publishes the event with the Remote Revoke result.
- Kakao and GitHub refresh the access token first when it is expired or expires within 60 seconds. The refreshed tokens are not stored, because the Social Account is deleted next.

### Account deletion

- C3 deletes every Social Account and the User in one atomic operation. A refusal by the Application restores everything.
- When the deleted User is signed in, C3 ends the session without writing to the deleted User.
- C3 then attempts each Remote Revoke and publishes the event.

### Provider Notification

- C16 verifies -> C13 checks the Delivery Record -> C13 publishes the event -> C13 changes the Social Account through C6.
- The Delivery Record is the notification identifier for Kakao and Google and the signature for Naver. It is kept for 30 days.
- A repeated delivery receives the normal success response.
- A delivery whose handling fails leaves no Delivery Record and receives an error response, so the Provider sends it again.
- After a disconnect at Kakao C3 removes the tokens and deletes the User through the Account deletion, without a Remote Revoke. A refusal by the Application keeps the User and the Social Account.

### Apple notification format [UNVERIFIED]

- C16 expects a signed message in `signedPayload` with an object in `events`. Live notifications have not been observed, and the format can differ.

### External boundaries

- Google: signing keys, browser code, notification delivery.
- Kakao: token, profile, unlink, signing keys, browser code, notification delivery.
- Naver: profile, accepted Terms, token revocation, browser code, disconnect callback.
- Apple: authorization, token, revoke, signing keys, browser code, notification delivery.
- GitHub: authorization, token, token refresh, user, email list, grant deletion.

## Architectural Rules

- AR-01: A Provider Response MUST be checked against the State or Nonce of the session before a code exchange or a sign-in.
- AR-02: A session without the expected State or Nonce MUST reject the Provider Response.
- AR-03: Only C6 MUST read and write Social Accounts.
- AR-04: Only C3 MUST create or delete a User.
- AR-05: Only C5 MUST call a Provider for authentication and Remote Revoke.
- AR-06: A page address MUST be stored only when it is a path on the Application's host. An address with a backslash or a control character MUST be refused.
- AR-07: Secret values MUST be removed from the original response before it enters a Provider Identity.
- AR-08: The GitHub original response MUST keep only `id`, `login`, `name`, `avatar_url`, `html_url`, `type`, and `created_at`, and a GitHub name mapping MUST use one of these fields.
- AR-09: Provider Error Details MUST contain only the transport status, error, error code, and description, each of the last three limited to 500 characters, with secret values replaced by `[redacted]`.
- AR-10: A Provider Notification MUST be verified before its delivery is recorded, its event is published, or data is changed.
- AR-11: A Naver disconnect callback MUST be refused when its time differs by more than 5 minutes from the Application's clock.
- AR-12: Stored tokens MUST be encrypted.
- AR-13: Remote Revoke MUST NOT be enabled while token storage is off.
- AR-14: Every user-facing message MUST come from C17 or from the translations of C14.
- AR-15: C9, C10, C11, and C12 MUST delegate account decisions to C3.

## Failure Boundaries

- Provider call fails: C5 reports a failure with Provider Error Details. No User or Social Account changes.
- Sign-in or sign-up callback fails: C9 publishes `SocialLoginFailed` once and opens the failure destination or the Start Page.
- Failure reasons:
  - Email belongs to an existing User -> `existing_email_unlinked`.
  - Verification, State, or Nonce fails -> `invalid_credential`.
  - Provider-Managed Consent is incomplete or unavailable -> `consent_rejected`.
  - Every other failure -> `provider_error`.
- Connect fails: C9 or C11 opens the connect destination with a message. `SocialLoginFailed` is not published.
- A connect whose State was replaced: the State check fails. It does not become a sign-in.
- Required Consent is missing: the Pending Registration remains and the consent page is opened again.
- The Provider account or the email was registered by another request during sign-up: the Pending Registration is cleared and the failure destination is opened with the matching message.
- Remote Revoke or token refresh fails: the local deletion is not affected and the result is reported as not revoked.
- Account deletion is refused: the atomic operation is reverted and no Remote Revoke is attempted.
- Notification verification fails: an error response is returned and nothing changes.
- Invalid setting combination: C1 stops the start of the Application with a configuration error.

## Non-Goals

- A shared base flow for Providers that exchange an authorization code.
- A component that merges Users.
- A component that ends sessions or protects accounts after a Provider Notification.
- Storage of refreshed tokens during a disconnect.

## Architectural Invariants

- No User exists for a sign-up before its Consent is complete.
- A User and its first Social Account are created together or not at all.
- One Provider account belongs to at most one User.
- One User has at most one Social Account per Provider.
- A connect never signs in another User and never creates a User.
- A sign-in never becomes a connect.
- An email match never creates a Social Account.
- A Provider Notification never changes a User.
- A failure message never contains a technical cause or a secret value.

## Resolved Decisions

- RD-01: Two connect paths exist. Decided: each Provider connects the way its sign-in returns. Reason: the Google credential arrives on the page, and the other Providers return the browser.
- RD-02: A connect and a sign-in share one callback. Decided: the Connect Intent is bound to one State value. Reason: another tab or button replaces a session-wide marker and changes the meaning of the callback.
- RD-03: The order of deletion and Remote Revoke differs. Decided: disconnect revokes first, account deletion revokes last. Reason: a refused account deletion leaves the Provider connections unchanged.
- RD-04: The GitHub original response is large. Decided: keep seven fields. Reason: the Pending Registration exceeds the size limit of a session kept in the browser.
- RD-05: The Google RISC reaction is open. Decided: publish the event only. Reason: PRODUCT_SPEC.md assigns session termination and account protection to the Application.
- RD-06: The use of the Provider nickname differs by Provider. Decided: a setting per Provider, on for Naver only. Reason: PRODUCT_SPEC.md FR-066.
