# Living Foresight 2.0: deployment

Nothing in this branch has been deployed. These are the steps for the owner.

## Requirements

- PHP 8.1 or newer with `pdo_sqlite`, `curl`, `mbstring` and `json`.
- Shared hosting is enough. There are no background workers: analysis runs one stage per request.
- A writable private storage folder **outside** the web root, the same as in 1.8.

## Fresh install

1. Build the package from the commit you want, without development files:
   ```powershell
   git -c core.autocrlf=false archive --format=zip -o open-world-2.0.zip HEAD:deploy/world
   ```
   The archive contains only tracked files under `deploy/world`. It excludes `config.php`, databases, tests,
   research data and reports.
2. Upload and extract the archive into the web folder.
3. Rename `config-start.php` to `config.php`, then set:
   - a unique password of at least 16 characters;
   - `storage`: an absolute private path outside `public_html`.
4. Open the site, sign in, and in **Settings** connect AvalAI or Gemini.
5. Optional: call `foresight_settings` (admin) to set the daily call budget (default 30) and the default mode.

## Upgrade from 1.8 / 1.9

1. Back up the storage folder (SQLite file) and `config.php`.
2. Upload the new files over the old ones. **Do not overwrite `config.php` or the storage folder.**
3. On first use, `lfMigrate()` creates the `lf_*` tables. Existing tables and data are not changed.
4. Sign in. The landing page is now «آینده‌نگاری». The earlier tools remain under «جهان‌ها».
5. To roll back, re-upload the previous files. The extra tables are ignored by older code.

## Cost controls

- A hard daily call budget (`lf_daily_calls`) is checked before every model call.
- Each job has a hard cap of its stage count plus 2 retries.
- Guests cannot use paid tools unless the admin enables guest AI (the existing switch).
- Monitoring never calls a model by itself. There is no cron requirement; a paid refresh needs an explicit request.
- `lf_calls` records every model call (stage, provider, model, size, duration, success).

## Security checklist

- [ ] `config.php` is not web-readable and is not in the archive.
- [ ] Storage is outside the web root.
- [ ] HTTPS is enabled.
- [ ] The MCP bearer token is rotated after testing.
- [ ] Adapter endpoints (`lf_adapter_*`) are configured only for sources you are authorised to query. The bundled
      adapters for Data Scout, AtlasCore and DashNews are **unverified**, because their endpoints and formats are
      unknown. They stay disabled until configured and tested.
