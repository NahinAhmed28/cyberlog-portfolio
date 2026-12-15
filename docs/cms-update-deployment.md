# CMS update deployment

Run on the target installation after deploying the code:

```sh
php artisan migrate --force
php artisan optimize:clear
php artisan storage:link
php artisan cms:repair-media
php artisan cms:repair-media --apply
```

The new migrations extend inquiries and map existing pages to ordered section references. They retain existing content records and templates. No production content should be reseeded. The upload route provides a fallback for `storage/uploads/...` when symlinks are unavailable; the public disk must be writable and the server must route missing files to Laravel.

The repair command is a dry run unless `--apply` is provided. It repairs only an unambiguous matching filename found on disk and records content changes in the audit table. Files absent from the server cannot be reconstructed: restore them from backup or select/upload a replacement. The workspace scan found zero broken references; the production-only jaago record is not present locally.

## Contact messages

Contact form submissions are saved to Admin > Inquiries only, where they can be read, given a status and internal notes, exported or deleted. No email is sent, so no SMTP configuration is required for the contact form. The `notified_at` column is kept for older records.

## Editing

Navigation supports insertion points and drag ordering within each menu. Create service pages from Navigation, add sections, and insert the page link at the desired menu position. Existing service URLs remain reserved.

The section library includes hero, logos, cards, stats, comparison, steps, testimonials, video/text, CTA, FAQ and rich text. New sections have independent editable data. Sections support hide/show, ordering, duplication and trash/restore. Legacy repeatable items support duplication, visibility, ordering and trash/restore. Form fields include contextual labels, helper text and website links. VAPT has nine section panels plus separate SEO settings. Existing section content continues to use the established schemas and templates.

Legacy section copies intentionally reference the same content records; editing one changes both copies. They are not fully independent copies of interactive components. The legacy templates have not been replaced with a complete independent component system. Duplicated legacy interactive widgets need a separate component migration before independent configuration and behavior can be guaranteed. New library sections have independent copies.

## Verification

Automated coverage includes inquiry persistence (without email), validation, spam limiting, inquiry administration/CSV, uploads without symlinks, media selection, menu insertion/reordering, dynamic services, section controls, and unchanged legacy rendering after migration. A static snapshot test predating the existing Career video migration still expects a Play Video link and fails; the migration-specific parity test passes. Desktop/mobile visual browser verification was unavailable in this environment. The production jaago upload needs verification on the target server.
