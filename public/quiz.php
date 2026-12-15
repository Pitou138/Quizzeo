<?php
declare(strict_types=1);

require __DIR__ . '/../src/functions.php';

// GET : ouverture du quiz (quiz.php?id=...). POST : envoi des réponses.
$methode = $_SERVER['REQUEST_METHOD'];
$idBrut = $methode === 'POST' ? ($_POST['quiz_id'] ?? null) : ($_GET['id'] ?? null);
$quiz = is_string($idBrut) ? trouverQuiz($idBrut) : null;

$erreurs = [];
$reponses = [];
$resultat = null;

if ($quiz !== null && $methode === 'POST') {
    [$reponses, $erreurs] = lireReponses($quiz, $_POST['reponses'] ?? null);
    if ($erreurs === []) {
        $resultat = calculerScore($quiz, $reponses);
    }
}

$titrePage = $quiz !== null ? $quiz['titre'] : 'Quiz introuvable';
require __DIR__ . '/../src/header.php';
?>

<?php if ($quiz === null): ?>

    <h1>Quiz introuvable</h1>
    <p class="message erreur">Ce quiz n'existe pas ou l'adresse est incomplète.</p>
    <p><a class="bouton" href="index.php">Retour au catalogue</a></p>

<?php elseif ($resultat !== null): ?>

    <h1>Résultat : <?= e($quiz['titre']) ?></h1>
    <p class="score"><?= $resultat['score'] ?> / <?= $resultat['total'] ?></p>

    <?php foreach ($resultat['details'] as $i => $detail): ?>
        <section class="correction <?= e($detail['statut']) ?>">
            <h2>Question <?= $i + 1 ?></h2>
            <p><?= e($detail['enonce']) ?></p>
            <?php if ($detail['statut'] === 'juste'): ?>
                <p class="verdict">✓ Bonne réponse : <?= e($detail['bonne_reponse']) ?></p>
            <?php elseif ($detail['statut'] === 'faux'): ?>
                <p class="verdict">✗ Votre réponse : <?= e($detail['reponse_donnee']) ?></p>
                <p>Bonne réponse : <?= e($detail['bonne_reponse']) ?></p>
            <?php else: ?>
                <p class="verdict">– Question sans réponse (0 point)</p>
                <p>Bonne réponse : <?= e($detail['bonne_reponse']) ?></p>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>

    <p class="actions">
        <a class="bouton" href="quiz.php?id=<?= urlencode($quiz['id']) ?>">Recommencer le quiz</a>
        <a class="bouton secondaire" href="index.php">Retour au catalogue</a>
    </p>

<?php else: ?>

    <p><a href="index.php">&larr; Retour au catalogue</a></p>
    <h1><?= e($quiz['titre']) ?></h1>
    <p><?= e($quiz['description']) ?></p>

    <?php if ($erreurs !== []): ?>
        <div class="message erreur" role="alert">
            <ul>
                <?php foreach ($erreurs as $erreur): ?>
                    <li><?= e($erreur) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Les bonnes réponses ne sont jamais écrites dans ce formulaire. -->
    <form method="post" action="quiz.php?id=<?= urlencode($quiz['id']) ?>">
        <input type="hidden" name="quiz_id" value="<?= e($quiz['id']) ?>">

        <?php foreach ($quiz['questions'] as $i => $question): ?>
            <fieldset>
                <legend>Question <?= $i + 1 ?></legend>
                <p><?= e($question['enonce']) ?></p>
                <?php foreach ($question['choix'] as $j => $choix): ?>
                    <label>
                        <input type="radio" name="reponses[<?= $i ?>]" value="<?= $j ?>"
                            <?= ($reponses[$i] ?? null) === $j ? 'checked' : '' ?>>
                        <?= e($choix) ?>
                    </label>
                <?php endforeach; ?>
            </fieldset>
        <?php endforeach; ?>

        <button type="submit" class="bouton">Valider mes réponses</button>
    </form>

<?php endif; ?>

<?php require __DIR__ . '/../src/footer.php'; ?>
