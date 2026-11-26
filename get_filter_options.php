<?php
require_once "functions.php";
// Ange att svaret ska skickas som JSON.
header('Content-Type: application/json; charset=utf-8');
// Anslut till databasen.
$db = new SQLite3("./db/filmSamling.db");
// Hämta vald filtertyp från URL:en.
$filter = $_GET['filter'] ?? '';
// Hämta tillgängliga alternativ för filtret.
$options = getFilterOptions($db, $filter);
// Skicka tillbaka alternativen som JSON.
echo json_encode($options);
// Stäng databasanslutningen.
$db->close();
?>
