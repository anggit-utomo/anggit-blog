# Phase 2 Recap — Scheduled Publishing and Comments

Phase 2 is implemented. It adds scheduled posts and moderated reader comments
without requiring a queue worker or sending comment email notifications.

## Scheduled publishing

- Admins can save a post as **Scheduled** with a future local date and time.
- The editor sends its browser's IANA timezone. The service interprets the
  selected time in that timezone; when an existing schedule is edited, its
  stored timestamp is converted back to the browser's local time.
- Scheduled times are stored in `posts.published_at`. A post remains private
  while that timestamp is in the future and becomes publicly available through
  the regular public queries once due.
- Scheduled posts are available in the admin Scheduled filter, with the
  publication time shown in the posts list.
- Publishing does not rely on a cron job, scheduler, or queue worker.

## Reader comments and moderation

- Readers can submit a nickname and comment text without an account or email.
- Nicknames must be 2–50 characters; comment text must be 2–2,000 characters.
- New comments are stored as `PENDING`. Public article pages query approved
  comments only.
- Authenticated admins can review pending comments and approve or reject them
  from the Comments moderation page, based on `docs/admin/comment.html`.
- The admin overview shows the pending-comment count and recent pending
  submissions, with a link to the moderation queue.
- The moderation actions ask for confirmation before approving or rejecting.
- A successful submission tells the reader that the comment was saved and is
  awaiting approval.
- The public submission route has a five-attempt-per-IP, one-hour rate limit
  and a hidden website honeypot. Honeypot submissions are silently ignored.
- Public comment submission asks the reader to confirm before sending.
- Comment persistence uses the Marko repository/database layer rather than
  interpolated SQL.
- Comment text is rendered as React text, not HTML. React escapes text at the
  output boundary, so markup such as `<script>` is displayed literally and is
  not executed. The text is stored as submitted (trimmed), not HTML-sanitized.
- Comment submissions do not send email notifications.

## Admin interaction feedback

- A global Base UI toast provider is mounted around the Inertia app. Successful
  post saves/publishing, post trash/restore, category create/archive/restore,
  and comment moderation report through toasts; failures show error feedback.
- Publishing/scheduling, moving a post to Trash/restoring it, category
  create/archive/restore, and comment moderation use confirmation dialogs.
- In-flight saves and mutations lock their related form fields and action
  controls until completion, preventing edits or duplicate submissions while
  the server is processing.
- Category archive actions use the marker highlight interaction. Archived
  categories can be restored from the Archived Categories table.
- Switching to the Trash filter is client-side: active and trashed post lists
  are loaded together, then filtered locally.

## Verification

- `vendor/bin/pest`: 24 tests passed, 101 assertions.
- `pnpm exec vite build`: succeeded (the build reports its existing large-chunk
  advisory).
- `vendor/bin/marko db:diff`: no schema changes detected.

## Known considerations

- The rate limit is per IP, so visitors sharing a public IP also share the
  allowance. The limit bucket was versioned during implementation to avoid
  inheriting the previous bucket's attempts, but the shared-IP behavior remains
  by design for this basic protection.
- Output escaping is the current XSS defense; no HTML formatting is supported
  for comments. A future security review can revisit whether input
  normalization or a sanitizer is desirable.
