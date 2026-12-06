# Secure File Vault

A private file vault built with Laravel 13 and PHP 8.3. Files live on a private disk, every read and download goes through a policy, share links expire and can carry a download limit and a passphrase, and every access attempt, allowed or denied, is logged.

## What it does

- **Private storage.** Uploads go to `storage/app/vault`, a disk with no URL and no public route. Stored names are random ULIDs, the user's file name is metadata only. A SHA-256 is kept per file.
- **Folders.** Nested folders per owner. Only an empty folder can be deleted.
- **Per-file permissions.** The owner and admins always have access. Others get a grant by user or by role, at `view` or `download` level (download includes view). The highest matching level wins. Enforced by `VaultFilePolicy` on the file page, the download and every management action.
- **Expiring share links.** Each link has an expiry, an optional download limit, an optional passphrase and an optional label. The URL carries a 48 character random token. Only its SHA-256 is stored, and the passphrase is stored as a bcrypt hash. The token is shown once at creation. Owners can revoke a link at any time.
- **Clean failures.** An unknown token is a 404. A revoked, expired or used-up link is a 410 with a themed page. Nothing leaks about the file.
- **Concurrency.** A download is claimed with one conditional `UPDATE ... WHERE download_count < max_downloads AND not revoked AND not expired`, so two requests cannot both take the last slot.
- **Passphrase guessing** is rate limited per link and IP (5 tries, then 429). Unlocking one link never unlocks another.
- **Access log.** Who (user or anonymous link), what (`view`, `download`, `unlock`), when, IP, user agent, which link, allowed or denied, and why (`policy`, `expired`, `revoked`, `exhausted`, `wrong_passphrase`, `passphrase_required`, `throttled`, `unknown_link`). Denied attempts are recorded too. Log rows survive deleting the file and keep its name.
- **Activity page** per file for the owner, with allowed and denied filters and totals.

## Run it

```bash
composer setup        # install, .env, key, sqlite file, migrate and seed
composer dev          # php artisan serve --port=8010
composer test         # php artisan test
```

Demo accounts (password `password`): `admin@vault.test`, `alice@vault.test` (editor, owns the demo files), `bob@vault.test`, `carol@vault.test` (viewers).

The stylesheet is a hand-written, already built file at `public/css/app.css`. There is no Node build step and no CDN CSS.

## Layout

| Path | Role |
|---|---|
| `app/Policies/VaultFilePolicy.php` | view, download, manage, delete rules |
| `app/Services/VaultStorage.php` | the only code that touches the private disk |
| `app/Services/FileAccess.php` | runs the policy for a signed-in user and logs the outcome |
| `app/Services/ShareLinkService.php` | token lookup, passphrase check, atomic download claim |
| `app/Services/AccessLogger.php` | writes access log rows |
| `app/Actions/*` | upload, delete, sync permissions, create and revoke links |
| `config/vault.php` | disk, upload size, blocked extensions, link limits, roles |

## Tests

61 tests cover owner versus stranger, user and role grants, view versus download levels, expired, revoked and exhausted links, the download limit, the single last slot claim, wrong then right passphrase, throttling, denied access logging, the activity page, and that a guessed URL cannot reach the private disk. Unit tests pin the link status order (revoked, then expired, then used up) and the filename scrubbing that keeps the original name from carrying a path or a line break.

## Honest limits

- Files are stored unencrypted on disk. Use an encrypted volume or an encrypted disk driver for sensitive data.
- No antivirus scanning. Executable extensions are refused, downloads are sent as attachments with `nosniff`.
- The concurrency guarantee comes from a single atomic SQL statement. It holds on MySQL and sqlite, and the test exercises it with two stale models rather than two OS processes.

Abdallah Elhasany | عبدالله الحسني
