<?php 
require __DIR__ . "/categorie.php";
require __DIR__ . "/connexion.php";
$categorie = $_GET ["categorie"] ?? "general";
if ($categorie !== "general" && !isset($categories[$categorie])) {
    $categorie = "general";
}
$sql = "SELECT pseudo, SUM(meilleur_score) AS points
        FROM (
            SELECT participants.id, participants.pseudo,
            MAX(resultats.score) AS meilleur_score
            FROM resultats
            JOIN participants ON resultats.participant_id = participants.id";

if ($categorie !== "general") {
    $sql .= " WHERE resultats.categorie = :categorie";
}

$sql .= " GROUP BY participants.id, resultats.quiz_id
          )
          GROUP BY id, pseudo
          ORDER BY points DESC";

$requete = $pdo->prepare($sql);

if ($categorie !== "general") {
    $requete->bindValue(":categorie", $categorie);
}

$requete->execute();

$classement = $requete->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="refresh" content="5">
    <title>Classement - Quizzeo</title>
</head>
<body>
    <h1>Classement des élèves</h1>
    <form method="GET" action="classement.php">
    <label for="categorie">Catégorie :</label>

    <select name="categorie" id="categorie">
        <option value="general">Classement général</option>
    <?php
foreach ($categories as $id => $nom) {
    if ($categorie === $id) {
    echo "<option value='$id' selected>$nom</option>";
} else {
    echo "<option value='$id'>$nom</option>";
}
}
?>
    </select>
    <button type="submit">Afficher</button>
</form>
    <table>
        <tr>
            <th>Position</th>
            <th>Pseudonyme</th>
            <th>Points</th>
        </tr>
    <?php
if (empty($classement)) {
    echo "<tr><td colspan='3'>Aucun résultat pour le moment.</td></tr>";
}
$position = 1;
foreach ($classement as $joueur) {
    echo "<tr>";
    echo "<td>" . $position . "</td>";
    echo "<td>" . htmlspecialchars($joueur["pseudo"]) . "</td>";
    echo "<td>" . $joueur["points"] . "</td>";
    echo "</tr>";
    $position++;
    
}
?>
    </table>
</body>
</html>