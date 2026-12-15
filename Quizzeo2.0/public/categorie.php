<?php
// Active le typage strict : PHP refuse les conversions de types implicites
declare(strict_types=1);

// Charge les fonctions communes, les catégories (CATEGORIES) et la lecture des quiz
require __DIR__ . '/../src/functions.php';

// Récupère la catégorie dans l'URL (?cat=sport). Si absente ou invalide, on met une chaîne vide
$cat = is_string($_GET['cat'] ?? null) ? $_GET['cat'] : '';

// Si la catégorie demandée n'existe pas dans la liste des catégories autorisées
if (!isset(CATEGORIES[$cat])) {
    // Renvoie le code HTTP 404 (page introuvable)
    http_response_code(404);
    // Titre de l'onglet, utilisé par header.php
    $titrePage = 'Catégorie introuvable';
    // Affiche l'en-tête du site (navbar, logo...)
    require __DIR__ . '/../src/header.php';
    ?>
    <h1>Catégorie introuvable</h1>
    <p class="message erreur">Cette catégorie n’existe pas.</p>
    <a class="bouton" href="index.php">Retour à l’accueil</a>
    <?php
    // Affiche le pied de page, puis arrête le script
    require __DIR__ . '/../src/footer.php';
    exit;
}

// Titre de l'onglet = nom de la catégorie (ex. "Sport")
$titrePage = CATEGORIES[$cat];

// Récupère tous les quiz, ne garde que ceux de cette catégorie,
// et réindexe le tableau (array_values) pour avoir des clés 0, 1, 2...
// Un quiz sans catégorie est considéré comme "sport" par défaut
$liste = array_values(array_filter(
    tousLesQuiz(),
    fn($q) => ($q['categorie'] ?? 'sport') === $cat
));

// Affiche l'en-tête du site (navbar, logo...)
require __DIR__ . '/../src/header.php';
?>

<!-- Lien de retour vers l'accueil -->
<p><a href="index.php">← Accueil</a></p>

<!-- Titre de la page ; e() protège contre l'injection de HTML (XSS) -->
<h1>Quiz : <?= e(CATEGORIES[$cat]) ?></h1>

<?php if (!$liste): ?>
    <!-- Cas où aucun quiz n'existe dans cette catégorie -->
    <p>Aucun quiz dans cette catégorie pour le moment.</p>
<?php else: ?>
    <!-- Grille de cartes, une par quiz -->
    <div class="grille-quiz">
        <?php foreach ($liste as $quiz): ?>
            <article class="carte">
                <!-- Titre et description du quiz -->
                <h2><?= e($quiz['titre']) ?></h2>
                <p><?= e($quiz['description']) ?></p>
                <!-- Nombre de questions du quiz -->
                <p class="meta"><?= count($quiz['questions']) ?> questions</p>
                <!-- Lien vers le quiz ; urlencode sécurise l'identifiant dans l'URL -->
                <a class="bouton" href="quiz.php?id=<?= urlencode($quiz['id']) ?>">Commencer le quiz</a>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Affiche le pied de page du site -->
<?php require __DIR__ . '/../src/footer.php'; ?>