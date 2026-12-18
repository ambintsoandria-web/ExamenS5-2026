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
}
