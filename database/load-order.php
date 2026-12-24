<?php

declare(strict_types=1);

/**
 * Canonical SQL baseline load order (Module 03 reconciliation).
 *
 * This is the SINGLE source of truth consumed by install.php (fresh
 * deployments) and tests/bootstrap.php (vts_test rebuilds). Do not duplicate
 * the list elsewhere and do not re-sort it: order matters.
 *
 * Order rules enforced here:
 *  1. Pure DDL first (no data dependencies).
 *  2. Reference seeds (roles -> role_permissions -> states -> lgas ->
 *     message_templates) before any script that INSERT...SELECTs from them.
 *  3. Constituency DDL (13) before its INEC data seed (15).
 *
 * Deliberately EXCLUDED (see docs/modernization/database-reconciliation.md):
 *  - 11_ref_geography_seed.sql  - dead script; its source dumps
 *    (ref_countries/ref_states/ref_lgas) were never committed and the ref_*
 *    tables do not exist in the live schema. lgas data ships as
 *    seed_05_lgas.sql instead. Candidate for rebuild in a later module.
 *  - 12_consolidate_dup_lgas.sql - only meaningful after 11; live lgas data
 *    is already consolidated.
 *
 * Legacy note: there is no 14_*.sql; the numbering gap is historical.
 */

return [
    // Baseline DDL
    '01_access.sql',
    '02_aspirant_campaign.sql',
    '03_geography.sql',
    '04_agents.sql',
    '05_supporters.sql',
    '06_canvassing_followups.sql',
    '07_field_gps.sql',
    '08_events_incidents_comms.sql',
    '09_imports_audit_settings.sql',
    '10_campaign_team.sql',
    '12_module_gaps.sql',

    // Reference seeds (dependency-ordered)
    'seed_01_roles_permissions.sql',
    'seed_02_role_permissions.sql',
    'seed_03_states.sql',
    'seed_05_lgas.sql',
    'seed_04_message_templates.sql',

    // Dependent data (needs states seeded)
    '13_constituencies.sql',
    '15_constituencies_inec.sql',
    '16_parties_positions.sql',

    // INEC registered voter statistics (aggregate-only, provenance + history)
    '17_inec_voter_statistics.sql',
    // INEC historical election geography register (geography only, not voter counts)
    '18_inec_historical_geography.sql',
    // INEC 2027 dataset/version registry + sync logs (aggregate-only)
    '19_inec_2027_datasets_sync.sql',
];
