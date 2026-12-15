<?php /** @var string $titrePage */ ?>
<!-- $titrePage est définie par la page qui inclut ce header (accueil, quiz, classement...) -->
<!DOCTYPE html>
<html lang="fr">

<head>
    <!-- Encodage des caractères (accents) -->
    <meta charset="UTF-8">
    <!-- Affichage adapté aux mobiles -->
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Titre de l'onglet : titre de la page + nom du site (e() protège contre le HTML injecté) -->
    <title><?= e($titrePage) ?> · Quizzeo</title>
    <!-- Icône de l'onglet : le logo du site -->
    <link rel="icon" type="image/png" href="img/logo.png">
    <!-- Feuille de style principale -->
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <!-- ---------- En-tête du site : logo à gauche, navigation à droite ---------- -->
    <header class="entete">
        <div class="conteneur entete-contenu">

            <!-- Logo + nom du site (lien vers l'accueil) -->
            <a class="identite" href="index.php">
                <img src="img/logo.png" alt="" class="logo-img">
                <span>Quizzeo</span>
            </a>

            <!-- Barre de navigation principale -->
            <nav aria-label="Navigation principale">
                <a href="index.php">Accueil</a>

                <!-- Menu déroulant des catégories (sans JavaScript grâce à <details>) -->
                <details class="menu-categories">
                    <summary>Catégories</summary>
                    <div class="dropdown">
                        <!-- Un lien par catégorie, généré depuis la constante CATEGORIES -->
                        <?php foreach (CATEGORIES as $slug => $nom): ?>
                            <a href="categorie.php?cat=<?= urlencode($slug) ?>"><?= e($nom) ?></a>
                        <?php endforeach; ?>
                    </div>
                </details>

                <a href="classement.php">Classement</a>
                <a href="creer.php">Créer un quiz</a>
            </nav>
        </div>
    </header>

    <!-- Début du contenu principal : refermé dans footer.php avec </main> -->
    <main class="conteneur">