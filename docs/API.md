# API Reference

Base URL: `http://localhost:8080/api/v1`

All requests and responses use JSON. Send `Accept: application/json`.

A ready-to-run collection is in the [`bruno/`](../bruno) folder.

## Headers

| Header | Used by | Meaning |
|---|---|---|
| `X-Customer-Id` | Customers | Numeric customer id. Required for customers. |
| `X-Internal-Key` | Internal services | Secret key (`INTERNAL_API_KEY`; the demo value is in `src/.env.example`). The caller becomes internal. |
| `Idempotency-Key` | Create request | Required. Any unique string (max 255). |

**Customer callers** see only their own requests. **Internal callers** can read, confirm and cancel any request. Creating or checking a request always needs `X-Customer-Id` (see [Assumptions](ASSUMPTIONS.md), A-19 and A-20).

## Endpoints

| Method and path | Who | Success |
|---|---|---|
| `GET /capacity` | customer, internal | 200 |
| `POST /capacity-requests/check` | customer | 200 |
| `POST /capacity-requests` | customer | 201 new, 200 replay |
| `GET /capacity-requests` | customer, internal | 200 |
| `GET /capacity-requests/{id}` | owner, internal | 200 |
| `POST /capacity-requests/{id}/confirm` | owner, internal | 200 |
| `POST /capacity-requests/{id}/cancel` | owner, internal | 200 |
| `GET /health` (outside `/api/v1`) | anyone | 200 or 503 |

### GET /capacity

Free capacity. Without `region`, it returns all active regions. With `?region=thr-1`, one region.

Response: `{ "data": [ ... ] }`. Each entry: `region`, `resource`, `unit`, `total`, `available`, `max_per_request`.

```json
{ "data": [ { "region": "thr-1", "resource": "vcpu", "unit": "cores", "total": 1000, "available": 946, "max_per_request": 128 } ] }
```

Unknown region: 404 `NOT_FOUND`. Inactive region: 422 `VALIDATION_ERROR`.

`available = total - safety_buffer - held - confirmed`. This is a **snapshot**, not a promise.

### POST /capacity-requests/check

"Can I get this?" Nothing is reserved. Nothing is written.

Body (same as create):

```json
{
  "region": "thr-1",
  "items": [
    { "resource": "vcpu", "quantity": 4 },
    { "resource": "ram", "quantity": 8 }
  ]
}
```

Response:

```json
{ "data": { "can_fulfill": true, "items": [
  { "resource": "vcpu", "requested": 4, "available": 946, "ok": true, "reason": null }
] } }
```

`reason` is `null`, `INSUFFICIENT_CAPACITY` or `QUOTA_EXCEEDED`.

Missing capacity or limit is reported inside the items with `can_fulfill: false`. Wrong input (unknown region, resource not sold there, over `max_per_request`, not in contract) returns an error.

### POST /capacity-requests

Holds capacity. Requires `Idempotency-Key`.

```json
{
  "region": "thr-1",
  "label": "virtual-machine",
  "items": [
    { "resource": "vcpu", "quantity": 4 },
    { "resource": "ram", "quantity": 8 },
    { "resource": "nvme_storage", "quantity": 100 }
  ]
}
```

- `region`: region code.
- `label`: optional text.
- `items`: one entry per resource type, `quantity` is a whole number of at least 1.

Response `201` (new) or `200` (same key and same body, replay). The body is the request:

```json
{
  "data": {
    "id": "01a2408d-c11d-7191-a44e-6555c835c9e5",
    "status": "held",
    "region": "thr-1",
    "label": "virtual-machine",
    "expires_at": "2026-12-04T10:26:01Z",
    "confirmed_at": null,
    "cancelled_at": null,
    "created_at": "2026-12-04T10:16:01Z",
    "items": [
      { "resource": "vcpu", "quantity": 4 },
      { "resource": "ram", "quantity": 8 },
      { "resource": "nvme_storage", "quantity": 100 }
    ]
  }
}
```

All items are checked together. If one fails, nothing is held.

### GET /capacity-requests

History, newest first, paginated (default 15). Query: `status` (held, confirmed, cancelled, expired), `per_page`. Internal callers may add `customer_id`. Response: `data` (list of requests) plus the standard Laravel `links` and `meta` (current_page, last_page, per_page, total).

### GET /capacity-requests/{id}

One request with its items. Another customer's request returns 404.

### POST /capacity-requests/{id}/confirm

| Current state | Result |
|---|---|
| held, not expired | 200, becomes `confirmed` |
| confirmed | 200, unchanged |
| held but `expires_at` has passed | 409 `REQUEST_EXPIRED` (nothing changes) |
| cancelled or expired | 409 `INVALID_STATE` |

### POST /capacity-requests/{id}/cancel

| Current state | Result |
|---|---|
| held | 200, becomes `cancelled`, capacity released |
| cancelled | 200, unchanged |
| confirmed or expired | 409 `INVALID_STATE` |

## Errors

Every error has this shape:

```json
{ "error": { "code": "QUOTA_EXCEEDED", "message": "Human readable text", "details": {} } }
```

| HTTP | Code | Meaning |
|---|---|---|
| 401 | `UNKNOWN_CUSTOMER` | `X-Customer-Id` missing, not a number, or no such customer |
| 403 | `NOT_IN_CONTRACT` | The customer has no limit row for a requested resource |
| 404 | `NOT_FOUND` | Request or region not found (also another customer's request) |
| 409 | `INSUFFICIENT_CAPACITY` | Not enough free capacity for at least one item |
| 409 | `QUOTA_EXCEEDED` | The customer's contract limit would be exceeded |
| 409 | `REQUEST_EXPIRED` | Confirm after the hold time ended |
| 409 | `INVALID_STATE` | The action is not allowed in the current status |
| 422 | `VALIDATION_ERROR` | Wrong input, or inactive region |
| 422 | `RESOURCE_NOT_AVAILABLE_IN_REGION` | The resource is not sold in this region |
| 422 | `LIMIT_PER_REQUEST_EXCEEDED` | Quantity is above `max_per_request` |
| 422 | `IDEMPOTENCY_KEY_REUSED` | Same key with a different body |
| 429 | `RATE_LIMITED` | Too many requests. See the `Retry-After` header |
| 500 | `INTERNAL_ERROR` | Unexpected error. No internal details are returned |

## Idempotency

Use a new `Idempotency-Key` for each new intention. If a call times out, **send it again with the same key**: you get the original result, never a second hold.

## Rate limit

Per customer: 120 requests per minute. Internal callers: 600 per minute (`config/capacity.php`). If Redis is down, the limiter **lets requests pass** and logs a warning.

## Health

`GET /health` (no headers needed) checks the database and Redis:

```json
{ "status": "ok", "checks": { "database": "up", "redis": "up" } }
```

| Situation | HTTP | `status` |
|---|---|---|
| Database and Redis up | 200 | `ok` |
| Database up, Redis down | 200 | `degraded` |
| Database down | 503 | `down` |

The database is required. Redis is optional (see [Operations](OPERATIONS.md)).