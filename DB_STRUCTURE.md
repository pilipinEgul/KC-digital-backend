# KC Database Structure

A clean 3-tier naming convention for KC business tables. Framework/vendor
tables (Laravel, Sanctum, Spatie, queue, cache) and security infra
(`api_clients`, `login_histories`) keep their standard names.

## The three tiers — `kc_i_` → `kc_t_` → `kc_l_`

| Prefix | Tier | Meaning | Examples |
|--------|------|---------|----------|
| **`kc_i_`** | **Setup / master (info)** | Reference data that is *involved when a transaction begins*. | `kc_i_accounts` (chart of accounts), `kc_i_brands`, `kc_i_vacancies`, `kc_i_applications`, `kc_i_discovery_calls` |
| **`kc_t_`** | **Transactions (money)** | Events where money is involved — sales, purchases, payments, payouts, payroll, refunds. | `kc_t_transactions` |
| **`kc_l_`** | **Ledger (reports)** | Double-entry postings the reports read from. | `kc_l_journal_entries`, `kc_l_journal_lines` |

## The flow: i → t → l

1. **`kc_i_` (begin):** a transaction references setup/master data — e.g. the
   account in `kc_i_accounts`, the brand in `kc_i_brands`.
2. **`kc_t_` (money):** a row is created in `kc_t_transactions`
   (kind = sale/purchase/payment/payout/payroll/refund, an amount, a party).
3. **`kc_l_` (ledger, for reports):** posting the transaction writes a balanced
   double-entry into `kc_l_journal_entries` + `kc_l_journal_lines`
   (`source = 'transaction'`), and `kc_t_transactions.journal_entry_id` links
   back. Reports (e.g. trial balance) read only from `kc_l_`.

```
kc_i_accounts ──referenced by──► kc_t_transactions ──posts──► kc_l_journal_entries
                                                              └► kc_l_journal_lines
```

`App\Modules\Accounting\Services\LedgerService::post($txn)` performs the t → l
step (auto-derives a balanced entry from the transaction kind, or accepts
explicit lines). `trialBalance()` produces the report.

## API (all under `/api/v1/admin`, admin/superadmin only)

| Method | Route | Tier |
|--------|-------|------|
| GET/POST | `/journal` | `kc_l_` — manual ledger postings + reads |
| GET/POST | `/transactions` | `kc_t_` — create money events (auto-posts to ledger) |
| GET | `/ledger/trial-balance` | `kc_l_` — report |

## Notes

- **Renames preserve data** (Postgres table renames keep rows + foreign keys),
  so the migrations are safe to run on an existing database.
- **Columns** keep conventional names (`id`, `created_at`, `account_code`, …)
  rather than a prefix — prefixing columns would fight Eloquent/framework
  conventions. The cleanup is at the table/structure level.
- Future money domains (invoices, payroll runs, requisitions, creator payouts)
  should be added as `kc_t_*` tables that call `LedgerService::post()` so they
  flow into `kc_l_` for reporting; their master data goes in `kc_i_*`.
