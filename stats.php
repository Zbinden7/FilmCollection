<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="style.css">
    <script src="script.js"></script>
    <?php include 'functions.php'; ?>
    <title>Filmer</title>
    
</head>
<body>
    <?php include "header.php" ?>
    <div class="stat-box">
    <div id="directors-container" class="individual-container"></div>
    <div id="actors-container" class="individual-container"></div>
    <div id="chart-container" class="individual-container">
        <canvas id="decadeChart" width="400" height="370"></canvas>
    </div>
    <div id="chart-container" class="individual-container">
        <canvas id="genreChart" width="400" height="370"></canvas>
    </div>
    <div id="chart-container" class="individual-container">
        <canvas id="seenGenres" width="400" height="370"></canvas>
    </div>
    </div>
    <?php
    $db = new SQLite3("./db/filmSamling.db");
    
    // Hämtar data för årtionden
    $sqlYears = "
        SELECT year, seen FROM movies;";
    $result = $db->query($sqlYears);
    $years = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $years[] = ['year' => $row['year'], 'seen' => $row['seen']];   
    }
    
    // Hämtar de regisörer som har flest filmer i db
    $sqlDirectors = "
        SELECT c.name, COUNT(mc.movieID) AS MovieCount, c.crewID
        FROM crew c
        Join moviesCrew mc ON c.crewID = mc.crewID
        WHERE mc.role = 'Director'
		GROUP BY c.name
        ORDER BY MovieCount DESC
        LIMIT 10;";
    $result = $db->query($sqlDirectors);
    $Directors = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $Directors[] = ['name' => $row['name'], 'movieCount' => $row['MovieCount'], 'crewID' => $row['crewID']]; 
    }
    
    // Hämtar de skådespelare som jag har mest filmer av
    $sqlActors = "SELECT c.name, COUNT(mc.movieID) AS MovieCount, c.crewID
            FROM crew c
            Join moviesCrew mc ON c.crewID = mc.crewID
            WHERE mc.role = 'Actor'
            GROUP BY c.name
            ORDER BY MovieCount DESC
            LIMIT 10;";
    $result = $db->query($sqlActors);
    $Actors = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $Actors[] = ['name' => $row['name'], 'movieCount' => $row['MovieCount'], 'crewID' => $row['crewID']];
    }

    //Hämtar hur många filmer jag har i varje genre
    $sqlGenres = "
        SELECT g.genreName, COUNT(m.movieID) AS MovieCount
        FROM Movies m
        Join moviesGenres mg ON m.movieID = mg.movieID
        JOIN Genres g ON mg.genreID = g.genreID
        GROUP BY g.genreName
        ORDER BY MovieCount DESC;";
    $result = $db->query($sqlGenres);
    $genres = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $genres[] = ['name' => $row['genreName'], 'movieCount' => $row['MovieCount']]; 
    } 
    //Hämtar hur många filmer jag sätt inom varje genre
    $sqlSeenGenre = "
        SELECT
            g.genreName,
            COUNT(CASE WHEN m.seen = 1 THEN 1 END) AS seen_count,
            COUNT(CASE WHEN m.seen = 0 THEN 1 END) AS not_seen_count,
            ROUND(
                100.0 * COUNT(CASE WHEN m.seen = 1 THEN 1 END) /
                NULLIF(COUNT(m.movieID), 0),
                2
            ) AS seen_percentage
        FROM movies m
        JOIN moviesGenres mg ON m.movieID = mg.movieID
        JOIN genres g ON mg.genreID = g.genreID
        GROUP BY g.genreName
        ORDER BY g.genreName;
    ";
    $result = $db->query($sqlSeenGenre);
    $SeenGenres = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $SeenGenres[] = ['name' => $row['genreName'], 'seenCount' => $row['seen_count'], 'notSeenCount' => $row['not_seen_count'], 'seenPercentage' => $row['seen_percentage']]; 
    }  
    ?>
    <script>
        decadeDraw(<?php echo json_encode($years); ?>);
        peopleDraw(<?php echo json_encode($Directors); ?>,"directors-container","Regissörer topplista");
        peopleDraw(<?php echo json_encode($Actors); ?>,"actors-container","Skådespelare topplista");
        genreDraw(<?php echo json_encode($genres); ?>);
        seenDraw(<?php echo json_encode($SeenGenres); ?>);
    </script>
</body>
</html>