# Design and Architecture

## 1. The problem

A cloud provider sells resources in several regions. Before a service is created, the system must answer: *can this customer get these resources, and can we keep them for a short time?*

The assignment describes three failures. Each one drives a design decision.

| Failure | Cause | Design answer |
|---|---|---|
| Customer sees capacity, then it is gone | Reading and using capacity are separate steps | **Hold** capacity atomically (row locks + one transaction) |
| Customer repeats a request | The result of the first call is unclear | **Idempotency-Key** on every create |
| A process starts and never ends | Nothing frees abandoned work | **Expiry time** + scheduled cleanup |

## 2. Core idea: hold, do not subtract

A request does not take capacity directly. It **holds** it first.

```mermaid
stateDiagram-v2
    [*] --> held: hold (create request)
    held --> confirmed: confirm
    held --> cancelled: cancel
    held --> expired: time is up
    confirmed --> [*]
    cancelled --> [*]
    expired --> [*]
```

Like a cinema seat: the seat is kept for you for a few minutes. If you pay, it is yours. If you leave, it is free again.

For each resource in each region the system keeps three numbers:

```
free = total - safety_buffer - held - confirmed
```

| Transition | held | confirmed |
|---|---|---|
| create (hold) | + quantity | |
| confirm | - quantity | + quantity |
| cancel | - quantity | |
| expire | - quantity | |

The same counters are kept per customer and resource to enforce contract limits.

## 3. Architecture

```mermaid
flowchart LR
    A["Customer panel / automation tool / internal service"] --> B["Routes /api/v1"]
    B --> C["Middleware: IdentifyCaller, FailOpenRateLimit"]
    C --> D["FormRequest (validation)"]
    D --> E["Controller (thin)"]
    E --> F["Service (rules + DB transaction)"]
    F --> G["Repository interface"]
    G --> H[("PostgreSQL")]
    C -. optional .-> I[("Redis")]
    E --> J["API Resource (JSON)"]
```

| Layer | Responsibility |
|---|---|
| Controller | Receives the request, calls one service method, returns a Resource. No logic. |
| FormRequest | Input shape and basic validation. |
| Service | All business rules. Owns the **transaction** and the **lock order**. |
| Repository (interface + implementation) | The only place with database queries. Services never use Eloquent directly. |
| API Resource | One clean JSON format. Dates in ISO 8601 UTC. |

The interfaces live in `app/Contracts/Repositories` and are bound in `AppServiceProvider`. Business logic can be tested and changed without touching database code.

Services run the transaction, not repositories. This keeps one rule in one place: *which rows are locked, in which order.*

## 4. Data model

```mermaid
erDiagram
    REGIONS ||--o{ CAPACITIES : has
    RESOURCE_TYPES ||--o{ CAPACITIES : "sold as"
    CUSTOMERS ||--o{ CUSTOMER_LIMITS : has
    RESOURCE_TYPES ||--o{ CUSTOMER_LIMITS : "limited by"
    CUSTOMERS ||--o{ CAPACITY_REQUESTS : makes
    REGIONS ||--o{ CAPACITY_REQUESTS : "made in"
    CAPACITY_REQUESTS ||--|{ CAPACITY_REQUEST_ITEMS : contains
    RESOURCE_TYPES ||--o{ CAPACITY_REQUEST_ITEMS : "of type"
    CAPACITY_REQUESTS ||--o{ REQUEST_EVENTS : "history"
```

| Table | Purpose |
|---|---|
| `regions` | Locations. `is_active` closes a region. |
| `resource_types` | cpu, ram, storage, gpu, ip, managed service. `kind` is `divisible` (CPU, RAM, storage) or `unit` (counted items). For now it is descriptive: both kinds use whole numbers and follow the same rules. |
| `capacities` | Per region and resource: `total`, `held`, `confirmed`, `safety_buffer`, `max_per_request`. |
| `customers` | Customers. |
| `customer_limits` | Contract limit per customer and resource: `max_amount`, plus `held` and `confirmed` usage. |
| `capacity_requests` | One reservation. UUID id, status, `expires_at`, `idempotency_key`, `request_hash`. |
| `capacity_request_items` | What the request needs (for example a VM = vCPU + RAM + storage + IP). |
| `request_events` | Append-only history of every state change, with the actor (customer, internal, system). |

**Why counters instead of summing requests?** Counters are fast to read and give one row per resource to lock. A separate command (`capacity:check`) compares counters with the real requests to prove they agree.

**Database safety nets** (a second line of defence if code has a bug):

- Numbers are never negative.
- `held + confirmed <= total` on capacities.
- Item quantity is greater than 0.
- Status and actor accept only known values.
- A customer cannot reuse an idempotency key (unique index).

Indexes: `(status, expires_at)` for the expiry job and `(customer_id, created_at)` for history.

## 5. Creating a hold (the heart of the system)

Everything below happens in **one database transaction**.

```mermaid
flowchart TD
    A["Start transaction"] --> B{"Idempotency-Key seen for this customer?"}
    B -- "same body" --> R["Return stored request (200 replay)"]
    B -- "different body" --> X1["422 IDEMPOTENCY_KEY_REUSED"]
    B -- "new" --> C["Validate region and resource types"]
    C --> D["Lock capacity rows (ordered by id), check the resource is sold here and max per request"]
    D --> E["Lock customer limit rows (ordered by id)"]
    E --> F{"Contract has every resource?"}
    F -- no --> X2["403 NOT_IN_CONTRACT"]
    F -- yes --> G{"Free capacity enough for ALL items?"}
    G -- no --> X3["409 INSUFFICIENT_CAPACITY"]
    G -- yes --> H{"Within customer limit for ALL items?"}
    H -- no --> X4["409 QUOTA_EXCEEDED"]
    H -- yes --> I["held + quantity on capacity and limit rows"]
    I --> J["Create request (held), items, event, expires_at = now + 10 min"]
    J --> K["Commit (201)"]
```

**All or nothing.** If one item fails, the whole request fails and nothing is saved.

## 6. Concurrency

Two requests may want the last unit at the same time. The system uses **pessimistic row locks** (`SELECT ... FOR UPDATE`):

1. Lock the capacity rows involved, **ordered by id**.
2. Lock the customer limit rows involved, **ordered by id**.
3. Check the rules on the locked rows.
4. Change the counters and commit.

Locking in the **same order everywhere** (hold, confirm, cancel, expire) prevents deadlocks. Confirm, cancel and expire lock the request row first, then follow the same order.

Locks are held for a very short time: only rows of the requested resources in one region.

The tests prove this with real parallel processes: 20 parallel holds for 5 free units give exactly 5 successes.

## 7. Idempotency

- The client sends `Idempotency-Key` on create.
- The system stores the key with a **SHA-256 hash of the request body** (region, label, items sorted by resource code).
- Same key and same hash returns the stored request (status 200, not 201).
- Same key and a different hash returns 422 `IDEMPOTENCY_KEY_REUSED`.
- Two parallel calls with the same key are safe: a unique index `(customer_id, idempotency_key)` allows only one insert, and the loser reads and replays the winner.
- Confirm and cancel are naturally idempotent: repeating the same action returns 200 without change. A conflicting action returns 409.

## 8. Expiry

- Every hold has `expires_at` (default 10 minutes, `CAPACITY_HOLD_MINUTES`).
- **Correctness does not depend on the scheduler.** Confirm checks `expires_at` itself and returns 409 `REQUEST_EXPIRED`, even if the job has not run yet.
- The scheduler (`php artisan schedule:work` in its own container) runs `capacity:expire-held` every minute. It releases expired holds in batches, one transaction per request. It is safe to run twice or at the same time, because each request is re-checked under a lock.

## 9. Customer limits

Each customer has a contract row per resource type with `max_amount`. The rule is:

```
limit.held + limit.confirmed + quantity <= max_amount
```

No row means the resource is not in the contract (403). Held resources count, so a customer cannot hold more than the contract allows. See [Assumptions](ASSUMPTIONS.md).

## 10. Who is calling

The assignment says authentication is out of scope, but the system must know which customer is calling.

- **Customer:** `X-Customer-Id` (numeric id). The customer sees only their own requests.
- **Internal service:** `X-Internal-Key`. It can read, confirm and cancel any request. Creating or checking still needs `X-Customer-Id`.

This is isolated in one middleware (`IdentifyCaller`), so real authentication (API keys, gateway identity) can replace it without touching the services.

## 11. Errors

Every error under `/api/*` has one JSON shape:

```json
{ "error": { "code": "INSUFFICIENT_CAPACITY", "message": "...", "details": {} } }
```

Codes are stable strings, so automation tools can react to them. The full list is in [API.md](API.md). HTTP status codes use the Symfony `Response` constants.

## 12. Admin panel

Filament is an **internal operations panel**: capacities, customers and limits, requests and the event timeline. Counters (`held`, `confirmed`) are read-only there. Requests and events are read-only. Customers never use it.

## 13. Technology choices

| Choice | Reason |
|---|---|
| **PostgreSQL** | Strong transactions, row locks and CHECK constraints. It is the **only source of truth**. |
| **Redis** | Helper only: cache and rate limiting. If Redis is down, booking still works and the rate limiter fails open. |
| **Laravel** | The language is free to choose. Go is mentioned as a plus in the assignment; Laravel was chosen because it is the author's strongest stack. The design (hold, locks, idempotency, expiry) does not depend on the language. |
| **Docker Compose + Makefile** | One command for a repeatable setup. |
| **No queue worker** | Nothing needs asynchronous work yet. Everything that must be consistent runs in one transaction. |

## 14. Alternatives considered

| Alternative | Why not |
|---|---|
| Optimistic locking (version column + retry) | Under contention for scarce items (new GPUs) most attempts fail and retry. Locks are simpler and fair here. |
| Subtract capacity directly, no hold | Cannot represent "kept for a short time" or abandoned requests. |
| Redis locks | A second system would decide truth. PostgreSQL locks are enough and safer after a failure. |
| One serialized allocator process | Becomes the bottleneck and a single point of failure. Listed as a possible step for extreme hot spots in [OPERATIONS.md](OPERATIONS.md). |
| Cache capacity numbers | It would make the first problem (stale capacity) worse. Reads are cheap on PostgreSQL. |
