# Database Administration Final Project — Instructions

## Objective

Build a working database-driven information system on **PostgreSQL**, connected to an application. Implement each requirement below, test it, and be ready to demonstrate it. The total score is 100 points.

## General Rules

- Use **PostgreSQL** for everything.
- Every feature must be **implemented, tested, and demonstrated**. Describing a feature without showing it working is not enough.
- The application must use the database objects you create (functions, procedures, roles).
- Load all data **before** the presentation.

---

## Step 1 — Generate Large-Scale Data with `generate_series()` (10 pts)

1. Choose a **transactional table** (for example: orders, bookings, payments, logs).
2. Use `generate_series()` to insert **at least 1,000,000 records** into it.
3. Make sure the generated data:
   - has **realistic values** (names, dates, amounts, statuses),
   - uses **appropriate data types**,
   - has **valid relationships**: foreign keys must point to existing rows in parent tables.
4. Load the data before the presentation, and verify the count with `SELECT COUNT(*)`.

## Step 2 — Optimize Queries with Indexes (15 pts)

1. Find the columns used most often in `WHERE`, `JOIN`, `ORDER BY`, and search conditions.
2. Create **appropriate indexes** on those columns.
3. Measure performance before and after indexing (for example, with `EXPLAIN ANALYZE`).
4. Make sure the system stays fast when it retrieves large numbers of records.

## Step 3 — Create Functions for Data Retrieval (15 pts)

1. Write PostgreSQL **stored functions** for:
   - retrieving records,
   - searching,
   - filtering,
   - calculating values,
   - generating reports.
2. Give each function **appropriate parameters** and **return types** (e.g., `RETURNS TABLE`, `RETURNS NUMERIC`).
3. **Call these functions from the application** instead of writing raw `SELECT` queries in the app.

## Step 4 — Create Stored Procedures for Create, Update, Delete (15 pts)

1. Write **stored procedures** for:
   - **Create** (`INSERT`)
   - **Update** (`UPDATE`)
   - **Delete** (`DELETE`)
2. In each procedure, include:
   - proper **parameter handling**,
   - **data validation** (check inputs before changing data),
   - **exception handling** (`EXCEPTION` blocks, `RAISE`),
   - **transaction integrity** (no partial or inconsistent changes).
3. Route **all** applicable insert, update, and delete operations in the application through these procedures (`CALL procedure_name(...)`).

## Step 5 — Set Up Roles with `GRANT` and `REVOKE` (15 pts)

1. Create roles with `CREATE ROLE` (for example: admin, staff, read-only user, application user).
2. Apply the **principle of least privilege**: give each role only the access it needs.
3. `GRANT EXECUTE` on the functions and procedures each role should use.
4. `REVOKE` **direct table access** from roles that should only go through functions and procedures.
5. Demonstrate that unauthorized actions are blocked (for example, a restricted role trying to `SELECT` or `DELETE` directly from a table).

## Step 6 — Automate with Triggers (15 pts)

1. Create **database triggers** for automated processes, such as:
   - audit logging,
   - data validation,
   - automatic calculations,
   - inventory adjustments,
   - transaction monitoring.
2. Write the trigger functions and attach them to the right tables and events (`BEFORE` / `AFTER`, `INSERT` / `UPDATE` / `DELETE`).
3. Demonstrate each trigger firing, and show its effect on the affected records.

## Step 7 — Set Up High Availability with Streaming Replication (15 pts)

1. Set up a **primary** PostgreSQL server and a **standby** server.
2. Configure **streaming replication** between them.
3. Demonstrate:
   - **data synchronization**: changes on the primary appear on the standby,
   - **replication monitoring** (e.g., `pg_stat_replication` on the primary),
   - **primary server failure simulation**: stop the primary,
   - **standby promotion**: promote the standby to primary (e.g., `pg_ctl promote` or `SELECT pg_promote();`),
   - **restored application connectivity**: the app works again against the promoted server.
4. **Explain** the recovery or failover mechanism you implemented.

---

## Final Checklist

- [ ] 1,000,000+ realistic, related records loaded with `generate_series()`
- [ ] Indexes created, with before/after performance shown
- [ ] Retrieval, search, filter, calculation, and report functions used by the app
- [ ] All create, update, and delete operations go through stored procedures with validation and exception handling
- [ ] Roles created; least privilege applied; direct table access revoked
- [ ] Triggers working, with visible effects on records
- [ ] Primary/standby replication running; failover demo rehearsed and explained

## Scoring Reference

| Step | Requirement | Points |
|:----:|-------------|:------:|
| 1 | `generate_series()` | 10 |
| 2 | Indexes | 15 |
| 3 | Functions | 15 |
| 4 | Stored Procedures (C_UD) | 15 |
| 5 | `GRANT` / `REVOKE` Roles | 15 |
| 6 | Triggers | 15 |
| 7 | High Availability | 15 |
| | **Total** | **100** |
