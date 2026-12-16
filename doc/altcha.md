# Self-hosted ALTCHA integration

Development branch only. PHP backend component uses official altcha-org/altcha 2.5.0 (MIT, PHP >=8.1), verified upstream API at https://github.com/altcha-org/altcha-lib-php/tree/v2.5.0. No external runtime service. Composer package installed outside htdocs. No vendored code or secrets committed. Generate and review composer.lock before release.

ChallengeService issues a signed PBKDF2 challenge with five-minute expiry, stores its signature in caller-owned session state, and consumes state on successful verification. Caller must hold the session lock until persistence; concurrency behaviour not yet tested. Cost and counter are preliminary settings, not measured browser performance. CI smoke tests use actual official PHP library and test malformed, expired, wrong-session and replayed payloads. CI results pending.

Next: select and pin compatible official v2 widget, locally serve assets with licence notices; integrate CodeIgniter session locking and challenge endpoint, fail-closed configuration, ordinary/encrypted/reply forms and validation without changing API contracts. Test challenge tampering, concurrency, submission handling, browser usability, accessibility, mobile performance and existing spam controls. No production changes. No completed browser integration or release claimed.

## Build checkpoint — 16 December 2026
Verified Actions run 49889553526 at 7c45c0a0b389ea5328412a46e94e8e187980518d succeeded for PHP 8.4/8.5 smoke, integrated PHP/JS syntax and widget asset packaging/audit. Browser widget is 3.9.0 (MIT), not v2; source https://github.com/altcha-org/altcha/tree/v3.9.0. Config opt-in, Bootstrap 5 form and encrypted POST payload wired; actual browser and concurrency acceptance remain unverified. Generated locks not yet committed. Deployment wrapper must install PHP dependency outside document root and package local widget. No production mutation. This supersedes earlier pending CI status above.
