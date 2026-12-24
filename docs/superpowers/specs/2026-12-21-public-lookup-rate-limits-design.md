# Public Lookup Rate Limits — Design

## Intent

Reduce enumeration of student and cabin-registration records through public lookup endpoints without slowing successful lookups or ordinary cabin scheduling.

## Goals

- Limit failed identity lookups to 10 attempts per client IP in a rolling 15-minute window.
- Apply the limit to training-student lookup, fuel-training lookup, and cabin identity verification.
- Preserve each endpoint's existing response format and normal successful behavior.

## Non-goals

- Rate-limit successful lookups, cabin schedule navigation, or successful registration/cancellation.
- Rate-limit `qr_image.php`, which is automatically loaded for displayed results; this leaves its public-ID enumeration risk for separate review.
- Change lookup fields, database queries, or production infrastructure.

## Constraints

- Use the existing file-based `libraries/rate_limit.php` helper; no schema or dependency changes.
- Keep all verification local and database-free where possible. Do not use production data or deploy.
- A limit response must remain valid HTML for lookup endpoints and valid JSON for the cabin endpoint.

## Approaches

1. **Count failed identity attempts only (selected).** Uses the existing per-IP helper, matching the payroll lookup policy. Valid lookups and scheduling remain unaffected, including users behind a shared office IP unless they exceed the failure threshold.
2. **Limit every request.** Simpler to enforce broadly, but would throttle legitimate repeat lookups and cabin interactions, especially behind shared IPs.

The first approach best balances enumeration resistance with the site's expected public workflows.

## Implementation decisions

- Reject requests immediately when the respective bucket already has 10 failures in the prior 900 seconds.
- Count only structurally valid identifiers that fail to match the required active record. Missing or malformed input does not consume an attempt.
- For cabin, use one bucket for lookup and registration/cancellation identity mismatches so callers cannot bypass the limit by switching actions.
- Leave successful identity checks, subsequent reads, registration/cancellation logic, and QR image delivery unchanged.
- Add focused DB-free regression coverage for the failure counter/window and verify each endpoint keeps its response shape.

## Open implementation detail

The exact localized limit message should match the existing endpoint response style; it must not reveal whether an identifier exists.
