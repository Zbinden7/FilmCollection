<!DOCTYPE html>
<html lang="sv">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <script src="script.js"></script>
    <?php require_once 'functions.php'; ?>
    <title>Filmer</title>
    
</head>

<body>
<?php include "header.php" ?>

<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$db = new SQLite3("./db/filmSamling.db");

$typeSort = $_GET['filter'] ?? 'standard';
$subSelect = $_GET['value'] ?? '';

// Ny, separat sorteringsordning
$orderBy = $_GET['orderBy'] ?? 'title';
$direction = $_GET['direction'] ?? 'ASC';

$orderBy = in_array($orderBy, ['title', 'year'])
    ? $orderBy : 'title';

$direction = in_array($direction, ['ASC', 'DESC'])
    ? $direction : 'ASC';

$summaryResult = $db->query("
    SELECT
        MIN(year) AS minYear,
        MAX(year) AS maxYear,
        COUNT(*) AS total,
        COUNT(CASE WHEN seen = 1 THEN 1 END) AS seenAmount
    FROM movies
");

$summary = $summaryResult->fetchArray(SQLITE3_ASSOC);

$minAvailableYear = (int)($summary['minYear'] ?? 1900);
$maxAvailableYear = (int)($summary['maxYear'] ?? date('Y'));

$totalMovies = $summary['total'];
$seenMovies = $summary['seenAmount'];

$seenPercent = $totalMovies > 0
    ? round(($seenMovies / $totalMovies) * 100, 1)
    : 0;

$minYear = (int)($_GET['minYear'] ?? $minAvailableYear);
$maxYear = (int)($_GET['maxYear'] ?? $maxAvailableYear);

$minYear = max($minAvailableYear, min($minYear, $maxAvailableYear));
$maxYear = max($minYear, min($maxYear, $maxAvailableYear));
?>

<div>
    <div class="tool">
        <div class="search">
            <form method="GET" action="index.php">
                <input type="hidden" name="filter" value="searchBar">
                <input type="text" name="value" placeholder="Sök en film...">
                <input type="submit" class="searchbButton" value="Sök">
            </form>
        </div>
        <div class="top">
            <p>Antal:</p>
            <?php
                $sqlTop = "
                    SELECT f.formatName, COUNT(*) AS amount
                    FROM moviesFormats mf
                    JOIN formats f ON f.formatID = mf.formatID
                    GROUP BY f.formatID, f.formatName
                    ORDER BY amount DESC;";
                $result = $db->query($sqlTop);

                while ($row = $result->fetchArray()) {
                    $sortUrl = "index.php?filter=format&value=" . urlencode($row['formatName']);
                    echo "<a href='".$sortUrl."' class='movie-link'>";
                    echo "<p>" . $row['formatName'] . ": " . $row['amount'] ."</p></a>";
                }

                echo "<p>Sett: $seenPercent% ($seenMovies/$totalMovies)</p>";
            ?>  
        </div>
    </div>
</div>


<div class="movie-layout">

    <aside class="filter-sidebar">
        <h2>Filtrera filmer</h2>

        <form method="GET" action="index.php" id="filterForm">

            <label for="filterType">Kategori</label>
            <select name="filter" id="filterType">
                <?php
                $filters = [
                    'standard' => 'Alla filmer',
                    'format' => 'Format',
                    'language' => 'Språk',
                    'genre' => 'Genre',
                    'distributor' => 'Distributör',
                    'recent' => 'Senaste',
                    'notseen' => 'Inte sedda'
                ];

                foreach ($filters as $key => $label) {
                    $selected = $typeSort === $key ? 'selected' : '';

                    echo "<option value='$key' $selected>"
                        . htmlspecialchars($label)
                        . "</option>";
                }
                ?>
            </select>

            <?php
            // Hämta underkategorier via den gemensamma funktionen.
            $options = getFilterOptions($db, $typeSort);

            // Om URL:en saknar ett giltigt värde: välj första alternativet.
            // Detta måste ske före SQL-frågan som hämtar filmerna.
            if (!empty($options)) {
                if (!in_array($subSelect, $options, true)) {
                    $subSelect = $options[0];
                }

                echo '<select name="value" id="filterValue">';
                foreach ($options as $value) {
                    $selected = ($value === $subSelect) ? ' selected' : '';
                    $escaped = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
                    echo "<option value=\"$escaped\"$selected>$escaped</option>";
                }
                echo '</select>';
            }
            ?>

            <hr>

            <h3>Sortera efter</h3>

            <select name="orderBy" id="orderBy">
                <option value="title"
                    <?= $orderBy === 'title' ? 'selected' : '' ?>>
                    Titel
                </option>

                <option value="year"
                    <?= $orderBy === 'year' ? 'selected' : '' ?>>
                    År
                </option>
            </select>

            <label for="direction">Ordning</label>
            <select name="direction" id="direction">
                <option value="ASC"
                    <?= $direction === 'ASC' ? 'selected' : '' ?>>
                    Stigande
                </option>

                <option value="DESC"
                    <?= $direction === 'DESC' ? 'selected' : '' ?>>
                    Fallande
                </option>
            </select>

            <hr>

            <h3>Utgivningsår</h3>

            <div class="year-values">
                <span id="minYearLabel"><?= $minYear ?></span>
                <span id="maxYearLabel"><?= $maxYear ?></span>
            </div>

            <div class="range-container">
                <div class="range-track"></div>

                <input
                    type="range"
                    name="minYear"
                    id="minYear"
                    min="<?= $minAvailableYear ?>"
                    max="<?= $maxAvailableYear ?>"
                    value="<?= $minYear ?>"
                >

                <input
                    type="range"
                    name="maxYear"
                    id="maxYear"
                    min="<?= $minAvailableYear ?>"
                    max="<?= $maxAvailableYear ?>"
                    value="<?= $maxYear ?>"
                >
            </div>

            <a href="index.php" class="reset-filter">
                Återställ filter
            </a>

        </form>
    </aside>


    <div class="movies">
        <?php
        $sql = "
            SELECT DISTINCT
                m.movieID,
                m.title,
                m.seen,
                m.year,
                m.imgPath,
                dc.crewID AS directorId,
                dc.name AS directorName
            FROM movies m
            JOIN moviesCrew dmc ON m.movieID = dmc.movieID
                AND dmc.role = 'Director'
            JOIN crew dc ON dmc.crewID = dc.crewID
        ";

        $where = [];
        $params = [];

        // Kategorifilter
        switch ($typeSort) {

            case 'format':
                $sql .= "
                    JOIN moviesFormats mf ON mf.movieID = m.movieID
                    JOIN formats f ON f.formatID = mf.formatID
                ";

                $where[] = "f.formatName = :filterValue";
                $params[':filterValue'] = $subSelect;
                break;

            case 'language':
                $where[] = "m.language = :filterValue";
                $params[':filterValue'] = $subSelect;
                break;

            case 'genre':
                $sql .= "
                    JOIN moviesGenres mg ON mg.movieID = m.movieID
                    JOIN genres g ON g.genreID = mg.genreID
                ";

                $where[] = "g.genreName = :filterValue";
                $params[':filterValue'] = $subSelect;
                break;

            case 'distributor':
                $sql .= "
                    JOIN distributors d ON d.distributorID = m.distributorID
                ";

                $where[] = "d.distributorName = :filterValue";
                $params[':filterValue'] = $subSelect;
                break;

            case 'notseen':
                $where[] = "m.seen = 0";
                break;

            case 'recent':
                $where[] = "
                    m.movieID IN (
                        SELECT movieID
                        FROM movies
                        ORDER BY movieID DESC
                        LIMIT 28
                    )
                ";
                break;

            case 'searchBar':
                $sql .= "
                    LEFT JOIN moviesCrew mc ON mc.movieID = m.movieID
                    LEFT JOIN crew c ON c.crewID = mc.crewID
                ";

                $where[] = "
                    (
                        m.title LIKE :search
                        OR m.svTitle LIKE :search
                        OR c.name LIKE :search
                    )
                ";

                $params[':search'] = '%' . $subSelect . '%';
                break;
        }

        // Årsfilter används altid, oavsett kategori
        $where[] = "m.year BETWEEN :minYear AND :maxYear";

        $params[':minYear'] = $minYear;
        $params[':maxYear'] = $maxYear;

        // Lägg till WHERE-villkoren
        $sql .= " WHERE " . implode(" AND ", $where);

        // Sortera efter titel eller år, stigande eller fallande
        if ($orderBy === 'year') {
            $sql .= " ORDER BY m.year $direction, m.title ASC";
        } else {
            $sql .= " ORDER BY m.title COLLATE NOCASE $direction";
        }
        // Kör SQL-frågan
        $stmt = $db->prepare($sql);

        foreach ($params as $key => $value) {
            $type = is_int($value) ? SQLITE3_INTEGER : SQLITE3_TEXT;
            $stmt->bindValue($key, $value, $type);
        }

        $result = $stmt->execute();
        renderMovieCards($result);
        ?>
    </div>
</div>
</body>
</html>
