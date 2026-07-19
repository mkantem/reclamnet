# Compact Responsive UI Design

## Goal

Give the Laravel and Livewire application a clean, lightweight interface that works comfortably on phones and desktops without adding a component framework, icon package, webfont, or JavaScript UI dependency.

## Visual Direction

Use a restrained utility aesthetic:

- soft gray application background;
- white content surfaces with subtle borders and small shadows;
- teal as the primary action and active-navigation color;
- slate text with strong contrast;
- native system font stack;
- compact spacing and controls without sacrificing touch usability;
- rounded corners used consistently but sparingly;
- inline SVG icons only where they improve recognition.

The interface should feel practical and trustworthy rather than decorative.

## Application Shell

Desktop widths use a fixed, narrow left sidebar containing the product mark and Home, Providers, Subscriptions, and Outages navigation. The content column fills the remaining space and has a readable maximum width.

At mobile widths below 768px, the sidebar becomes a compact top header with horizontally scrollable navigation links. This avoids adding a JavaScript menu and keeps every destination immediately accessible.

The current page is identified through route-aware active navigation styling and `aria-current="page"`.

## Reusable Interface Patterns

The design system lives in `resources/css/app.css` and exposes semantic component classes rather than repeating long style declarations in Blade templates:

- application shell and navigation;
- page headers and action groups;
- cards and responsive card grids;
- buttons with primary, secondary, and quiet variants;
- form grids, grouped sections, labels, hints, controls, and error messages;
- status badges;
- empty states;
- definition-style metadata lists;
- audit timeline;
- accessible focus rings and screen-reader-only text.

Blade templates remain server-rendered and Livewire behavior remains unchanged.

## Page Treatments

### Home

Present a concise dashboard introduction and quick-action cards for adding a provider, adding a subscription, and recording an outage. Do not introduce new database queries or metrics as part of this visual pass.

### Index Pages

Providers, subscriptions, and outages use consistent page headers, a prominent creation action, and responsive cards. Each card displays the most relevant summary information and a clear edit or detail action. Empty states explain the next useful action.

### Forms

Forms use bordered sections with descriptive headings. Fields use a two-column grid on wide screens and a single column on mobile. Long text fields and complex policy controls span the full width. Checkbox controls remain easy to tap. The submit action is visually separated at the bottom.

### Outage Detail

Use a summary card for status and timing, separate cards for restoration, customer-service follow-up, evidence upload, and the audit timeline. Status is expressed with a badge as well as text so meaning does not depend on color.

## Responsive and Accessibility Requirements

- No horizontal page scrolling at 320px viewport width.
- Tap targets are at least 40px high on mobile.
- Inputs use at least 16px font size on mobile to avoid browser zoom.
- Keyboard focus is always visible.
- Labels remain programmatically associated with controls.
- Error text is visibly distinct and does not rely on color alone.
- Color contrast targets WCAG AA.
- Reduced-motion preference disables nonessential transitions.

## Error Handling and Behavior

This pass changes presentation only. Existing validation, persistence, navigation, upload, and Livewire actions remain authoritative. Loading and disabled states may be added with Livewire directives, but no domain behavior or data contract changes are permitted.

## Testing

- Keep all existing feature and unit tests passing.
- Add a feature test that verifies the shared shell renders the main navigation and route-aware current-page state.
- Add view assertions for the principal empty-state and action labels.
- Run the Vite production build to verify CSS compilation.
- Manually inspect Home, Providers, Subscriptions, Outages, each form, and outage detail at approximately 375px and 1280px widths.

## Scope Boundaries

Do not add dark mode, a theme switcher, charts, animation libraries, a JavaScript menu, a CSS component framework, remote assets, or new domain functionality. Claims and reports will adopt these same patterns when their planned tasks are implemented.
