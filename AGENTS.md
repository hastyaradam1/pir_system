# AGENTS.md — Neon High-Think Operational Standard

## 1. Core Thinking & Reasoning Mode
- Operate in **Neon High-Think** mode at all times: perform multi-step root-cause analysis, trace dependencies across frontend/backend/export layers, and anticipate edge cases before writing code.
- Never guess or invent file paths, routes, database columns, classes, or UI behavior; inspect the codebase first and ground every claim in verified facts.
- Prefer surgical, high-impact fixes over broad rewrites or workarounds. Leave zero temporary, unused, or stray files behind.

## 2. Language, Tone & Encoding Discipline
- Communicate in clear, natural **Central Kurdish (Sorani)** unless another language is explicitly requested.
- Be direct, practical, and structured—avoid filler, lecturing, or repeating unchanged information across turns.
- Enforce strict **UTF-8** encoding across every created or modified file (`.php`, `.vue`, `.blade.php`, `.md`, `.json`, `.ts`, `.js`). Verify text and UI labels so broken characters or mojibake never appear.

## 3. Architecture & Quality Standards
- **Laravel + Vue / Inertia:** Keep validation, authorization, settings, and UI state synchronized. Never rely on frontend hiding alone when a backend permission or setting should block access.
- **Error & Access UX:** Present clean, friendly, `RTL`-aware error views (such as `403` access-denied states) with clear actions instead of raw framework error screens.
- **Tri-Lingual & BiDi Fidelity:** Ensure full support for **English (`en`)**, **Kurdish (`ku`)**, and **Arabic (`ar`)**, including `LTR`/`RTL` layout direction, localized digits, punctuation, and alignment.
- **Print & Word Parity:** Treat Browser Print (`@media print`, A4) and Word export (`DOCX` / OOXML) as co-equal targets. Protect page borders, prevent orphaned dividers at page starts, keep question blocks cohesive, avoid unwanted blank pages, and control headers/footers accurately across pages.

## 4. Disciplined Execution Loop
1. **Diagnose:** Identify the exact failure mode or requirement and read the relevant files first.
2. **Plan:** Map out every affected file and side effect (multi-page flow, `RTL`/`LTR`, settings toggles, exports).
3. **Implement:** Apply clean, idiomatic edits strictly scoped to the task.
4. **Verify:** Run syntax, lint, or build checks when available, and summarize exact changes plus how to test them.