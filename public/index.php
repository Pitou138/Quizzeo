<?php
declare(strict_types=1);

require __DIR__ . '/../src/functions.php';

$quizzes = tousLesQuiz();
$titrePage = 'Catalogue des quiz';

require __DIR__ . '/../src/header.php';
?>

<h1>Catalogue des quiz</h1>

<?php foreach ($quizzes as $quiz): ?>
    <article class="carte">
        <h2><?= e($quiz['titre']) ?></h2>
        <p><?= e($quiz['description']) ?></p>
        <p class="meta"><?= count($quiz['questions']) ?> questions</p>
        <a class="bouton" href="quiz.php?id=<?= urlencode($quiz['id']) ?>">Commencer le quiz</a>
    </article>
<?php endforeach; ?>

<p><a class="bouton secondaire" href="creer.php">Créer un quiz</a></p>


<?php require __DIR__ . '/../src/footer.php'; ?>
