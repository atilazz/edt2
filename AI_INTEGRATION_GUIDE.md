# AI Coding Agent Integration Guide — AzmoonNegar Standalone Editor SDK (v0.2.8)

> **Purpose:** Hand this file (along with the `azmoon-editor/` folder) to any AI coding assistant (Cursor, Claude Code, GitHub Copilot, Windsurf, ChatGPT, Gemini) to integrate the full **AzmoonNegar Editor** into any PHP, Laravel, WordPress, Node.js, or HTML/JS project with zero guesswork.

---

## 1. Copy-Paste Prompt for Any AI Assistant

```text
Integrate the AzmoonNegar Standalone Editor SDK (v0.2.8) into this project by following AI_INTEGRATION_GUIDE.md strictly:
1. Serve the 2 prebuilt files from azmoon-editor/ (azmoon-editor.js and azmoon-editor.css) statically — do NOT run npm build inside the host app.
2. Replace the target question/content form fields with AzmoonEditor (auto-init via <textarea data-azmoon-editor="true"> or programmatic AzmoonEditor.mount()).
3. Store ONLY the raw editable HTML (rawHtml) in a LONGTEXT utf8mb4 database column after running server-side sanitizeHtml().
4. Render saved content everywhere using <div data-azmoon-view="true" data-show-answer="false|true"><template>RAW_HTML</template></div> or AzmoonEditor.render().
5. Preserve full re-editability when opening an existing record (pass rawHtml back into the editor).
```

---

## 2. Exact Asset Footprint (Zero External Dependencies)

The compiled SDK consists of strictly **2 self-contained files** (KaTeX `.woff2` fonts are embedded directly inside the CSS):

```text
azmoon-editor/
├── azmoon-editor.js    # IIFE bundle exposing window.AzmoonEditor
└── azmoon-editor.css   # Complete Tailwind + TipTap + Syntax + embedded offline KaTeX fonts
```

Include both files once per page with cache-busting query `?v=0.2.8`:

```html
<link rel="stylesheet" href="/assets/azmoon-editor/azmoon-editor.css?v=0.2.8" />
<script defer src="/assets/azmoon-editor/azmoon-editor.js?v=0.2.8"></script>
```

---

## 3. Exact Runtime API Contract (`window.AzmoonEditor`)

```ts
interface AzmoonEditorGlobal {
  version: string; // "0.2.8"
  mount(target: string | HTMLElement, options?: {
    initialHtml?: string;
    syncTextarea?: string | HTMLTextAreaElement | null;
    placeholder?: string;
    fontStyle?: 'modern' | 'classic';
    dir?: 'rtl' | 'ltr';
    onChange?: (rawHtml: string, renderedHtml: string) => void;
  }): {
    readonly version: string;
    getHTML(): string;                              // Editable rawHtml -> STORE THIS IN DB
    getRenderedHTML(showCorrectChoice?: boolean): string;
    setHTML(html: string): void;                    // Reload record into open modal editor
    destroy(): void;                                // Clean unmount when closing modal
  };
  autoInit(selector?: string): unknown[];           // Default: '[data-azmoon-editor]'
  hydrate(rawHtml: string, showCorrectChoice?: boolean): string;
  render(target: string | HTMLElement, rawHtml: string, options?: {
    showCorrectChoice?: boolean;
    fontStyle?: 'modern' | 'classic';
    dir?: 'rtl' | 'ltr';
  }): void;
  renderAll(selector?: string): number;             // Default: '[data-azmoon-view]'
}
```

---

## 4. Non-Negotiable Invariants (Prevent Bugs!)

1. **Always Store `rawHtml`, Never Rendered HTML:**
   - Save `$_POST['body_html']` or `editor.getHTML()` directly in the DB.
   - If you save hydrated HTML, KaTeX spans and interactive MCQ/Matching blocks lose their editable TipTap attributes when re-opened.
2. **Wrap Saved HTML in `<template>` Inside `[data-azmoon-view]`:**
   - Always output: `<div data-azmoon-view="true" data-show-answer="false" dir="rtl"><template>RAW_HTML</template></div>`.
   - Escape `</template>` to `&lt;/template&gt;` before printing.
3. **Database Column Type Must Be `LONGTEXT` + `utf8mb4_unicode_ci`:**
   - Inline Base64 diagrams, charts, and multi-image grids exceed `TEXT` (64 KB).
4. **Sanitize on Server Without Stripping `data-*` Attributes:**
   - Use `AzmoonEditor::sanitizeHtml()` (strips `<script>`, `<iframe>`, `on*=`, `javascript:`, while preserving `data-math-latex`, `data-code-*`, `data-mcq`, `data-matching`, and Base64 `<img src="data:image/...">`).
5. **AJAX & Modal Lifecycle:**
   - After injecting new HTML via `fetch`/jQuery/Livewire/HTMX, call `window.AzmoonEditor.renderAll()` and `window.AzmoonEditor.autoInit()`.
   - Inside edit modals, either reuse one mounted editor via `editor.setHTML(record.body_html)` or call `editor.destroy()` before unmounting.
6. **Centralized Updates Across All Pages:**
   - Replace only the 2 files inside `azmoon-editor/` and bump `?v=0.2.8` to upgrade every form and viewer page simultaneously.
