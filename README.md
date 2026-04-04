# Nextcloud preview: Affinity (.af, .afphoto, .afdesign, .afpub)

**Repository:** [github.com/udoschmitz/nextcloud-preview-affinity](https://github.com/udoschmitz/nextcloud-preview-affinity)

Generates thumbnails in Nextcloud for **Affinity** documents by extracting the **embedded PNG** that Affinity stores when **”Save thumbnails with documents”** is enabled.

Supports **Affinity 2** (`.afphoto`, `.afdesign`, `.afpub`) and **Affinity 3** (`.af`, unified format).

- **License:** [AGPL-3.0](LICENSE) (same as Nextcloud core integration path used here)
- **Credit:** approach inspired by [uechi.io – Affinity thumbnail](https://uechi.io/blog/affinity-thumbnail/)

## Requirements

1. In Affinity: **Edit → Settings → General → Save thumbnails with documents** (on).
2. Re-save documents after enabling, so the thumbnail is embedded.
3. Nextcloud **Docker** image build (or equivalent) where you can run a small patch during `docker build`.

## What this repo contains

| File | Purpose |
|------|---------|
| `Affinity.php` | Core preview provider (`OC\Preview\Affinity`) |
| `patch_preview_manager_affinity.php` | Registers the provider in `lib/private/PreviewManager.php` (idempotent) |
| `mimetypemapping.json` | Snippet to merge into Nextcloud `config/mimetypemapping.json` (covers `.af`, `.afphoto`, `.afdesign`, `.afpub`) |
| `Dockerfile.example` | Minimal image extension |
| `docs/PREVIEW_AFFINITY.md` | Full technical reference (install, `config.php`, troubleshooting) |
| `AGENTS.md` | Short orientation for AI / maintainers (Cursor) |

## Important caveat

Nextcloud does not offer a stable public API to register **core** preview providers without touching `PreviewManager.php`. This project patches that file **at image build time** in `/usr/src/nextcloud`, which is the same pattern many custom Docker layers use. After a **major** Nextcloud upgrade, re-check that the anchor line in `PreviewManager.php` still matches (Krita provider registration).

## Installation (Docker)

1. Copy this folder into your build context (or submodule).
2. Use `Dockerfile.example` as a starting point, or add equivalent lines to your existing `Dockerfile`.
3. Merge `mimetypemapping.json` into your live `config/mimetypemapping.json` (bind-mounted `config/`). If the file does not exist yet, you can start with this snippet as the whole file.
4. Rebuild and recreate the app container:

   ```bash
   docker compose build --pull app
   docker compose up -d
   ```

5. Refresh MIME types and regenerate previews (as `www-data`, user id often `33`):

   ```bash
   docker exec -u 33 nextcloud-app-1 php occ maintenance:mimetype:update-js
   docker exec -u 33 nextcloud-app-1 php occ maintenance:mimetype:update-db --repair-filecache
   docker exec -u 33 nextcloud-app-1 php occ files:scan --all
   ```

   Then run your usual preview generation (`preview:pre-generate` / `preview:generate-all`) as needed.

## `config.php`: preview provider whitelist

If you use **`enabledPreviewProviders`** (explicit allow-list of preview classes), add exactly:

```php
'OC\\Preview\\Affinity',
```

If this entry is missing, thumbnails will not generate even though `PreviewManager.php` was patched. See `docs/PREVIEW_AFFINITY.md` for details and other troubleshooting.

## Non-Docker installs

You would need to:

1. Place `Affinity.php` under `lib/private/Preview/` in your Nextcloud tree.
2. Run `patch_preview_manager_affinity.php` once against that tree (adjust `$target` in the script if paths differ), **or** manually add the `registerCoreProvider` line next to the Krita line.
3. Update `config/mimetypemapping.json` and run the `occ` steps above.

## Troubleshooting

- **No preview:** file likely has no embedded PNG → enable Affinity thumbnails and re-save.
- **Wrong MIME for `.af`:** ensure `mimetypemapping.json` is merged (includes the `af` entry) and `occ maintenance:mimetype:*` was run.
- **Upgrade broke patch:** regenerate patch anchor from your new `PreviewManager.php` or open an issue with the NC version.

## Contributing

Issues and PRs welcome. Please keep licensing compatible with **AGPL-3.0**.
