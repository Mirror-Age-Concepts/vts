-- Development-only manual user seed; do not add to the canonical install order.
-- Password hashes were generated with Auth::hashPassword and the current PEPPER.
-- Regenerate them if PEPPER changes. Existing passwords are not overwritten.
-- Dashboard rows below are synthetic test data; apply after the INEC importers.

SET NAMES utf8mb4;
START TRANSACTION;

INSERT INTO users (
    first_name, last_name, email, password_hash, status,
    must_change_password, two_factor_enabled
)
SELECT 'Admin', 'Administrator', 'admin@vts.com',
       '$2y$12$qRUzWZ6xvUaUZPnsUxSxs.41NwWl99/Nc4xSnEO1RdWtzvmgLZ8xe',
       1, 1, 0
WHERE NOT EXISTS (
    SELECT 1 FROM users WHERE email = 'admin@vts.com'
);

INSERT IGNORE INTO user_roles (user_id, role_id)
SELECT u.id, r.id
FROM users u
JOIN roles r ON r.`key` = 'super_admin'
WHERE u.email = 'admin@vts.com';

INSERT INTO users (
    first_name, last_name, email, password_hash, status,
    must_change_password, two_factor_enabled
)
SELECT 'Field', 'Agent', 'agent@vts.com',
       '$2y$12$i7.wwjKZyC0Tess4O9fZ.ujc7DnoICH.9xbwy81AGkXhE6grYws0K',
       1, 1, 0
WHERE NOT EXISTS (
    SELECT 1 FROM users WHERE email = 'agent@vts.com'
);

INSERT IGNORE INTO user_roles (user_id, role_id)
SELECT u.id, r.id
FROM users u
JOIN roles r ON r.`key` = 'field_agent'
WHERE u.email = 'agent@vts.com';

INSERT INTO aspirants (
    full_name, position, constituency, biography, slogan, email, status, created_by
)
SELECT 'Dashboard Demo Candidate', 'Governor', 'Delta State',
       'Synthetic candidate record for dashboard testing only.',
       'Demo data only', 'dashboard-demo@vts.local', 1,
       (SELECT id FROM users WHERE email = 'admin@vts.com')
WHERE NOT EXISTS (
    SELECT 1 FROM aspirants WHERE email = 'dashboard-demo@vts.local'
);

INSERT INTO campaigns (
    name, aspirant_id, election_type, position, start_date, end_date,
    status, description, is_primary, created_by
)
SELECT 'VTS Dashboard Test Campaign', a.id, 'general', 'Governor',
       CURDATE(), DATE_ADD(CURDATE(), INTERVAL 6 MONTH), 'active',
       'Synthetic campaign data for dashboard testing only.', 1,
       (SELECT id FROM users WHERE email = 'admin@vts.com')
FROM aspirants a
WHERE a.email = 'dashboard-demo@vts.local'
  AND NOT EXISTS (
      SELECT 1 FROM campaigns
      WHERE name = 'VTS Dashboard Test Campaign' AND deleted_at IS NULL
  );

INSERT INTO agents (
    campaign_id, user_id, agent_code, full_name, phone, email,
    verified, status, created_by
)
SELECT c.id, u.id, 'DEMO-DASH-001', 'Dashboard Demo Agent',
       '0000000001', 'agent@vts.com', 1, 'active',
       (SELECT id FROM users WHERE email = 'admin@vts.com')
FROM campaigns c
JOIN users u ON u.email = 'agent@vts.com'
WHERE c.name = 'VTS Dashboard Test Campaign'
  AND NOT EXISTS (SELECT 1 FROM agents WHERE agent_code = 'DEMO-DASH-001');

INSERT INTO supporters (
    campaign_id, supporter_no, full_name, phone, state_id, lga_id, ward_id,
    polling_unit_id, registration_date, registration_source, consent_given,
    contact_status, follow_up_status, assigned_agent_id, notes, created_by
)
SELECT c.id, demo.supporter_no, demo.full_name, demo.phone, st.id, l.id, w.id,
       pu.id, CURDATE(), 'test_seed', 0, demo.contact_status, 'pending',
       a.id, 'Synthetic dashboard test record', admin.id
FROM (
    SELECT 'TEST-DASH-0001' AS supporter_no, 'Demo Supporter One' AS full_name,
           '0000000101' AS phone, 'new' AS contact_status
    UNION ALL
    SELECT 'TEST-DASH-0002', 'Demo Supporter Two', '0000000102', 'contacted'
    UNION ALL
    SELECT 'TEST-DASH-0003', 'Demo Supporter Three', '0000000103', 'follow_up_required'
) AS demo
JOIN campaigns c ON c.name = 'VTS Dashboard Test Campaign'
JOIN agents a ON a.agent_code = 'DEMO-DASH-001'
JOIN states st ON st.name = 'Delta'
JOIN lgas l ON l.state_id = st.id AND l.name = 'Ndokwa West'
JOIN wards w ON w.lga_id = l.id AND w.name = 'Utagba Ogbe'
JOIN polling_units pu ON pu.ward_id = w.id AND pu.code = '10/12/01/033'
LEFT JOIN users admin ON admin.email = 'admin@vts.com'
WHERE NOT EXISTS (
    SELECT 1 FROM supporters s WHERE s.supporter_no = demo.supporter_no
);

INSERT INTO canvassing (
    campaign_id, supporter_id, agent_id, user_id, activity_date,
    activity_type, outcome, outcome_detail, notes, created_by
)
SELECT c.id, s.id, a.id, agent_user.id, NOW(), 'door_knock', 'contacted',
       'Synthetic successful contact for dashboard testing.',
       'VTS_DASHBOARD_TEST_CANVASSING_001', admin.id
FROM campaigns c
JOIN supporters s ON s.supporter_no = 'TEST-DASH-0001'
JOIN agents a ON a.agent_code = 'DEMO-DASH-001'
JOIN users agent_user ON agent_user.email = 'agent@vts.com'
LEFT JOIN users admin ON admin.email = 'admin@vts.com'
WHERE c.name = 'VTS Dashboard Test Campaign'
  AND NOT EXISTS (
      SELECT 1 FROM canvassing
      WHERE notes = 'VTS_DASHBOARD_TEST_CANVASSING_001'
  );

INSERT INTO canvassing (
    campaign_id, supporter_id, agent_id, user_id, activity_date,
    activity_type, outcome, outcome_detail, follow_up_required, notes, created_by
)
SELECT c.id, s.id, a.id, agent_user.id, DATE_SUB(NOW(), INTERVAL 1 DAY),
       'phone_call', 'follow_up_required',
       'Synthetic follow-up contact for dashboard testing.', 1,
       'VTS_DASHBOARD_TEST_CANVASSING_002', admin.id
FROM campaigns c
JOIN supporters s ON s.supporter_no = 'TEST-DASH-0003'
JOIN agents a ON a.agent_code = 'DEMO-DASH-001'
JOIN users agent_user ON agent_user.email = 'agent@vts.com'
LEFT JOIN users admin ON admin.email = 'admin@vts.com'
WHERE c.name = 'VTS Dashboard Test Campaign'
  AND NOT EXISTS (
      SELECT 1 FROM canvassing
      WHERE notes = 'VTS_DASHBOARD_TEST_CANVASSING_002'
  );

INSERT INTO followups (
    campaign_id, supporter_id, canvassing_id, assigned_to_agent_id,
    title, description, priority, due_date, status, created_by
)
SELECT c.id, s.id, cv.id, a.id, 'Demo follow-up: supporter call',
       'Synthetic pending follow-up for dashboard testing.',
       'normal', DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'pending', admin.id
FROM campaigns c
JOIN supporters s ON s.supporter_no = 'TEST-DASH-0003'
JOIN agents a ON a.agent_code = 'DEMO-DASH-001'
JOIN canvassing cv ON cv.notes = 'VTS_DASHBOARD_TEST_CANVASSING_002'
LEFT JOIN users admin ON admin.email = 'admin@vts.com'
WHERE c.name = 'VTS Dashboard Test Campaign'
  AND NOT EXISTS (
      SELECT 1 FROM followups
      WHERE title = 'Demo follow-up: supporter call' AND campaign_id = c.id
  );

INSERT INTO followups (
    campaign_id, supporter_id, assigned_to_agent_id, title, description,
    priority, due_date, status, completed_at, result, created_by
)
SELECT c.id, s.id, a.id, 'Demo follow-up: completed',
       'Synthetic completed follow-up for dashboard testing.',
       'normal', DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'completed', NOW(),
       'Completed as dashboard demo data.', admin.id
FROM campaigns c
JOIN supporters s ON s.supporter_no = 'TEST-DASH-0002'
JOIN agents a ON a.agent_code = 'DEMO-DASH-001'
LEFT JOIN users admin ON admin.email = 'admin@vts.com'
WHERE c.name = 'VTS Dashboard Test Campaign'
  AND NOT EXISTS (
      SELECT 1 FROM followups
      WHERE title = 'Demo follow-up: completed' AND campaign_id = c.id
  );

INSERT INTO events (
    campaign_id, name, event_type, venue, starts_at, ends_at,
    expected_attendance, status, report, created_by
)
SELECT c.id, 'Dashboard Demo Community Meeting', 'community_meeting',
       'Demo venue, Ndokwa West', DATE_ADD(NOW(), INTERVAL 3 DAY),
       DATE_ADD(NOW(), INTERVAL 3 DAY) + INTERVAL 2 HOUR,
       25, 'scheduled', 'Synthetic event for dashboard testing.', admin.id
FROM campaigns c
LEFT JOIN users admin ON admin.email = 'admin@vts.com'
WHERE c.name = 'VTS Dashboard Test Campaign'
  AND NOT EXISTS (
      SELECT 1 FROM events
      WHERE campaign_id = c.id AND name = 'Dashboard Demo Community Meeting'
  );

INSERT INTO event_attendance (event_id, supporter_id, agent_id, attended)
SELECT e.id, s.id, a.id, 1
FROM events e
JOIN campaigns c ON c.id = e.campaign_id
JOIN supporters s ON s.supporter_no = 'TEST-DASH-0001'
JOIN agents a ON a.agent_code = 'DEMO-DASH-001'
WHERE c.name = 'VTS Dashboard Test Campaign'
  AND e.name = 'Dashboard Demo Community Meeting'
  AND NOT EXISTS (
      SELECT 1 FROM event_attendance ea
      WHERE ea.event_id = e.id AND ea.supporter_id = s.id
  );

INSERT INTO incidents (
    campaign_id, category, severity, title, description, location,
    reported_by, reported_by_agent_id, status
)
SELECT c.id, 'logistics', 'medium', 'Dashboard demo: supply delay',
       'Synthetic open incident for dashboard testing only.',
       'Ndokwa West demo area', admin.id, a.id, 'open'
FROM campaigns c
JOIN agents a ON a.agent_code = 'DEMO-DASH-001'
LEFT JOIN users admin ON admin.email = 'admin@vts.com'
WHERE c.name = 'VTS Dashboard Test Campaign'
  AND NOT EXISTS (
      SELECT 1 FROM incidents
      WHERE campaign_id = c.id AND title = 'Dashboard demo: supply delay'
  );

COMMIT;
