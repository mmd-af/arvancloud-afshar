# Assumptions

The assignment leaves many details open. This file lists every assumption made. Each one explains **what** was assumed and **why**.

## Resources and capacity

| ID | Assumption | Reason |
|---|---|---|
| A-01 | A "product" is a **resource type** (vCPU, RAM, storage, GPU, IP, managed service). A service such as a virtual machine is a **request with several items**. | Keeps the model small. The assignment says one request can need several resources. |
| A-02 | One request belongs to **one region**. | A service is created in one place. |
| A-03 | All quantities are **whole numbers in base units** (cores, GB, number of items). | Avoids rounding errors. |
| A-04 | Resources of kind `unit` (GPU, IP, managed service) are **counted**. Individual items (a specific IP address) are not tracked. The `kind` field (`divisible` / `unit`) is descriptive for now; both kinds follow the same rules. | Choosing the real item is the job of the provisioning system, which is out of scope. |
| A-05 | If a region has **no capacity row** for a resource, the resource is **not sold** there (422). An inactive region rejects all requests (422). | Simple way to say "not available here". |
| A-06 | `safety_buffer` is never sold. `max_per_request` limits one request. Both are set **per region and resource**. | The assignment says sales limits differ between products. |

## Customers and limits

| ID | Assumption | Reason |
|---|---|---|
| A-07 | Each customer has a limit **per resource type**, counted across all regions. | Contracts are usually per product, not per location. |
| A-08 | **No limit row means the resource is not in the contract** (403 `NOT_IN_CONTRACT`). | Safer than allowing by default. |
| A-09 | **Held resources count** against the limit, together with confirmed ones. | Otherwise a customer could hold more than the contract allows. |

## Request lifecycle

| ID | Assumption | Reason |
|---|---|---|
| A-10 | Statuses are `held`, `confirmed`, `cancelled`, `expired`. | Covers finish, cancel and abandon from the assignment. |
| A-11 | A hold lasts **10 minutes** for every request. It can be changed with `CAPACITY_HOLD_MINUTES`. | Simple and configurable. |
| A-12 | Confirm after `expires_at` is **rejected** (409 `REQUEST_EXPIRED`), even if the cleanup job has not run yet. | Correctness must not depend on a scheduler. |
| A-13 | `confirmed` is **final** in this system. Cancelling a confirmed request gives 409. Releasing capacity when a service is deleted is out of scope. | Service deletion belongs to the provisioning system. A `released` status is a future step. |
| A-14 | Repeating the **same** action (confirm a confirmed request, cancel a cancelled one) returns 200 with no change. A **conflicting** action returns 409 `INVALID_STATE`. | Safe retries for automation tools. |
| A-15 | A request that is **rejected** (no capacity, over limit, validation) is **not stored**. Only accepted holds create rows and events. | Keeps the tables small. A rejected attempt changes nothing, so it can simply be retried. |
| A-16 | A request is **all or nothing**: if one item fails, nothing is held. | A service that gets only part of its resources is useless. |

## Idempotency

| ID | Assumption | Reason |
|---|---|---|
| A-17 | The idempotency key is unique **per customer**. Same key and same body replays the result. Same key and a different body gives 422. | Common practice, prevents accidental misuse. |
| A-18 | Keys are kept as long as the request row exists. Cleanup of old keys is not implemented. | Not needed for this size. Listed in [OPERATIONS.md](OPERATIONS.md). |

## Callers and identity

| ID | Assumption | Reason |
|---|---|---|
| A-19 | **Authentication is out of scope.** The caller's platform (the existing customer panel, an API gateway) provides the customer id in `X-Customer-Id`. The system trusts it. | The assignment lists authentication and user management as out of scope. The system still needs to know the customer because of limits. |
| A-20 | Internal services use `X-Internal-Key`. They can read, confirm and cancel any request. Creating or checking a request still needs `X-Customer-Id`. | The assignment says internal services use the system. |
| A-21 | A customer cannot see another customer's request. It looks like "not found" (404). | Does not reveal that the request exists. |
| A-22 | The same capacity view is available to every caller. | Capacity is not secret between customers. |

## Reading and checking capacity

| ID | Assumption | Reason |
|---|---|---|
| A-23 | A capacity view and the `check` endpoint are **snapshots**, not promises. Only a hold guarantees capacity. | This answers the first problem in the assignment. |
| A-24 | The `check` endpoint does not lock or write anything. | It must be cheap and safe to call often. |

## Platform and operations

| ID | Assumption | Reason |
|---|---|---|
| A-25 | PostgreSQL is the **only source of truth**. Redis is a helper (cache, rate limit). Booking works when Redis is down. | The assignment says parts of the infrastructure may be down. |
| A-26 | All times are stored and returned in **UTC** (ISO 8601). | No timezone confusion. |
| A-27 | Expiry uses the application server's clock. | Simple. Clock differences are a growth topic. |
| A-28 | Admin changes to totals and limits in the Filament panel are **not audited**. The database refuses a total lower than `held + confirmed`. | Scope. Listed as a limitation in [OPERATIONS.md](OPERATIONS.md). |
| A-29 | Demo data (regions, resources, customers) exists only to make testing easy. It is not meant to be realistic. | The assignment does not give real numbers. |
