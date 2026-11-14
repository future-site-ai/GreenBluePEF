# Security Policy

Thank you for helping keep GreenBluePEF and its users safe.

## Supported versions

Security fixes are made for the **latest version on the `main` branch** only. Please update before reporting.

| Version | Supported |
|---|---|
| Latest `main` | ✅ |
| Older commits and forks | ❌ |

## Reporting a vulnerability

**Please do not open a public issue, discussion or pull request for security problems.**

Report privately in one of these ways:

1. **Preferred:** GitHub's [private vulnerability reporting](https://github.com/future-site-ai/greenbluepef/security/advisories/new) (the **Security** tab → **Report a vulnerability**).
2. Email **contact@futuresite.it** with the subject `[SECURITY] GreenBluePEF`.

Please include:

- A description of the problem and its impact
- Steps to reproduce, or a proof of concept
- The affected version or commit, and your setup (Docker or local)

## What to expect

- We confirm we received your report within **5 working days**.
- We tell you whether we accept it and how we plan to fix it.
- When the fix is released, we credit you in the release notes (unless you prefer not to be named).

## Running your own instance safely

- Set a long random `APP_SECRET` and strong database passwords in `.env.docker` or `.env.local`. Never use the defaults in production.
- Set `GREENBLUEPEF_SEED_DEMO=0` on a real instance: the demo accounts have a public password.
- Use HTTPS in front of the app (reverse proxy) and a real SMTP server for `MAILER_DSN`.
- Set `REGISTRATION_ENABLED=false` if only invited users should have accounts.
- Error logs (`log_transaction` table) can contain IP addresses: delete old rows regularly.
