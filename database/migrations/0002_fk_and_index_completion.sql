-- M0002 · Safe FK + index completion (Module 03).
--
-- Reviewed against the live schema (vts.app audit snapshot 2026-10-23):
-- all *_id columns are foreign-keyed EXCEPT polymorphic ones by design
-- (audit_logs.entity_id, sync_entries.entity_id) and varchar identifiers
-- (sync_batches.device_id). One true gap:
--   communications.template_id -> message_templates(id)
--     - column verified 100% NULL on live data (no rows in communications);
--       SET NULL on delete keeps future deletes safe.
--
-- Index coverage was audited; the single hot-path gap found:
--   supporters(email): the campaign dedupe query matches "phone OR email"
--   per campaign, and phone already has idx_sup_phone.

ALTER TABLE communications
    ADD CONSTRAINT fk_com_template
    FOREIGN KEY (template_id) REFERENCES message_templates (id)
    ON DELETE SET NULL;

CREATE INDEX idx_sup_email ON supporters (email);

-- Hard post-condition: both objects must exist.
DROP PROCEDURE IF EXISTS _vts_verify_m0002;
DELIMITER //
CREATE PROCEDURE _vts_verify_m0002()
BEGIN
    DECLARE v_fk INT DEFAULT 0;
    DECLARE v_idx INT DEFAULT 0;
    SET v_fk = (SELECT COUNT(*) FROM information_schema.referential_constraints
                 WHERE constraint_schema = DATABASE()
                   AND constraint_name = 'fk_com_template');
    SET v_idx = (SELECT COUNT(*) FROM information_schema.statistics
                 WHERE table_schema = DATABASE()
                   AND table_name = 'supporters'
                   AND index_name = 'idx_sup_email');
    IF v_fk = 0 OR v_idx = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'M0002 verification failed: missing fk_com_template or idx_sup_email';
    END IF;
END//
DELIMITER ;
CALL _vts_verify_m0002();
DROP PROCEDURE _vts_verify_m0002;
