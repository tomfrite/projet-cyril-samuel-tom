<?php
// Active le typage strict : PHP refuse les conversions de types implicites
declare(strict_types=1);

// Charge les fonctions communes, les catégories (CATEGORIES) et la lecture des quiz
require __DIR__ . '/../src/functions.php';

// Récupère la liste de tous les quiz
$quizzes = tousLesQuiz();

// Titre de l'onglet, utilisé par header.php
$titrePage = 'Accueil';

// Tableau qui contiendra le nombre de quiz par catégorie (ex. ['sport' => 6, ...])
$counts = [];

// Pour chaque catégorie ($slug = identifiant, $label = nom affiché)
foreach (CATEGORIES as $slug => $label) {
    // Compte les quiz de cette catégorie
    // Un quiz sans catégorie est considéré comme "sport" par défaut
    $counts[$slug] = count(array_filter(
        $quizzes,
        fn($q) => ($q['categorie'] ?? 'sport') === $slug
    ));
}

// Affiche l'en-tête du site (navbar, logo...)
require __DIR__ . '/../src/header.php';
?>

<!-- Bandeau d'accueil avec l'image Quizzeo et un bouton vers le catalogue -->
<section class="hero">
    <img src="img/quizzeo.png" alt="Quizzeo — jouez, apprenez et défiez vos connaissances">
    <p>Testez vos connaissances, explorez vos passions et grimpez au classement.</p>
    <!-- Lien d'ancre : fait défiler la page jusqu'à la section id="catalogue" -->
    <a class="bouton" href="#catalogue">Découvrir les quiz</a>
</section>

<!-- Section des catégories -->
<section>
    <h1>Explorer les catégories</h1>
    <div class="grille-categories">
        <?php foreach (CATEGORIES as $slug => $label): ?>
            <!-- Carte cliquable vers la page de la catégorie ; urlencode sécurise l'URL -->
            <a class="carte categorie-card" href="categorie.php?cat=<?= urlencode($slug) ?>">
                <!-- Nom de la catégorie ; e() protège contre l'injection de HTML (XSS) -->
                <span class="categorie-tag"><?= e($label) ?></span>
                <!-- Nombre de quiz calculé plus haut -->
                <strong><?= $counts[$slug] ?> quiz</strong>
                <span>Explorer →</span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- Catalogue complet : tous les quiz, toutes catégories confondues -->
<section id="catalogue">
    <h1>Tous les quiz</h1>
    <div class="grille-quiz">
        <?php foreach ($quizzes as $quiz): ?>
            <article class="carte">
                <!-- Étiquette de catégorie ; si inconnue ou absente, on affiche "Sport" -->
                <span class="categorie-tag"><?= e(CATEGORIES[$quiz['categorie'] ?? 'sport'] ?? 'Sport') ?></span>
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
</section>

<!-- Affiche le pied de page du site -->
<?php require __DIR__ . '/../src/footer.php'; ?>