-- M0001 · Repair constituencies state misassignment (Module 03).
--
-- Root cause: database/15_constituencies_inec.sql contains three copy-paste
-- clusters whose INSERT ... SELECT used the WRONG state name:
--   * 3 Adamawa senatorial rows inserted under 'Akwa Ibom'   (SD/004-006/AD)
--   * 3 Benue senatorial rows inserted under 'Bayelsa'        (SD/019-021/BN)
--   * 3 Nasarawa senatorial rows inserted under 'Lagos'       (SD/073-075/NW)
--
-- Code-suffix convention verified against the file itself: BN=Benue, BO=Borno,
-- RV=Rivers, DT=Delta, OD=Ondo, KG=Kogi, NG=Niger, GM=Gombe, TR=Taraba,
-- ZF=Zamfara, NW/FCT=legacy family. Exactly these 9 rows are affected and the
-- re-parenting cannot collide (no duplicate (state_id,name,type) exists).
--
-- Reverse procedure: mirror UPDATEs to state_id back to the wrong state.

UPDATE constituencies SET state_id = (SELECT id FROM states WHERE name = 'Adamawa')
 WHERE code IN ('SD/004/AD', 'SD/005/AD', 'SD/006/AD');

UPDATE constituencies SET state_id = (SELECT id FROM states WHERE name = 'Benue')
 WHERE code IN ('SD/019/BN', 'SD/020/BN', 'SD/021/BN');

UPDATE constituencies SET state_id = (SELECT id FROM states WHERE name = 'Nasarawa')
 WHERE code IN ('SD/073/NW', 'SD/074/NW', 'SD/075/NW');

-- Hard post-condition: abort with an explicit signal if misparented rows remain.
DROP PROCEDURE IF EXISTS _vts_verify_m0001;
DELIMITER //
CREATE PROCEDURE _vts_verify_m0001()
BEGIN
    DECLARE v_bad INT DEFAULT 0;
    SET v_bad = (
        SELECT COUNT(*)
          FROM constituencies c
          JOIN states s ON s.id = c.state_id
         WHERE (c.code IN ('SD/004/AD','SD/005/AD','SD/006/AD') AND s.name <> 'Adamawa')
            OR (c.code IN ('SD/019/BN','SD/020/BN','SD/021/BN') AND s.name <> 'Benue')
            OR (c.code IN ('SD/073/NW','SD/074/NW','SD/075/NW') AND s.name <> 'Nasarawa')
    );
    IF v_bad <> 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'M0001 verification failed: misparented constituency rows remain';
    END IF;
END//
DELIMITER ;
CALL _vts_verify_m0001();
DROP PROCEDURE _vts_verify_m0001;
