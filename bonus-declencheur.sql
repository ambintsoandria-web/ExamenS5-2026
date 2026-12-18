CREATE TRIGGER IF NOT EXISTS confirm_chevauchement
BEFORE INSERT ON reservation
WHEN NEW.statut = 'CONFIRMEE'
BEGIN
    SELECT RAISE(ABORT, 'CHEVAUCHEMENT')
    WHERE EXISTS (
        SELECT 1 FROM reservation r
        WHERE r.id_bungalow = NEW.id_bungalow
          AND r.statut = 'CONFIRMEE'
          AND r.arrivee < NEW.depart
          AND r.depart > NEW.arrivee
    );
END;
