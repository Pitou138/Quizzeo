<?php
declare(strict_types=1);

/**
 * Fonctions communes de Quizzeo.
 * Ce fichier est dans src/ : il n'est pas servi par le navigateur.
 */

const NB_QUESTIONS = 5;
const NB_CHOIX = 3;
const FICHIER_QUIZ = __DIR__ . '/../data/quizzes.json';

/** Échappe un texte avant de l'afficher dans le HTML. */
function e(string $texte): string
{
    return htmlspecialchars($texte, ENT_QUOTES, 'UTF-8');
}

/* ------------------------------------------------------------------
 * Données
 * ---------------------------------------------------------------- */

/** Les deux quiz de départ. "reponse" = index (0, 1 ou 2) du bon choix. */
function quizDeDepart(): array
{
    return [
        [
            'id'          => 'naruto',
            'titre'       => 'Les personnages de Naruto',
            'description' => 'Retrouvez les noms des personnages du manga Naruto.',
            'questions'   => [
                [
                    'enonce'  => 'Qui est le ninja chargé des interrogatoires à Konoha ?',
                    'choix'   => ['Shikaku Nara', 'Ibiki Morino', 'Ino Yamanaka'],
                    'reponse' => 1,
                ],
                [
                    'enonce'  => 'Quel ninja a inventé l\'Edo Tensei ?',
                    'choix'   => ['Kabuto', 'Orochimaru', 'Tobirama'],
                    'reponse' => 2,
                ],
                [
                    'enonce'  => 'Quel ninja n\'appartient pas à l\'équipe du Faucon ?',
                    'choix'   => ['Jugo', 'Karin', 'Sakura'],
                    'reponse' => 2,
                ],
                [
                    'enonce'  => 'Quel ninja maîtrise la technique de l\'homme ivre ?',
                    'choix'   => ['Rock Lee', 'Tsunade', 'Jiraiya'],
                    'reponse' => 0,
                ],
                [
                    'enonce'  => 'Quel personnage n\'est pas un ninja ?',
                    'choix'   => ['Shizune', 'Mifune', 'Ebisu'],
                    'reponse' => 1,
                ],
            ],
        ],
        [
            'id'          => 'histoire',
            'titre'       => 'Les civilisations de l\'Antiquité',
            'description' => 'Retrouvez les grandes civilisations de l\'Antiquité.',
            'questions'   => [
                [
                    'enonce'  => 'Quel fleuve a permis le développement de la civilisation égyptienne ?',
                    'choix'   => ['Le Tigre', 'Le Nil', 'L\'Indus'],
                    'reponse' => 1,
                ],
                [
                    'enonce'  => 'Quelle cité grecque était célèbre pour son oracle ?',
                    'choix'   => ['Athènes', 'Delphes', 'Corinthe'],
                    'reponse' => 1,
                ],
                [
                    'enonce'  => 'Quel peuple de Mésopotamie a inventé l\'écriture cunéiforme ?',
                    'choix'   => ['Les Égyptiens', 'Les Carthaginois', 'Les Sumériens'],
                    'reponse' => 2,
                ],
                [
                    'enonce'  => 'Qui fut le premier empereur romain ?',
                    'choix'   => ['Auguste', 'Jules César', 'Marc Aurèle'],
                    'reponse' => 0,
                ],
                [
                    'enonce'  => 'Quel monument ne fait pas partie des sept merveilles du monde antique ?',
                    'choix'   => ['Le Colisée', 'Le temple d\'Artémis', 'Le phare d\'Alexandrie'],
                    'reponse' => 0,
                ],
            ],
        ],
    ];
}

/** Lit les quiz créés sur le site (fichier JSON). Tableau vide si rien. */
function chargerQuizCrees(): array
{
    if (!is_file(FICHIER_QUIZ)) {
        return [];
    }
    $contenu = file_get_contents(FICHIER_QUIZ);
    if ($contenu === false || trim($contenu) === '') {
        return [];
    }
    $donnees = json_decode($contenu, true);
    return is_array($donnees) ? $donnees : [];
}

/** Quiz de départ + quiz créés. */
function tousLesQuiz(): array
{
    return array_merge(quizDeDepart(), chargerQuizCrees());
}

/** Retrouve un quiz par son identifiant (null si inconnu). */
function trouverQuiz(string $id): ?array
{
    foreach (tousLesQuiz() as $quiz) {
        if ($quiz['id'] === $id) {
            return $quiz;
        }
    }
    return null;
}

/* ------------------------------------------------------------------
 * Correction
 * ---------------------------------------------------------------- */

/**
 * Lit les réponses envoyées en POST et les vérifie.
 * Retourne [réponses, erreurs] : réponses[i] vaut l'index du choix ou null
 * si la question est laissée vide. Une valeur qui ne correspond à aucun
 * choix proposé produit une erreur.
 */
function lireReponses(array $quiz, mixed $brut): array
{
    $brut = is_array($brut) ? $brut : [];
    $reponses = [];
    $erreurs = [];

    foreach ($quiz['questions'] as $i => $question) {
        $valeur = $brut[$i] ?? '';

        if ($valeur === '') {
            $reponses[$i] = null;
            continue;
        }
        if (is_string($valeur) && ctype_digit($valeur) && (int) $valeur < count($question['choix'])) {
            $reponses[$i] = (int) $valeur;
            continue;
        }
        $reponses[$i] = null;
        $erreurs[] = 'Question ' . ($i + 1) . ' : la réponse envoyée ne correspond à aucun choix proposé.';
    }
    return [$reponses, $erreurs];
}

/**
 * Calcule le score : 1 point par bonne réponse, 0 sinon (y compris vide).
 * Retourne ['score' => int, 'total' => int, 'details' => [...]].
 */
function calculerScore(array $quiz, array $reponses): array
{
    $score = 0;
    $details = [];

    foreach ($quiz['questions'] as $i => $question) {
        $donnee = $reponses[$i] ?? null;
        $bonne = (int) $question['reponse'];

        if ($donnee === null) {
            $statut = 'vide';
        } elseif ($donnee === $bonne) {
            $statut = 'juste';
            $score++;
        } else {
            $statut = 'faux';
        }

        $details[] = [
            'enonce'         => $question['enonce'],
            'statut'         => $statut,
            'reponse_donnee' => $donnee === null ? null : $question['choix'][$donnee],
            'bonne_reponse'  => $question['choix'][$bonne],
        ];
    }

    return ['score' => $score, 'total' => count($quiz['questions']), 'details' => $details];
}

/* ------------------------------------------------------------------
 * Création d'un quiz
 * ---------------------------------------------------------------- */

/** Valeurs vides pour afficher le formulaire de création. */
function valeursVides(): array
{
    $questions = [];
    for ($i = 0; $i < NB_QUESTIONS; $i++) {
        $questions[] = ['enonce' => '', 'choix' => array_fill(0, NB_CHOIX, ''), 'bonne' => ''];
    }
    return ['titre' => '', 'description' => '', 'questions' => $questions];
}

/** Nettoie une valeur reçue : texte sans espaces autour, sinon chaîne vide. */
function texte(mixed $valeur): string
{
    return is_string($valeur) ? trim($valeur) : '';
}

/**
 * Valide le formulaire de création.
 * Retourne [quiz ou null, erreurs, valeurs à réafficher].
 */
function validerNouveauQuiz(array $post): array
{
    $erreurs = [];
    $valeurs = valeursVides();

    $valeurs['titre'] = texte($post['titre'] ?? null);
    $valeurs['description'] = texte($post['description'] ?? null);
    if ($valeurs['titre'] === '') {
        $erreurs[] = 'Le titre du quiz est obligatoire.';
    }
    if ($valeurs['description'] === '') {
        $erreurs[] = 'La description du quiz est obligatoire.';
    }

    $questionsBrutes = is_array($post['questions'] ?? null) ? $post['questions'] : [];
    $questions = [];

    for ($i = 0; $i < NB_QUESTIONS; $i++) {
        $n = $i + 1;
        $brute = is_array($questionsBrutes[$i] ?? null) ? $questionsBrutes[$i] : [];
        $choixBruts = is_array($brute['choix'] ?? null) ? $brute['choix'] : [];

        $enonce = texte($brute['enonce'] ?? null);
        $choix = [];
        for ($j = 0; $j < NB_CHOIX; $j++) {
            $choix[] = texte($choixBruts[$j] ?? null);
        }
        $bonne = is_string($brute['bonne'] ?? null) ? $brute['bonne'] : '';

        $valeurs['questions'][$i] = ['enonce' => $enonce, 'choix' => $choix, 'bonne' => $bonne];

        if ($enonce === '') {
            $erreurs[] = "Question $n : l'énoncé est obligatoire.";
        }
        foreach ($choix as $j => $c) {
            if ($c === '') {
                $erreurs[] = "Question $n : le choix " . ($j + 1) . ' est obligatoire.';
            }
        }
        $bonneValide = ctype_digit($bonne) && (int) $bonne < NB_CHOIX;
        if (!$bonneValide) {
            $erreurs[] = "Question $n : la bonne réponse doit désigner l'un des trois choix.";
        }

        $questions[] = ['enonce' => $enonce, 'choix' => $choix, 'reponse' => $bonneValide ? (int) $bonne : 0];
    }

    if ($erreurs !== []) {
        return [null, $erreurs, $valeurs];
    }

    return [
        ['titre' => $valeurs['titre'], 'description' => $valeurs['description'], 'questions' => $questions],
        [],
        $valeurs,
    ];
}

/**
 * Ajoute un quiz au fichier JSON sans effacer les précédents.
 * Génère un identifiant unique. Retourne l'identifiant, ou null en cas d'échec.
 */
function enregistrerQuiz(array $quiz): ?string
{
    $dossier = dirname(FICHIER_QUIZ);
    if (!is_dir($dossier) && !mkdir($dossier, 0775, true) && !is_dir($dossier)) {
        return null;
    }

    $fichier = fopen(FICHIER_QUIZ, 'c+');
    if ($fichier === false) {
        return null;
    }

    // Verrou : deux envois simultanés ne s'écrasent pas.
    if (!flock($fichier, LOCK_EX)) {
        fclose($fichier);
        return null;
    }

    $contenu = stream_get_contents($fichier);
    $existants = ($contenu !== false && trim($contenu) !== '') ? json_decode($contenu, true) : [];
    if (!is_array($existants)) {
        // JSON illisible : on ne l'écrase pas.
        flock($fichier, LOCK_UN);
        fclose($fichier);
        return null;
    }

    $idsPris = array_column(array_merge(quizDeDepart(), $existants), 'id');
    do {
        $id = bin2hex(random_bytes(4));
    } while (in_array($id, $idsPris, true));

    $existants[] = ['id' => $id] + $quiz;

    $json = json_encode($existants, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $ok = $json !== false;
    if ($ok) {
        ftruncate($fichier, 0);
        rewind($fichier);
        $ok = fwrite($fichier, $json) !== false;
        fflush($fichier);
    }

    flock($fichier, LOCK_UN);
    fclose($fichier);

    return $ok ? $id : null;
}
