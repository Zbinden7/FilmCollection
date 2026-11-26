<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (isset($_POST['movieID'])) {
    $movieID = $_POST['movieID'];

    // Connect to the database
    $db = new SQLite3("./db/filmSamling.db");

    // Prepare and execute the update query
    $sql = "UPDATE movies SET seen = 1 WHERE movieID = :movieID";
    $stmt = $db->prepare($sql);
    $stmt->bindParam(':movieID', $movieID, SQLITE3_INTEGER);
    $result = $stmt->execute();

    // Redirect back to the movie page
    if ($result) {
        header("Location: movieDetails.php?id=" . urlencode($movieID));
        exit();
    } else {
        echo "Error updating movie status.";
    }
} else {
    echo "Invalid request.";
}
?>