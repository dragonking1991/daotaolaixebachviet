# Public Lookup Rate Limits Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Limit repeated failed identity lookups in the training, fuel-training, and cabin flows without throttling successful user actions.

**Architecture:** Reuse `libraries/rate_limit.php` with separate endpoint buckets for training and fuel lookups and one shared cabin identity bucket. Add DB-free regression checks for the selected threshold, expiry, endpoint wiring, and response contracts.

**Tech Stack:** PHP 7.4/8.3, existing file-based rate-limit helper, CLI regression scripts, Docker test images.

**Spec:** `docs/superpowers/specs/2026-12-21-public-lookup-rate-limits-design.md`

## Global Constraints

- Limit failed identity lookups to 10 attempts per client IP in a rolling 15-minute window.
- Apply the limit to training-student lookup, fuel-training lookup, and cabin identity verification.
- Preserve each endpoint's existing response format and normal successful behavior.
- Use the existing file-based `libraries/rate_limit.php` helper; no schema or dependency changes.
- Keep all verification local and database-free where possible. Do not use production data or deploy.
- A limit response must remain valid HTML for lookup endpoints and valid JSON for the cabin endpoint.
- Missing or malformed input does not consume an attempt.
- For cabin, use one bucket for lookup and registration/cancellation identity mismatches.
- Do not rate-limit successful lookups, cabin schedule navigation, successful registration/cancellation, or `qr_image.php`.

## Review Focus

- Shared-IP users could be blocked by another user's failed attempts; ensure only identity mismatches against valid submissions count.
- A blocked request must not execute the identity database query; assert the gate precedes lookup in each endpoint.
- Cabin lookup, registration, and cancellation must share a bucket; test that switching actions cannot bypass the threshold.
- Successful identity checks must not increment the failure bucket; test that valid results stay unthrottled.
- Existing HTML/JSON consumers must still render the limit response; assert the response shape remains intact.

---

### Task 1: Add DB-Free Rate-Limit Contract Tests

**Files:**
- Modify: `scripts/regression_security_hardening.php`
- Test: `scripts/regression_security_hardening.php`

**Interfaces:**
- Consumes: `rate_limit_exceeded($bucket, $max, $window, $key)` and `rate_limit_hit($bucket, $window, $key)`.
- Produces: Regression assertions for the 10/900-second policy, expiry, independent buckets, endpoint gate ordering, and response contracts.

- [ ] **Step 1: Write failing tests**

Add DB-free assertions for:
- The 10th recorded failure reaches the configured threshold; a different key remains unaffected.
- Entries older than 900 seconds do not count.
- `ajax/tracuu_daotao.php` and `ajax/tracuu_xangdau.php` contain an endpoint limit gate before their identity query and record only the no-match path.
- `ajax/cabin_dangky.php` applies one `cabin_identity` gate to the lookup and identity-mismatch paths for register/cancel, while retaining JSON responses.

- [ ] **Step 2: Run tests and confirm expected failures**

Run: `docker run --rm --network none -v "$PWD:/app:ro" -w /app --entrypoint php php83-ext-test scripts/regression_security_hardening.php`
Expected: FAIL because the three endpoints do not yet wire the selected policy; test syntax and the existing assertions remain valid.

- [ ] **Step 3: Run the same tests under PHP 7.4**

Run: `docker run --rm --network none -v "$PWD:/app:ro" -w /app --entrypoint php daotaolaixebachvieteduvn-web:latest scripts/regression_security_hardening.php`
Expected: The same intended policy assertions fail without parse/runtime errors.

---

### Task 2: Protect Training and Fuel-Training Lookups

**Files:**
- Modify: `ajax/tracuu_daotao.php`
- Modify: `ajax/tracuu_xangdau.php`
- Test: `scripts/regression_security_hardening.php`

**Interfaces:**
- Consumes: The test contracts from Task 1 and existing `rate_limit.php` functions.
- Produces: Separate `tracuu_daotao` and `tracuu_xangdau` buckets, each with a 10-failure/900-second per-IP limit.

- [ ] **Step 1: Confirm Task 1 tests fail for the missing endpoint gates**

Run: `docker run --rm --network none -v "$PWD:/app:ro" -w /app --entrypoint php php83-ext-test scripts/regression_security_hardening.php`
Expected: The training and fuel endpoint contract assertions fail.

- [ ] **Step 2: Add the pre-query limit gates and failed-identity counters**

Return the existing localized HTML response style when blocked. Check the limit before querying identity data, and record a failure only when a structurally valid identifier does not match an active record.

- [ ] **Step 3: Run focused regressions on PHP 8.3**

Run: `docker run --rm --network none -v "$PWD:/app:ro" -w /app --entrypoint php php83-ext-test scripts/regression_security_hardening.php`
Expected: Training and fuel endpoint assertions pass.

---

### Task 3: Protect Cabin Identity Verification

**Files:**
- Modify: `ajax/cabin_dangky.php`
- Test: `scripts/regression_security_hardening.php`

**Interfaces:**
- Consumes: The `cabin_identity` contract from Task 1 and existing rate-limit functions.
- Produces: One shared 10-failure/900-second bucket for lookup and identity mismatches in register/cancel.

- [ ] **Step 1: Confirm Task 1 cabin assertions fail**

Run: `docker run --rm --network none -v "$PWD:/app:ro" -w /app --entrypoint php php83-ext-test scripts/regression_security_hardening.php`
Expected: Cabin policy assertions fail before the endpoint is changed.

- [ ] **Step 2: Add the shared pre-query gate and count valid-identity mismatches**

Use the existing JSON response contract for a blocked request. Do not count malformed/missing input, invalid scheduling data, or unsuccessful capacity checks as identity failures.

- [ ] **Step 3: Run focused regressions on PHP 8.3**

Run: `docker run --rm --network none -v "$PWD:/app:ro" -w /app --entrypoint php php83-ext-test scripts/regression_security_hardening.php`
Expected: Cabin policy and JSON contract assertions pass.

---

### Task 4: Verify Cross-Version Compatibility

**Files:**
- Verify: `ajax/tracuu_daotao.php`
- Verify: `ajax/tracuu_xangdau.php`
- Verify: `ajax/cabin_dangky.php`
- Modify: `docs/en/SECURITY.md`
- Modify: `docs/en/ROADMAP.md`
- Verify: `scripts/regression_security_hardening.php`

**Interfaces:**
- Consumes: All changes from Tasks 1–3.
- Produces: Passing DB-free regression runs and PHP syntax checks on both supported test runtimes.

- [ ] **Step 1: Run the full DB-free hardening regression on PHP 8.3**

Run: `docker run --rm --network none -v "$PWD:/app:ro" -w /app --entrypoint php php83-ext-test scripts/regression_security_hardening.php`
Expected: `OK security hardening`.

- [ ] **Step 2: Run the full DB-free hardening regression on PHP 7.4**

Run: `docker run --rm --network none -v "$PWD:/app:ro" -w /app --entrypoint php daotaolaixebachvieteduvn-web:latest scripts/regression_security_hardening.php`
Expected: `OK security hardening`.

- [ ] **Step 3: Lint the changed PHP files on both runtimes**

Run `php -l` for the four changed PHP files in each Docker runtime.
Expected: No syntax errors.

- [ ] **Step 4: Review the final diff and keep database-backed staging marked pending**

Update `SECURITY.md` with the added endpoint coverage and `ROADMAP.md` with local evidence while leaving database-backed staging pending. Confirm successful lookup behavior and output formats are unchanged by source review. Do not connect to production data or deploy.
