<?php
// Active le typage strict : PHP refuse les conversions de types implicites
declare(strict_types=1);

// Charge les fonctions communes (dont classements() et e())
require __DIR__ . '/../src/functions.php';

// Titre de l'onglet, utilisé par header.php
$titrePage = 'Classement';

// Récupère la liste des joueurs triée par points (du meilleur au moins bon)
$scores = classements();

// Affiche l'en-tête du site (navbar, logo...)
require __DIR__ . '/../src/header.php';
?>

<h1>Classement</h1>
<!-- Rappel de la règle de calcul des points -->
<p>10 points par bonne réponse et 5 points de participation par quiz terminé.</p>

<?php if (!$scores): ?>
    <!-- Cas où personne n'a encore joué -->
    <p class="message">Le classement est encore vide. Jouez un quiz pour apparaître ici !</p>
<?php else: ?>
    <!-- Conteneur permettant de faire défiler le tableau sur petit écran -->
    <div class="table-scroll">
        <table class="classement">
            <thead>
                <tr>
                    <th>Rang</th>
                    <th>Pseudo</th>
                    <th>Points</th>
                    <th>Quiz joués</th>
                    <th>Bonnes réponses</th>
                </tr>
            </thead>
            <tbody>
                <!-- $i = position du joueur (0 = premier), $joueur = ses données -->
                <?php foreach ($scores as $i => $joueur): ?>
                    <!-- Les 3 premiers reçoivent une classe CSS (top1, top2, top3) pour être mis en valeur -->
                    <tr class="<?= $i < 3 ? 'top' . ($i + 1) : '' ?>">
                        <!-- Colonne rang : médaille pour le podium, sinon le numéro -->
                        <td>
                            <?php if ($i === 0): ?>
                                🥇
                            <?php elseif ($i === 1): ?>
                                🥈
                            <?php elseif ($i === 2): ?>
                                🥉
                            <?php else: ?>
                                <?= $i + 1 ?>
                            <?php endif; ?>
                        </td>
                        <!-- Pseudo ; e() protège contre l'injection de HTML (XSS) -->
                        <td><?= e($joueur['pseudo'] ?? '') ?></td>
                        <!-- Total de points ; (int) force un nombre entier, 0 par défaut -->
                        <td><strong><?= (int)($joueur['points'] ?? 0) ?></strong></td>
                        <!-- Nombre de quiz terminés -->
                        <td><?= (int)($joueur['quizzes'] ?? 0) ?></td>
                        <!-- Nombre total de bonnes réponses -->
                        <td><?= (int)($joueur['bonnes'] ?? 0) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<!-- Affiche le pied de page du site -->
<?php require __DIR__ . '/../src/footer.php'; ?>