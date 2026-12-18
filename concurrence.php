
<?php

/**
 * Preuve de concurrence SQLite
 * Deux connexions indépendantes sur la même base.
 */

$fichier = __DIR__ . '/data/bungalows.sqlite';

if (!is_dir(dirname($fichier))) {
    mkdir(dirname($fichier), 0777, true);
}

// Ouvre une connexion SQLite.
function connexion(string $fichier): PDO
{
    $db = new PDO('sqlite:' . $fichier);

    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Ne pas attendre si une autre connexion détient le verrou.
    $db->exec('PRAGMA busy_timeout = 0');

    return $db;
}

$db1 = connexion($fichier);
$db2 = connexion($fichier);

// Table réservée uniquement à cette démonstration.
$db1->exec("
    CREATE TABLE IF NOT EXISTS preuve_concurrence (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        scenario TEXT NOT NULL,
        bungalow_id INTEGER NOT NULL,
        arrivee TEXT NOT NULL,
        depart TEXT NOT NULL,
        statut TEXT NOT NULL
    )
");

// Vérifie si une période est disponible.
function disponible(
    PDO $db,
    string $scenario,
    int $bungalow,
    string $arrivee,
    string $depart
): bool {
    $sql = "
        SELECT COUNT(*)
        FROM preuve_concurrence
        WHERE scenario = :scenario
          AND bungalow_id = :bungalow
          AND statut = 'CONFIRMEE'
          AND arrivee < :depart
          AND depart > :arrivee
    ";

    $stmt = $db->prepare($sql);

    $stmt->execute([
        ':scenario' => $scenario,
        ':bungalow' => $bungalow,
        ':arrivee' => $arrivee,
        ':depart' => $depart
    ]);

    return (int) $stmt->fetchColumn() === 0;
}

// Insère une réservation.
function inserer(
    PDO $db,
    string $scenario,
    int $bungalow,
    string $arrivee,
    string $depart
): void {
    $stmt = $db->prepare("
        INSERT INTO preuve_concurrence
            (scenario, bungalow_id, arrivee, depart, statut)
        VALUES
            (:scenario, :bungalow, :arrivee, :depart, 'CONFIRMEE')
    ");

    $stmt->execute([
        ':scenario' => $scenario,
        ':bungalow' => $bungalow,
        ':arrivee' => $arrivee,
        ':depart' => $depart
    ]);
}

// Méthode de réservation protégée.
function reserverProtege(
    PDO $db,
    string $scenario,
    int $bungalow,
    string $arrivee,
    string $depart
): string {

    $transactionOuverte = false;

    try {
        // Verrouillage dès le début de la transaction.
        $db->exec('BEGIN IMMEDIATE');
        $transactionOuverte = true;

        // Vérification de la disponibilité.
        if (!disponible(
            $db,
            $scenario,
            $bungalow,
            $arrivee,
            $depart
        )) {
            $db->exec('ROLLBACK');
            return 'REFUSEE : bungalow déjà occupé';
        }

        // Enregistrement.
        inserer(
            $db,
            $scenario,
            $bungalow,
            $arrivee,
            $depart
        );

        $db->exec('COMMIT');
        $transactionOuverte = false;

        return 'ACCEPTEE';

    } catch (PDOException $e) {

        if ($transactionOuverte) {
            $db->exec('ROLLBACK');
        }

        if (str_contains(strtolower($e->getMessage()), 'locked')) {
            return 'REFUSEE : base verrouillée par une autre réservation';
        }

        return 'ERREUR : ' . $e->getMessage();
    }
}

// Données communes aux deux expériences.
$bungalow = 1;
$arrivee = '2027-04-10';
$depart = '2027-04-15';

echo "====================================\n";
echo "TEST 1 : SANS VERROU\n";
echo "====================================\n";

$scenario1 = bin2hex(random_bytes(8));

// Les deux connexions vérifient avant toute insertion.
$verificationA = disponible(
    $db1, $scenario1, $bungalow, $arrivee, $depart
);

$verificationB = disponible(
    $db2, $scenario1, $bungalow, $arrivee, $depart
);

echo "Connexion A : bungalow libre ? "
    . ($verificationA ? 'OUI' : 'NON') . "\n";

echo "Connexion B : bungalow libre ? "
    . ($verificationB ? 'OUI' : 'NON') . "\n";

// Les deux connexions insèrent leur réservation.
if ($verificationA) {
    inserer($db1, $scenario1, $bungalow, $arrivee, $depart);
}

if ($verificationB) {
    inserer($db2, $scenario1, $bungalow, $arrivee, $depart);
}

$stmt = $db1->prepare("
    SELECT COUNT(*)
    FROM preuve_concurrence
    WHERE scenario = ?
");

$stmt->execute([$scenario1]);

echo "Nombre de réservations enregistrées : "
    . $stmt->fetchColumn() . "\n";

echo "RESULTAT : DOUBLE RESERVATION !\n\n";


echo "====================================\n";
echo "TEST 2 : AVEC BEGIN IMMEDIATE\n";
echo "====================================\n";

$scenario2 = bin2hex(random_bytes(8));

// La connexion A démarre une transaction et prend le verrou.
$db1->exec('BEGIN IMMEDIATE');

echo "Connexion A : BEGIN IMMEDIATE\n";

// A vérifie la disponibilité.
if (!disponible(
    $db1, $scenario2, $bungalow, $arrivee, $depart
)) {
    $db1->exec('ROLLBACK');
    die("Erreur : bungalow déjà occupé.\n");
}

echo "Connexion A : bungalow libre.\n";

// Pendant que A détient le verrou, B tente de réserver.
echo "Connexion B : tentative de réservation...\n";

$resultatB = reserverProtege(
    $db2, $scenario2, $bungalow, $arrivee, $depart
);

echo "Connexion B : $resultatB\n";

// A enregistre sa réservation et valide.
inserer(
    $db1, $scenario2, $bungalow, $arrivee, $depart
);

$db1->exec('COMMIT');

echo "Connexion A : réservation enregistrée et COMMIT.\n";

// B réessaie après la libération du verrou.
// Cette fois, la disponibilité refuse la réservation.
echo "Connexion B : nouvelle tentative après COMMIT...\n";

$resultatB = reserverProtege(
    $db2, $scenario2, $bungalow, $arrivee, $depart
);

echo "Connexion B : $resultatB\n";

echo "\n====================================\n";
echo "FIN DE LA DEMONSTRATION\n";
echo "====================================\n";
