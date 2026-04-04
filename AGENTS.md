# Notes for AI assistants and maintainers

## Purpose

Nextcloud previews for **Affinity** files by reading an **embedded PNG** when **Save thumbnails with documents** is enabled in Affinity.

- **Affinity 2:** `.afphoto`, `.afdesign`, `.afpub` → MIME `application/x-affinity-{photo,design,publisher}`
- **Affinity 3:** `.af` (unified format) → MIME `application/x-affinity`

## File map

| File | Role |
|------|------|
| `Affinity.php` | `OC\Preview\Affinity` – extracts PNG from the binary format (see [uechi.io – Affinity thumbnail](https://uechi.io/blog/affinity-thumbnail/)). |
| `patch_preview_manager_affinity.php` | Inserts `registerCoreProvider(Preview\Affinity::class, …)` into **`PreviewManager.php`** immediately **after** the **Krita** line. Usually run at **Docker build** time against `/usr/src/nextcloud`. **Idempotent.** |
| `mimetypemapping.json` | Merge into Nextcloud `config/mimetypemapping.json`. |
| `Dockerfile.example` | Minimal build: copy `Affinity.php`, run patch. |
| `docs/PREVIEW_AFFINITY.md` | Full install/ops reference (readable without any other repo). |

## Common pitfalls

1. **`enabledPreviewProviders`** in `config/config.php`: if admins **whitelist** preview providers, **`OC\Preview\Affinity`** must be listed or the provider is never invoked (no obvious patch error).
2. **MIME / filecache:** after mapping changes run `occ maintenance:mimetype:update-js`, `…:update-db --repair-filecache`, and optionally `files:scan`.
3. **Nextcloud upgrade:** if the **Krita** `registerCoreProvider` line in `PreviewManager.php` moves or changes, the patch fails → update the anchor in `patch_preview_manager_affinity.php`.
4. **Dual maintenance:** the **Apple-Freiheit** monorepo may keep a copy under `server-config/nextcloud/` plus a **combined** patch (Blender, Clip Studio, …). Keep **algorithm** changes to `Affinity.php` in sync when maintaining both places. This repo is **Affinity-only**.

## Not in this repo

Server-specific runbooks, Hetzner paths, Blender/Clip Studio docs — those live only in the **Apple-Freiheit** workspace, if present.

For tasks scoped to **this repo only**, read **`README.md`**, **`docs/PREVIEW_AFFINITY.md`**, and this file.
