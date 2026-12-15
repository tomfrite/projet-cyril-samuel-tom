<?php
// Active le typage strict : PHP refuse les conversions de types implicites
declare(strict_types=1);

// Charge les fonctions communes (trouverQuiz, calculerScore, enregistrerResultat, e, texte...)
require __DIR__ . '/../src/functions.php';

// Démarre la session si elle n'est pas déjà active
// (sert à mémoriser le pseudo et le jeton anti-doublon)
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Méthode HTTP de la requête : GET (affichage) ou POST (envoi du formulaire)
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Identifiant du quiz : dans le formulaire (POST) ou dans l'URL (GET)
$rawId = $method === 'POST' ? ($_POST['quiz_id'] ?? null) : ($_GET['id'] ?? null);

// Cherche le quiz correspondant ; null si l'identifiant est invalide ou inconnu
$quiz = is_string($rawId) ? trouverQuiz($rawId) : null;

// Messages d'erreur à afficher
$erreurs = [];
// Réponses choisies par le joueur
$reponses = [];
// Résultat du quiz (score, détails), rempli après validation
$resultat = null;
// Pseudo : repris de la session s'il existe, sinon vide
$pseudo = isset($_SESSION['pseudo']) && is_string($_SESSION['pseudo']) ? $_SESSION['pseudo'] : '';
// Points gagnés pour le classement (null tant que le quiz n'est pas validé)
$pointsGagnes = null;
// Clé de session du jeton anti-doublon, propre à chaque quiz
$sessionKey = $quiz !== null ? 'soumission_' . $quiz['id'] : '';

// ---------- Traitement du formulaire envoyé ----------
if ($quiz !== null && $method === 'POST') {
    // Nettoie le pseudo saisi
    $pseudo = texte($_POST['pseudo'] ?? null);

    // Vérifie que le pseudo n'est pas vide et ne dépasse pas 20 caractères
    // (mb_strlen compte correctement les accents si l'extension est disponible)
    if ($pseudo === '' || (function_exists('mb_strlen') ? mb_strlen($pseudo, 'UTF-8') : strlen($pseudo)) > 20) {
        $erreurs[] = 'Saisissez un pseudo de 1 à 20 caractères.';
    }

    // Si le pseudo est valide, on le mémorise et on lit les réponses
    if ($erreurs === []) {
        $_SESSION['pseudo'] = $pseudo;
        // lireReponses renvoie deux valeurs : les réponses validées et les erreurs éventuelles
        [$reponses, $erreurs] = lireReponses($quiz, $_POST['reponses'] ?? null);
    }

    // Si tout est correct jusqu'ici, on vérifie le jeton anti-doublon
    if ($erreurs === []) {
        // Jeton reçu du formulaire
        $token = is_string($_POST['token'] ?? null) ? $_POST['token'] : '';

        // Refuse si le jeton est absent, inconnu ou différent de celui en session
        // (empêche de renvoyer deux fois le même formulaire et de gagner des points en double)
        if ($token === '' || !isset($_SESSION[$sessionKey]) || !hash_equals($_SESSION[$sessionKey], $token)) {
            $erreurs[] = 'Ce formulaire a déjà été envoyé ou a expiré. Rechargez la page puis réessayez.';
        } else {
            // Jeton valide : on le supprime pour qu'il ne serve qu'une seule fois
            unset($_SESSION[$sessionKey]);

            // Calcule le score et la correction détaillée
            $resultat = calculerScore($quiz, $reponses);

            // Enregistre le résultat dans le classement
            if (enregistrerResultat($pseudo, $resultat['score'], $resultat['total'])) {
                // 10 points par bonne réponse + 5 points de participation
                $pointsGagnes = $resultat['score'] * 10 + 5;
            } else {
                $erreurs[] = 'Le résultat est calculé, mais le classement n’a pas pu être mis à jour.';
            }
        }
    }
}

// Titre de l'onglet : titre du quiz, ou message si introuvable
$titrePage = $quiz !== null ? $quiz['titre'] : 'Quiz introuvable';

// Affiche l'en-tête du site (navbar, logo...)
require __DIR__ . '/../src/header.php';

// ---------- Affichage : 3 cas possibles ----------
if ($quiz === null):
    // CAS 1 : le quiz n'existe pas
    ?>
    <h1>Quiz introuvable</h1>
    <p class="message erreur">Ce quiz n’existe pas ou l’adresse est incomplète.</p>
    <a class="bouton" href="index.php">Retour à l’accueil</a>

<?php elseif ($resultat !== null): ?>
    <!-- CAS 2 : le quiz vient d'être validé, on affiche le résultat -->
    <h1>Résultat : <?= e($quiz['titre']) ?></h1>

    <!-- Score : bonnes réponses / nombre de questions -->
    <p class="score"><?= (int)$resultat['score'] ?> / <?= (int)$resultat['total'] ?></p>

    <?php if ($pointsGagnes !== null): ?>
        <!-- Message de félicitations avec le détail des points -->
        <p class="message succes">
            Bravo <?= e($pseudo) ?> ! Vous gagnez <strong><?= $pointsGagnes ?> points</strong>
            (<?= $resultat['score'] ?> bonne(s) réponse(s) × 10 + 5 points de participation).
        </p>
    <?php endif; ?>

    <!-- Correction question par question -->
    <?php foreach ($resultat['details'] as $i => $d): ?>
        <!-- La classe CSS dépend du statut (juste, faux, sans réponse) pour la couleur -->
        <section class="correction <?= e($d['statut']) ?>">
            <h2>Question <?= $i + 1 ?></h2>
            <p><?= e($d['enonce']) ?></p>

            <?php if ($d['statut'] === 'juste'): ?>
                <!-- Bonne réponse -->
                <p class="verdict">✓ Bonne réponse : <?= e($d['bonne_reponse']) ?></p>
            <?php elseif ($d['statut'] === 'faux'): ?>
                <!-- Mauvaise réponse : on montre le choix du joueur et la bonne réponse -->
                <p class="verdict">✗ Votre réponse : <?= e($d['reponse_donnee'] ?? '') ?></p>
                <p>Bonne réponse : <?= e($d['bonne_reponse']) ?></p>
            <?php else: ?>
                <!-- Aucune réponse donnée -->
                <p class="verdict">– Question sans réponse (0 point)</p>
                <p>Bonne réponse : <?= e($d['bonne_reponse']) ?></p>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>

    <!-- Boutons de fin : classement ou nouvelle tentative -->
    <p class="actions">
        <a class="bouton" href="classement.php">Voir le classement</a>
        <a class="bouton secondaire" href="quiz.php?id=<?= urlencode($quiz['id']) ?>">Recommencer</a>
    </p>

<?php else: ?>
    <!-- CAS 3 : affichage du formulaire (première visite ou erreurs à corriger) -->

    <?php
    // Génère un jeton aléatoire unique pour ce quiz s'il n'existe pas encore
    if (!isset($_SESSION[$sessionKey])) {
        $_SESSION[$sessionKey] = bin2hex(random_bytes(16));
    }
    ?>

    <!-- Lien de retour vers la catégorie du quiz -->
    <p><a href="categorie.php?cat=<?= urlencode($quiz['categorie'] ?? 'sport') ?>">← Retour à la catégorie</a></p>

    <h1><?= e($quiz['titre']) ?></h1>
    <p><?= e($quiz['description']) ?></p>

    <?php if ($erreurs): ?>
        <!-- Liste des erreurs de validation ; role="alert" aide les lecteurs d'écran -->
        <div class="message erreur" role="alert">
            <ul>
                <?php foreach ($erreurs as $eMsg): ?>
                    <li><?= e($eMsg) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="quiz.php?id=<?= urlencode($quiz['id']) ?>">
        <!-- Champs cachés : identifiant du quiz et jeton anti-doublon -->
        <input type="hidden" name="quiz_id" value="<?= e($quiz['id']) ?>">
        <input type="hidden" name="token" value="<?= e($_SESSION[$sessionKey]) ?>">

        <!-- Champ pseudo, prérempli si déjà connu -->
        <label class="champ">
            Votre pseudo (1 à 20 caractères)
            <input type="text" name="pseudo" maxlength="20" required value="<?= e($pseudo) ?>" autocomplete="nickname">
        </label>

        <!-- Une zone par question -->
        <?php foreach ($quiz['questions'] as $i => $q): ?>
            <fieldset>
                <legend>Question <?= $i + 1 ?></legend>
                <p><?= e($q['enonce']) ?></p>

                <!-- Un bouton radio par choix possible -->
                <?php foreach ($q['choix'] as $j => $choice): ?>
                    <label>
                        <!-- 'checked' si le joueur avait déjà choisi cette réponse (cas d'erreur) -->
                        <input type="radio" name="reponses[<?= $i ?>]" value="<?= $j ?>" <?= ($reponses[$i] ?? null) === $j ? 'checked' : '' ?>>
                        <?= e($choice) ?>
                    </label>
                <?php endforeach; ?>
            </fieldset>
        <?php endforeach; ?>

        <button type="submit" class="bouton">Valider mes réponses</button>
    </form>
<?php endif; ?>

<!-- Affiche le pied de page du site -->
<?php require __DIR__ . '/../src/footer.php'; ?>