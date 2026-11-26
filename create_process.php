<?php
include "functions.php";

// Kontrollera att formuläret innehåller en filmtitel.
if (!isset($_POST['title'])) {
    header("Location: create.php?message=" . urlencode("Ingen titel skickades."));
    exit();
}

// Anslut till databasen.
$db = new SQLite3("./db/filmSamling.db");

// Hämta och förbered information från formuläret.
$title = trim($_POST["title"] ?? "");
$year = trim($_POST["year"] ?? "");
$directors = json_decode($_POST["directors"] ?? "[]", true);
$format = trim($_POST["format"] ?? "");
$imgPath = trim($_POST["poster"] ?? "");
$overview = trim($_POST["overview"] ?? "");
$language = trim($_POST["language"] ?? "");
$actors = json_decode($_POST['crew'] ?? "[]", true);
$tmdbID = trim($_POST["tmdbID"] ?? "");
$svTitle = trim($_POST["svTitle"] ?? "");
$genres = json_decode($_POST["genres"] ?? "[]", true);

// Validera obligatoriska uppgifter.    
if (!is_array($actors)) {
    $actors = [];
}

if (!is_array($genres)) {
    $genres = [];
}

if (!is_array($directors)) {
    $directors = [];
}

if ($title === "" || empty($directors) || empty($genres) || $format === "" || $tmdbID === "") {
    $message = "Titel, regissör, format, genre och TMDB-ID måste finnas.";

    $db->close();

    header("Location: create.php?message=" . urlencode($message));
    exit();
}

// Kontrollera om filmen redan finns i databasen.
if (!existsMovie($db, $tmdbID)) {
    // Spara filmens grundinformation i databasen.
    $sql = "INSERT INTO movies
        (title, svTitle, year, imgPath, synopsis, language, tmdbID)
        VALUES
        (:title, :svTitle, :year, :imgPath, :synopsis, :language, :tmdbID)";

    $stmt = $db->prepare($sql);

    $stmt->bindValue(':title', $title, SQLITE3_TEXT);
    $stmt->bindValue(':svTitle', $svTitle, SQLITE3_TEXT);
    $stmt->bindValue(':year', $year, SQLITE3_INTEGER);
    $stmt->bindValue(':imgPath', $imgPath, SQLITE3_TEXT);
    $stmt->bindValue(':synopsis', $overview, SQLITE3_TEXT);
    $stmt->bindValue(':language', $language, SQLITE3_TEXT);
    $stmt->bindValue(':tmdbID', $tmdbID, SQLITE3_INTEGER);

    if ($stmt->execute()) {

        $message = "Filmen har lagts till i databasen.";

        $movieID = $db->lastInsertRowID();

        // Koppla filmens format
        insertMovieFormat($db, $movieID, $format);

        // Koppla skådespelare och regissörer till filmen
        insertCrew($db, $movieID, $actors, "Actor");
        insertCrew($db, $movieID, $directors, "Director");

        // Koppla filmens genrer
        insertGenre($db, $movieID, $genres);

    } else {
        $message = "Ett fel uppstod när filmen skulle läggas till i databasen.";
    }

} else {
    $message = "Filmen finns redan i databasen.";
}
// Stäng databasanslutningen och skicka tillbaka användaren.
$db->close();

header("Location: create.php?message=" . urlencode($message));
exit();
?>