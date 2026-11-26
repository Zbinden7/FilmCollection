<!DOCTYPE html>
<html lang="sv">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <script src="script.js"></script>
    <title>Lägg till film</title>
</head>

<body>
<?php include "header.php" ?>

<div class="content">
<!--
    Formulär för att lägga till en ny film.
    JavaScript söker efter filmen i TMDB och fyller i
    informationen innan den skickas till create_process.php.
-->
<form action="create_process.php" method="POST" onsubmit="return onSubmit(event)">
    <label for="title">Titel</label>
    <input type="text" name="title" id="title" required>

    <label for="format">Format</label>
    <select name="format" id="format">
        <option value="Blu-Ray">Blu-Ray</option>
        <option value="DVD">DVD</option>
        <option value="VHS">VHS</option>
        <option value="4K Blu-Ray">4K Blu-Ray</option>
    </select>

    <!-- Dolda fält som fylls automatiskt med information från TMDB -->
    <input type="hidden" id="year" name="year">
    <input type="hidden" id="poster" name="poster">
    <input type="hidden" id="directors" name="directors">
    <input type="hidden" id="crew" name="crew">
    <input type="hidden" id="overview" name="overview">
    <input type="hidden" id="language" name="language">
    <input type="hidden" id="tmdbID" name="tmdbID">
    <input type="hidden" id="svTitle" name="svTitle">
    <input type="hidden" id="genres" name="genres">
    
    <input type="submit" value="Lägg till">

</form>

</div>

</body>
</html>