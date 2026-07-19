# Compact UI Viewport Matrix Report

## Status

Complete. The permanent Dusk smoke test now covers every route named in Task 3, Step 5 of the compact responsive UI implementation plan at both requested widths, while retaining the 320px long-token regression.

## Test Coverage

`tests/Browser/ExampleTest.php` seeds one provider, one subscription, one open outage, and a separate provider with a 255-character unbroken name. Fixture values and the outage timestamp are fixed, the outage belongs to the application's current household, and all created records are removed in a `finally` block.

For every route and viewport, the test conditionally waits for the document, main content, navigation, and Livewire where applicable. It then asserts:

- `document.documentElement.scrollWidth` and `document.body.scrollWidth` do not exceed `window.innerWidth`;
- the main content is visible, non-empty, and contains the route's expected heading;
- the main navigation is visible inside the viewport, contains all four links, and has exactly one current-page link;
- visible navigation links, action links, buttons, and choice labels are at least 40px high;
- visible text inputs, selects, and textareas are at least 40px high and use at least 16px text.

Chrome DevTools device metrics set exact CSS viewport widths without relying on desktop Chrome's outer-window minimum. No sleeps, new dependencies, or application behavior changes were introduced.

## Route and Viewport Results

| Route | Viewport | Document/body width | Main content | Navigation | Visible controls | Result |
| --- | ---: | --- | --- | --- | --- | --- |
| Home (`/`) | 375px | At or below 375px | Present | Reachable; 4 links; 1 current | At least 40px high | Pass |
| Providers index (`/providers`) | 375px | At or below 375px | Present | Reachable; 4 links; 1 current | At least 40px high | Pass |
| Providers create (`/providers/create`) | 375px | At or below 375px | Present | Reachable; 4 links; 1 current | At least 40px high; inputs at least 16px | Pass |
| Subscriptions index (`/subscriptions`) | 375px | At or below 375px | Present | Reachable; 4 links; 1 current | At least 40px high | Pass |
| Subscriptions create (`/subscriptions/create`) | 375px | At or below 375px | Present | Reachable; 4 links; 1 current | At least 40px high; inputs at least 16px | Pass |
| Outages index (`/outages`) | 375px | At or below 375px | Present | Reachable; 4 links; 1 current | At least 40px high | Pass |
| Outages create (`/outages/create`) | 375px | At or below 375px | Present | Reachable; 4 links; 1 current | At least 40px high; inputs at least 16px | Pass |
| Seeded outage detail (`/outages/{outage}`) | 375px | At or below 375px | Present | Reachable; 4 links; 1 current | At least 40px high; inputs at least 16px | Pass |
| Home (`/`) | 1280px | At or below 1280px | Present | Reachable; 4 links; 1 current | At least 40px high | Pass |
| Providers index (`/providers`) | 1280px | At or below 1280px | Present | Reachable; 4 links; 1 current | At least 40px high | Pass |
| Providers create (`/providers/create`) | 1280px | At or below 1280px | Present | Reachable; 4 links; 1 current | At least 40px high; inputs at least 16px | Pass |
| Subscriptions index (`/subscriptions`) | 1280px | At or below 1280px | Present | Reachable; 4 links; 1 current | At least 40px high | Pass |
| Subscriptions create (`/subscriptions/create`) | 1280px | At or below 1280px | Present | Reachable; 4 links; 1 current | At least 40px high; inputs at least 16px | Pass |
| Outages index (`/outages`) | 1280px | At or below 1280px | Present | Reachable; 4 links; 1 current | At least 40px high | Pass |
| Outages create (`/outages/create`) | 1280px | At or below 1280px | Present | Reachable; 4 links; 1 current | At least 40px high; inputs at least 16px | Pass |
| Seeded outage detail (`/outages/{outage}`) | 1280px | At or below 1280px | Present | Reachable; 4 links; 1 current | At least 40px high; inputs at least 16px | Pass |

## Preserved 320px Regression

The provider index was also exercised at an exact 320px viewport with a 255-character unbroken provider name. The document and body stayed within 320px, and both the provider card and heading remained inside the viewport. Result: pass.

## Verification

- Focused Dusk test with `php artisan serve --host=127.0.0.1 --port=8000 --no-reload` and `APP_URL=http://127.0.0.1:8000`: passed, 1 test and 202 assertions in 20.21 seconds.
- `php artisan test`: passed, 61 tests and 148 assertions in 4.11 seconds.
- `npm run build`: passed; Vite 7.3.6 transformed 55 modules and produced the production assets.
- `vendor\bin\pint --test tests/Browser/ExampleTest.php`: passed.
- `git diff --check`: passed for the completed test and report changes.

Screenshots were not captured because the geometry and reachability checks are direct assertions and the complete named route matrix is recorded above.

## Concerns

- Dusk and the Laravel server must share the configured database so the browser process can see the seeded outage. The test removes only records it creates, even if an assertion fails.
- The pre-existing uncommitted workspace files and `database/database.sqlite` change were not included in this work.
