# Admin Dashboard Roadmap

## Goal

Build a private dashboard for managing the blog, then expand it with publishing,
reader-engagement, subscription, analytics, sharing, and audio features.

## Architecture

- `app/blog` owns blog domain rules and public capabilities: posts, categories,
  comments, subscriptions, sharing, article audio, and blog analytics.
- A separate `app/admin` module provides the authenticated management surface
  for capabilities owned by `app/blog`; it does not own their domain rules.
- React pages and shared UI remain in `app/react-web`.
- Use the existing local shadcn components in
  `app/react-web/resources/js/components/ui/` first. If a needed primitive is
  missing, use the official `@shadcn` registry rather than copying the static
  HTML or its CDN Tailwind setup.
- Use `docs/admin/` as the layout and information-architecture reference:
  desktop sidebar, sticky top bar, bordered sections, cards, tables, and editor
  panels. Implement these as React/Inertia pages and adapt shared component
  variants and layout to the public site’s existing light theme, colors, and
  fonts.
- Keep the admin light-only initially. On narrow screens, use the shadcn
  sidebar’s Sheet/drawer behavior, styled to match the reference.
- Show disabled “Coming soon” placeholders in their contextual locations:
  Comments, Subscribers, and Analytics in navigation; Audio in the editor.
  Sharing is public-facing and does not need an admin navigation item.

## Phase 1 — Core Admin

### Sign-in

- Follow `docs/admin/sign-in.html` for the private email/password sign-in
  experience.
- Connect the form to the existing admin-auth flow, including password
  visibility and inline status/error feedback.
- Keep public registration and password recovery out of scope.

### Dashboard overview

- Show total, published, and draft post counts.
- Show recently updated posts.
- Provide quick links to create a post and manage categories.
- Follow `docs/admin/dashboard.html` for the overview layout.

### Post management

- List, search, create, and edit posts.
- Support title, slug, summary, content, categories, and draft/published state.
- Use a visual editor that stores Markdown and provides a preview.
- Support headings, links, lists, and fenced code blocks.
- Allow each post to have multiple categories.
- Soft-delete posts and provide a Trash view for restoring them.
- Provide dedicated create and edit pages, but do not add a Post Editor item to
  the sidebar. Reuse the editor experience from the post list and Create Post
  action.
- Generate a new post’s slug from its title and allow edits before publication.
  Keep the URL stable after publication unless an explicit redirect is created.
- Autosave after 10 seconds without typing or editing. For a published post,
  autosave changes as a private draft and leave the live version unchanged
  until the admin explicitly publishes the update.
- Follow `docs/admin/post.html` and `docs/admin/post-editor.html` for the list,
  Trash, and editor layouts.

### Category management

- Manage categories as records with active or archived state.
- Archive categories rather than deleting them.
- When a category is archived, remove that category from affected posts. Keep
  any other active categories; if a post has none remaining, assign it to
  **Uncategorized**.
- Do not offer archived categories for new assignments or public filtering.
- Follow `docs/admin/category.html` for the category-management layout.

### Phase 1 acceptance checks

- Unauthenticated visitors cannot access admin pages or actions.
- Admins can sign in with existing admin credentials; registration and password
  recovery are unavailable.
- Admins can create and update drafts, publish and unpublish posts, and restore
  soft-deleted posts.
- Public pages continue to show only published posts.
- Posts can be assigned multiple active categories, and archived categories
  follow the reassignment rules above.
- Markdown preview and public rendering support the agreed content features.
- Autosaved edits to published posts do not change the live article until
  explicitly published.

## Phase 2 — Scheduled Publishing and Comments

### Scheduled publishing

- Let an admin schedule a post for a future date and time. The scheduled time
  uses the timezone shown in the editor (the browser's IANA timezone), is
  converted to an absolute time, and is stored in `published_at`.
- Keep scheduled posts hidden from public pages, feeds, and article routes until
  their scheduled time.
- Publish automatically at the scheduled time by including the post in public
  queries once its timestamp is due; this does not depend on a queue worker or
  scheduled command being online.
- Represent scheduled posts in the Scheduled filter and show their publication
  time in the admin list.

### Comments

- Let readers comment without creating an account.
- Collect a nickname and comment text only.
- Keep new comments pending until approved; only approved comments appear
  publicly.
- Let admins approve or reject comments.
- Add basic rate-limit and honeypot protections.
- Do not send email notifications for new comments.
- Use parameterized database queries for SQL injection protection and safely
  escape or sanitize output to prevent script injection.
- Follow `docs/admin/comment.html` for the moderation layout.

Implementation details and verification: [Phase 2 recap](PHASE_2_RECAP.md).

## Phase 3 — Subscriptions and Analytics

### Subscription management

- Provide a consent-based subscription flow with confirmation and unsubscribe.
- Let admins search, export, and remove subscribers.
- Keep newsletter campaign composition and sending out of this phase.
- Follow `docs/admin/subscribtion.html` for the subscriber-management layout.

### Analytics

- Track aggregate first-party page views.
- Show top articles and date-range summaries.
- Do not store IP addresses, use cookies, or track unique visitors.
- Do not integrate third-party analytics in this phase.
- Follow `docs/admin/analytics.html` for the analytics layout.

## Phase 4 — Sharing and Article Audio

### Sharing

- Provide the browser’s native share sheet where available.
- Fall back to copying the article URL.
- Add sharing controls to public article pages, not the admin sidebar.

### Article audio

- Generate and cache text-to-speech audio for published articles.
- Generate audio on first publication.
- When an admin edits a published article, invalidate the old audio and
  regenerate asynchronously using an appropriate Marko-supported job, worker,
  or lifecycle mechanism.
- Do not serve stale audio while the replacement is being generated.
- Follow the audio-panel reference in `docs/admin/post-editor.html`; keep it
  disabled in the editor until this phase is implemented.

## Deferred

- Public account registration and admin/editor roles.
- Password recovery.
- Newsletter campaign authoring and delivery.
- Third-party analytics and visitor profiling.
- Comment email notifications.
- Final choices of visual-editor implementation, email provider, speech
  provider, and specific Marko job/lifecycle mechanism.
