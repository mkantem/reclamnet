# Operational Dashboard UI Design

## Objective

Improve the home dashboard so it gives a modern, compact operational overview without adding heavy frontend dependencies. The page should immediately communicate current service health, recent downtime, and claims that need attention.

## Scope

This change applies only to the home dashboard and its empty or partial-data states. Provider, subscription, outage, and claim workflows retain their existing layouts and behavior.

## Information hierarchy

### Page header

The header contains the `Dashboard` title, a short contextual subtitle, a primary `Record outage` action, and a secondary `Add subscription` action. It must remain compact and must not use a large welcome banner.

### Service-health panel

A prominent, compact panel appears before the metrics:

- Show `All services operational` when no outage is active.
- Otherwise show the active-outage count and identify the affected provider and subscription.
- Show the current outage duration and link directly to its details.
- Use a restrained green, amber, or red accent rather than a large solid-color surface.

### Metrics

Show four responsive metric cards:

1. Active subscriptions.
2. Outages recorded in the last 30 days.
3. Total restored-outage downtime in the last 30 days.
4. Claim value, separating approved and pending amounts.

Each card uses concise supporting text and a small inline SVG icon. Icons must be decorative or have an accessible label as appropriate. No icon package is introduced.

### Operational content

The main area uses a two-column desktop layout and a single-column mobile layout:

- `Recent outages` is the primary section. Each entry shows provider, subscription, start time, duration, likely cause, and status.
- `Claims requiring attention` is the secondary section. Each entry shows its period, status, requested value, and relevant next action.
- Active subscriptions appear in a compact service summary rather than oversized cards.

## Responsive behavior

- Support viewport widths down to 320px.
- Header actions wrap or stack without horizontal scrolling.
- Metric cards flow from four columns to two and then one as space decreases.
- Operational sections collapse into one column on mobile.
- Text and values wrap inside cards; long provider or subscription names must not overflow.
- Interactive controls retain accessible touch targets.

## Visual system

Reuse and extend the existing lightweight clean-utility CSS:

- Stronger typographic hierarchy for metrics and section titles.
- Consistent card padding, borders, radii, and subtle shadows.
- Small status accents and badges for operational, active, restored, and claim states.
- System fonts and existing color tokens.
- No webfonts, charting libraries, image assets, or JavaScript UI frameworks.

The production CSS should remain small and the page should remain useful without animation.

## Empty and partial-data states

- No household: show a polished three-step onboarding sequence for provider, subscription, and outage setup.
- Household without subscriptions: make `Add your first subscription` the primary action.
- Subscriptions without outages: show a positive healthy-service state instead of an empty analytics warning.
- No pending claims: explain that claims appear after eligible outages are grouped.
- Missing optional values should render a concise fallback, never an exception or broken layout.

## Data and behavior

Preserve existing domain behavior and household scoping. The dashboard may add small query aggregations needed for active service status and metric summaries, but it must not change compensation calculations, outage state transitions, or claim workflows.

Durations and money must use the application's established timezone, currency, and formatting conventions. Queries must avoid per-row loading where relationships can be eager-loaded.

## Accessibility

- Use semantic headings in order.
- Do not communicate status by color alone.
- Provide visible keyboard focus styles.
- Inline decorative icons use `aria-hidden="true"`.
- Links and buttons use descriptive visible labels.
- Empty states remain understandable to screen-reader users.

## Error handling

The dashboard must render safely when there is no household or only partial setup data. An absent relationship or optional amount must not produce a server error. Existing route and component error handling remains unchanged.

## Verification

- Feature tests cover dashboard rendering with no household, partial setup, healthy subscriptions, active outages, restored outages, and pending claims.
- Assertions verify household scoping and the principal metric values.
- Responsive browser coverage checks 320px, 375px, and desktop widths for overflow and duplicate navigation.
- Run the complete PHP test suite and production asset build.

## Non-goals

- No historical charts or charting library.
- No dashboard filters or configurable widgets.
- No changes to forms outside the dashboard.
- No changes to compensation policy or claim calculations.
