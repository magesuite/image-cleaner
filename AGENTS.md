# MageSuite_ImageCleaner

## Overview

- Module: `MageSuite_ImageCleaner`
- Namespace: `MageSuite\ImageCleaner`
- Package: `creativestyle/magesuite-image-cleaner`
- GitLab repo: `magesuite/image-cleaner`
- Project: reusable MageSuite module (MGS-5844, installed with the MageSuite core package)
- Depends on:
  - `Magento_Catalog`: media gallery tables, product image attributes
- Admin config: MageSuite tab, section `image_cleaner` (group `cron`, default scope only)
- ACL: `MageSuite_ImageCleaner::config_image_cleaner`
- Config reader: `Helper/Configuration.php`

## Summary

Frees disk space by deleting files in `pub/media/catalog/product` that no product references any more, either through the media gallery or a product image attribute, together with their resized copies (`catalog/product/cache`, lazy-resize `catalog/product/thumbnail`) and image optimizer copies (`pio_cache`). It runs from the CLI command `cs:product-images:cleanup` (with `--dry-run`) or from an optional cron with a per-run file limit.

## Features

### 1. Unreferenced product image cleanup (MGS-5844)

- Why: orphaned product images use disk space; images still used by any product must stay
- Entry: `Service/ProductImageCleaner.php::cleanup($isDryRun, $fileCallback, $fileLimit)`, result `Model/Data/CleanupResult.php`
- DB: reads `catalog_product_entity_media_gallery` joined with `..._media_gallery_value_to_entity`, and the backend tables of image attributes (`Model/ResourceModel/ImageReference.php`)
- Logic:
  - candidates (`Model/ProductImageFileProvider.php`): files under one-character dispersion directories of `catalog/product` (`/c/l/...`), older than `minimumFileAge` (86400 s in `etc/di.xml`); hidden files, root files and other directories (`cache`, `placeholder`, `thumbnail`, symlinked dirs) are skipped
  - checked in batches of 1000 with one UNION query; matched with and without leading `/` and case-insensitively
  - referenced = bound to any product in the gallery, or the value of an attribute with `frontend_input = media_image` or listed in the `attributeCodes` DI argument (`image`, `small_image`, `thumbnail`, `swatch_image`); static attributes are queried from their entity column
  - after the originals, derived files are removed when their original was removed in this run or no longer exists
- Gotchas:
  - a gallery row not bound to any entity counts as unreferenced; images used only outside product data (CMS, content constructor, other modules pointing to `catalog/product`) are deleted — add such attributes to `attributeCodes`
  - the minimum age protects images uploaded but not yet saved to a product
  - dry run still counts files and calls the callback

### 2. Derived file mapping

- Entry: `Model/AbstractDerivedImageFileProvider.php`; `Model/ResizedImageFileProvider.php` (dirs `catalog/product/thumbnail`, `catalog/product/cache`), `Model/OptimizedImageFileProvider.php` (dir `pio_cache`); directories set in `etc/di.xml`
- Logic:
  - resized: last three path segments `x/y/file` mapped to `/x/y/file`, query suffix like `?___store=en` cut off
  - optimized: `/x/y/<image>_<hex hash>.<ext>` mapped to `/x/y/<image>`
- Gotchas:
  - `pio_cache` is produced by an external image optimizer, not by a creativestyle package; `catalog/product/thumbnail` comes from `magesuite-lazy-resize`
  - missing directories are skipped silently

### 3. CLI command

- Entry: `Console/Command/CleanupProductImages.php`, `cs:product-images:cleanup [--dry-run]`, registered in `CommandList` (`etc/di.xml`, global); cleaner created through its factory inside `execute()`
- Logic:
  - prints every file and a summary (images, files, MB); exit code 1 when any file could not be deleted (errors logged)
  - no file limit

### 4. Cron with file limit (MGS-5844)

- Entry: `Cron/CleanupProductImages.php`, job `cleanup_product_images` (`etc/crontab.xml`, group `default`)
- Config: `image_cleaner/cron/enabled` default `0`, `cron_expr` `0 3 * * *`, `file_limit` `10000`
- Logic:
  - stops when deleted + failed files reach the limit; logs a summary at info level
- Gotchas:
  - when the limit is hit during the originals, the derived files of those images are removed by later runs through the "original no longer exists" check

## Known inaccuracies

- `README.md` contains only a truncated Confluence URL and a heading
- no `etc/changelog.xml`

## Tests

- `Test/Integration/`: file providers (age, dispersion, symlinks, hash pattern), `ImageReference` (gallery, deleted product, attribute, configured and static attribute, Adobe Commerce link field), cleaner (related files, dry run, file limit across runs), cron (disabled, file limit)
- `vendor/bin/phing tests:integration -Dfolder=vendor/creativestyle/magesuite-image-cleaner/Test/Integration/` (run as in `mgs-cli`)
- Not covered: CLI command output and exit code
