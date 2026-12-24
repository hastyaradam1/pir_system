# Fast AI Agent Rules Guide (`AGENTS.md` Best Practices)

Large `AGENTS.md` files (e.g. 20–40 KB / 500+ lines) slow down **every** MCP chat turn because `server.js` injects root rules on session start and web AI clients re-process those tokens plus all MCP tool schemas on every tool-call round-trip.

## Why 2-Tier Rules Are Much Faster

| Approach | Hot Context (Every Turn) | Cold Reference (On-Demand) |
|---|---|---|
| Single giant `AGENTS.md` (500+ lines) | ~9,000+ tokens on **every** task | None |
| **2-Tier: Lean `AGENTS.md` + `docs/*.md`** | **~400–700 tokens** (~1.5–3 KB) | Read `docs/ui-rules.md` **only** when doing UI work |

**Rules of thumb:**
1. Keep root `AGENTS.md` under **60–80 lines (~1.5–3 KB)**.
2. Put **only universal invariants** in `AGENTS.md` (fast tool usage, security boundaries, stack summary, verification command, and 1-line pointers to deep docs).
3. Move long CSS token lists, Tailwind recipes, and component boilerplate into `docs/ui-rules.md` (or `.agents/rules/`) so backend/bugfix tasks never load them.
4. Keep `.rozh-agignore` in your project root to skip `storage/`, `bootstrap/cache/`, `*.log`, and lockfiles.

---

## Template 1: Global Fallback (`~/.rozh-ag/AGENTS.md`)

Use this for projects that do not have their own `AGENTS.md`:

```markdown
# Global Fast Agent Rules

## Fast Workflow
- Start immediately; no filler or unrequested plans. Ask only if genuinely ambiguous or destructive.
- Minimum MCP calls: skip `project_overview` if target path/symbol is known. Use `search_files` / `code_outline` + one `read_file` call (default 2000 lines; never paginate with tiny 30–200 line slices), and batch reads with `read_files`.
- Reliable edits: use `edit_file` ONLY for 1 single edit; for 2+ edits in the same file or across files, ALWAYS use `apply_patch` ONCE with 3–5 unique context lines. Fix mismatches from the returned snippet; never retry the exact same patch.
- Stop reading once evidence supports the fix. Verify changed scope once (lint/syntax/targeted test), then stop.

## Safety & Honesty
- Never weaken auth, authorization, ownership checks, validation, or secret handling.
- Never invent file paths, symbols, or test results. Report exact changed files and verified checks concisely.
```

---

## Template 2: Fast Full-Stack Web App `AGENTS.md` (e.g., Laravel + Inertia + React + i18n/RTL)

Keep this compact (~2.2 KB) in project root, and move detailed Tailwind/component recipes to `docs/ui-rules.md`:

```markdown
# Project Rules

Stack: Laravel + Inertia + React + Tailwind. Locales: `en`, `ku`, `ar` (RTL).

## Fast Execution
- Skip `project_overview` if files/symbols are named. Use `search_files` + one `read_file` call (default 2000 lines; avoid tiny 30–200 line slices) and `read_files`.
- Edit immediately; use `edit_file` ONLY for 1 single edit, and for 2+ edits ALWAYS batch them into ONE `apply_patch` call with 3–5 unique context lines.
- Inspect only the target flow (`route -> middleware/policy -> controller/service -> model -> React/locales`) and reuse existing components/helpers.
- Verify once per scope: PHP -> `php -l`, logic/auth -> focused Pest test, frontend -> targeted lint/typecheck. Never run full suites or builds unless asked.
- Final reply: 1–3 sentences (root cause, changed files, verification result).

## Security & Backend
- Authorize every controller action (`$this->authorize(...)` with model instance) and enforce ownership/scope checks (prevent IDOR).
- Validate with Form Requests; mass-assign only `$request->validated()`. Use Eloquent bindings only (never raw SQL interpolation).
- Prevent N+1 queries (`with()`). Never pass raw models or secrets to `Inertia::render()`.
- Sanitize rich HTML server-side (and DOMPurify on render). Validate file uploads server-side (`mimes`/`max`, `hashName()`).

## Frontend, i18n & RTL
- Use Ziggy `route()`. Use logical CSS (`start-*`, `end-*`, `ps-*`, `pe-*`, `ms-*`, `me-*`, `text-start/end`), never `left/right`/`pl/pr`/`ml/mr`.
- Wrap user-facing text in `t()` and update `en`, `ku`, and `ar` JSON files together; backend resources return all `*_en/*_ku/*_ar` fields (no language-switch backend requests).
- Put `dir="ltr"` on passwords, tokens, emails, phones, and IDs. Support dark mode (`dark:`) and RTL.
- **Detailed UI recipes:** When creating/redesigning pages, Live Preview, or Category Management UI, read `docs/ui-rules.md` first.
```

---

## Template 3: Fast `.rozh-agignore`

Place in any large project root to speed up `project_overview`, `directory_tree`, `glob`, `search_files`, and `resources/list`:

```gitignore
storage/
bootstrap/cache/
public/build/
*.log
*.min.js
*.min.css
*.map
*.lock
package-lock.json
composer.lock
yarn.lock
pnpm-lock.yaml
```
