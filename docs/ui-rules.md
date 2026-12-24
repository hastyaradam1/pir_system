# UI/UX, Security, Typography & Font Size Standards

Mandatory engineering & design rules. Follow strictly above defaults; reuse existing design tokens and security helpers when present.

## 1. UI/UX Premium Design Standards
- **Aesthetic discipline:** Use clear surface layering (`canvas` -> `surface-1` -> `surface-2` -> `overlay`), generous whitespace, and a restrained palette (1 neutral ramp, 1 brand accent, semantic `success`/`warning`/`danger`).
- **No AI clutter:** Ban unmotivated rainbow gradients, heavy drop shadows on every card, glowing neon borders, redundant badges, or cramped card walls.
- **Depth & tokens:** Prefer subtle luminance steps and `1px` low-opacity borders over heavy boxes. Match nested radii (`outer = inner + padding`). Use semantic CSS variables for Dark/Light themes; never hardcode raw `#000`/`#fff` in components.
- **4px / 8px grid:** Space on `4, 8, 12, 16, 24, 32, 48, 64px` (`0.25rem` scale). Keep horizontal padding `>=` vertical padding on buttons, chips, and inputs.
- **Logical CSS & responsive:** Use CSS logical properties (`margin-inline`, `padding-inline`, `inset-inline-start/end`, `text-align: start`), never physical `left`/`right`. Build mobile-first with zero horizontal overflow (`overflow-x: clip`, `min(100%, ...)`). Touch targets `>= 44×44px` on mobile (`>= 36px` height on desktop).
- **WCAG 2.1 AA contrast:** Minimum `4.5:1` for normal text; `3:1` for large text (`>= 24px` or `>= 18.67px` bold), active icons, borders, and focus rings.
- **Interactive & async states:** Define `:hover`, `:active`, `:focus-visible` (high-contrast `2px` focus ring + offset; never bare `outline: none`), and `disabled`. Handle **Loading** (layout-matched skeleton, CLS `< 0.1`), **Empty** (guidance + CTA), **Error** (clear cause + retry), and **Success**.
- **UX & motion:** One primary CTA per section; isolate destructive actions with non-primary styling and confirmation. Forms require visible `<label>`s (never placeholder-only), inline validation, and `autocomplete`/`inputmode`. Animate only `transform`/`opacity` (`120–200ms` feedback, `220–320ms` panels, ease-out); honor `prefers-reduced-motion: reduce`.

## 2. Security Standards (Defense-in-Depth)
- **Zero-trust validation:** Validate all inputs (body, query, params, headers, cookies, files, URLs) server-side with strict allowlist schemas (type, bounds, length, format, enum). Reject unknown fields; block mass assignment and prototype pollution (`__proto__`, `constructor`, `prototype`).
- **Injection safety:** Parameterized queries / bound ORM params only—never interpolate input into SQL, regexes (guard ReDoS), or shell strings. Avoid shells (`shell: false` with `execFile`/`spawn` arg arrays).
- **XSS defense:** Use context-aware auto-escaping. Ban `innerHTML`, `outerHTML`, `document.write`, `eval`, `new Function`, and `javascript:`/`data:text/html` URLs. Sanitize unavoidable rich HTML server-side + DOMPurify allowlist.
- **Path & SSRF safety:** Canonicalize paths (`realpath`) and enforce strict containment inside the allowed root. Outbound fetches: `https://` only, block private/loopback/link-local/metadata IPs (`127.0.0.0/8`, `10.0.0.0/8`, `169.254.169.254`, `::1`, `fc00::/7`) post-DNS, and disable blind redirects.
- **Fail-closed AuthZ (No IDOR):** Enforce authentication, roles, and ownership (`user_id`/`tenant_id` scoped queries) on every protected endpoint and action.
- **Crypto & secrets:** Hash passwords with `Argon2id` (`bcrypt`/`scrypt` fallback); compare secrets/HMACs with `crypto.timingSafeEqual`; generate tokens/nonces via CSPRNG (`>= 32` bytes). Never hardcode secrets in code, client bundles, git, or logs; redact secrets/PII from logs.
- **Sessions, CSRF & OAuth:** Set `HttpOnly`, `Secure`, `SameSite=Lax|Strict` on session cookies; enforce CSRF tokens on cookie-auth mutations; use OAuth 2.1 + PKCE (`S256`) with exact `redirect_uri` matching. Rate-limit auth/OTP/reset endpoints without user enumeration.
- **Headers, CORS & uploads:** Enforce `CSP`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, and production `HSTS`. Allowlist CORS origins explicitly (never `*` + `Allow-Credentials: true`). Validate uploads (size cap + magic bytes + extension allowlist), store outside webroot with UUID names, serve with `Content-Disposition: attachment` + `nosniff`. Never leak stack traces, SQL errors, or internal paths in production.

## 3. Typography Standards
- **Font pairing:** Max **2 families** (3 with mono): 1 UI sans (`Inter`, `Plus Jakarta Sans`, `Geist`, `system-ui`), 1 optional display accent for hero titles only, and 1 mono (`JetBrains Mono`, `ui-monospace`) for code/tokens/logs. Load only used weights (`400, 500, 600, 700`) with `font-display: swap`.
- **Weight hierarchy:** Max 3 active weights per screen (`400` body, `500` UI/nav/buttons, `600–700` headings/KPIs). Avoid thin weights (`100–300`) at small sizes or on dark backgrounds.
- **Measure & wrapping:** Keep prose `55ch–72ch` (`65ch` target). Apply `text-wrap: balance` on headings (`H1–H3`) and `text-wrap: pretty` on body copy.
- **Leading & tracking:** Display/H1–H2: `1.05–1.15` leading, `-0.02em` to `-0.03em` tracking; body: `1.50–1.65` leading, `0` tracking; uppercase eyebrows: `+0.05em` to `+0.08em` tracking.
- **Numeric & RTL:** Always set `font-variant-numeric: tabular-nums` on prices, KPIs, timers, tables, and counters. For connected RTL scripts (Arabic/Kurdish), enforce `letter-spacing: 0`, `+0.1` line-height, and `dir="ltr"` on codes, emails, phones, URLs, and tokens.

## 4. Font Size Standard
- **Root & units:** Keep `html` at **`16px` (`100%`)**—never `62.5%` or locked `px`. Use **`rem`** for font sizes, **`em`** for icon alignment/tracking, and **unitless** `line-height`. Scale display/`H1`/`H2` fluidly with `clamp(min, rem + vw, max)` to preserve browser zoom.
- **Size floors:** Body prose `>= 1rem` (`16px`), dense SaaS/tables `>= 0.875rem` (`14px`); mobile `<input>`/`<select>`/`<textarea>` `>= 1rem` (`16px`) below `768px` (prevents iOS auto-zoom); captions/badges `>= 0.75rem` (`12px`), never `< 11px`.
- **Heading order:** Keep `<h1–h6>` sequential (`H1 -> H2 -> H3`), one `<h1>` per view; decouple visual scale tokens from HTML tags.

| Role | Token | Size (`rem` / `px` eq.) | Line Height | Weight | Tracking |
|---|---|---|---:|---:|---:|
| Hero / Display | `--text-display` | `clamp(2.25rem, 1.6rem + 2.8vw, 3.75rem)` (`36–60px`) | `1.08` | `700` | `-0.03em` |
| Page Title (`H1`) | `--text-h1` | `clamp(1.75rem, 1.45rem + 1.2vw, 2.25rem)` (`28–36px`) | `1.15` | `700` | `-0.025em` |
| Section (`H2`) | `--text-h2` | `clamp(1.375rem, 1.25rem + 0.6vw, 1.75rem)` (`22–28px`) | `1.22` | `600` | `-0.02em` |
| Card / Group (`H3`) | `--text-h3` | `1.125rem – 1.25rem` (`18–20px`) | `1.30` | `600` | `-0.015em` |
| Lead / Intro | `--text-lead` | `1.125rem` (`18px`) | `1.60` | `400` | `-0.005em` |
| Body (Default) | `--text-body` | `1rem` (`16px`) | `1.60` | `400` | `0` |
| Compact UI / Table | `--text-sm` | `0.875rem` (`14px`) | `1.45` | `400–500` | `0` |
| Caption / Eyebrow | `--text-xs` | `0.75rem` (`12px`) | `1.35` | `500–600` | `+0.02em` (`+0.06em` caps) |
| Code / Mono | `--text-mono` | `0.875em` (inline) / `0.875rem` (`14px` block) | `1.55` | `400` | `0` |
