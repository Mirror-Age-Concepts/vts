-- VTS — Seed: Role → Permission mappings
SET NAMES utf8mb4;

-- Super Administrator: every permission
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p WHERE r.key = 'super_admin';

-- Campaign Director: everything except system settings
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.key = 'campaign_director' AND p.key NOT LIKE 'settings.%';

-- Data Manager
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.key = 'data_manager' AND p.key IN
('user.view','aspirant.view','aspirant.update','campaign.view',
 'geography.view','geography.create','geography.update','geography.import',
 'supporter.view','supporter.search','supporter.create','supporter.update',
 'supporter.deactivate','supporter.import','supporter.assign_agent','supporter.export',
 'agent.view','agent.update','agent.verify','agent.activate',
 'canvassing.view','canvassing.update','followup.view','followup.update',
 'import.view','report.view','report.export','audit.view','audit.export');

-- LGA Coordinator
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.key = 'lga_coordinator' AND p.key IN
('campaign.view','geography.view','supporter.view','supporter.search','supporter.create','supporter.update',
 'agent.view','agent.assign_area','agent.activate',
 'canvassing.view','canvassing.create','canvassing.update',
 'followup.view','followup.create','followup.update','followup.complete',
 'event.view','event.create','incident.view','incident.create','incident.update',
 'report.view');

-- Ward Coordinator
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.key = 'ward_coordinator' AND p.key IN
('campaign.view','geography.view','supporter.view','supporter.search','supporter.create','supporter.update',
 'agent.view',
 'canvassing.view','canvassing.create','canvassing.update',
 'followup.view','followup.create','followup.update','followup.complete',
 'event.view','event.create','incident.view','incident.create',
 'report.view');

-- Field Agent
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.key = 'field_agent' AND p.key IN
('campaign.view','geography.view',
 'supporter.view','supporter.search','supporter.create','supporter.update',
 'canvassing.view','canvassing.create',
 'followup.view','followup.create','followup.update','followup.complete',
 'incident.create','event.view');

-- Communications Officer
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.key = 'communications_officer' AND p.key IN
('campaign.view','supporter.view','supporter.search','supporter.export',
 'communication.view','communication.create','communication.approve','communication.send',
 'report.view','report.export');

-- Event Manager
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.key = 'event_manager' AND p.key IN
('campaign.view','supporter.view','supporter.search','agent.view',
 'event.view','event.create','event.update');

-- Election Operations Officer
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.key = 'election_officer' AND p.key IN
('campaign.view','geography.view','supporter.view','supporter.search',
 'agent.view','agent.assign_area',
 'incident.view','incident.create','incident.update','incident.resolve',
 'report.view','report.export','audit.view');

-- Auditor (read-only)
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.key = 'auditor' AND p.key IN
('campaign.view','geography.view','supporter.view','supporter.search',
 'agent.view','canvassing.view','followup.view',
 'report.view','report.export','audit.view','audit.export');
