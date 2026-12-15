# Quizzeo

Site de quiz en PHP en français : catalogue, catégories, correction serveur, création de quiz et classement des joueurs.

## Lancer dans VS Code

1. Ouvrir le dossier `Quizzeo2.0/` dans VS Code.
2. Vérifier que PHP 8.1 ou plus est installé et accessible dans le terminal intégré.
3. Depuis la racine du projet, exécuter :

```sh
php -S localhost:8000 -t public
```

4. Ouvrir <http://localhost:8000>.

Le serveur ne sert que `public/`; `src/` et `data/` restent hors de l’accès direct. Le dossier `data/` est inclus avec `.gitkeep`; le projet le crée aussi au besoin. Il doit être accessible en écriture par PHP.

## Structure

```text
public/                 Pages publiques et style.css
  img/logo.png          Logo et favicon
  img/quizzeo.png       Bannière de la page d’accueil
  index.php             Accueil, catégories et catalogue
  categorie.php         Quiz d’une catégorie
  quiz.php              Jeu, pseudo, correction et enregistrement du score
  creer.php             Création de quiz
  classement.php        Classement
src/                    Fonctions, navigation et données des quiz
  functions.php         Validation, correction et stockage JSON avec flock
  quizdata.php          30 quiz intégrés et constantes de catégories
  header.php / footer.php
 data/                  Stockage JSON et .gitkeep
```

## Images

Deux visuels de marque sont inclus pour que le site fonctionne immédiatement. Pour les remplacer, écrasez les fichiers par vos images avec exactement les mêmes noms et chemins : `public/img/logo.png` (carré, logo) et `public/img/quizzeo.png` (bannière horizontale). Le logo est également utilisé comme favicon.

## Quiz et catégories

Les 30 quiz de départ (6 par catégorie) sont définis par `quizDeDepart()` dans `src/quizdata.php`. Les catégories disponibles sont `sport`, `manga`, `cuisine`, `informatique` et `histoire`. Chaque quiz contient un identifiant unique, un titre, une description, cinq questions, trois propositions par question et l’index de la réponse juste (`reponse`, de 0 à 2).

Pour ajouter un quiz intégré, ajoutez-le au tableau renvoyé par `quizDeDepart()` avec un nouvel `id`, un `categorie` existant dans `CATEGORIES` et le même format de données. Les quiz créés via le site sont enregistrés dans `data/quizzes.json`; un ancien quiz sans catégorie est affiché dans Sport par défaut. Le formulaire refuse toute catégorie inconnue. Le fichier JSON est lu/écrit avec verrouillage `flock`.

## Classement et points

Un joueur saisit un pseudo (1 à 20 caractères), mémorisé dans sa session. Une partie terminée rapporte 10 points par bonne réponse et 5 points de participation, même si certaines réponses sont laissées vides. Les résultats s’accumulent par pseudo sans tenir compte de la casse. Le classement et les quiz créés sont stockés séparément dans `data/scores.json` et `data/quizzes.json`, avec `flock` pour éviter les écritures concurrentes. Un jeton de session à usage unique évite de créditer de nouveau une même soumission lors d’un renvoi ou d’un rafraîchissement.
