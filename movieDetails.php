
<!DOCTYPE html>
<html lang="sv">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <script src="script.js"></script>
    <?php include "functions.php" ?>
    <title>Filmer</title>
</head>
<body>
    <?php include "header.php" ?>

    <?php
    // Anslut till databasen och hämta filmens information.
    $imageBaseUrl = 'https://image.tmdb.org/t/p/w500';
    $movieID = isset($_GET['id']) ? $_GET['id'] : '';

    $db = new SQLite3("./db/filmSamling.db");
    $movie = getMovieById($db, $movieID);
    $cast = getActors($db, $movieID);
    $directors = getDirectors($db, $movieID);
    ?>

    <div class="movie-details">

        <!-- Visa filmens omslag. -->
        <div class="movie-poster">
            <?php
            echo "<img id='movie-poster' src='" .
                $imageBaseUrl .
                htmlspecialchars($movie['imgPath'], ENT_QUOTES, 'UTF-8') .
                "' alt='Movie Poster'>";
            ?>
        </div>

        <!-- Visa filmens titel, utgivningsår och handling. -->
        <div class="movie-synopsis">

            <h2 class="details-title">
                <?php
                $title = $movie['title'];
                $svTitle = $movie['svTitle'];
                $language = $movie['language'];
                $year = $movie['year'];

                echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8');

                // Visa svensk titel om den skiljer sig från originaltiteln.
                if (
                    $language !== "Svenska"
                    && $svTitle !== null
                    && $svTitle !== ""
                    && $svTitle !== $title
                ) {
                    echo " (" .
                        htmlspecialchars($svTitle, ENT_QUOTES, 'UTF-8') .
                        ")";
                }

                echo " - " .
                    htmlspecialchars($year, ENT_QUOTES, 'UTF-8');
                ?>
            </h2>

            <div class="synopsis-text">
                <?php
                echo htmlspecialchars(
                    $movie['synopsis'],
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </div>

        </div>

        <div class="movie-formats">

            <?php
            // Hämta filmens genrer.
            $genreStmt = $db->prepare("
                SELECT g.genreName
                FROM moviesGenres mg
                JOIN genres g ON g.genreID = mg.genreID
                WHERE mg.movieID = :movieID
                ORDER BY g.genreName ASC
            ");

            $genreStmt->bindValue(':movieID', $movieID, SQLITE3_INTEGER);
            $genreResult = $genreStmt->execute();

            $genres = [];

            while ($genreRow = $genreResult->fetchArray(SQLITE3_ASSOC)) {
                $genres[] = $genreRow['genreName'];
            }

            // Hämta filmens format.
            $formatStmt = $db->prepare("
                SELECT f.formatName
                FROM moviesFormats mf
                JOIN formats f ON f.formatID = mf.formatID
                WHERE mf.movieID = :movieID
                ORDER BY f.formatName ASC
            ");

            $formatStmt->bindValue(':movieID', $movieID, SQLITE3_INTEGER);
            $formatResult = $formatStmt->execute();

            $formats = [];

            while ($formatRow = $formatResult->fetchArray(SQLITE3_ASSOC)) {
                $formats[] = $formatRow['formatName'];
            }
            ?>

            <!-- Visa genrer som länkar och lista filmens format. -->
            <div class="movie-info-section">

                <p class="movie-info-row">
                    <strong>Genre:</strong>

                    <?php if (!empty($genres)): ?>

                        <?php foreach ($genres as $index => $genre): ?>

                            <a
                                class="genre-link"
                                href="index.php?filter=genre&amp;value=<?= urlencode($genre) ?>"
                            >
                                <?= htmlspecialchars($genre, ENT_QUOTES, 'UTF-8') ?>
                            </a>

                        <?php endforeach; ?>

                    <?php else: ?>

                        Ingen genre registrerad

                    <?php endif; ?>
                </p>

                <p class="movie-info-row">
                    <strong>Format:</strong>

                    <?php if (!empty($formats)): ?>

                        <?php foreach ($formats as $index => $format): ?>

                            <?= htmlspecialchars(
                                $format,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                            <?php if ($index < count($formats) - 1): ?>
                                ,
                            <?php endif; ?>

                        <?php endforeach; ?>

                    <?php else: ?>

                        Inget format registrerat

                    <?php endif; ?>
                </p>

            </div>

            <!-- Visa filmens status eller möjlighet att markera den som sedd. -->
            <div class="seen-section">

                <form action="watch_process.php" method="POST">
                    <input
                        type="hidden"
                        name="movieID"
                        value="<?= htmlspecialchars($movieID, ENT_QUOTES, 'UTF-8') ?>"
                    >

                    <?php if ($movie['seen'] == 1): ?>

                        <p class="seen-status">
                            <strong>Sett</strong>
                        </p>

                    <?php else: ?>

                        <input
                            type="submit"
                            value="Inte sett"
                            class="not-seen-button"
                        >

                    <?php endif; ?>

                </form>
            </div>

        </div>

        <!-- Visa filmens regissörer med länkar till deras övriga filmer. -->
        <div class="movie-directors">

            <h3>Regissörer</h3>

            <ul class="director-list">
                <?php foreach ($directors as $director): ?>

                    <?php
                    $crewID = $director['crewID'];
                    ?>

                    <li>
                        <a href="crew.php?id=<?= urlencode($crewID) ?>">
                            <?= htmlspecialchars($director['name'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    </li>

                <?php endforeach; ?>
            </ul>

        </div>

        <!-- Visa filmens skådespelare med länkar till deras övriga filmer. -->
        <div class="movie-actors">

            <h3>Skådespelare</h3>

            <div class="actors-grid">
                <?php foreach ($cast as $actor): ?>

                    <?php
                    $actorName = $actor['name'];
                    $crewID = $actor['crewID'];
                    ?>

                    <div class="actor-item">

                        <?php if ($crewID !== null): ?>

                            <a href="crew.php?id=<?= urlencode($crewID) ?>">
                                <?= htmlspecialchars($actorName, ENT_QUOTES, 'UTF-8') ?>
                            </a>

                        <?php else: ?>

                            <?= htmlspecialchars($actorName, ENT_QUOTES, 'UTF-8') ?>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>
            </div>

        </div>

    </div>

</body>
</html>
