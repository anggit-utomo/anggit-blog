# Admin Dashboard — Design & Agent Specification (`ADMIN_DESIGN.md`)

Use this document as an agent instruction (e.g. in OpenCode) to implement or update the `app/admin` UI in `app/react-web` while keeping `app/blog` as the domain owner.

---

## 1. Visual System (Monolith — Admin Variant)

- **Polarity & Background**: Light-mode monochrome on a solid `#FFFFFF` canvas (`bg-light-surface-container-lowest`). **Do not** use the public site's `.bg-drafting-sheet` scratch/grid outer margins.
- **Shape & Borders**: Strict `0px` border radius everywhere (`rounded-none`). Separate every region with `1px` hairline borders (`#C4C7C7` / `border-light-outline-variant`). Zero drop shadows, zero `backdrop-blur`, zero gradients, and zero accent colors.
- **Color Palette**:
    - Primary / Active Nav / Primary CTA: `#000000` fill with `#FFFFFF` text.
    - Surface Ground: `#FFFFFF`; Subtle Header/Toolbar Bands: `#F7F3F2`; Draft/Neutral Badges: `#EBE7E6` with `#1C1B1B` text and `1px` `#C4C7C7` border.
    - Primary Text: `#1C1B1B`; Secondary/Muted Text: `#444748` (never use `#747878` for text).
    - Status Badges: Never use solid `#000000` fills on non-interactive status pills. Use outlined `1px` `#000000` border + `#000000` text on `#FFFFFF` for `PUBLISHED` / `ACTIVE` / `CONFIRMED` / `CACHED`, and `#EBE7E6` fill + `1px` `#C4C7C7` border for `DRAFT` / `SCHEDULED` / `TRASHED` / `ARCHIVED` / `PENDING`.
- **Typography**:
    - Headings / Display: `Mona Sans` (weights `600`, `700`)
    - Body Copy: `Commissioner` (weights `400`, `500`)
    - Labels / Slugs / Timestamps / Counts: `Reddit Mono` (weights `400`, `500`) with `tabular-nums` on all numbers, dates, and view counts.

---

## 2. Aligned Sidebar App Shell (Desktop & Mobile)

- **Desktop (`>= 1024px`)**:
    - Root container: `min-h-screen flex flex-col lg:flex-row`.
    - Left `<aside>` sidebar (`w-64 shrink-0 border-r border-light-outline-variant bg-light-surface-container-lowest flex flex-col justify-between`):
        - **Brand Header (`h-16`)**: `ANGGIT.UTOMO` + `ADMIN` badge, `border-b border-light-outline-variant`.
        - **Primary Nav**: `Overview`, `Posts`, `Post Editor`, `Categories`, `Comments`, `Subscribers`, `Analytics`. Active item uses `#000000` background with `#FFFFFF` text.
        - **Sidebar Footer**: `View public site` link + `APP/ADMIN · AUTHENTICATED` status.
    - Right Main Column (`flex-1 flex flex-col min-w-0`):
        - **Sticky Top Bar (`h-16`)**: `sticky top-0 z-40 h-16 px-gutter-lg border-b border-light-outline-variant bg-light-surface-container-lowest`. Because both the sidebar brand header and main top bar are `h-16`, the `1px` horizontal border aligns continuously across the entire viewport.
        - **Global Actions**: `Manage Categories` (secondary) and `Create Post` (primary) stay identical in the top-right slot across all admin pages.
        - **Full-Width Sections**: Remove `max-w-5xl mx-auto border-x` wrappers so every section's `border-b` runs flush from the sidebar's right border to the right edge.
- **Mobile (`< 1024px`)**:
    - Full-width `1px` `border-b` sections (no outer horizontal margins).
    - Sticky top bar with menu toggle button opening a collapsible `#mobile-sidebar` drawer.

---

## 3. Architecture & Page Requirements

Keep all blog business rules in `app/blog`, expose authenticated management via `app/admin`, and render React pages in `app/react-web`.

1. **Admin Sign In (`/admin/sign-in`)**:
    - Centered `1px`-bordered card (`max-w-md`), no app sidebar/nav.
    - Email + Password with show/hide reveal toggle + `Sign In to Admin` button.
    - Use existing admin authentication; **no** public sign-up or role selector.
2. **Overview (`/admin`)**:
    - KPI strip: `Total Posts`, `Published`, `Drafts` (+ scheduled count), `Pending Comments` (+ 30d views).
    - `Recently Updated Posts` table with categories, state badge, updated timestamp, and `Edit` link.
    - Quick links to `Create Post`, `Manage Categories`, `Open Trash`, `Pending Comments`, and `First-Party Views`.
3. **Posts & Trash (`/admin/posts`)**:
    - Filter tabs: `All`, `Published`, `Draft`, `Scheduled`, `Trash`.
    - Active category dropdown + title/slug search.
    - Table rows show title, slug, multiple active category tags, state badge, audio cache status, and `Edit` / `Trash` (or `Restore` in Trash view).
4. **Post Editor & Audio (`/admin/posts/:id` or `/admin/posts/new`)**:
    - Title, Slug, Summary, and **Markdown Editor** with toolbar (`H2`, `H3`, `Link`, `List`, `Code Block`) + `Markdown` / `Preview` toggle.
    - `Publishing & Schedule`: `Published`, `Draft`, or `Scheduled` with future `datetime-local` picker in the configured timezone (`Asia/Jakarta`).
    - `Categories`: Multi-select checkboxes showing **only active categories** (fallback: `Uncategorized`).
    - `Article Audio`: Shows `CACHED` / `REGENERATING` / `PENDING`. Editing a published article invalidates old audio and triggers async regeneration; never serve stale audio.
5. **Categories (`/admin/categories`)**:
    - `Add Category` form (name + slug, created as `ACTIVE`).
    - `Active Categories` list with `Archive` action (never hard-delete). Archiving removes the category from affected posts while keeping other active categories; posts with none remaining are reassigned to `Uncategorized`.
    - `Archived Categories` list (excluded from new post assignments and public filtering).
6. **Comments Moderation (`/admin/comments`)**:
    - Tabs: `Pending`, `Approved`, `Rejected`.
    - Displays **nickname and comment text only** (no email/account/IP), target post, timestamp, and `Approve` / `Reject` actions.
    - Enforce rate-limit, honeypot, parameterized queries, and escaped output; no email notifications.
7. **Subscribers (`/admin/subscribers`)**:
    - KPI strip: `Confirmed`, `Pending Confirmation`, `Unsubscribed (30d)`.
    - Email search, `Export CSV`, and `Remove` action. Consent-based double opt-in & unsubscribe only; **no** campaign authoring/sending.
8. **Analytics (`/admin/analytics`)**:
    - Date-range selector (`7 Days`, `30 Days`, `90 Days`).
    - Aggregate first-party page views, daily average, top category, and `Top Articles` table.
    - **No** IP storage, **no** cookies, **no** unique visitor tracking, **no** third-party analytics.
