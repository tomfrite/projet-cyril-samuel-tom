<?php
// Active le typage strict : PHP refuse les conversions de types implicites
declare(strict_types=1);

// Charge les données de départ (CATEGORIES et quizDeDepart())
require_once __DIR__ . '/quizdata.php';

// ---------- Constantes ----------
const NB_QUESTIONS = 5;   // Nombre de questions par quiz
const NB_CHOIX = 3;       // Nombre de choix par question
const FICHIER_QUIZ = __DIR__ . '/../data/quizzes.json';   // Quiz créés par les utilisateurs
const FICHIER_SCORES = __DIR__ . '/../data/scores.json';  // Scores du classement

/**
 * Protège un texte avant de l'afficher en HTML (évite les failles XSS).
 */
function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Lit un fichier JSON et renvoie son contenu sous forme de tableau.
 * Renvoie un tableau vide si le fichier est absent, vide ou invalide.
 */
function chargerJson(string $p): array
{
    // Fichier inexistant : rien à charger
    if (!is_file($p)) {
        return [];
    }

    // Lecture du fichier (@ masque l'avertissement en cas d'échec)
    $s = @file_get_contents($p);
    if ($s === false || trim($s) === '') {
        return [];
    }

    // Décode le JSON en tableau associatif
    $d = json_decode($s, true);
    return is_array($d) ? $d : [];
}

/**
 * Charge les quiz créés par les utilisateurs (fichier quizzes.json).
 */
function chargerQuizCrees(): array
{
    return chargerJson(FICHIER_QUIZ);
}

/**
 * Renvoie tous les quiz : ceux de départ + ceux créés par les utilisateurs.
 */
function tousLesQuiz(): array
{
    $c = chargerQuizCrees();

    // Un quiz sans catégorie valide est rangé dans "sport" par défaut
    foreach ($c as &$q) {
        if (!isset($q['categorie']) || !isset(CATEGORIES[$q['categorie']])) {
            $q['categorie'] = 'sport';
        }
    }
    unset($q); // Détruit la référence pour éviter les effets de bord

    return array_merge(quizDeDepart(), $c);
}

/**
 * Cherche un quiz par son identifiant. Renvoie null s'il n'existe pas.
 */
function trouverQuiz(string $id): ?array
{
    foreach (tousLesQuiz() as $q) {
        if (($q['id'] ?? '') === $id) {
            return $q;
        }
    }
    return null;
}

/**
 * Lit et valide les réponses envoyées par le joueur.
 * Renvoie [réponses, erreurs] ; une réponse non donnée vaut null.
 */
function lireReponses(array $q, mixed $raw): array
{
    $raw = is_array($raw) ? $raw : [];
    $a = [];    // Réponses validées
    $err = [];  // Erreurs rencontrées

    foreach ($q['questions'] as $i => $item) {
        $v = $raw[$i] ?? '';

        // Question laissée sans réponse
        if ($v === '') {
            $a[$i] = null;
            continue;
        }

        // Réponse valide : chiffres uniquement et index existant parmi les choix
        if (is_string($v) && ctype_digit($v) && (int) $v < count($item['choix'])) {
            $a[$i] = (int) $v;
            continue;
        }

        // Sinon : valeur falsifiée ou incorrecte
        $a[$i] = null;
        $err[] = 'Question ' . ($i + 1) . ' : la réponse envoyée ne correspond à aucun choix proposé.';
    }

    return [$a, $err];
}

/**
 * Calcule le score d'un quiz et prépare le détail de la correction.
 */
function calculerScore(array $q, array $a): array
{
    $n = 0;   // Nombre de bonnes réponses
    $d = [];  // Détail question par question

    foreach ($q['questions'] as $i => $item) {
        $v = $a[$i] ?? null;               // Réponse donnée
        $b = (int) $item['reponse'];       // Index de la bonne réponse

        if ($v === null) {
            $s = 'vide';                   // Pas de réponse
        } elseif ($v === $b) {
            $s = 'juste';                  // Bonne réponse
            $n++;
        } else {
            $s = 'faux';                   // Mauvaise réponse
        }

        $d[] = [
            'enonce' => $item['enonce'],
            'statut' => $s,
            'reponse_donnee' => $v === null ? null : $item['choix'][$v],
            'bonne_reponse' => $item['choix'][$b],
        ];
    }

    return [
        'score' => $n,
        'total' => count($q['questions']),
        'details' => $d,
    ];
}

/**
 * Renvoie un quiz vide (5 questions, 3 choix chacune) pour préremplir un formulaire.
 */
function valeursVides(): array
{
    $q = [];
    for ($i = 0; $i < 5; $i++) {
        $q[] = ['enonce' => '', 'choix' => ['', '', ''], 'bonne' => ''];
    }

    return [
        'titre' => '',
        'description' => '',
        'categorie' => 'sport',
        'questions' => $q,
    ];
}

/**
 * Nettoie une valeur : renvoie le texte sans espaces autour, ou '' si ce n'est pas du texte.
 */
function texte(mixed $v): string
{
    return is_string($v) ? trim($v) : '';
}

/**
 * Valide les données d'un nouveau quiz envoyées par un formulaire.
 * Renvoie [quiz valide ou null, liste d'erreurs, valeurs à réafficher].
 */
function validerNouveauQuiz(array $p): array
{
    $e = [];                 // Erreurs
    $v = valeursVides();     // Valeurs à réafficher dans le formulaire

    // Champs généraux
    $v['titre'] = texte($p['titre'] ?? null);
    $v['description'] = texte($p['description'] ?? null);
    $v['categorie'] = texte($p['categorie'] ?? null);

    if ($v['titre'] === '') {
        $e[] = 'Le titre du quiz est obligatoire.';
    }
    if ($v['description'] === '') {
        $e[] = 'La description du quiz est obligatoire.';
    }
    if (!isset(CATEGORIES[$v['categorie']])) {
        $e[] = 'Choisissez une catégorie valide.';
    }

    // Questions envoyées (tableau attendu)
    $raw = is_array($p['questions'] ?? null) ? $p['questions'] : [];
    $qs = [];  // Questions prêtes à être enregistrées

    for ($i = 0; $i < 5; $i++) {
        $b = is_array($raw[$i] ?? null) ? $raw[$i] : [];
        $cr = is_array($b['choix'] ?? null) ? $b['choix'] : [];
        $en = texte($b['enonce'] ?? null);

        // Récupère les 3 choix
        $ch = [];
        for ($j = 0; $j < 3; $j++) {
            $ch[] = texte($cr[$j] ?? null);
        }

        $bonne = is_string($b['bonne'] ?? null) ? $b['bonne'] : '';

        // Conserve la saisie pour la réafficher en cas d'erreur
        $v['questions'][$i] = ['enonce' => $en, 'choix' => $ch, 'bonne' => $bonne];

        // Vérifications de la question
        if ($en === '') {
            $e[] = 'Question ' . ($i + 1) . " : l'énoncé est obligatoire.";
        }
        foreach ($ch as $j => $x) {
            if ($x === '') {
                $e[] = 'Question ' . ($i + 1) . ' : le choix ' . ($j + 1) . ' est obligatoire.';
            }
        }

        // La bonne réponse doit être un chiffre entre 0 et 2
        $ok = ctype_digit($bonne) && (int) $bonne < 3;
        if (!$ok) {
            $e[] = 'Question ' . ($i + 1) . " : la bonne réponse doit désigner l'un des trois choix.";
        }

        $qs[] = [
            'enonce' => $en,
            'choix' => $ch,
            'reponse' => $ok ? (int) $bonne : 0,
        ];
    }

    // En cas d'erreur : pas de quiz, mais les erreurs et la saisie à réafficher
    if ($e) {
        return [null, $e, $v];
    }

    // Sinon : le quiz validé, aucune erreur
    return [
        [
            'categorie' => $v['categorie'],
            'titre' => $v['titre'],
            'description' => $v['description'],
            'questions' => $qs,
        ],
        [],
        $v,
    ];
}

/**
 * Enregistre un nouveau quiz dans quizzes.json.
 * Renvoie son identifiant généré, ou null en cas d'échec.
 */
function enregistrerQuiz(array $q): ?string
{
    $p = FICHIER_QUIZ;
    $d = dirname($p);

    // Crée le dossier data s'il n'existe pas
    if (!is_dir($d) && !mkdir($d, 0775, true) && !is_dir($d)) {
        return null;
    }

    // Ouvre le fichier (le crée s'il n'existe pas) sans le vider
    $f = fopen($p, 'c+');
    if (!$f) {
        return null;
    }

    // Verrou exclusif : évite que deux envois simultanés s'écrasent
    if (!flock($f, LOCK_EX)) {
        fclose($f);
        return null;
    }

    // Lit le contenu actuel
    rewind($f);
    $s = stream_get_contents($f);
    $a = ($s !== false && trim($s) !== '') ? json_decode($s, true) : [];

    // Fichier corrompu : on abandonne sans rien écrire
    if (!is_array($a)) {
        flock($f, LOCK_UN);
        fclose($f);
        return null;
    }

    // Génère un identifiant unique (différent de tous les quiz existants)
    $ids = array_column(array_merge(quizDeDepart(), $a), 'id');
    do {
        $id = bin2hex(random_bytes(6));
    } while (in_array($id, $ids, true));

    // Ajoute le nouveau quiz avec son id en premier
    $a[] = ['id' => $id] + $q;

    // Encode en JSON lisible, accents conservés
    $j = json_encode($a, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $ok = $j !== false;

    // Réécrit le fichier depuis le début
    if ($ok) {
        rewind($f);
        ftruncate($f, 0);
        $ok = fwrite($f, $j) !== false;
        fflush($f);
    }

    // Libère le verrou et ferme le fichier
    flock($f, LOCK_UN);
    fclose($f);

    return $ok ? $id : null;
}

/**
 * Enregistre le résultat d'un joueur dans le classement (scores.json).
 * Points : 10 par bonne réponse + 5 de participation. Renvoie true si réussi.
 */
function enregistrerResultat(string $pseudo, int $bonnes, int $questions): bool
{
    $p = FICHIER_SCORES;
    $d = dirname($p);

    // Crée le dossier data s'il n'existe pas
    if (!is_dir($d) && !mkdir($d, 0775, true) && !is_dir($d)) {
        return false;
    }

    // Ouvre le fichier sans le vider
    $f = fopen($p, 'c+');
    if (!$f) {
        return false;
    }

    // Verrou exclusif pour éviter les écritures simultanées
    if (!flock($f, LOCK_EX)) {
        fclose($f);
        return false;
    }

    // Lit les scores actuels
    rewind($f);
    $s = stream_get_contents($f);
    $a = ($s !== false && trim($s) !== '') ? json_decode($s, true) : [];

    // Fichier corrompu : on abandonne sans rien écrire
    if (!is_array($a)) {
        flock($f, LOCK_UN);
        fclose($f);
        return false;
    }

    // Clé d'identification du joueur : pseudo en minuscules (insensible à la casse)
    $key = function_exists('mb_strtolower') ? mb_strtolower($pseudo, 'UTF-8') : strtolower($pseudo);

    // Cherche si le joueur existe déjà et met à jour ses statistiques
    $found = false;
    foreach ($a as &$r) {
        if (($r['cle'] ?? '') === $key) {
            $r['pseudo'] = $pseudo;
            $r['points'] += 10 * $bonnes + 5;
            $r['quizzes']++;
            $r['bonnes'] += $bonnes;
            $r['questions'] += $questions;
            $found = true;
            break;
        }
    }
    unset($r); // Détruit la référence

    // Nouveau joueur : on crée sa ligne
    if (!$found) {
        $a[] = [
            'cle' => $key,
            'pseudo' => $pseudo,
            'points' => 10 * $bonnes + 5,
            'quizzes' => 1,
            'bonnes' => $bonnes,
            'questions' => $questions,
        ];
    }

    // Encode en JSON lisible
    $j = json_encode($a, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $ok = $j !== false;

    // Réécrit le fichier depuis le début
    if ($ok) {
        rewind($f);
        ftruncate($f, 0);
        $ok = fwrite($f, $j) !== false;
        fflush($f);
    }

    // Libère le verrou et ferme le fichier
    flock($f, LOCK_UN);
    fclose($f);

    return $ok;
}

/**
 * Renvoie le classement trié :
 * 1) par points décroissants, 2) par bonnes réponses décroissantes, 3) par pseudo (A-Z).
 */
function classements(): array
{
    $a = chargerJson(FICHIER_SCORES);

    usort($a, static fn($x, $y) =>
        // Opérateur ?: : si la comparaison est égale (0), on passe au critère suivant
        ($y['points'] ?? 0) <=> ($x['points'] ?? 0)
            ?: ($y['bonnes'] ?? 0) <=> ($x['bonnes'] ?? 0)
            ?: strcasecmp($x['pseudo'] ?? '', $y['pseudo'] ?? '')
    );

    return $a;
}