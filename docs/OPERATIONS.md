# Operations: Failure, Recovery and Growth

This system sits on the path that creates cloud services. If it is down, customers cannot create services. This document explains what happens when parts fail, how to check the system afterwards, and how it grows in a real environment.

## 1. Components

```mermaid
flowchart LR
    N["Nginx :8080"] --> P["PHP-FPM (Laravel API + Filament)"]
    S["Scheduler container: schedule:work"] --> P
    P --> D[("PostgreSQL: source of truth")]
    P -. "helper" .-> R[("Redis: cache + rate limit")]
```

| Container | Role |
|---|---|
| nginx | Web entry point |
| php | Laravel application (API and admin panel) |
| scheduler | Runs `capacity:expire-held` every minute |
| database | PostgreSQL. All state lives here. |
| redis | Cache and rate limiting only |

## 2. What happens when something fails

| Failure | Effect | Recovery |
|---|---|---|
| **App crashes in the middle of a request** | The database transaction is rolled back. There is no half-booked state. | The client retries with the **same Idempotency-Key** and gets exactly one result. |
| **Client times out and retries** | Safe. Same key returns the stored request. | Nothing to do. |
| **PostgreSQL is down** | Create, confirm and cancel fail. `/health` returns 503. No state is lost, because nothing is kept anywhere else. | When the database returns, everything continues. Overdue holds are freed by the scheduler. |
| **Redis is down** | Booking still works. The rate limiter lets requests pass (**fail open**) and logs a warning. `/health` still returns 200 with `status: "degraded"` and `redis: "down"`. | When Redis returns, rate limiting works again. No data to repair. |
| **Scheduler is down** | Holds are not freed on time, so capacity stays blocked longer. Confirm still **rejects expired holds** (409), so no customer gets expired capacity. | When it returns, the next run frees all overdue holds in batches. |
| **Two scheduler runs at once** | Safe. Each request is re-checked under a lock, and only a `held`, overdue request is changed. | Nothing to do. |

## 3. Behavior after recovery is explainable

The assignment asks that behavior after recovery can be explained and checked. Three tools do this.

**1. Event history.** Every state change writes a row in `request_events`: type, old and new status, actor (`customer`, `internal`, `system`), and time. The rows are never updated. For any request you can see what happened and who did it. In the admin panel this is the *Request events* page.

**2. Consistency check.** The command recomputes, from the real requests, what `held` and `confirmed` should be, and compares them with the stored counters (per region and resource, and per customer and resource):

```bash
make artisan cmd="capacity:check"
```

It is read-only and uses one consistent database snapshot (`REPEATABLE READ`). Result: `OK` with exit code 0, or a table of differences with exit code 1. It also warns about held requests that are more than 2 minutes overdue. That is how you see that the scheduler was down.

**3. Manual cleanup.** After a long outage you can free overdue holds immediately:

```bash
make artisan cmd="capacity:expire-held"
```

**Recovery checklist**

1. Check `/health`.
2. Run `capacity:expire-held`.
3. Run `capacity:check`. It should print `OK`.
4. Look at `request_events` with actor `system` for the expiries that were done.

The tests cover these cases: expiry, running expiry twice, confirm after expiry, a corrupted counter found by `capacity:check`, and booking while the rate limiter fails.

## 4. Monitoring (what to watch in production)

| Signal | Why |
|---|---|
| `/health` status | Database or Redis down |
| Count of overdue held requests (shown by `capacity:check`) | Scheduler stopped |
| Rejections by code (`INSUFFICIENT_CAPACITY`, `QUOTA_EXCEEDED`) | Demand and limit problems |
| Hold latency and lock wait time | Hot resources |
| Share of holds that end as `expired` | Customers abandoning, or hold time too long |
| `capacity:check` result (scheduled) | Counter drift |

## 5. How the system grows in a real environment

### Many regions
Capacity rows are already per region, and a request belongs to one region. Each region can have **its own database** (or shard), because a request never needs rows from two regions. A thin routing layer sends the request to the right region. Customer limits are global per resource today. With separate region databases, limits can be split per region or kept in a small central service. This is a design choice to make then.

### Many reads
The capacity view can use **read replicas** or a short cache. The cost is older numbers, so the response should say how old it is. Booking always uses the primary database. We did not cache by default because the first problem in the assignment is stale capacity.

### Very scarce resources (new GPU type, many customers)
Row locks make waiting customers queue at one row. If this becomes a bottleneck: keep transactions short (already true), partition very large pools into several capacity rows (pool shards), or serialize allocation for that resource through a small allocator service. Measure first.

### Asynchronous work
No queue is used today, because everything that must be consistent runs in one transaction. A queue (with workers and Horizon, on Redis) becomes useful for **side effects after a state change**: notify the provisioning system, send webhooks, update billing. Use the **outbox pattern**: write the event in the same transaction as the state change, and let a worker deliver it. The `request_events` table is the natural base for this.

### Expiry at scale
An index on `(status, expires_at)` exists. The job works in batches, one transaction per request. At very high volume, partition the table by date, and run several workers per batch range.

### Provisioning and release
After `confirmed`, a provisioning system builds the real service. A future `released` status frees confirmed capacity when a service is deleted. The provisioner reports back through the same API (internal caller).

### Security
Today the caller provides its identity in a header. In production, identity comes from a gateway or from an API key or token per customer, with TLS (and mutual TLS for internal services). Because identification is in one middleware, the services do not change.

### Reliability
PostgreSQL with replication and automatic failover. Run several app containers behind a load balancer (the app is stateless; sessions are only for the admin panel). Define recovery targets (RPO and RTO) with the business.

### Data lifecycle
Delete old idempotency keys after a retention period. Archive old events and finished requests.

## 6. Known limitations

| Limitation | Note |
|---|---|
| No authentication | Out of scope in the assignment. Identity is trusted from the caller. |
| Admin edits of totals and limits are not audited | Counters are read-only in the panel. A total lower than `held + confirmed` is refused by the database. |
| Individual items (a specific IP) are not tracked | Counts only. The provisioner chooses the real item. |
| `confirmed` is final | A `released` status is a planned step. |
| One database | Fine for the assignment. See "Many regions". |
| Idempotency keys are not cleaned up | See "Data lifecycle". |
| Expiry uses the application clock | In a real setup, use the database time or synchronized clocks. |
