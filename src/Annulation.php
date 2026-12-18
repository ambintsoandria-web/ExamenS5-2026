<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;
use PDO;

class Annulation
{
    public static function penalite(int $net, int $joursAvantArrivee): int
    {
        if ($joursAvantArrivee >= 14) {
            $pourcentage = 0;
        } elseif ($joursAvantArrivee >= 7) {
            $pourcentage = 30;
        } elseif ($joursAvantArrivee >= 2) {
            $pourcentage = 70;
        } else {
            $pourcentage = 100;
        }

        return intdiv($net * $pourcentage + 50, 100);
    }

    public static function remboursement(int $verse, int $penalite): int
    {
        return max(0, $verse - $penalite);
    }

    public static function resteDu(int $verse, int $penalite): int
    {
        return max(0, $penalite - $verse);
    }

    public static function annuler(PDO $db, int $id, string $jour): array
    {
        $requete = $db->prepare('SELECT * FROM reservation WHERE id = ?');
        $requete->execute([$id]);
        $reservation = $requete->fetch();

        if (!$reservation) {
            throw new InvalidArgumentException("Cette réservation n'existe pas.");
        }

        if ($reservation['statut'] === 'ANNULEE') {
            throw new InvalidArgumentException('Cette réservation est déjà annulée.');
        }

        if ($jour >= $reservation['depart']) {
            throw new InvalidArgumentException('Ce séjour est terminé : annulation impossible.');
        }

        $jours = Dates::ecartJours($jour, $reservation['arrivee']);
        $net = (int) $reservation['net'];
        $verse = (int) $reservation['verse'];

        $penalite = self::penalite($net, $jours);
        $remboursement = self::remboursement($verse, $penalite);
        $resteDu = self::resteDu($verse, $penalite);

        $requete = $db->prepare(
            "UPDATE reservation
             SET statut = 'ANNULEE', penalite = ?, remboursement = ?, annulee_le = ?
             WHERE id = ? AND statut = 'CONFIRMEE'"
        );
        $requete->execute([$penalite, $remboursement, $jour, $id]);

        return [
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'reste_du' => $resteDu,
        ];
    }
}
