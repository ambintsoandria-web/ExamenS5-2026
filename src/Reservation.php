<?php
declare(strict_types=1);

namespace Bungalows;

final class Reservation
{
    public static function nombreChevauchement($arrivee, $depart, $id_ignore = 0)
    {
        $db = Base::ouvrir();

        $sql = "SELECT COUNT(*) as nb FROM reservation r WHERE id != :id_ignore AND r.statut = 'CONFIRMEE' AND r.arrivee < :depart AND :arrivee < r.depart";

        $stmt = $db->prepare($sql);
        $stmt->execute([':depart' => $depart, ':arrivee' => $arrivee, ':id_ignore' => $id_ignore]);
        $ligne = $stmt->fetch();

        return $ligne['nb'];
    }

    public static function enDehorsDeFermeture($arrivee, $depart)
    {
        $db = Base::ouvrir();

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
}
