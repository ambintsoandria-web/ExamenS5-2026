<?php
declare(strict_types=1);

namespace Bungalows;

final class Reservation
{
    public static function nombreChevauchement($db, $arrivee, $depart, $id_ignore = 0)
    {
        $sql = "SELECT COUNT(*) as nb FROM reservation r WHERE id != :id_ignore AND r.statut = 'CONFIRMEE' AND r.arrivee < :depart AND :arrivee < r.depart";

        $stmt = $db->prepare($sql);
        $stmt->execute([':depart' => $depart, ':arrivee' => $arrivee, ':id_ignore' => $id_ignore]);
        $ligne = $stmt->fetch();

        return $ligne['nb'];
    }

    public static function enDehorsDeFermeture($db, $arrivee, $depart)
    {
        $sql = "SELECT COUNT(*) as nb FROM fermeture f WHERE f.debut < :depart AND :arrivee < f.fin";

        $stmt = $db->prepare($sql);
        $stmt->execute([':depart' => $depart, ':arrivee' => $arrivee]);
        $ligne = $stmt->fetch();

        return $ligne['nb'] == 0;
    }

    public static function getRemiseDeLongueDuree($arrivee, $depart)
    {
        $pctRemise7nuits = 10;
        $pctRemise14nuits = 15;

        $nbNuits = Dates::ecartJours($arrivee, $depart) - 1;

        if ($nbNuits >= 14) {
            return $pctRemise14nuits;
        }
        else if ($nbNuits >= 7) {
            return $pctRemise7nuits;
        }
        else {
            return 0;
        }
    }

    public static function nombreDeSejoursTermines($email)
    {
        $aujourdhui = jourDuFormulaire();

        $db = Base::ouvrir();

        $sql = "
            SELECT COUNT(*) AS nb
            FROM reservation r
            WHERE TRIM(LOWER(r.email)) = TRIM(LOWER(:email))
              AND r.statut = 'CONFIRMEE'
              AND r.depart <= :aujourdhui

              AND NOT (
                  -- Haute saison : du 15 juillet au 15 septembre inclus
                  (
                      r.arrivee <= date(printf('%04d-09-15', strftime('%Y', r.arrivee)))
                      AND r.depart > date(printf('%04d-07-15', strftime('%Y', r.arrivee)))
                  )

                  OR

                  -- Haute saison : du 15 décembre au 31 décembre
                  (
                      r.arrivee <= date(printf('%04d-12-31', strftime('%Y', r.arrivee)))
                      AND r.depart > date(printf('%04d-12-15', strftime('%Y', r.arrivee)))
                  )

                  OR

                  -- Haute saison : du 1er au 5 janvier
                  (
                      r.arrivee <= date(printf('%04d-01-05', strftime('%Y', r.depart)))
                      AND r.depart > date(printf('%04d-01-01', strftime('%Y', r.depart)))
                  )
              )
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':email' => $email,
            ':aujourdhui' => $aujourdhui
        ]);
        $ligne = $stmt->fetch();

        return $ligne['nb'];
    }

    public static function getRemiseDeFidelite($email)
    {
        $nbSejours = Reservation::nombreDeSejoursTermines($email);

        $pctRemise2sejours = 5;
        $pctRemise5sejours = 8;

        if ($nbSejours >= 5) {
            return $pctRemise5sejours;
        }
        else if ($nbSejours >= 2) {
            return $pctRemise2sejours;
        }
        else {
            return 0;
        }
    }

    public static function calculerRemise($sousTotal, $arrivee, $depart, $email)
    {
        $remiseDeLongueDuree = Reservation::getRemiseDeLongueDuree($arrivee, $depart);
        $remiseDeFidelite = Reservation::getRemiseDeFidelite($email);

        $remise = 0;
        if ($remiseDeFidelite == $remiseDeLongueDuree) {
            $remise = $remiseDeLongueDuree;
        }
        else {
            $remise = max($remiseDeFidelite, $remiseDeLongueDuree);
        }

        return round($sousTotal * $remise / 100.0);
    }

    public static function calculerTaxeDeSejour($adultes, $arrivee, $depart)
    {
        $nbNuits = Dates::ecartJours($arrivee, $depart) - 1;
        $nbNuitTaxe = min($nbNuits, 7);

        $taxe = 2000 * $adultes * $nbNuitTaxe;
        return $taxe;
    }

    public static function calculerAcompte($net, $arrivee)
    {
        $aujourdhui = jourDuFormulaire();

        $acompte = $net * 30 / 100.0;
        $acompte = ceil($acompte / 1000) * 1000;

        if (Dates::ecartJours($aujourdhui, $arrivee) < 7) {
            $acompte = $net;
        }
        return $acompte;
    }

    public static function valider($db, $saisie)
    {
        $jour = jourDuFormulaire();

        $erreurs = Validation::validerDate(
            $saisie['arrivee'],
            $saisie['depart'],
            $jour
        );
        $query = $db->prepare('SELECT * FROM bungalow WHERE id = ?');
        $query->execute([$saisie['id_bungalow']]);
        $bungalow = $query->fetch();
        if (!$bungalow) {
            $erreurs[] = "Le bungalow demandé n'existe pas.";
        } else {
            $erreurs = array_merge($erreurs, Validation::validerCapacite(
                $saisie['adultes'],
                $saisie['enfants'],
                (int) $bungalow['capacite']
            ));
        }
        $nbChevauchement = Reservation::nombreChevauchement($db, $saisie['arrivee'], $saisie['depart']);
        if ($nbChevauchement > 0) {
            $erreurs[] = 'Cette réservation chevauche avec ' . $nbChevauchement . ' autre(s) réservation(s)';
        }
        if (!Reservation::enDehorsDeFermeture($db, $saisie['arrivee'], $saisie['depart'])) {
            $erreurs[] = 'Cette réservation chevauche avec une période de fermeture';
        }

        $lignes = [];

        if ($erreurs === []) {
            $minimum = Tarification::minimumNuits($saisie['arrivee'], $saisie['depart']);
            $nombreNuits = Dates::ecartJours($saisie['arrivee'], $saisie['depart']);

            if ($nombreNuits < $minimum) {
                $erreurs[] = "Le nombre de nuit minimum est : " . $minimum;
            }

            $sousTotal = Tarification::total(
                $saisie['arrivee'],
                $saisie['depart'],
                (int) $bungalow['prix_base']
            );

            $remise = Reservation::calculerRemise($sousTotal, $saisie['arrivee'], $saisie['depart'], $saisie['email']);
            $net = $sousTotal - $remise;
            $taxe = Reservation::calculerTaxeDeSejour($saisie['adultes'], $saisie['arrivee'], $saisie['depart']);
            $total = $net + $taxe;
            $acompte = Reservation::calculerAcompte($net, $saisie['arrivee']);
        }
        return [
            'erreurs' => $erreurs,
            'net' => $net ?? 0,
            'taxe' => $taxe ?? 0,
            'acompte' => $acompte ?? 0
        ];
    }

    public static function enregistrer($db, $id_bungalow, $nom_client, $email, $arrivee, $depart, $adultes, $enfants, $net, $taxe, $verse)
    {
        $aujourdhui = jourDuFormulaire();

        $sql = "
            INSERT INTO reservation(id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, net, taxe, verse, cree_le)
            VALUES (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants, :net, :taxe, :verse, :cree_le)
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id_bungalow' => $id_bungalow,
            ':nom_client' => $nom_client,
            ':email' => $email,
            ':arrivee' => $arrivee,
            ':depart' => $depart,
            ':adultes' => $adultes,
            ':enfants' => $enfants,
            ':net' => $net,
            ':taxe' => $taxe,
            ':verse' => $verse,
            ':cree_le' => $aujourdhui
        ]);
    }

    public static function validerEtEnregistrer($db, $saisie)
    {
        $outputValidation = Reservation::valider($db, $saisie);
        if (isset($outputValidation['erreurs']) && count($outputValidation['erreurs']) > 0) {
            return $outputValidation['erreurs'];
        }
        Reservation::enregistrer(
            $db, $saisie['id_bungalow'], $saisie['nom_client'], $saisie['email'],
            $saisie['arrivee'], $saisie['depart'], $saisie['adultes'], $saisie['enfants'],
            $outputValidation['net'], $outputValidation['taxe'], $outputValidation['acompte']);

        return null;
    }

    public static function getDateArriveeLibre($db, $id_bungalow, $nuits, $date_debut)
    {
        $aujourdhui = jourDuFormulaire();

        $sql = "
            SELECT r.depart as depart
            FROM reservation r
            WHERE r.id_bungalow = :id_bungalow
              AND r.depart >= :debut
              AND r.depart < date(:aujourdhui, '+1 year')
            ORDER BY r.depart
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id_bungalow' => $id_bungalow,
            ':aujourdhui' => $aujourdhui,
            ':debut' => $date_debut
        ]);
        $lignes = $stmt->fetchAll();

        if (count($lignes) == 0) return $date_debut;

        if ($lignes[0]['depart'] > $date_debut) {
            $nbChevauchement = Reservation::nombreChevauchement($db, $date_debut, Dates::ajouter($date_debut, (int) $nuits + 1));
            if ($nbChevauchement == 0) return $date_debut;
        }

        foreach ($lignes as $l) {
            $nbChevauchement = Reservation::nombreChevauchement($db, $l['depart'], Dates::ajouter($l['depart'], (int) $nuits + 1));
            if ($nbChevauchement == 0) return $l['depart'];
        }
        return null;
    }
}
