# Venscora LK UI design system

## Design direction

Venscora LK uses an enterprise SaaS visual language built on the approved navy and teal branding: a deep navy two-tier header and navigation bar, a layered blue-grey canvas (`#EEF3F7` / `#E4EDF5`), white content cards with tinted `#F4F8FB` section headers, navy-tinted table headers, semantic status pills and restrained 160ms transitions. The design supports procurement decisions by making status, evidence, ranking and approval state easy to scan without adding decorative dashboards or changing any underlying workflow.

The five archived Figma workflows remain the structural reference:

- WF01: quotation round setup
- WF02: supplier offer capture
- WF03: scoring profile approval
- WF04: comparison and reviewer decision
- WF05: comparison report

The existing top navigation and page relationships are preserved. The system diagrams in `references/Venscora_LK_Codex_Visual_Reference.pdf` remain the functional reference. No business workflow, route, role rule, validation rule or scoring methodology was changed.

## Tokens

The tokens are centralized in `resources/css/app.css`:

| Token | Value | Use |
| --- | --- | --- |
| `--brand-navy` | `#123B5B` | Primary actions, navigation bar and headings |
| `--brand-navy-deep` | `#0D2E48` | Top header gradient start and primary hover state |
| `--brand-navy-soft` | `#E8F0F7` | Secondary actions, stat icon plates and info accents |
| `--brand-teal` | `#208C80` | Active borders, focus rings and workflow accents |
| `--brand-teal-dark` | `#14675F` | Eyebrow text, high-contrast teal accents and error codes |
| `--brand-teal-soft` | `#E6F4F2` | Decision callouts, quality anchor badges and subtle highlights |
| `--canvas` | `#EEF3F7` | Application background |
| `--canvas-secondary` | `#E4EDF5` | Top canvas wash and footer surface |
| `--surface` | `#FFFFFF` | Cards, panels, report sheets and form inputs |
| `--surface-subtle` | `#F4F8FB` | Panel headers, fieldsets, summary strips and card washes |
| `--table-header` | `#E8F0F7` | Navy-tinted table headers |
| `--ink` | `#142536` | Primary text |
| `--muted` | `#526477` | Secondary text and supporting labels |
| `--border` | `#D8E2EB` | Default separators and card borders |
| `--border-strong` | `#C2D0DE` | Form control borders and outline buttons |

Semantic status pairs use accessible green, amber, red and blue surfaces with status dot indicators for approved/eligible/open/active/selected, pending/draft/deferred, excluded/returned/rejected/inactive and informational states. Status labels remain visible; color is not the only carrier of meaning.

## Typography and spacing

The application uses the locally built Instrument Sans family already present in the Vite output, with a system fallback. No external font service is required. Page titles use 29px bold styling, panel headings use 18px, body copy uses 14px and supporting copy uses 12–13px. Numeric cells and KPI metrics use tabular numerals for stable comparison.

Cards and panels use 8–12px corner radii, light `#D8E2EB` borders, tinted `.panel-heading` header bands and subtle layered shadows. Transitions use 160ms easing and are disabled for `prefers-reduced-motion: reduce`.

## Reusable components

- `resources/views/layouts/app.blade.php` — deep navy header with framed approved wordmark, role chip, sign-out control, single-tier navy navigation with teal active indicator and lightweight inline SVG icons, alerts and footer.
- `resources/views/components/application-logo.blade.php` — approved Venscora LK wordmark/icon.
- `.button` — primary (navy), secondary (soft navy), outline (white/teal-hover), danger and compact `.small-button` states.
- `.panel`, `.panel-heading`, `.stat-grid`, `.summary-grid`, `.stat-icon` — consistent layered surfaces, tinted panel headers and icon-paired summary cards.
- `.table-wrap`, `table`, `.num`, `.badge` — navy-tinted table headers, alternating row shading, restrained row hover, right-aligned numeric columns and semantic status badges.
- `.stack`, `.form-grid`, `fieldset`, `legend`, `.checkbox`, `.searchbar` — tinted form sections with navy legend pills, custom-chevron selects, styled file inputs and visible focus rings.
- `.auth-card`, `.report-sheet`, `.error-page`, `.landing-shell` — unified navy-accented containers with tinted headers across authentication, reports, landing and 403/404/419/422/500 error pages.
- `.alert`, `.empty`, `.pagination` — feedback banners, framed empty states and pagination controls.

## Responsive behavior

The existing top navigation remains the navigation model. At 960px and below, summary grids and two-column split panels adapt cleanly. At 760px and below, the header wraps cleanly, the navigation remains compact and horizontally scrollable without visible scrollbar clutter, forms collapse to one column, action groups wrap, and comparison tables retain their required columns through accessible horizontal scrolling. The approved wordmark preserves its aspect ratio and contrast inside a white header frame at desktop and mobile sizes.

## Accessibility and print

Focus indicators use a visible teal ring (`#208C80`). Native labels, form controls, buttons and table semantics remain intact. Reduced-motion users receive minimal transitions. Status text remains readable in grayscale. Print CSS hides navigation and controls, removes background washes and surface decoration and keeps report tables and rows together where possible.

## Verification

The visual layer was verified against the running application on `http://127.0.0.1:8002` using headless Chrome captures across guest, Buyer, Reviewer and Admin sessions at desktop (`1440x900`), tablet (`768x1024`) and mobile (`375x812`) viewports. All inspected pages reported zero horizontal overflow (`scrollWidth <= innerWidth`) and verified image loading for the approved branding assets.

`npm run build`, `php artisan view:cache`, `php artisan test` (17 tests, 44 assertions) and `php scripts/verify-milestone.php` (12 checks) pass after the final visual update.
