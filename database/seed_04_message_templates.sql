-- VTS — Default message templates for campaign 1 (Governorship 2027).
-- Populates the "Template (optional)" dropdown on Communications.

INSERT INTO message_templates (campaign_id, name, channel, subject, body, is_default, is_archived)
SELECT 1, 'Welcome to the campaign', 'sms', NULL,
       'Welcome {name}! Thank you for supporting our 2027 Governorship campaign. We will keep you updated.',
       1, 0
WHERE NOT EXISTS (SELECT 1 FROM message_templates WHERE campaign_id = 1 AND name = 'Welcome to the campaign');

INSERT INTO message_templates (campaign_id, name, channel, subject, body, is_default, is_archived)
SELECT 1, 'Welcome (WhatsApp)', 'whatsapp', 'Welcome aboard!',
       'Hello {name}, welcome to the 2027 Governorship campaign. Reply STOP to opt out of updates.',
       0, 0
WHERE NOT EXISTS (SELECT 1 FROM message_templates WHERE campaign_id = 1 AND name = 'Welcome (WhatsApp)');

INSERT INTO message_templates (campaign_id, name, channel, subject, body, is_default, is_archived)
SELECT 1, 'Rally invitation', 'sms', NULL,
       'Dear {name}, you are invited to our rally this weekend. Venue: {venue}. Time: {time}. See you there!',
       0, 0
WHERE NOT EXISTS (SELECT 1 FROM message_templates WHERE campaign_id = 1 AND name = 'Rally invitation');

INSERT INTO message_templates (campaign_id, name, channel, subject, body, is_default, is_archived)
SELECT 1, 'Survey / feedback', 'email', 'We value your opinion',
       'Hello {name},\n\nWe would love to hear your views ahead of the election. Please take 2 minutes to complete our survey.\n\nThank you.',
       0, 0
WHERE NOT EXISTS (SELECT 1 FROM message_templates WHERE campaign_id = 1 AND name = 'Survey / feedback');

INSERT INTO message_templates (campaign_id, name, channel, subject, body, is_default, is_archived)
SELECT 1, 'Election day reminder', 'sms', NULL,
       'Reminder {name}: voting is today. Your polling unit is {polling_unit}. Remember to vote!',
       0, 0
WHERE NOT EXISTS (SELECT 1 FROM message_templates WHERE campaign_id = 1 AND name = 'Election day reminder');
