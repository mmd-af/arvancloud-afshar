# Capacity API (Bruno Collection)

1. Open Bruno → **Open Collection** → select this `bruno/` folder.
2. Select the **`local`** environment (`internalKey` matches `INTERNAL_API_KEY` in `.env`).
3. Run `make fresh` in the project root to reset demo data, then run all folders in order:
   ```bash
   cd bruno && bru run --env local
   ```

## Authentication & Caller Headers

- **Customer requests** (`01-Capacity`, `02-Happy path`, `03-Errors`) send `X-Customer-Id` (do **not** include `X-Internal-Key`, otherwise the caller is elevated to `internal` and ownership/actor behavior changes).
  - Seeded customer IDs (`CustomerSeeder`): `1` = `Acme Cloud Corp` (`customerId`), `2` = `Pars FinTech` (`parsId`), `3` = `Nova AI Lab` (`novaId`).
- **Internal requests** (`04-Internal`) send `X-Internal-Key: {{internalKey}}` without `X-Customer-Id`.
