# Affinity previews in Nextcloud (technical reference)

**Formats:** `.afphoto`, `.afdesign`, `.afpub`  
**Upstream repo:** [github.com/udoschmitz/nextcloud-preview-affinity](https://github.com/udoschmitz/nextcloud-preview-affinity)

## Behaviour in production

With **Save thumbnails with documents** enabled in Affinity and documents re-saved after enabling, previews in Nextcloud are **reliable** in practice: the file contains an embedded PNG the provider can decode.

## Requirement in Affinity

- **Edit → Settings → General → Save thumbnails with documents** (on).
- Only files saved **after** enabling contain the thumbnail payload.

## How it works

- **Provider class:** `OC\Preview\Affinity` in `Affinity.php`.
- **MIME types:**
  - `application/x-affinity-photo`
  - `application/x-affinity-design`
  - `application/x-affinity-publisher`
- **Mapping:** merge `mimetypemapping.json` from this repo into Nextcloud `config/mimetypemapping.json`.
- **Registration:** Nextcloud core does not expose a supported API for extra **core** preview providers. This project patches `lib/private/PreviewManager.php` at **image build time** (see `patch_preview_manager_affinity.php`), inserting `registerCoreProvider` immediately after the existing **Krita** registration (same pattern as many custom Docker layers).

## `config.php`: preview provider whitelist

If `enabledPreviewProviders` is set (recommended in some setups), you **must** include the exact class name:

```php
'OC\\Preview\\Affinity',
```

Without this entry, the Affinity provider is registered in code but **never selected** for generation.

Other common gotcha: for WebP, the class must be `OC\Preview\WebP`, not `WEBP`.

## Docker install (summary)

1. Copy `Affinity.php` to `/usr/src/nextcloud/lib/private/Preview/Affinity.php` during build.
2. Run `patch_preview_manager_affinity.php` against `/usr/src/nextcloud` (see `Dockerfile.example`).
3. Merge `mimetypemapping.json` into live `config/` (bind mount).
4. Rebuild/recreate the app container.

## `occ` after MIME changes

Run as `www-data` (UID often `33`):

```bash
docker exec -u 33 nextcloud-app-1 php occ maintenance:mimetype:update-js
docker exec -u 33 nextcloud-app-1 php occ maintenance:mimetype:update-db --repair-filecache
docker exec -u 33 nextcloud-app-1 php occ files:scan --all
```

Then run your usual preview jobs (`preview:pre-generate`, `preview:generate-all`, or `preview:generate <fileid>`).

## Troubleshooting

| Symptom | Likely cause |
|--------|----------------|
| No preview | Thumbnails disabled in Affinity or file never re-saved. |
| No preview, patch OK | `enabledPreviewProviders` missing `OC\Preview\Affinity`. |
| Wrong MIME | Mapping not merged or `occ maintenance:mimetype:*` not run. |
| Patch fails after NC upgrade | Krita anchor line changed; update `patch_preview_manager_affinity.php`. |

## Related monorepo

A sibling checkout may exist as **`Apple-Freiheit`** (`server-config/nextcloud/`) with the same `Affinity.php` idea plus **other** providers (Blender, Clip Studio) and a **combined** `patch_preview_manager.php`. This repository is **Affinity-only** and is intended to be self-contained for GitHub and for Cursor when opened alone.

## Credits

Approach inspired by [uechi.io – Affinity thumbnail](https://uechi.io/blog/affinity-thumbnail/).
