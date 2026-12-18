<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

Flight::set('flight.log_errors', true);

use Bungalows\Base;
use Bungalows\Validation;
use Bungalows\Reservation;
use Bungalows\Dates;
use Bungalows\Tarification;
use Bungalows\Annulation;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function devis(): void
{
    $db = Base::ouvrir();
    $saisie = demande();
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
    if ($erreurs === []) {
        $nbChevauchement = Reservation::nombreChevauchement($db, $saisie['arrivee'], $saisie['depart']);
        if ($nbChevauchement > 0) {
            $erreurs[] = 'Cette réservation chevauche avec ' . $nbChevauchement . ' autre(s) réservation(s)';
        }
        if (!Reservation::enDehorsDeFermeture($db, $saisie['arrivee'], $saisie['depart'])) {
            $erreurs[] = 'Cette réservation chevauche avec une période de fermeture';
        }
    }

    $lignes = [];

    if ($erreurs === []) {
        $minimum = Tarification::minimumNuits($saisie['arrivee'], $saisie['depart']);
        $nombreNuits = Dates::ecartJours($saisie['arrivee'], $saisie['depart']);

        if ($nombreNuits < $minimum) {
            $erreurs[] = "Le nombre de nuit minimum est : " . $minimum;
        }

        //monimum nuit eto ann
        $sousTotal = Tarification::total(
            $saisie['arrivee'],
            $saisie['depart'],
            (int) $bungalow['prix_base']
        );
        $lignes[] = ['Sous-total selon les saisons', $sousTotal];

        $remise = Reservation::calculerRemise($sousTotal, $saisie['arrivee'], $saisie['depart'], $saisie['email']);
        $net = $sousTotal - $remise;
        $taxe = Reservation::calculerTaxeDeSejour($saisie['adultes'], $saisie['arrivee'], $saisie['depart']);
        $total = $net + $taxe;
        $acompte = Reservation::calculerAcompte($net, $saisie['arrivee']);

        $lignes[] = ['Remise', (int) $remise];
        $lignes[] = ['Total net', (int) $net];
        $lignes[] = ['Taxe de séjour', (int) $taxe];
        $lignes[] = ['Total', (int) $total];
        $lignes[] = ['Acompte', (int) $acompte];
    }
    page([
        'saisie' => $saisie,
        'resultat' => [
            'erreurs' => $erreurs,
            'lignes' => $lignes,
            'reservable' => $erreurs === []
        ],
        'message' => null,
    ]);
}

function reserver(): void
{
    $db = Base::ouvrir();
    $output = ['saisie' => demande()];
    try {
        $db->beginTransaction();
        $erreurs = Reservation::validerEtEnregistrer($db, demande());
        if ($erreurs !== null) {
            $output['resultat'] = ['erreurs' => $erreurs];
            throw new Exception();
        }
        $db->commit();
        $output['message'] = ['type' => 'ok', 'texte' => 'La réservation a été enregistrée avec succès'];
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $output['message'] = ['type' => 'erreur', 'texte' => 'Une erreur s’est produite'];
    }
    page($output);
}

function annuler(int $id): void
{
    try {
        $resultat = Annulation::annuler(Base::ouvrir(), $id, jourDuFormulaire());

        page([
            'message' => ['type' => 'ok', 'texte' => 'La réservation a été annulée.'],
            'resultat' => [
                'lignes' => [
                    ["Pénalité d'annulation", $resultat['penalite']],
                    ['Remboursement', $resultat['remboursement']],
                    ['Reste dû', $resultat['reste_du']],
                ],
            ],
        ]);
    } catch (InvalidArgumentException $erreur) {
        page(['message' => ['type' => 'erreur', 'texte' => $erreur->getMessage()]]);
    }
}

function arriveeLibre(): void
{
    $db = Base::ouvrir();
    $d = Flight::request()->query;

    $id_bungalow = (int) $d->id_bungalow;
    $nuits = (int) $d->nuits;
    $date_debut = (string) $d->date_debut;

    $date_arrivee = Reservation::getDateArriveeLibre($db, $id_bungalow, $nuits, $date_debut);

    $ligne = "";
    if ($date_arrivee === null) {
        $ligne = "Aucun";
    }
    else {
        $ligne = $date_arrivee;
    }
    page([
        'resultat' => [
            'lignes' => [
                ["Date d’arrivée disponible", $ligne],
            ],
        ],
    ]);
}

function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn() => page());
Flight::route('POST /devis', fn() => devis());
Flight::route('POST /reserver', fn() => reserver());
Flight::route('POST /annuler/@id', fn($id) => annuler((int) $id));
Flight::route('GET /arrivee-libre', fn() => arriveeLibre());

Flight::start();
