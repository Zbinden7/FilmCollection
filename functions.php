<?php
//Hämtar information om en film från databasen.
function getMovieById($db, $movieID) {
    $sql = "SELECT * FROM movies WHERE movieID = :movieID";

    $stmt = $db->prepare($sql);
    $stmt->bindValue(':movieID', $movieID, SQLITE3_INTEGER);

    $result = $stmt->execute();

    return $result->fetchArray(SQLITE3_ASSOC);
}
// Kontrollerar om en film redan finns i databasen baserat på dess TMDB-ID.
function existsMovie($db, $tmdbID) {
    $sql = "SELECT 1 FROM movies WHERE tmdbID = :tmdbID LIMIT 1";

    $stmt = $db->prepare($sql);
    $stmt->bindValue(':tmdbID', $tmdbID, SQLITE3_INTEGER);

    $result = $stmt->execute();

    return $result->fetchArray(SQLITE3_ASSOC) !== false;
}
//Kopplar ett filmformat till en film. Eftersom en film kan finnas på flera format.
function insertMovieFormat($db, $movieID, $format) {
    // Hämta formatets ID
    $sql = "SELECT formatID FROM formats WHERE formatName = :format";

    $stmt = $db->prepare($sql);
    $stmt->bindValue(':format', $format, SQLITE3_TEXT);

    $result = $stmt->execute();
    $row = $result->fetchArray(SQLITE3_ASSOC);

    if (!$row) {
        return false;
    }

    $formatID = $row['formatID'];

    // Koppla formatet till filmen
    $sql = "
        INSERT INTO moviesFormats (movieID, formatID)
        VALUES (:movieID, :formatID)
    ";

    $stmt = $db->prepare($sql);
    $stmt->bindValue(':movieID', $movieID, SQLITE3_INTEGER);
    $stmt->bindValue(':formatID', $formatID, SQLITE3_INTEGER);

    return $stmt->execute();
}
/**
 * Lägger till skådespelare eller regissörer
 * och kopplar dem till en specifik film.
 *
 * Befintliga personer identifieras med TMDB-ID
 * och återanvänds istället för att skapas på nytt.
 *
 * @param SQLite3 $db Databasanslutningen
 * @param int $movieID Filmens interna ID
 * @param array $crew Lista med personer från TMDB
 * @param string $role Personens roll i filmen
 */
function insertCrew($db, $movieID, $crew, $role) {

    foreach ($crew as $person) {

        $name = $person['name'] ?? null;
        $tmdbCrewID = $person['id'] ?? null;

        if ($name === null || $tmdbCrewID === null) {
            continue;
        }

        // Lägg till personen om den inte redan finns
        $sql = "
            INSERT OR IGNORE INTO crew (tmdbCrewID, name)
            VALUES (:tmdbCrewID, :name)
        ";

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':tmdbCrewID', $tmdbCrewID, SQLITE3_INTEGER);
        $stmt->bindValue(':name', $name, SQLITE3_TEXT);
        $stmt->execute();


        // Hämta personens interna crewID
        $sql = "
            SELECT crewID
            FROM crew
            WHERE tmdbCrewID = :tmdbCrewID
        ";

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':tmdbCrewID', $tmdbCrewID, SQLITE3_INTEGER);

        $result = $stmt->execute();
        $row = $result->fetchArray(SQLITE3_ASSOC);

        if (!$row) {
            continue;
        }

        $crewID = $row['crewID'];


        // Koppla personen till filmen
        $sql = "
            INSERT OR IGNORE INTO moviesCrew
            (movieID, crewID, role)
            VALUES (:movieID, :crewID, :role)
        ";

        $stmt = $db->prepare($sql);

        $stmt->bindValue(':movieID', $movieID, SQLITE3_INTEGER);
        $stmt->bindValue(':crewID', $crewID, SQLITE3_INTEGER);
        $stmt->bindValue(':role', $role, SQLITE3_TEXT);

        $stmt->execute();
    }
}
/**
 * Hämtar personer kopplade till en film
 * utifrån deras roll (Actor eller Director).
 *
 * Returnerar en lista med personernas namn och ID.
 */

function getCrew($db, $movieID, $role) {
    $sql = "
        SELECT c.name, c.crewID
        FROM moviesCrew mc
        JOIN crew c ON c.crewID = mc.crewID
        WHERE mc.movieID = :movieID
        AND mc.role = :role
    ";

    $stmt = $db->prepare($sql);
    $stmt->bindValue(':movieID', $movieID, SQLITE3_INTEGER);
    $stmt->bindValue(':role', $role, SQLITE3_TEXT);

    $result = $stmt->execute();
    $crew = [];

    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $crew[] = $row;
    }

    return $crew;
}

function getActors($db,$movieID){
    return getCrew($db,$movieID,"Actor");
}

function getDirectors($db,$movieID){
    return getCrew($db,$movieID,"Director");
}   

//Hämtar alla filmer där en specifik person medverkar som skådespelare eller regissör.
function getMoviesWithCrew($db,$crewID){
    $sql = "SELECT * FROM movies m
            JOIN moviesCrew mc ON m.movieID = mc.movieID
            JOIN crew c ON c.crewID = mc.crewID
            WHERE c.crewID = :crewID
            ORDER BY year";
    $stmt = $db->prepare($sql);
    $stmt->bindParam(':crewID',$crewID,SQLITE3_TEXT);
    $result = $stmt->execute();
    $movies = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $movies[] = $row;
    }
    return $movies;
}
/**
 * Lägger till filmens genrer i databasen.
 *
 * Befintliga genrer återanvänds och varje genre
 * kopplas till filmen genom moviesGenres.
 */
function insertGenre($db, $movieID, $genres) {

    foreach ($genres as $genre) {

        $genreName = $genre['name'] ?? null;

        if ($genreName === null) {
            continue;
        }

        // Lägg till genren om den inte redan finns
        $sql = "
            INSERT OR IGNORE INTO genres (genreName)
            VALUES (:name)
        ";

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':name', $genreName, SQLITE3_TEXT);
        $stmt->execute();


        // Hämta genrens interna ID
        $sql = "
            SELECT genreID
            FROM genres
            WHERE genreName = :name
        ";

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':name', $genreName, SQLITE3_TEXT);

        $result = $stmt->execute();
        $row = $result->fetchArray(SQLITE3_ASSOC);

        if (!$row) {
            continue;
        }

        $genreID = $row['genreID'];


        // Koppla genre till filmen
        $sql = "
            INSERT OR IGNORE INTO moviesGenres
            (movieID, genreID)
            VALUES (:movieID, :genreID)
        ";

        $stmt = $db->prepare($sql);

        $stmt->bindValue(':movieID', $movieID, SQLITE3_INTEGER);
        $stmt->bindValue(':genreID', $genreID, SQLITE3_INTEGER);

        $stmt->execute();
    }
}
/**
 * Genererar HTML-kort för filmer från ett SQL-resultat.
 *
 * Varje kort visar filmens titel, regissör,
 * utgivningsår och omslagsbild.
 *
 * Omslagets kantfärg visar om filmen är sedd.
 */
function renderMovieCards($result) {

    $imageBaseUrl = 'https://image.tmdb.org/t/p/w185';

    $movies = [];

    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {

        $movieId = $row['movieID'];

        if (!isset($movies[$movieId])) {
            $movies[$movieId] = $row;
            $movies[$movieId]['directors'] = [];
        }
        if ($row['directorId'] !== null) {
            $movies[$movieId]['directors'][$row['directorId']] = $row['directorName'];
        }
    }

    foreach ($movies as $movie){
        
        $movieID = (int)$movie['movieID'];
        $movieUrl = "movieDetails.php?id=" . $movieID;

        $title = htmlspecialchars($movie['title'] ?? '', ENT_QUOTES, 'UTF-8');

        $directors = $movie['directors'];

        sort($directors, SORT_STRING);

        if (count($directors) === 0) {

            $directors = "Okänd regissör";

        } elseif (count($directors) === 1) {

            $directors = $directors[0];

        } else {

            $directors = $directors[0] . " m. fl.";

        }

        $directors = htmlspecialchars($directors, ENT_QUOTES, 'UTF-8');

        $year = htmlspecialchars((string)($movie['year'] ?? ''), ENT_QUOTES, 'UTF-8');

        $borderColor = ((int)($movie['seen'] ?? 0) === 1)
            ? "green"
            : "red";

        $poster = htmlspecialchars($imageBaseUrl . ($movie['imgPath'] ?? ''), ENT_QUOTES, 'UTF-8');
        ?>
        <a href="<?= $movieUrl ?>" class="movie-link">
            <div class="movie">

                <h3 class="movie-title">
                    <?= $title ?>
                </h3>

                <p>
                    <?= $directors ?> (<?= $year ?>)
                </p>

                <img
                    src="<?= $poster ?>"
                    alt="Poster för <?= $title ?>"
                    loading="lazy"
                    decoding="async"
                    style="border: 4px solid <?= $borderColor ?>;"
                >

            </div>
        </a>

        <?php
    }
}
/**
 * Hämtar tillgängliga alternativ för ett filmfilter.
 *
 * Stöder format, språk, genre och distributör.
 * Returnerar en lista med alternativ eller en
 * tom lista om filtertypen inte stöds.
 */
function getFilterOptions($db, $filter) {

    $queries = [
        'format' => 'SELECT formatName AS name FROM formats ORDER BY formatName',
        'language' => "SELECT DISTINCT language AS name FROM movies WHERE language IS NOT NULL AND language != '' ORDER BY language",
        'genre' => 'SELECT genreName AS name FROM genres ORDER BY genreName',
        'distributor' => 'SELECT distributorName AS name FROM distributors ORDER BY distributorName'
    ];

    if (!isset($queries[$filter])) {
        return [];
    }

    $result = $db->query($queries[$filter]);

    $options = [];

    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $options[] = $row['name'];
    }

    return $options;
}
?>