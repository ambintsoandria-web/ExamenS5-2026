<?php
declare(strict_types=1);

namespace Bungalows;

final class Reservation
{
    public static function nombreChevauchement($arrivee, $depart, $id_ignore = 0)
    {
        $db = Base::ouvrir();

        $sql = "SELECT COUNT(*) as nb FROM reservation r WHERE id != :id_ignore AND r.arrivee < :depart AND :arrivee < r.depart";

        $stmt = $db->prepare($sql);
        $stmt->execute([':depart' => $depart, ':arrivee' => $arrivee, ':id_ignore' => $id_ignore]);
        $ligne = $stmt->fetch();

        return $ligne['nb'];
    }
}
