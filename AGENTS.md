# Architecture
- Use the shared `x-rich-editor` Blade component and `resources/js/rich-editor.js` (Tiptap) for rich content, rather than per-page contenteditable implementations; this keeps formatting, tables and uploads consistent across future sections.
- Sanitize all rich HTML server-side through `App\Support\RichText` on both writes and public reads; render only reconstructed allowlisted tags, styles, safe links and local editor images.
- Editor image uploads use the existing `uploads` disk behind authenticated admin routes and CSRF protection; this supports shared cPanel hosting without a CDN or storage symlinks.
