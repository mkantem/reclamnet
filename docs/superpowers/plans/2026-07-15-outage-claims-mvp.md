# Superseded: Provider-Agnostic Outage Claims MVP Implementation Plan

> This Next.js-oriented draft is superseded by the approved Laravel implementation specification: [`2026-07-15-outage-claims-laravel-mvp.md`](2026-07-15-outage-claims-laravel-mvp.md). Do not implement this document.

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build a lightweight, self-hosted household application for documenting internet outages, calculating configurable potential credits, tracking claims, and printing evidence reports.

**Architecture:** Implement a Next.js App Router application with server-side route handlers and a SQLite database accessed through Drizzle ORM. Keep provider differences as validated JSON policy data interpreted by one small, pure calculation module; the UI and persistence layers never branch on a provider name. Start as a no-login, single-household installation, but attach every primary record to a household so authentication can be added later without a schema rewrite.

**Tech Stack:** Node.js 22, Next.js 15, TypeScript (strict), React 19, Tailwind CSS, Drizzle ORM + libSQL/SQLite, Zod, Vitest, Playwright.

## Global Constraints

- The initial deploy is self-hosted, single household, and has no external SaaS dependency.
- Store money in integer minor currency units; FCFA sample prices are whole integers.
- Store timestamps as UTC ISO strings and render them in the subscription time zone.
- Never encode Moov Africa or any other provider name in business logic or UI branching.
- A provider policy uses predefined fields only; do not add a generic expression language or arbitrary executable rules.
- Evidence files remain on the local filesystem under `data/evidence/`, outside the public web root.
- Automatic monitoring is opt-in per subscription and creates a *candidate* outage; it must not silently close or submit a claim.

---

## Target File Structure

| Path | Responsibility |
| --- | --- |
| `package.json`, `next.config.ts`, `tsconfig.json`, `vitest.config.ts`, `playwright.config.ts` | Application and test tooling configuration. |
| `src/db/schema.ts`, `src/db/client.ts`, `drizzle/` | SQLite schema, database client, and generated migrations. |
| `src/lib/policy.ts` | Zod policy schema and defaults used by providers. |
| `src/lib/compensation.ts` | Pure, provider-agnostic eligibility, duration, and credit calculations. |
| `src/lib/report.ts` | Report view-model creation and printable HTML data. |
| `src/lib/evidence.ts` | Local evidence-file validation and storage. |
| `src/lib/monitor.ts`, `scripts/monitor.ts` | Opt-in connection checks and candidate-outage detection. |
| `src/app/api/**/route.ts` | Validated CRUD and workflow APIs. |
| `src/app/(app)/**/page.tsx` and `src/components/**` | Dashboard and task-focused browser UI. |
| `src/db/seed.ts`, `tests/e2e/moov-claim.spec.ts` | Moov demonstration dataset and acceptance scenario. |
| `docs/demo/moov-africa-mali.md`, `README.md` | Setup, operational instructions, and demo walkthrough. |

## Data Contract

Create the following entities in `src/db/schema.ts`; IDs are UUID strings, and each table has `createdAt` and `updatedAt` UTC ISO timestamps unless noted.

| Entity | Required fields | Notes |
| --- | --- | --- |
| `households` | `id`, `name`, `timeZone` | Seed one `default-household`. |
| `providers` | `householdId`, `name`, `countryCode`, `website`, `contactsJson`, `officeJson`, `complaintJson`, `ticketPattern`, `responseTargetHours`, `restorationTargetHours`, `claimInstructions`, `requiredEvidenceJson`, `policyJson` | `policyJson` validates against `ProviderPolicy`. |
| `subscriptions` | `householdId`, `providerId`, `name`, `accountReference`, `monthlyPriceMinor`, `currency`, `billingCycle`, `billingAnchorDay`, `timeZone`, `active`, `monitorUrl`, `monitorEnabled` | `billingCycle` is `calendar_month` or `anniversary`. |
| `outages` | `subscriptionId`, `startedAt`, `restoredAt`, `status`, `source`, `classification`, `notes` | Status: `open`, `restored`, `excluded`; source: `manual`, `monitor`; classification is user-confirmed cause. |
| `contacts` | `outageId`, `occurredAt`, `channel`, `contacted`, `ticketReference`, `summary` | Channel: `phone`, `email`, `office`, `web`, `other`. |
| `evidence` | `outageId`, `originalName`, `storedName`, `mimeType`, `sizeBytes`, `capturedAt`, `note` | File bytes live only at `data/evidence/<storedName>`. |
| `claims` | `subscriptionId`, `periodStart`, `periodEnd`, `status`, `requestedAt`, `submittedAt`, `providerReference`, `requestedMinor`, `approvedMinor`, `appliedMinor`, `notes` | Status: `draft`, `requested`, `pending`, `partially_approved`, `approved`, `rejected`, `applied`. |
| `claimItems` | `claimId`, `outageId`, `eligibleMinutes`, `requestedMinor`, `approvedMinutes`, `approvedMinor` | Records claim allocation and supports partial approval. |
| `monitorChecks` | `subscriptionId`, `checkedAt`, `ok`, `statusCode`, `latencyMs`, `error` | Retain the latest 90 days; no provider calls are made. |

`ProviderPolicy` is the sole compensation configuration shape:

```ts
export type ProviderPolicy = {
  eligibilityStart: "outage_start" | "first_report";
  requireCustomerServiceReport: boolean;
  minimumOutageMinutes: number;
  deductibleMinutesPerIncident: number;
  creditUnit: "hour" | "day";
  rounding: "floor" | "ceil" | "exact";
  creditMethod: "proportional_monthly" | "fixed_per_unit";
  fixedCreditMinor: number | null;
  maximumCreditPerPeriodMinor: number | null;
  accumulation: "billing_period" | "carry_forward";
  compensationThresholdMinutes: number;
  excludedClassifications: ("customer_equipment" | "non_payment" | "planned_maintenance" | "other")[];
};
```

`compensationThresholdMinutes` means a balance is displayable as potential credit only once all eligible, unclaimed outage minutes in its accumulation window reach that value. The amount is still calculated from all eligible minutes. This directly models policies such as "one subscription month of accumulated downtime" without creating a special Moov rule.

### Task 1: Scaffold the self-hosted application

**Files:**
- Create: `package.json`, `next.config.ts`, `tsconfig.json`, `postcss.config.mjs`, `tailwind.config.ts`, `vitest.config.ts`, `playwright.config.ts`, `.env.example`
- Create: `src/app/layout.tsx`, `src/app/page.tsx`, `src/app/globals.css`, `tests/unit/smoke.test.ts`

**Interfaces:**
- Produces: `npm run dev`, `npm run build`, `npm run test`, `npm run test:e2e`, and `npm run db:seed` commands.

- [ ] **Step 1: Write the failing smoke test**

```ts
// tests/unit/smoke.test.ts
import { describe, expect, it } from "vitest";

describe("application", () => {
  it("loads the root page module", async () => {
    await expect(import("@/app/page")).resolves.toBeDefined();
  });
});
```

- [ ] **Step 2: Run the test to verify it fails**

Run: `npm test -- tests/unit/smoke.test.ts`

Expected: failure because the package and root page do not exist.

- [ ] **Step 3: Add the minimal application configuration and root page**

Use `create-next-app` defaults with TypeScript, App Router, Tailwind, and `src/`. Set the scripts to `dev`, `build`, `start`, `test` (`vitest run`), `test:watch`, `test:e2e` (`playwright test`), `db:generate`, `db:migrate`, and `db:seed` (`tsx src/db/seed.ts`). The initial page must render `<h1>Connection record</h1>` and a short “No subscriptions yet” empty state.

- [ ] **Step 4: Run the unit test and production build**

Run: `npm test -- tests/unit/smoke.test.ts; npm run build`

Expected: test passes and Next.js completes the production build.

- [ ] **Step 5: Commit**

```bash
git add package.json package-lock.json next.config.ts tsconfig.json postcss.config.mjs tailwind.config.ts vitest.config.ts playwright.config.ts .env.example src tests
git commit -m "chore: scaffold outage claims application"
```

### Task 2: Add SQLite persistence and the provider-policy contract

**Files:**
- Create: `src/db/client.ts`, `src/db/schema.ts`, `drizzle.config.ts`, `src/lib/policy.ts`, `tests/unit/policy.test.ts`
- Create: `drizzle/0000_initial.sql`

**Interfaces:**
- Produces: `providerPolicySchema: z.ZodType<ProviderPolicy>` and `parseProviderPolicy(value: unknown): ProviderPolicy`.
- Produces: Drizzle table exports `households`, `providers`, `subscriptions`, `outages`, `contacts`, `evidence`, `claims`, `claimItems`, `monitorChecks`.

- [ ] **Step 1: Write policy validation tests**

```ts
import { describe, expect, it } from "vitest";
import { parseProviderPolicy } from "@/lib/policy";

it("rejects a fixed-unit policy without a fixed amount", () => {
  expect(() => parseProviderPolicy({
    eligibilityStart: "outage_start", requireCustomerServiceReport: false,
    minimumOutageMinutes: 0, deductibleMinutesPerIncident: 0,
    creditUnit: "hour", rounding: "floor", creditMethod: "fixed_per_unit",
    fixedCreditMinor: null, maximumCreditPerPeriodMinor: null,
    accumulation: "carry_forward", compensationThresholdMinutes: 0,
    excludedClassifications: [],
  })).toThrow("fixedCreditMinor");
});
```

- [ ] **Step 2: Run the test to verify it fails**

Run: `npm test -- tests/unit/policy.test.ts`

Expected: failure because `parseProviderPolicy` does not exist.

- [ ] **Step 3: Implement schema and validation**

Define the tables in the data contract, add foreign keys and indexes on every foreign key plus `outages(subscriptionId, startedAt)`, `contacts(outageId, occurredAt)`, `claims(subscriptionId, periodStart)`, and `monitorChecks(subscriptionId, checkedAt)`. Make policy numeric values non-negative integers. In the Zod refinement, require `fixedCreditMinor !== null` only when `creditMethod === "fixed_per_unit"`; require it to be `null` otherwise. Configure `DATABASE_URL=file:./data/app.db` in `.env.example`.

- [ ] **Step 4: Generate and apply the migration, then run tests**

Run: `npm run db:generate; npm run db:migrate; npm test -- tests/unit/policy.test.ts`

Expected: one initial migration is created, SQLite tables exist, and the test passes.

- [ ] **Step 5: Commit**

```bash
git add src/db src/lib/policy.ts drizzle drizzle.config.ts tests/unit/policy.test.ts .env.example
git commit -m "feat: add provider policy and SQLite schema"
```

### Task 3: Implement deterministic outage and credit calculation

**Files:**
- Create: `src/lib/compensation.ts`, `tests/unit/compensation.test.ts`

**Interfaces:**
- Consumes: `ProviderPolicy` from `@/lib/policy`.
- Produces:

```ts
export type CompensationInput = {
  outage: { startedAt: string; restoredAt: string | null; classification: string | null };
  firstReportAt: string | null;
  monthlyPriceMinor: number;
  periodStart: string;
  periodEnd: string;
};
export type CompensationResult = {
  eligible: boolean; reason: string | null; outageMinutes: number;
  eligibleMinutes: number; billableUnits: number; potentialCreditMinor: number;
};
export function calculateCompensation(input: CompensationInput, policy: ProviderPolicy): CompensationResult;
export function unclaimedEligibleMinutes(results: CompensationResult[], policy: ProviderPolicy): number;
```

- [ ] **Step 1: Write failing calculation tests**

```ts
it("credits a reported two-day outage proportionally", () => {
  const result = calculateCompensation(twoDayReportedOutage, moovPolicy);
  expect(result).toMatchObject({ eligible: true, eligibleMinutes: 2880, billableUnits: 48 });
  expect(result.potentialCreditMinor).toBe(1000); // 15,000 / 30 days * 2 days
});

it("rejects an outage that requires but has no customer-service report", () => {
  expect(calculateCompensation(unreportedOutage, requiredReportPolicy)).toMatchObject({
    eligible: false, reason: "customer_service_report_required",
  });
});
```

- [ ] **Step 2: Run the tests to verify they fail**

Run: `npm test -- tests/unit/compensation.test.ts`

Expected: failure because the calculation module does not exist.

- [ ] **Step 3: Implement calculation semantics**

Calculate only restored incidents. Use `firstReportAt` as the effective start when `eligibilityStart` is `first_report`; reject missing reports when required. Reject matching excluded classifications. Subtract the per-incident deductible, then reject values below the minimum. Convert minutes to 60-minute or 1,440-minute units with `floor`, `ceil`, or exact fractional units. For proportional credit use `monthlyPriceMinor * eligibleMinutes / minutesInBillingPeriod`; for fixed credit multiply fixed amount by units. Round final money down, apply the period cap, and return explicit reason strings. Accumulate only eligible results, and return zero until the configured threshold is met.

- [ ] **Step 4: Run the complete calculation suite**

Run: `npm test -- tests/unit/compensation.test.ts`

Expected: tests pass for threshold, cap, deductible, exclusion, report-start, hourly, daily, and rounding cases.

- [ ] **Step 5: Commit**

```bash
git add src/lib/compensation.ts tests/unit/compensation.test.ts
git commit -m "feat: calculate configurable outage compensation"
```

### Task 4: Build provider and subscription setup workflows

**Files:**
- Create: `src/app/api/providers/route.ts`, `src/app/api/providers/[id]/route.ts`, `src/app/api/subscriptions/route.ts`, `src/app/api/subscriptions/[id]/route.ts`
- Create: `src/app/(app)/providers/page.tsx`, `src/app/(app)/subscriptions/page.tsx`, `src/components/provider-form.tsx`, `src/components/subscription-form.tsx`
- Create: `tests/unit/provider-api.test.ts`

**Interfaces:**
- Consumes: `parseProviderPolicy` and Drizzle tables.
- Produces: `POST /api/providers`, `PATCH /api/providers/:id`, `POST /api/subscriptions`, and `PATCH /api/subscriptions/:id`; successful creation returns JSON `{ id: string }` with HTTP 201.

- [ ] **Step 1: Write failing provider API tests**

```ts
it("creates a provider from configuration instead of a provider-specific type", async () => {
  const response = await POST(requestWithJson({ name: "TestNet", countryCode: "ML", policy: validPolicy }));
  expect(response.status).toBe(201);
  await expect(response.json()).resolves.toMatchObject({ id: expect.any(String) });
});
```

- [ ] **Step 2: Run the test to verify it fails**

Run: `npm test -- tests/unit/provider-api.test.ts`

Expected: failure because the route handler does not exist.

- [ ] **Step 3: Implement validated APIs and forms**

Validate all request JSON with Zod; respond with `{ error: string, fields?: Record<string, string> }` and HTTP 400 for invalid input. The provider form must expose all profile and policy fields from the reference: contacts, office, complaint channels, ticket format, targets, instructions, evidence list, and rule values. The subscription form selects a provider and collects account reference, monthly price, currency, billing cycle, anchor day, time zone, and monitoring options. Do not use special labels or defaults for Moov outside the seeded configuration.

- [ ] **Step 4: Run unit tests and exercise the forms**

Run: `npm test -- tests/unit/provider-api.test.ts; npm run dev`

Expected: test passes; create a provider and subscription in the browser and verify both list pages retain their values after refresh.

- [ ] **Step 5: Commit**

```bash
git add src/app/api/providers src/app/api/subscriptions 'src/app/(app)/providers' 'src/app/(app)/subscriptions' src/components/provider-form.tsx src/components/subscription-form.tsx tests/unit/provider-api.test.ts
git commit -m "feat: configure providers and subscriptions"
```

### Task 5: Record, restore, and document outages

**Files:**
- Create: `src/app/api/outages/route.ts`, `src/app/api/outages/[id]/route.ts`, `src/app/api/outages/[id]/contacts/route.ts`, `src/app/api/outages/[id]/evidence/route.ts`
- Create: `src/app/(app)/outages/page.tsx`, `src/app/(app)/outages/[id]/page.tsx`, `src/components/outage-form.tsx`, `src/components/contact-form.tsx`, `src/components/evidence-upload.tsx`
- Create: `src/lib/evidence.ts`, `tests/unit/evidence.test.ts`, `tests/unit/outage-api.test.ts`

**Interfaces:**
- Produces: outage CRUD, `POST /api/outages/:id/contacts`, and multipart `POST /api/outages/:id/evidence`.
- Produces: `storeEvidence(file: File): Promise<{ storedName: string; mimeType: string; sizeBytes: number }>`.

- [ ] **Step 1: Write failing API and evidence validation tests**

```ts
it("accepts a restored manual outage", async () => {
  const response = await POST(requestWithJson({ subscriptionId, startedAt, restoredAt, source: "manual" }));
  expect(response.status).toBe(201);
});

it("rejects an executable evidence upload", async () => {
  await expect(storeEvidence(file("proof.exe", "application/x-msdownload"))).rejects.toThrow("Unsupported evidence type");
});
```

- [ ] **Step 2: Run the tests to verify they fail**

Run: `npm test -- tests/unit/outage-api.test.ts tests/unit/evidence.test.ts`

Expected: failure because the API and evidence module do not exist.

- [ ] **Step 3: Implement the workflow**

Allow manual start time, optional restoration time, notes, and classification. Reject restoration before start. Allow contact records with a ticket reference and chronological follow-ups. Permit PNG, JPEG, WebP, PDF, and plain-text evidence up to 10 MB; generate a random stored filename, create `data/evidence/` recursively, and never accept path separators from the original name. The detail page must show the chronological evidence timeline and allow an open outage to be marked restored.

- [ ] **Step 4: Run tests and manually verify an outage record**

Run: `npm test -- tests/unit/outage-api.test.ts tests/unit/evidence.test.ts`

Expected: tests pass; browser flow can create an outage, add a 1213 call reference, upload a PNG, and restore it.

- [ ] **Step 5: Commit**

```bash
git add src/app/api/outages 'src/app/(app)/outages' src/components/outage-form.tsx src/components/contact-form.tsx src/components/evidence-upload.tsx src/lib/evidence.ts tests/unit/outage-api.test.ts tests/unit/evidence.test.ts
git commit -m "feat: document outages contacts and evidence"
```

### Task 6: Surface eligible balances and create claims

**Files:**
- Create: `src/lib/claim-service.ts`, `src/app/api/subscriptions/[id]/balance/route.ts`, `src/app/api/claims/route.ts`, `src/app/api/claims/[id]/route.ts`
- Create: `src/app/(app)/claims/page.tsx`, `src/app/(app)/claims/[id]/page.tsx`, `src/components/claim-form.tsx`, `src/components/claim-status-form.tsx`
- Create: `tests/unit/claim-service.test.ts`

**Interfaces:**
- Consumes: `calculateCompensation`, persisted contacts, outages, existing `claimItems`, provider policy, and billing-period bounds.
- Produces:

```ts
export function getClaimableBalance(subscriptionId: string, at: Date): Promise<{
  periodStart: string; periodEnd: string; eligibleMinutes: number; potentialCreditMinor: number; outageIds: string[];
}>;
export function createClaim(input: { subscriptionId: string; outageIds: string[]; notes?: string }): Promise<{ id: string }>;
```

- [ ] **Step 1: Write failing balance and partial-approval tests**

```ts
it("carries Moov-style eligible time forward until the one-month threshold", async () => {
  await insertEligibleOutages(43200); // 30 days in minutes
  await expect(getClaimableBalance(subscriptionId, new Date("2026-03-31"))).resolves.toMatchObject({ eligibleMinutes: 43200 });
});

it("retains the unapproved value after a partial claim approval", async () => {
  const claim = await createClaim({ subscriptionId, outageIds: [outageId] });
  await updateClaimApproval(claim.id, { approvedMinor: 500 });
  await expect(getClaimableBalance(subscriptionId, now)).resolves.toMatchObject({ potentialCreditMinor: 500 });
});
```

- [ ] **Step 2: Run the tests to verify they fail**

Run: `npm test -- tests/unit/claim-service.test.ts`

Expected: failure because the claim service does not exist.

- [ ] **Step 3: Implement claims and status tracking**

Calculate balances per calendar or anniversary billing period unless the policy says `carry_forward`. Exclude only the already approved portion of claim items; drafts and pending claims reserve no balance. When creating a claim, snapshot each selected outage’s eligible minutes and requested amount into `claimItems`, and reject duplicate outage IDs. The status form supports requested/submitted dates, provider reference, requested/approved/applied money, and every listed claim status. Set `partially_approved` automatically when approved money is greater than zero and less than requested money.

- [ ] **Step 4: Run the claim suite and test a browser claim**

Run: `npm test -- tests/unit/claim-service.test.ts`

Expected: tests pass; select eligible outages, create a draft, enter a partial approval, and observe the remaining balance.

- [ ] **Step 5: Commit**

```bash
git add src/lib/claim-service.ts src/app/api/subscriptions src/app/api/claims 'src/app/(app)/claims' src/components/claim-form.tsx src/components/claim-status-form.tsx tests/unit/claim-service.test.ts
git commit -m "feat: calculate balances and track claims"
```

### Task 7: Generate an evidence-based printable claim report

**Files:**
- Create: `src/lib/report.ts`, `src/app/claims/[id]/print/page.tsx`, `src/app/api/claims/[id]/report/route.ts`, `src/components/print-button.tsx`, `tests/unit/report.test.ts`
- Modify: `src/app/(app)/claims/[id]/page.tsx`

**Interfaces:**
- Produces:

```ts
export type ClaimReport = { provider: string; subscription: string; claim: { id: string; status: string; requestedMinor: number; currency: string }; outages: Array<{ startedAt: string; restoredAt: string; durationMinutes: number; contacts: Array<{ occurredAt: string; channel: string; ticketReference: string | null }>; evidence: Array<{ originalName: string; capturedAt: string | null }> }> };
export function buildClaimReport(claimId: string): Promise<ClaimReport>;
```

- [ ] **Step 1: Write a failing report test**

```ts
it("includes outage timing, customer-service contacts, and evidence names", async () => {
  const report = await buildClaimReport(claimId);
  expect(report.outages[0]).toMatchObject({ durationMinutes: 2880, contacts: [{ ticketReference: "1213-001" }] });
  expect(report.outages[0].evidence[0].originalName).toBe("router-status.png");
});
```

- [ ] **Step 2: Run the test to verify it fails**

Run: `npm test -- tests/unit/report.test.ts`

Expected: failure because the report builder does not exist.

- [ ] **Step 3: Implement the report view and print style**

Build one report from database values only: provider contacts and office address, subscription/account reference, claim status and amount, outage table, each call/ticket, evidence filename/captured time/note, policy notes, and a signature line. Render it at a stable print URL with an explicit `Print report` button calling `window.print()`. Add `@media print` rules that hide navigation and preserve tables; provide JSON from the API route for future PDF export without adding a PDF package to the MVP.

- [ ] **Step 4: Run tests and print-preview the report**

Run: `npm test -- tests/unit/report.test.ts; npm run dev`

Expected: test passes; browser print preview shows a one-document office-ready timeline without application navigation.

- [ ] **Step 5: Commit**

```bash
git add src/lib/report.ts src/app/claims/[id]/print src/app/api/claims src/components/print-button.tsx 'src/app/(app)/claims/[id]/page.tsx' tests/unit/report.test.ts
git commit -m "feat: generate printable claim evidence reports"
```

### Task 8: Add opt-in automatic outage detection

**Files:**
- Create: `src/lib/monitor.ts`, `scripts/monitor.ts`, `tests/unit/monitor.test.ts`
- Modify: `package.json`, `src/app/(app)/subscriptions/page.tsx`, `README.md`

**Interfaces:**
- Produces: `runMonitoringCheck(now: Date, fetchImpl: typeof fetch): Promise<{ checked: number; failures: number }>`.
- Operational command: `npm run monitor` for an external cron scheduler every five minutes.

- [ ] **Step 1: Write failing monitor tests**

```ts
it("opens one candidate outage after three failed checks", async () => {
  await seedMonitoringSubscription({ monitorEnabled: true, monitorUrl: "https://example.test/health" });
  await runMonitoringCheck(now, failingFetch);
  await runMonitoringCheck(addMinutes(now, 5), failingFetch);
  await runMonitoringCheck(addMinutes(now, 10), failingFetch);
  expect(await activeCandidateOutages()).toHaveLength(1);
});

it("does not close a candidate outage after one successful check", async () => {
  // A user must review and restore it manually.
  await runMonitoringCheck(now, okFetch);
  expect(await activeCandidateOutages()).toHaveLength(1);
});
```

- [ ] **Step 2: Run the tests to verify they fail**

Run: `npm test -- tests/unit/monitor.test.ts`

Expected: failure because the monitor module does not exist.

- [ ] **Step 3: Implement monitoring with conservative semantics**

For each active subscription with monitoring enabled and an HTTPS URL, execute a `HEAD` request with a ten-second timeout, recording every outcome. After three consecutive failed checks, create at most one open `source: "monitor"` outage with notes identifying it as a candidate. Never automatically restore it. Document a cron invocation such as `*/5 * * * * cd /app && npm run monitor` and the fact that this checks endpoint reachability, not definitive provider service status.

- [ ] **Step 4: Run tests and execute a dry monitor run**

Run: `npm test -- tests/unit/monitor.test.ts; npm run monitor`

Expected: unit tests pass; the command returns a count and does not modify manually recorded outages.

- [ ] **Step 5: Commit**

```bash
git add src/lib/monitor.ts scripts/monitor.ts tests/unit/monitor.test.ts package.json 'src/app/(app)/subscriptions/page.tsx' README.md
git commit -m "feat: detect candidate outages through opt-in monitoring"
```

### Task 9: Seed Moov Mali and a contrasting provider

**Files:**
- Create: `src/db/seed.ts`, `tests/unit/seed.test.ts`
- Modify: `README.md`

**Interfaces:**
- Produces: `seedDemoData(): Promise<{ moovSubscriptionId: string; moovClaimId: string; alternativeProviderId: string }>`.

- [ ] **Step 1: Write failing seed assertions**

```ts
it("creates the complete Moov Mali demonstration case", async () => {
  const seeded = await seedDemoData();
  expect(await providerContact(seeded.moovSubscriptionId)).toContain("1213");
  expect(await outagesForSubscription(seeded.moovSubscriptionId)).toHaveLength(3);
  expect(await claimStatuses(seeded.moovSubscriptionId)).toEqual(expect.arrayContaining(["approved", "partially_approved", "pending"]));
});
```

- [ ] **Step 2: Run the test to verify it fails**

Run: `npm test -- tests/unit/seed.test.ts`

Expected: failure because the demo seed does not exist.

- [ ] **Step 3: Implement deterministic demonstration data**

Set the Moov provider country to `ML`, customer-service number to `1213`, and sample subscription price to `15000` FCFA. Use calendar months, report-required eligibility, daily proportional calculation, carry-forward accumulation, and a 43,200-minute threshold. Seed: a two-day January outage reported at 09:30 with an approved claim; a seven-day February outage reported at 14:15 with a partially approved claim; and a later March outage reported at 18:00 with a pending claim. Add enough explicitly dated, uncompensated restored outages to reach exactly 43,200 accumulated eligible minutes, while preserving the required three named scenario incidents. Create a “Sahara Wireless” provider using an hourly, fixed 100 FCFA, 60-minute minimum, 30-minute deductible, floor rounding, and per-billing-period accumulation policy. Make seed reruns idempotent by deleting only demo household records first.

- [ ] **Step 4: Run the seed test and seed command**

Run: `npm test -- tests/unit/seed.test.ts; npm run db:seed`

Expected: test passes; command prints the Moov claim ID and alternative-provider ID.

- [ ] **Step 5: Commit**

```bash
git add src/db/seed.ts tests/unit/seed.test.ts README.md
git commit -m "feat: add Moov Mali demonstration data"
```

### Task 10: Prove the acceptance scenario end to end and document operation

**Files:**
- Create: `tests/e2e/moov-claim.spec.ts`, `docs/demo/moov-africa-mali.md`, `docs/operations/self-hosting.md`
- Modify: `README.md`, `.env.example`

**Interfaces:**
- Consumes: seeded demo data, provider/subscription/outage/claim UI, and `/claims/:id/print`.
- Produces: a reproducible Moov Mali end-to-end acceptance test and deployment guide.

- [ ] **Step 1: Write the failing Playwright acceptance test**

```ts
test("Moov Mali history reaches an office-printable claim report", async ({ page }) => {
  await page.goto("/");
  await expect(page.getByText("Moov Africa Fibre Mali")).toBeVisible();
  await page.getByRole("link", { name: "Claims" }).click();
  await expect(page.getByText("partially approved")).toBeVisible();
  await page.getByRole("link", { name: "Print report" }).first().click();
  await expect(page.getByText("1213")).toBeVisible();
  await expect(page.getByText("Outage evidence timeline")).toBeVisible();
});
```

- [ ] **Step 2: Run it to verify it fails**

Run: `npm run db:seed; npm run test:e2e -- tests/e2e/moov-claim.spec.ts`

Expected: failure until the app exposes the required navigation, seeded data, and printable report.

- [ ] **Step 3: Complete accessibility and documentation gaps revealed by the test**

Ensure all form controls have visible labels, claim statuses are human-readable, and the dashboard provides links to providers, subscriptions, outages, and claims. Document local startup, Docker-independent Node deployment, SQLite backup (`copy data/app.db while the process is stopped`), evidence backup (`copy data/evidence/`), migrations, environment variables, cron monitoring, the complete Moov walkthrough, the expected partial/pending/approved statuses, and the contrasting Sahara Wireless calculation.

- [ ] **Step 4: Execute the full verification suite**

Run: `npm run db:migrate; npm run db:seed; npm test; npm run build; npm run test:e2e`

Expected: migrations and seed finish, all unit tests pass, production build succeeds, and the Moov browser scenario passes.

- [ ] **Step 5: Commit**

```bash
git add tests/e2e/moov-claim.spec.ts docs/demo/moov-africa-mali.md docs/operations/self-hosting.md README.md .env.example
git commit -m "test: cover Moov Mali compensation workflow"
```

## Requirement Coverage Review

- Provider profiles, manual provider creation, and all requested contact/claim metadata are in Tasks 2 and 4.
- Manual outages, customer contacts, tickets, restoration timing, notes, screenshots, and call evidence are in Task 5.
- Duration, reporting-time eligibility, thresholds, deductibles, rounding, fixed/proportional rates, caps, exclusions, and carry-forward/billing-period accumulation are implemented and tested in Task 3.
- Claim grouping, requested/approved/applied tracking, pending and partial approval, and residual balance calculation are in Task 6.
- Evidence-based print reports are Task 7; optional automatic detection is Task 8.
- The exact Moov Mali scenario, seed data, test, documentation, and a contrasting provider are Tasks 9–10.

## Deferred Scope

- User accounts, multi-household sharing, organisations, reusable community templates, provider integrations, outbound claim submission, and automatic PDF binary export are deliberately excluded from this MVP. The household foreign key, normalized provider/subscription records, JSON report API, and config-only policies preserve a direct path to each later feature.
