---
name: "Monolith — Personal Blog Design System"
description: "A sharp-edged, black-and-white architectural design system with full-width hairline section borders and a sticky aligned navigation rail."
---

## Overview

Monolith is an editorial, engineering-focused personal website and technical blog built around strict black-and-white contrast, zero border radius, and exposed structural gridlines. Inspired by modern developer tooling documentation and architectural print, it uses full-width horizontal hairline borders to divide each band of content and a continuous centered rail (`max-w-[1040px]`) with vertical borders that remain aligned from the sticky navbar through the footer.

- **Target Audience:** Software engineers, infrastructure builders, and technical readers interested in JavaScript, PHP, self-hosting, Docker, and Kubernetes.
- **Design Style:** Swiss Minimalism & Technical Brutalism — crisp monochrome surfaces, `0px` corner radii, hairline `1px` borders, and generous typographic hierarchy without shadows or decorative color.

## Colors

A pure monochrome palette derived from `#111111` seed, relying on stark black ink, crisp white surfaces, and neutral grays for hierarchy and hairline dividers.

- **Primary:** `#000000` for primary actions, active states, and high-contrast ink.
- **Surface & Containers:** Clean white (`#FFFFFF` / `#FDF8F8`) for the primary reading canvas, with subtle neutral steps (`#F7F3F2`, `#F1EDEC`) for hover states and code/input wells.
- **Outline & Dividers:** `#C4C7C7` (`outline-variant`) for the signature full-width horizontal section borders and vertical column rails; `#747878` (`outline`) for focused borders.

```yaml
colors:
  light:
    primary: "#000000"
    on-primary: "#FFFFFF"
    primary-container: "#1C1B1B"
    on-primary-container: "#858383"
    secondary: "#5F5E5E"
    on-secondary: "#FFFFFF"
    secondary-container: "#E5E2E1"
    on-secondary-container: "#656464"
    tertiary: "#000000"
    on-tertiary: "#FFFFFF"
    tertiary-container: "#1D1B1A"
    on-tertiary-container: "#868381"
    error: "#BA1A1A"
    on-error: "#FFFFFF"
    error-container: "#FFDAD6"
    on-error-container: "#93000A"
    background: "#FDF8F8"
    on-background: "#1C1B1B"
    surface: "#FDF8F8"
    surface-dim: "#DDD9D8"
    surface-bright: "#FDF8F8"
    surface-container-lowest: "#FFFFFF"
    surface-container-low: "#F7F3F2"
    surface-container: "#F1EDEC"
    surface-container-high: "#EBE7E6"
    surface-container-highest: "#E5E2E1"
    on-surface: "#1C1B1B"
    surface-variant: "#E0E3E3"
    on-surface-variant: "#444748"
    outline: "#747878"
    outline-variant: "#C4C7C7"
    inverse-surface: "#313030"
    inverse-on-surface: "#F4F0EF"
    inverse-primary: "#C8C6C5"
    shadow: "#000000"
    scrim: "#000000"
  dark:
    primary: "#C8C6C5"
    on-primary: "#313030"
    primary-container: "#111111"
    on-primary-container: "#7E7C7C"
    secondary: "#C9C6C5"
    on-secondary: "#313030"
    secondary-container: "#484646"
    on-secondary-container: "#B7B4B4"
    tertiary: "#CAC6C3"
    on-tertiary: "#32302F"
    tertiary-container: "#121110"
    on-tertiary-container: "#7F7C7A"
    error: "#FFB4AB"
    on-error: "#690005"
    error-container: "#93000A"
    on-error-container: "#FFDAD6"
    background: "#141313"
    on-background: "#E5E2E1"
    surface: "#141313"
    surface-dim: "#141313"
    surface-bright: "#3A3939"
    surface-container-lowest: "#0E0E0E"
    surface-container-low: "#1C1B1B"
    surface-container: "#201F1F"
    surface-container-high: "#2B2A2A"
    surface-container-highest: "#353434"
    on-surface: "#E5E2E1"
    surface-variant: "#444748"
    on-surface-variant: "#C4C7C7"
    outline: "#8E9192"
    outline-variant: "#444748"
    inverse-surface: "#E5E2E1"
    inverse-on-surface: "#313030"
    inverse-primary: "#5F5E5E"
    shadow: "#000000"
    scrim: "#000000"
```

## Typography

A disciplined three-family technical pairing: **Mona Sans** for tight, authoritative headlines, **Commissioner** for clean long-form reading legibility, and **Reddit Mono** for dates, tags, navigation indices, and code snippets.

```yaml
typography:
  display-lg:
    fontFamily: "Mona Sans"
    fontSize: 56px
    fontWeight: 700
    lineHeight: 62px
    letterSpacing: -1.5px
  display-lg-mobile:
    fontFamily: "Mona Sans"
    fontSize: 32px
    fontWeight: 700
    lineHeight: 38px
    letterSpacing: -0.75px
  headline-lg:
    fontFamily: "Mona Sans"
    fontSize: 36px
    fontWeight: 600
    lineHeight: 44px
    letterSpacing: -0.75px
  headline-lg-mobile:
    fontFamily: "Mona Sans"
    fontSize: 28px
    fontWeight: 600
    lineHeight: 34px
    letterSpacing: -0.5px
  headline-md:
    fontFamily: "Mona Sans"
    fontSize: 24px
    fontWeight: 600
    lineHeight: 32px
    letterSpacing: -0.35px
  title-lg:
    fontFamily: "Mona Sans"
    fontSize: 20px
    fontWeight: 600
    lineHeight: 28px
    letterSpacing: -0.2px
  title-md:
    fontFamily: "Mona Sans"
    fontSize: 16px
    fontWeight: 600
    lineHeight: 24px
    letterSpacing: -0.1px
  body-lg:
    fontFamily: "Commissioner"
    fontSize: 18px
    fontWeight: 400
    lineHeight: 28px
    letterSpacing: 0px
  body-md:
    fontFamily: "Commissioner"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 26px
    letterSpacing: 0px
  body-sm:
    fontFamily: "Commissioner"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 22px
    letterSpacing: 0px
  label-lg:
    fontFamily: "Reddit Mono"
    fontSize: 14px
    fontWeight: 500
    lineHeight: 20px
    letterSpacing: 0.2px
  label-md:
    fontFamily: "Reddit Mono"
    fontSize: 13px
    fontWeight: 500
    lineHeight: 18px
    letterSpacing: 0.25px
  label-sm:
    fontFamily: "Reddit Mono"
    fontSize: 12px
    fontWeight: 500
    lineHeight: 16px
    letterSpacing: 0.4px
  mono-md:
    fontFamily: "Reddit Mono"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 22px
    letterSpacing: 0px
```

## Layout & Spacing

The layout uses a **Full-Bleed Banded Grid** inspired by the Zed website: each major section (sticky navbar, hero, articles list, contact footer, newsletter subscription) is wrapped in a full-width horizontal band with a bottom `1px` hairline border (`border-b border-light-outline-variant`). Inside each band sits a centered container (`max-w-5xl mx-auto border-x border-light-outline-variant`) whose left and right `1px` vertical borders align continuously down the entire page, including inside the sticky navbar.

A strict `8px` base scale (with `4px` micro-steps) governs padding and gaps.

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 16px
  gutter-lg: 24px
  gutter-xl: 32px
  section-sm: 40px
  section-md: 64px
  section-lg: 88px
  page-margin: 24px
```

## Elevation & Depth

**Flat Structural Hairlines:** Zero drop shadows, zero blur, and zero glassmorphism. Hierarchy is established exclusively through `1px` solid hairline borders (`border-light-outline-variant`), subtle monochrome surface shifts (`bg-light-surface-container-lowest` vs `bg-light-surface-container-low`), and stark typographic contrast. The sticky navbar uses an opaque `bg-light-surface-container-lowest` background so scrolling content passes cleanly beneath its `1px` bottom border without bleed-through.

## Shapes

**Strictly Straight (`0px` Radius):** Every element — buttons, inputs, article rows, code blocks, tags, and containers — uses sharp `0px` right-angle corners. Rounded corners are strictly forbidden.

```yaml
rounded:
  none: 0px
  sm: 0px
  DEFAULT: 0px
  md: 0px
  lg: 0px
  xl: 0px
  full: 0px
```

## Motion & Micro-interaction

Motion is crisp, mechanical, and immediate. Hovering an article row or button shifts background and text polarity instantaneously without bounce or layout shift.

```yaml
motion:
  state-change:
    duration: 120ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 180ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  surface-exit:
    duration: 120ms
    delay: 0ms
    timingFunction: cubic-bezier(0.3, 0, 1, 1)
```

## Voice & Content Strategy

- **Tone of Voice:** Direct, technical, and pragmatic. First-person engineering notes without marketing fluff or buzzwords.
- **Capitalisation:** Sentence case for article titles and descriptions; uppercase or monospace labels for metadata, dates, and navigation markers.
- **Button & Action Labels:** Clear, concise verbs or directional links (`Read article ->`, `Subscribe`, `All articles`).
- **Dates & Numbers:** ISO-style or crisp abbreviated dates (`2026-12-14`, `6 min read`) formatted with `tabular-nums`.

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Input Field** → `@components/input-field.html` — `input-field-text`, `input-field-icon`
- **Typography** → `@components/typography.html` — `typography-display`, `typography-body`, `typography-label`

## Do's and Don'ts

- **Do** keep all corners strictly `0px` (`rounded-none`).
- **Do** use full-width `border-b` dividers between sections and matching `border-x` inner rails so the sticky navbar aligns with every section below it.
- **Do** use opaque backgrounds on the sticky navbar (no `backdrop-blur`).
- **Don't** introduce any accent colors, gradients, drop shadows, or rounded pills.
