# Architecture
- Use the shared `x-rich-editor` Blade component and `resources/js/rich-editor.js` (Tiptap) for rich content, rather than per-page contenteditable implementations; this keeps formatting, tables and uploads consistent across future sections.
- Sanitize all rich HTML server-side through `App\Support\RichText` on both writes and public reads; render only reconstructed allowlisted tags, styles, safe links and local editor images.
- Editor image uploads use the existing `uploads` disk behind authenticated admin routes and CSRF protection; this supports shared cPanel hosting without a CDN or storage symlinks.
- Store licensed downloads (installer and update ZIPs) on the private `local` disk and serve them only through authenticated download routes, never under `public/uploads`; paid software files must not have guessable public URLs.
- Admin list pages filter client-side with the shared `data-filter-*` markup (`initFilter` in `resources/js/app.js`); wrap each list in `data-filter-scope` when a page has more than one, rather than writing per-page filter scripts.
- Read the user-group list only from `ReleaseFile::GROUPS` (general plus numbered groups) in every feature that uses groups, rather than redefining it per page; install files and user licences must always offer the same groups.
