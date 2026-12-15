# Quizzeo

Site de quiz en PHP : catalogue, réponse avec correction, création et partage de quiz.

## Lancer le site en local

Prérequis : PHP 8.1 ou plus.

```
php -S localhost:8000 -t public
```

Puis ouvrir http://localhost:8000.

Le dossier servi est `public/`. Les dossiers `src/` et `data/` ne sont pas accessibles depuis le navigateur.

## Organisation

```
public/        pages accessibles (index.php, quiz.php, creer.php, style.css)
src/           fonctions communes, en-tête et pied de page
data/          quizzes.json : quiz créés sur le site (contient les bonnes réponses)
```

- `index.php` : catalogue (quiz de départ + quiz créés).
- `quiz.php?id=...` : affiche le quiz (GET), puis corrige l'envoi (POST).
- `creer.php` : formulaire de création ; le quiz est enregistré dans `data/quizzes.json`.

## Fonctionnement

- Les deux quiz de départ sont dans un tableau PHP (`quizDeDepart()` dans `src/functions.php`).
- Les quiz créés sont lus et écrits avec `json_decode()` / `json_encode()`. Chaque enregistrement ajoute le quiz au fichier sans effacer les précédents.
- La correction est faite par `calculerScore()` : les bonnes réponses restent côté serveur et ne sont jamais écrites dans le HTML du formulaire.
