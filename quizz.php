<?php
$quizzes = [
    [
        "id"=>"naruto",
        "titre"=>"Les personnages de naruto",
        "description"=>"Retrouver les noms des personnages du manga Naruto",
        "questions"=>[
            [
                "enonce"=>"Qui est le ninja chargé des interrogatoires à Konoha?",
                "choix"=>["Shikaku Nara","Ibiki Morino","Ino Yamanaka"],
                "reponse"=>1,
            ],
            [
                "enonce"=>"Quel ninja a inventé l'edo tensei?",
                "choix"=>["Kabuto","Orichimaru","Tobirama"],
                "reponse"=>2,
            ],
            [
                "enonce"=>"Quel ninja n'appartient pas à l'équipe du Faucon?",
                "choix"=>["Jugo","Karin","Sakura"],
                "reponse"=>2,

            ],
            [
                "enonce"=>"Quel ninja maîtrise la technique de l'homme ivre?",
                "choix"=>["Rock Lee","Tsunade","Jiraya"],
                "reponse"=>0,
                
            ],
            [
                "enonce"=>"Quel personnage n'est pas un ninja?",
                "choix"=>["Shizune","Mifune","Ebisu"],
                "reponse"=>1,
            ],
        ],

    ],
    [
        "id"=>"histoire",
        "titre"=>"Les civilisations antiques disparues",
        "description"=>"retrouver le nom de civilisations de l'Antiquité",
        "questions"=>[
            [
                "enonce"=>"Quel fleuve a permis le développement de la civilisation égyptienne ?",
                "choix"=>["Le Tigre","Le Nil","L'indus"],
                "reponse"=>1,
            ],
            [
                "enonce"=>"Quelle cité grecque était célèbre pour son oracle?",
                "choix"=>["Athènes","Delphe","Corinthe"],
                "reponse"=>1,

            ],
            [
                "enonce"=>"Quel peuple de mésopotamie a inventé l'écriture cunéiforme?",
                "choix"=>["Les Egyptiens","Les Carthaginois","Les Sumériens"],
                "reponse"=>2,
            ],
            [
                "enonce"=>"Qui fut le premier empeureur romain?",
                "choix"=>["Auguste","Jules César","Marc-Aurele"],
                "reponse"=>0,
            ],
            [
                "enonce"=>"Quel monument ne fait pas partie des 7 Merveilles du monde?",
                "choix"=>["Le Colisée","Le temple d'Artémis","Le phare d'Alexandrie"],
                "reponse"=>1,
            ],
        ],
    ],
];

function trouverQuiz(array $quizzes, string $id): ?array
{
    foreach ($quizzes as $quiz) {
        if ($quiz['id'] === $id) {
            return $quiz;
        }
    }
    return null;
}

$idDemande = $_GET['quiz'] ?? null;
$quizCourant = is_string($idDemande) ? trouverQuiz($quizzes, $idDemande) : null;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $quizCourant ? $quizCourant['titre'] : 'Catalogue des quiz' ?></title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 42rem; margin: 2rem auto; padding: 0 1rem; line-height: 1.5; }
        .carte, fieldset { border: 1px solid #ccc; border-radius: .5rem; padding: 1rem; margin-bottom: 1rem; }
        legend { font-weight: 600; padding: 0 .4rem; }
        label { display: block; margin: .25rem 0; }
    </style>
</head>
<body>
<?php if ($quizCourant === null): ?>

    <h1>Catalogue des quiz</h1>
    <?php foreach ($quizzes as $quiz): ?>
        <div class="carte">
            <h2><?= $quiz['titre'] ?></h2>
            <p><?= $quiz['description'] ?> (<?= count($quiz['questions']) ?> questions)</p>
            <a href="?quiz=<?= urlencode($quiz['id']) ?>">Commencer</a>
        </div>
    <?php endforeach; ?>

<?php else: ?>

    <p><a href="?">&larr; Retour au catalogue</a></p>
    <h1><?= $quizCourant['titre'] ?></h1>

    <form method="post" action="?quiz=<?= urlencode($quizCourant['id']) ?>">
        <input type="hidden" name="quiz_id" value="<?= $quizCourant['id'] ?>">

        <?php foreach ($quizCourant['questions'] as $i => $question): ?>
            <fieldset>
                <legend>Question <?= $i + 1 ?></legend>
                <p><?= $question['enonce'] ?></p>
                <?php foreach ($question['choix'] as $j => $choix): ?>
                    <label>
                        <input type="radio" name="reponses[<?= $i ?>]" value="<?= $j ?>" required>
                        <?= $choix ?>
                    </label>
                <?php endforeach; ?>
            </fieldset>
        <?php endforeach; ?>

        <button type="submit">Valider mes réponses</button>
    </form>

<?php endif; ?>
</body>
</html>