# Cloud Capacity Allocation System

A backend service that manages **cloud resource capacity** (CPU, RAM, storage, GPU, IP addresses, managed services) across regions.

A customer asks for capacity, the system **holds** it for a short time, and the customer then **confirms** or **cancels**. If the customer does nothing, the hold **expires** and the capacity is freed.

This system does not create real servers. It only keeps the numbers and the rules that decide who may take what.

## What problem does it solve?

| Problem in the assignment | How the system solves it |
|---|---|
| A customer sees capacity, but it is gone when creating the service | Capacity is **held** with row locks inside one database transaction. A hold is a promise. A capacity view is only a snapshot. |
| The customer sends a request again because the result is unclear | Every create request has an **Idempotency-Key**. The same key returns the same result. |
| A process starts but never finishes | Every hold has an **expiry time**. A scheduled job frees expired holds. |

More detail is in [docs/DESIGN.md](docs/DESIGN.md).

## Quick start

You need **Docker**, **Docker Compose** and **make**.

```bash
make
```

This one command does everything: creates the `.env` files, builds and starts the containers, installs dependencies, creates the app key, runs migrations and loads the demo data.

| What | Where |
|---|---|
| API | http://localhost:8080/api/v1 |
| Health check | http://localhost:8080/health |
| Admin panel (Filament) | http://localhost:8080/admin |

Admin login: `admin@example.com` / `password` (the admin panel is in Persian)

Other useful commands:

```bash
make test    # run all automated tests
make fresh   # reset the database and demo data
make help    # list all commands
```

## Try the API

Customers are identified with the header `X-Customer-Id` (see [Assumptions](docs/ASSUMPTIONS.md)). The demo customer with id `1` is "Acme Cloud Corp".

```bash
# 1. See free capacity
curl -s http://localhost:8080/api/v1/capacity?region=thr-1 \
  -H "X-Customer-Id: 1" -H "Accept: application/json"

# 2. Hold capacity for a small virtual machine
curl -s -X POST http://localhost:8080/api/v1/capacity-requests \
  -H "X-Customer-Id: 1" -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: demo-key-1" \
  -d '{"region":"thr-1","label":"virtual-machine","items":[{"resource":"vcpu","quantity":4},{"resource":"ram","quantity":8}]}'
```

For a full guided test, open the **Bruno collection** in the [`bruno/`](bruno/) folder (Bruno → Open Collection → choose `bruno/` → select the `local` environment, which `make` creates for you). It contains a happy path, 9 error cases and internal-caller examples.

While you test, open the admin panel to watch capacity numbers, requests and events change.

## Documentation

| File | Content |
|---|---|
| [docs/DESIGN.md](docs/DESIGN.md) | Architecture, data model, lifecycle, concurrency and idempotency |
| [docs/ASSUMPTIONS.md](docs/ASSUMPTIONS.md) | Every assumption made where the assignment was open |
| [docs/API.md](docs/API.md) | Endpoints, examples, status codes and error codes |
| [docs/OPERATIONS.md](docs/OPERATIONS.md) | Failure behavior, recovery, and how the system grows in a real environment |

## Technology

Laravel 13 (PHP 8.5) · PostgreSQL 17 · Redis 8 · Nginx · Filament 5 (admin panel) · Docker Compose · Bruno (API collection)

## Code structure

```
src/app/
  Http/Controllers/Api/V1   thin controllers
  Http/Requests/Api/V1      input validation
  Http/Resources/Api/V1     JSON output
  Http/Middleware           caller identification, rate limit
  Services                  business rules and transactions
  Contracts/Repositories    interfaces
  Repositories              all database queries and row locks
  Models, Enums, Exceptions
  Console/Commands          capacity:expire-held, capacity:check
src/tests/                  automated tests (PostgreSQL, parallel processes)
bruno/                      API collection
docs/                       design documents
```

## Tests

`make test` runs 30 tests with real PostgreSQL in a **separate test database**, so your demo data is never touched. The tests include real parallel requests that fight for the last capacity.

## Out of scope (as stated in the assignment)

Graphical customer interface, full authentication and user management, payments and billing, real VM creation, real multi-region setup.
