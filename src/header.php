<?php
/** @var string $titrePage Défini par la page avant l'inclusion. */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titrePage) ?> · Quizzeo</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="entete">
    <div class="conteneur entete-contenu">
        <a class="logo" href="index.php">Quizzeo</a>
        <nav aria-label="Navigation principale">
            <a href="index.php">Catalogue</a>
            <a href="creer.php">Créer un quiz</a>
        </nav>
    </div>
</header>
<main class="conteneur">
