    <!DOCTYPE html>
    <html lang="en">
    <head>
    <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="style.css">
        <script src='script.js'></script>
        <?php include "functions.php" ?>
        <title>Filmer</title>
    </head>
    <body>
        <?php include "header.php" ?>
        <?php
            // Anslut till databasen och hämta personens filmer.
            $imageBaseUrl = 'https://image.tmdb.org/t/p/w185';
            $crewID = isset($_GET['id']) ? $_GET['id'] : '';
            $db = new SQLite3("./db/filmSamling.db");
            $allMovies = getMoviesWithCrew($db,$crewID);
            
            // Dela upp filmerna efter personens roll.
            $asDirector = [];
            $asActor = [];
            foreach($allMovies as $movie){
                if($movie["role"]=="Actor"){
                    $asActor[] = $movie;
                }else{
                    $asDirector[] = $movie;
                }

            }

        ?>
        <?php
            // Hämta personens namn för sidans rubriker.
            $actorName = $allMovies[0]["name"] ?? "";

            if (!empty($asActor)) {
                echo "<div class='info'>";
                    echo "<div class='otherWorks'>";
                        echo "<p class='otherWorks-title'>Dina rullar med " . htmlspecialchars($actorName, ENT_QUOTES, 'UTF-8') . " som skådespelare</p>";
                        echo "<div class='otherWorks-movies'>";

                        foreach ($asActor as $movie) {
                            $movieUrl = "movieDetails.php?id=" . urlencode($movie['movieID']);

                            echo "<a href='$movieUrl' class='soloMovie' style='text-decoration:none; color:inherit;'>";
                            echo "<p class='movie-title'>" . htmlspecialchars($movie['title'], ENT_QUOTES, 'UTF-8') . "</p>";
                            echo "<img src='" . $imageBaseUrl . htmlspecialchars($movie['imgPath'], ENT_QUOTES, 'UTF-8') . "' alt='Movie Poster'>";
                            echo "</a>";
                        }

                        echo "</div>";
                    echo "</div>";
                echo "</div>";
            }


            if (!empty($asDirector)) {
                echo "<div class='info'>";
                    echo "<div class='otherWorks'>";
                        echo "<p class='otherWorks-title'>Dina rullar med " . htmlspecialchars($actorName, ENT_QUOTES, 'UTF-8') . " som regissör</p>";
                        echo "<div class='otherWorks-movies'>";

                        foreach ($asDirector as $movie) {
                            $movieUrl = "movieDetails.php?id=" . urlencode($movie['movieID']);

                            echo "<a href='$movieUrl' class='soloMovie' style='text-decoration:none; color:inherit;'>";
                            echo "<p class='movie-title'>" . htmlspecialchars($movie['title'], ENT_QUOTES, 'UTF-8') . "</p>";
                            echo "<img src='" . $imageBaseUrl . htmlspecialchars($movie['imgPath'], ENT_QUOTES, 'UTF-8') . "' alt='Movie Poster'>";
                            echo "</a>";
                        }

                        echo "</div>";
                    echo "</div>";
                echo "</div>";
            }
        ?>
    </body>
    </html>