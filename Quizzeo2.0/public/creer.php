<?php
declare(strict_types=1);

require __DIR__ . '/../src/functions.php';

$erreurs = [];
$idCree = null;
$valeurs = valeursVides();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$nouveauQuiz, $erreurs, $valeurs] = validerNouveauQuiz($_POST);

    if ($nouveauQuiz !== null) {
        $idCree = enregistrerQuiz($nouveauQuiz);
        if ($idCree === null) {
            $erreurs[] = 'Le quiz n\'a pas pu être enregistré. Réessayez, ou vérifiez les droits d\'écriture du dossier data/.';
        }
    }
}

$lien = '';
if ($idCree !== null) {
    $schema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $dossier = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    $lien = $schema . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dossier . '/quiz.php?id=' . urlencode($idCree);
}

$titrePage = 'Créer un quiz';
require __DIR__ . '/../src/header.php';
?>

<?php if ($idCree !== null): ?>

    <h1>Quiz enregistré</h1>
    <p class="message succes">Votre quiz est créé. Partagez ce lien pour le faire jouer :</p>
    <p><a href="<?= e($lien) ?>"><?= e($lien) ?></a></p>
    <p class="actions">
        <a class="bouton" href="quiz.php?id=<?= urlencode($idCree) ?>">Ouvrir le quiz</a>
        <a class="bouton secondaire" href="index.php">Retour au catalogue</a>
    </p>

<?php else: ?>

    <h1>Créer un quiz</h1>

    <?php if ($erreurs !== []): ?>
        <div class="message erreur" role="alert">
            <p>Le quiz n'a pas été enregistré. Merci de corriger :</p>
            <ul>
                <?php foreach ($erreurs as $erreur): ?>
                    <li><?= e($erreur) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="creer.php">
        <fieldset>
            <legend>Le quiz</legend>
            <label class="champ">Catégorie
                <select name="categorie"><?php foreach (CATEGORIES as $slug => $nom): ?><option value="<?= e($slug) ?>" <?= $valeurs['categorie'] === $slug ? 'selected' : '' ?>><?= e($nom) ?></option><?php endforeach; ?></select>
            </label>
            <label class="champ">Titre
                <input type="text" name="titre" value="<?= e($valeurs['titre']) ?>">
            </label>
            <label class="champ">Description
                <input type="text" name="description" value="<?= e($valeurs['description']) ?>">
            </label>
        </fieldset>

        <?php foreach ($valeurs['questions'] as $i => $question): ?>
            <fieldset>
                <legend>Question <?= $i + 1 ?></legend>
                <label class="champ">Énoncé
                    <input type="text" name="questions[<?= $i ?>][enonce]" value="<?= e($question['enonce']) ?>">
                </label>

                <?php foreach ($question['choix'] as $j => $choix): ?>
                    <div class="ligne-choix">
                        <label class="champ">Choix <?= $j + 1 ?>
                            <input type="text" name="questions[<?= $i ?>][choix][<?= $j ?>]" value="<?= e($choix) ?>">
                        </label>
                        <label class="bonne">
                            <input type="radio" name="questions[<?= $i ?>][bonne]" value="<?= $j ?>"
                                <?= $question['bonne'] === (string) $j ? 'checked' : '' ?>>
                            Bonne réponse
                        </label>
                    </div>
                <?php endforeach; ?>
            </fieldset>
        <?php endforeach; ?>

        <button type="submit" class="bouton">Enregistrer le quiz</button>
    </form>

<?php endif; ?>

<?php require __DIR__ . '/../src/footer.php'; ?>
