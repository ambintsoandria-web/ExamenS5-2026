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

INSERT INTO bungalow (id, nom, capacite, prix_base) VALUES (1, 'Test', 2, 120000);

INSERT INTO reservation
    (id_bungalow, nom_client, email, arrivee, depart, adultes, net, taxe, verse, cree_le)
    VALUES (1, 'Client A', 'a@exemple.mg', '2027-01-10', '2027-01-14', 2, 480000, 16000, 144000, '2026-12-18');


INSERT INTO reservation
    (id_bungalow, nom_client, email, arrivee, depart, adultes, net, taxe, verse, cree_le)
    VALUES (1, 'Client B', 'b@exemple.mg', '2027-01-13', '2027-01-16', 2, 360000, 12000, 108000, '2026-12-18')