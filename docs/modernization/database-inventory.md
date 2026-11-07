# VTS — Database Inventory (Module 00)

**Schema:** `vts_app` · **Engine:** MariaDB 10.4.32, utf8mb4 · **Snapshot:** 2026-10-23
**Counts (live query):** 46 tables · 46 InnoDB · foreign keys: 106 · secondary indexes: 138

> Note: this database suffered an InnoDB data-dictionary/tablespace corruption on
> 2026-10-23 and was **fully recovered** via per-tablespace transport. Row counts below
> come from `information_schema.tables.table_rows` (InnoDB estimates; ±small %).
> The corrupt original files are retained in a Windows temp backup folder (disposable).

## 1. Table census

### Core geography (admin-managed reference data)
| Table | ~Rows | Purpose | Notes |
|---|---|---|---|
| states | 37 | Top-level geography | seeded |
| constituencies | 1,459 | Federal constituencies | seeded |
| lgas | 774 | LGAs | seeded |
| wards | 8,888 | Wards | seeded |
| polling_units | 175,673 | Polling units | seeded; largest table |

### Campaigns & structures
| Table | ~Rows | Purpose |
|---|---|---|
| campaigns | 0 | Main campaign entities (single "primary" convention) |
| aspirants | 0 | Aspirant profiles (photo upload) |
| campaign_areas | 0 | Named operational areas per campaign |
| campaign_team | 0 | Campaign team membership |
| parties | 18 | Political parties (seeded) |
| positions | 9 | Positions (seeded) |

### CRM & field ops
| Table | ~Rows | Purpose |
|---|---|---|
| supporters | 0 | Core contact records (soft delete via `deleted_at`) |
| supporter_contacts | 0 | Contact interaction log |
| agents | 2 | Field agents (personnel) |
| agent_assignments | 0 | Agent→geography assignment |
| canvassing | 0 | Canvassing records |
| followups | 3 | Follow-up tasks |
| contact_history | 5 | Contact timeline |
| field_activities | 0 | GPS-tagged field activity |
| gps_logs | 0 | Raw GPS pings |
| polling_unit_checkins | 0 | Agent PU check-in |

### Election day & incidents
| Table | ~Rows | Purpose |
|---|---|---|
| incidents | 0 | Incident reports |
| incident_evidence | 0 | Uploaded evidence (finfo-validated) |
| situation_reports | 0 | Situation reports |
| events | 0 | Campaign events |
| event_attendance | 0 | Event attendance |
| communications | 0 | Outbound messages |
| communication_recipients | 0 | Recipient fan-out |
| message_templates | 5 | Templates (seeded) |

### Access, security & platform
| Table | ~Rows | Purpose |
|---|---|---|
| users | 3 | Accounts (bcrypt/argon + pepper) |
| roles | 10 | Role names (seeded) |
| user_roles | 3 | User→role |
| permissions | 59 | Fine-grained permissions (seeded, dormant) |
| role_permissions | 241 | Role→permission (seeded, dormant) |
| user_geographies | 0 | User geo-restriction assignments (data written, never enforced) |
| api_tokens | 2 | Bearer tokens (hashed) for mobile/sync |
| password_resets | 2 | Reset tokens |
| rate_limits | 3 | DB-backed limiter windows |
| audit_logs | 111 | Action audit trail |
| imports | 0 | Import header |
| import_records | 0 | Per-row import results |
| sync_batches | 0 | Offline sync batches |
| sync_entries | 0 | Offline sync entries |
| notifications | 0 | In-app notifications |
| privacy_requests | 0 | Data-privacy requests |
| settings | 0 | Key-value settings |

## 2. Integrity profile

- **All 46 tables InnoDB**; utf8mb4 collation used throughout.
- **106 FK relationships** — heavy and consistent (agents→users→wards, PUs→wards→LGAs→states, etc.).
- **138 secondary indexes** across hot filters (supporters.phone/email/status, geo names…).
  Indexes/keys were re-verified after recovery; those re-attached during recovery mirror the
  declarative keys in `database/*.sql` (the authoritative definition source).
- **Uniqueness constraints** exist on the seeded tokens (password reset, api token hash) and
  natural keys in roles/users email. Business-level uniqueness (e.g. one supporter per
  phone *per campaign*) is enforced **in application code**, not DDL — SQL duplication
  checks exist in `SupporterController`.
- **Transactions:** imports and sync use explicit transactions; multi-table updates in some
  save paths (e.g. user + geo assignment) are sequential autocommit statements — a
  candidate for wrapping.
- **Soft deletes:** `deleted_at` convention on supporters, campaigns, agents, users.

## 3. Data-dictionary drift risks (audited, for later modules)

1. `user_geographies` exists with a level/id design but no consumer (F-01 in audit report).
2. Column name conventions are consistent (`_id`, `_at`, `_path`) — no inconsistencies found.
3. `polling_units` is the scaling hotspot (175k rows); list queries that join it must keep
   using indexed geo FKs (incoming Module 05).
4. `audit_logs` and `gps_logs` grow unbounded — archival strategy needed at scale.
5. Seed data defines permission/role_permission rows but application never consults them
   (decide: implement permission checks or document role-name-only policy in Module 02+).

## 4. Backup posture (as found)

- No scheduled dumping; no backup rotation; no offsite copies.
- Post-recovery state verified: table count, row counts, FK presence, and a raw
  dump-style snapshot is recommended before Module 01 changes begin (addable in Module 01).
