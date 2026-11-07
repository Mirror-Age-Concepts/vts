-- VTS — Seed: Nigeria States (36 + FCT)
SET NAMES utf8mb4;

INSERT IGNORE INTO states (name, code) VALUES
('Abia', 'AB'), ('Adamawa', 'AD'), ('Akwa Ibom', 'AK'), ('Anambra', 'AN'),
('Bauchi', 'BA'), ('Bayelsa', 'BY'), ('Benue', 'BE'), ('Borno', 'BO'),
('Cross River', 'CR'), ('Delta', 'DE'), ('Ebonyi', 'EB'), ('Edo', 'ED'),
('Ekiti', 'EK'), ('Enugu', 'EN'), ('Gombe', 'GO'), ('Imo', 'IM'),
('Jigawa', 'JI'), ('Kaduna', 'KD'), ('Kano', 'KN'), ('Katsina', 'KT'),
('Kebbi', 'KE'), ('Kogi', 'KO'), ('Kwara', 'KW'), ('Lagos', 'LA'),
('Nasarawa', 'NA'), ('Niger', 'NI'), ('Ogun', 'OG'), ('Ondo', 'ON'),
('Osun', 'OS'), ('Oyo', 'OY'), ('Plateau', 'PL'), ('Rivers', 'RI'),
('Sokoto', 'SO'), ('Taraba', 'TA'), ('Yobe', 'YO'), ('Zamfara', 'ZA'),
('FCT Abuja', 'FC');

-- Sample LGAs for a few states to demonstrate the hierarchy (full dataset via CSV import)
INSERT IGNORE INTO lgas (state_id, name) SELECT s.id, 'Aba North' FROM states s WHERE s.code='AB';
INSERT IGNORE INTO lgas (state_id, name) SELECT s.id, 'Aba South' FROM states s WHERE s.code='AB';
INSERT IGNORE INTO lgas (state_id, name) SELECT s.id, 'Umuahia North' FROM states s WHERE s.code='AB';
INSERT IGNORE INTO lgas (state_id, name) SELECT s.id, 'Umuahia South' FROM states s WHERE s.code='AB';
INSERT IGNORE INTO lgas (state_id, name) SELECT s.id, 'Agege' FROM states s WHERE s.code='LA';
INSERT IGNORE INTO lgas (state_id, name) SELECT s.id, 'Ajeromi-Ifelodun' FROM states s WHERE s.code='LA';
INSERT IGNORE INTO lgas (state_id, name) SELECT s.id, 'Alimosho' FROM states s WHERE s.code='LA';
INSERT IGNORE INTO lgas (state_id, name) SELECT s.id, 'Amuwo-Odofin' FROM states s WHERE s.code='LA';
INSERT IGNORE INTO lgas (state_id, name) SELECT s.id, 'Eti-Osa' FROM states s WHERE s.code='LA';
INSERT IGNORE INTO lgas (state_id, name) SELECT s.id, 'Ikeja' FROM states s WHERE s.code='LA';
INSERT IGNORE INTO lgas (state_id, name) SELECT s.id, 'Kosofe' FROM states s WHERE s.code='LA';
INSERT IGNORE INTO lgas (state_id, name) SELECT s.id, 'Surulere' FROM states s WHERE s.code='LA';
INSERT IGNORE INTO lgas (state_id, name) SELECT s.id, 'Ibadan North' FROM states s WHERE s.code='OY';
INSERT IGNORE INTO lgas (state_id, name) SELECT s.id, 'Ibadan South-West' FROM states s WHERE s.code='OY';
INSERT IGNORE INTO lgas (state_id, name) SELECT s.id, 'Akinyele' FROM states s WHERE s.code='OY';
INSERT IGNORE INTO lgas (state_id, name) SELECT s.id, 'Iwo' FROM states s WHERE s.code='OY';
INSERT IGNORE INTO lgas (state_id, name) SELECT s.id, 'Kano Municipal' FROM states s WHERE s.code='KN';
INSERT IGNORE INTO lgas (state_id, name) SELECT s.id, 'Nassarawa' FROM states s WHERE s.code='KN';
INSERT IGNORE INTO lgas (state_id, name) SELECT s.id, 'Enugu North' FROM states s WHERE s.code='EN';
INSERT IGNORE INTO lgas (state_id, name) SELECT s.id, 'Enugu South' FROM states s WHERE s.code='EN';
INSERT IGNORE INTO lgas (state_id, name) SELECT s.id, 'Port Harcourt' FROM states s WHERE s.code='RI';
INSERT IGNORE INTO lgas (state_id, name) SELECT s.id, 'Obio-Akpor' FROM states s WHERE s.code='RI';
