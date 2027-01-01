# Release Notes

## v1.6.0 - 2027-01-01

### What's Changed

* test: show received webhook notifications in the workbench by [@replworks-bot](https://github.com/replworks-bot) in https://github.com/cable8mm/laravel-social-auth/pull/55
* feat: offer the google button to react pages by [@replworks-bot](https://github.com/replworks-bot) in https://github.com/cable8mm/laravel-social-auth/pull/56

**Full Changelog**: https://github.com/cable8mm/laravel-social-auth/compare/v1.5.0...v1.6.0

## v1.5.0 - 2027-01-01

### What's Changed

* feat: delete the user after a disconnect at kakao by [@replworks-bot](https://github.com/replworks-bot) in https://github.com/cable8mm/laravel-social-auth/pull/54

**Full Changelog**: https://github.com/cable8mm/laravel-social-auth/compare/v1.4.1...v1.5.0

## v1.4.1 - 2027-01-01

### What's Changed

* fix: let a sign-up without an email work without email_verified_at by [@replworks-bot](https://github.com/replworks-bot) in https://github.com/cable8mm/laravel-social-auth/pull/53

**Full Changelog**: https://github.com/cable8mm/laravel-social-auth/compare/v1.4.0...v1.4.1

## v1.4.0 - 2027-01-01

### What's Changed

* build(deps-dev): bump vite from 8.3.4 to 8.4.4 in /workbench by [@dependabot](https://github.com/dependabot)\[bot\] in https://github.com/cable8mm/laravel-social-auth/pull/49
* feat: support application-owned UI and account deletion by [@replworks-bot](https://github.com/replworks-bot) in https://github.com/cable8mm/laravel-social-auth/pull/50
* docs: restructure spec documents to the repl format by [@replworks-bot](https://github.com/replworks-bot) in https://github.com/cable8mm/laravel-social-auth/pull/51
* docs: list the sites that use the package by [@replworks-bot](https://github.com/replworks-bot) in https://github.com/cable8mm/laravel-social-auth/pull/52

**Full Changelog**: https://github.com/cable8mm/laravel-social-auth/compare/v1.3.1...v1.4.0

## v1.3.1 - 2026-11-11

### What's Changed

* docs: update workbench image by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/46
* chore: stop tracking the workbench/storage symlink by [@replworks-bot](https://github.com/replworks-bot) in https://github.com/cable8mm/laravel-social-auth/pull/47
* chore: export-ignore the workbench directory from dist archives by [@replworks-bot](https://github.com/replworks-bot) in https://github.com/cable8mm/laravel-social-auth/pull/48

**Full Changelog**: https://github.com/cable8mm/laravel-social-auth/compare/v1.3.0...v1.3.1

## v1.3.0 - 2026-10-21

### What's Changed

* chore(docs): reorganize project docs into .replworks and rename FRAMEWORK.md to TECH_STACK.md by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/37
* feat: add GitHub login (GitHub App) by [@replworks-bot](https://github.com/replworks-bot) in https://github.com/cable8mm/laravel-social-auth/pull/38
* fix: keep the sign-up start page as the post-consent redirect by [@replworks-bot](https://github.com/replworks-bot) in https://github.com/cable8mm/laravel-social-auth/pull/39
* chore(docs): add 2026-10-22 code review findings to TASKS.md by [@replworks-bot](https://github.com/replworks-bot) in https://github.com/cable8mm/laravel-social-auth/pull/40
* fix: close the review's Fix items (nonce, Kakao unlink, consent, webhooks) by [@replworks-bot](https://github.com/replworks-bot) in https://github.com/cable8mm/laravel-social-auth/pull/41
* chore: apply the owner's docs-vs-code decisions from the code review by [@replworks-bot](https://github.com/replworks-bot) in https://github.com/cable8mm/laravel-social-auth/pull/42
* chore: clean up unused code and config from the code review by [@replworks-bot](https://github.com/replworks-bot) in https://github.com/cable8mm/laravel-social-auth/pull/43
* fix: bind connect intent to the issued state instead of a global key by [@replworks-bot](https://github.com/replworks-bot) in https://github.com/cable8mm/laravel-social-auth/pull/44
* fix: follow Naver's login dev guide for disconnect callbacks and revoke by [@replworks-bot](https://github.com/replworks-bot) in https://github.com/cable8mm/laravel-social-auth/pull/45

### New Contributors

* [@replworks-bot](https://github.com/replworks-bot) made their first contribution in https://github.com/cable8mm/laravel-social-auth/pull/38

**Full Changelog**: https://github.com/cable8mm/laravel-social-auth/compare/v1.2.1...v1.3.0

## v1.2.1 - 2026-10-21

### What's Changed

* build(deps-dev): bump vite from 8.3.0 to 8.3.4 in /workbench by [@dependabot](https://github.com/dependabot)\[bot\] in https://github.com/cable8mm/laravel-social-auth/pull/36

### New Contributors

* [@dependabot](https://github.com/dependabot)\[bot\] made their first contribution in https://github.com/cable8mm/laravel-social-auth/pull/36

**Full Changelog**: https://github.com/cable8mm/laravel-social-auth/compare/v1.2.0...v1.2.1

## v1.2.0 - 2026-10-15

### What's Changed

* feat: make user-facing messages and views translatable (en, ko) by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/35

**Full Changelog**: https://github.com/cable8mm/laravel-social-auth/compare/v1.1.1...v1.2.0

## v1.1.1 - 2026-10-15

### What's Changed

* fix: keep redacted provider error details on verifier failures by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/34

**Full Changelog**: https://github.com/cable8mm/laravel-social-auth/compare/v1.1.0...v1.1.1

## v1.1.0 - 2026-10-15

### What's Changed

* feat: add SocialLoginFailed event for login/registration failures by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/33

**Full Changelog**: https://github.com/cable8mm/laravel-social-auth/compare/v1.0.0...v1.1.0

## v1.0.0 - 2026-09-21

### What's Changed

* fix: add missing PHP extensions to composer.json requirements by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/32

**Full Changelog**: https://github.com/cable8mm/laravel-social-auth/compare/v0.6.0...v1.0.0

## v0.6.0 - 2026-09-16

### What's Changed

* fix: update README for consistency in import statements and add Laravel version badge by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/29
* feat: implement consent checkbox functionality and update consent view styles by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/30
* feat: implement Naver Login Plus consent management and update related configurations by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/31

**Full Changelog**: https://github.com/cable8mm/laravel-social-auth/compare/v0.5.6...v0.6.0

## v0.5.6 - 2026-09-16

### What's Changed

* feat: implement email conflict handling by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/28

**Full Changelog**: https://github.com/cable8mm/laravel-social-auth/compare/v0.5.5...v0.5.6

## v0.5.5 - 2026-09-15

### What's Changed

* feat: add original link to consent terms in consent page by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/25
* feat: update naver callback page content by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/26
* feat: enhance Google button rendering and styling based on context by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/27

**Full Changelog**: https://github.com/cable8mm/laravel-social-auth/compare/v0.5.4...v0.5.5

## v0.5.4 - 2026-09-15

### What's Changed

* feat: implement login, registration, and profile management features by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/22
* feat: add consent tracking for terms and policies in user registration by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/24

**Full Changelog**: https://github.com/cable8mm/laravel-social-auth/compare/v0.5.3...v0.5.4

## v0.5.3 - 2026-09-15

### What's Changed

* feat: implement account connection for authenticated users and update related configurations by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/21

**Full Changelog**: https://github.com/cable8mm/laravel-social-auth/compare/v0.5.2...v0.5.3

## v0.5.2 - 2026-09-15

### What's Changed

* feat: persist email_verified_at securely in user creation by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/20

**Full Changelog**: https://github.com/cable8mm/laravel-social-auth/compare/v0.5.1...v0.5.2

## v0.5.1 - 2026-09-14

### What's Changed

* feat: integrate Tailwind CSS into the project by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/19

**Full Changelog**: https://github.com/cable8mm/laravel-social-auth/compare/v0.5.0...v0.5.1

## v0.5.0 - 2026-09-14

### What's Changed

* feat: update README to explain why not using the socialite package by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/16
* feat: add Naver login support and update button styles for social authentication by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/17
* feat: implement sns account status callback by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/18

**Full Changelog**: https://github.com/cable8mm/laravel-social-auth/compare/v0.4.0...v0.5.0

## v0.4.0 - 2026-09-14

### What's Changed

* feat: enhance social authentication flow with intended URL handling and configuration updates by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/14
* feat: add Sign in with Apple support by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/15

**Full Changelog**: https://github.com/cable8mm/laravel-social-auth/compare/v0.3.0...v0.4.0

## v0.3.0 - 2026-09-14

### What's Changed

* feat(workbench): integrate Vite for asset management by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/13

**Full Changelog**: https://github.com/cable8mm/laravel-social-auth/compare/v0.2.1...v0.3.0

## v0.2.1 - 2026-09-14

### What's Changed

* style: enhance consent page ui by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/11
* feat: add MIT License to the project by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/12

**Full Changelog**: https://github.com/cable8mm/laravel-social-auth/compare/v0.2.0...v0.2.1

## v0.2.0 - 2026-09-14

### What's Changed

* style: update social button styles for Naver and add margin to layout by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/9
* feat: add Google One Tap support for guest users and update related documentation by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/10

**Full Changelog**: https://github.com/cable8mm/laravel-social-auth/compare/v0.1.2...v0.2.0

## v0.1.2 - 2026-09-14

### What's Changed

* feat: add InstallCommand for configuration and migration publishing by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/8

**Full Changelog**: https://github.com/cable8mm/laravel-social-auth/compare/v0.1.1...v0.1.2

## v0.1.1 - 2026-09-14

### What's Changed

* feat: implement social authentication features with Google, Kakao, and Naver providers by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/7

**Full Changelog**: https://github.com/cable8mm/laravel-social-auth/compare/v0.1.0...v0.1.1

## v0.1.0 - 2026-09-13

### What's Changed

* feat: add Laravel Dusk support and browser testing for social authentication by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/1
* feat: add GitHub workflows for code style, testing, and changelog updates by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/2
* feat: update README and TASKS for nullable user credentials; add migration and test for email/password fields by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/3
* feat: make remaining tasks done by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/4
* feat: add default styling for Kakao button and social buttons dimensions by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/5
* feat: update firebase/php-jwt dependency to version 7.0 by [@cable8mm](https://github.com/cable8mm) in https://github.com/cable8mm/laravel-social-auth/pull/6

### New Contributors

* [@cable8mm](https://github.com/cable8mm) made their first contribution in https://github.com/cable8mm/laravel-social-auth/pull/1

**Full Changelog**: https://github.com/cable8mm/laravel-social-auth/commits/v0.1.0
