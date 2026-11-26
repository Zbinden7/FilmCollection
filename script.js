const apikey = "...";

function searchFilm(event){
    event.preventDefault();
    var title = document.getElementById("title");
    var year = document.getElementById("year");
    var poster = document.getElementById("poster");
    var directors = document.getElementById("directors");
    var crew = document.getElementById("crew");
    var overview = document.getElementById("overview");
    var language = document.getElementById("language");
    var tmdbID = document.getElementById("tmdbID");
    var svTitle = document.getElementById("svTitle");
    var genres = document.getElementById("genres");
    var query = encodeURIComponent(title.value);
    const url = `https://api.themoviedb.org/3/search/movie?api_key=${apikey}&query=${query}&include_adult=true`;

    fetch(url)
        .then(response => response.json())
        .then(data => {
            console.log(data);  // Loggar resultatet
            const results = data.results;  // Extract the results array
            console.log(results);
            let i = 0;
            let found = false;

            async function processMovie() {
                if (i >= 5) {
                    alert("Inga fler relevanta matchningar");
                    return;
                }

                console.log(results[i].id);
                let movieID = results[i].id;
                let movieTitle = "";
                if(results[i].original_language == "sv"){
                    movieTitle = results[i].original_title;
                }else{
                    movieTitle = results[i].title;
                }
                //URL för att hämta skådespelarna
                let moveIDurl = `https://api.themoviedb.org/3/movie/${movieID}/credits?api_key=${apikey}`;

                fetch(moveIDurl)
                    .then(response => response.json())
                    .then(async castCrew => {
                        console.log(castCrew);
                        let actor = castCrew.cast[0].name;
                        let year_print = (results[i].release_date).substr(0, 4);
                        console.log(actor);
                        console.log(year);

                        if (confirm(`Vill du lägga till filmen ${movieTitle} med ${actor} från ${year_print}?`)) {
                            found = true;
                            title.value = movieTitle;
                            directors.value = JSON.stringify(findDirectors(castCrew.crew));
                            crew.value = JSON.stringify(fixCast(castCrew.cast));
                            year.value = year_print;
                            poster.value = results[i].poster_path;
                            overview.value = results[i].overview;
                            language.value = setLanguage(results[i].original_language);
                            tmdbID.value = movieID;
                            const svenskTitel = await getSvTitle(movieID);
                            const movieGenres = await getGenres(movieID);
                            genres.value = JSON.stringify(movieGenres);
                            svTitle.value = svenskTitel ?? "";

                            event.target.submit();
                        } else {
                            i++;
                            processMovie();
                        }
                    })
                    .catch(error => {
                        console.error('Kunde inte hämta rollistan:', error);
                        i++;
                        processMovie();
                    });
            }
            processMovie();
        })
        .catch(error => {
            console.error('Error:', error);
            alert("Filmen hittades inte i systemet");
        });
}

function setLanguage($language){
    const country = ["en", "sv", "fr", "it" ,"ja"];
    if(country.includes($language)){
        if($language == "en"){
            return "Engelska";
        }else if($language == "sv"){
            return "Svenska";
        }else if($language == "fr"){
            return "Franska";
        }else if($language == "it"){
            return "Italienska";
        }else{
            return "Japanska"
        }
    }else{
        return "Annat"
    }
}

async function getGenres(movieID) {
    const url = `https://api.themoviedb.org/3/movie/${movieID}?api_key=${apikey}&language=sv-SE`;

    const response = await fetch(url);
    const data = await response.json();

    return data.genres;
}

function onSubmit(event) {
    searchFilm(event);
    return false;
}

function fixCast(array) {
    return array.slice(0, 20).map(person => ({
        name: person.name,
        id: person.id
    }));
}

function findDirectors(array) {
    let directors = [];

    for (let person of array) {
        if (person.job === "Director") {
            directors.push({
                name: person.name,
                id: person.id
            });
        }
    }

    return directors;
}

async function getSvTitle(movieID) {
    const url = `https://api.themoviedb.org/3/movie/${movieID}/translations?api_key=${apikey}`;

    const response = await fetch(url);
    const data = await response.json();

    const swedish = data.translations.find(translation =>
        translation.iso_639_1 === "sv" &&
        translation.iso_3166_1 === "SE"
    );

    if (swedish) {
        return swedish.data.title;
    }

    return null;
}

function decadeDraw(years){
    const decadeCounts = {};
    const decadeSeenCounts = {};

    years.forEach(movie => {
        const year = movie.year;
        const seen = movie.seen === 1;
        const decade = Math.floor(year / 10) * 10;

        // Totalt antal
        decadeCounts[decade] = (decadeCounts[decade] || 0) + 1;

        // Antal sedda
        if (seen) {
            decadeSeenCounts[decade] = (decadeSeenCounts[decade] || 0) + 1;
        } else {
            decadeSeenCounts[decade] = (decadeSeenCounts[decade] || 0);
        }
    });

    const labels = Object.keys(decadeCounts).sort((a, b) => a - b);
    const totalData = labels.map(d => decadeCounts[d]);
    const seenData = labels.map(d => decadeSeenCounts[d]);

    const ctx = document.getElementById('decadeChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels.map(d => `${d}`),
            datasets: [
                {
                    label: 'Totalt antal filmer',
                    data: totalData,
                    backgroundColor: 'rgba(54, 162, 235, 0.5)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                },
                {
                    label: 'Sedda filmer',
                    data: seenData,
                    backgroundColor: 'rgba(75, 192, 75, 0.6)',
                    borderColor: 'rgba(75, 192, 75, 1)',
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    ticks: { color: 'rgb(224,224,224)' },
                    grid: {
                        color: 'rgba(200, 200, 200, 0.5)',
                        borderDash: [5, 5]
                    }
                },
                x: {
                    ticks: { color: 'rgb(224,224,224)' },
                    grid: {
                        color: 'rgba(200, 200, 200, 0.5)',
                        borderDash: [5, 5]
                    }
                }
            },
            plugins: {
                legend: {
                    labels: { color: 'rgb(224,224,224)' }
                },
                title: {
                    display: true,
                    text: 'Årtionden',
                    color: 'rgb(224,224,224)'
                }
            }
        }
    });
}

function peopleDraw(people, cont, head) {
    const container = document.getElementById(cont);

    // Clear container if redrawing
    container.innerHTML = "";

    // Create title
    const title = document.createElement("h2");
    title.textContent = head;
    title.className = "container-title";

    container.appendChild(title);

    let count = 1;

    people.forEach(person => {
        const directorDiv = document.createElement('div');
        directorDiv.className = 'director-card';
        directorDiv.innerHTML = `
            <h3>${count}:<a href="crew.php?id=${person.crewID}"> ${person.name} </a></h3>
            <p>Antal filmer: ${person.movieCount}</p>
        `;
        container.appendChild(directorDiv);
        count++;
    });
}

function genreDraw(genres){
    console.log("Genres from DB:", genres);

    const labels = genres.map(g => g.name);
    const data = genres.map(g => g.movieCount);

    const ctx = document.getElementById('genreChart').getContext('2d');
    const genreChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Antal filmer',
                data: data,
                backgroundColor: 'rgba(75, 192, 192, 0.5)',
                borderColor: 'rgba(75, 192, 192, 1)',
                borderWidth: 1
            }]
        },
        options: {
            scales: {
                y: {
                    ticks: { color: 'rgb(224,224,224)' },
                    grid: {
                        color: 'rgba(200, 200, 200, 0.5)',
                        lineWidth: 1,
                        borderDash: [5, 5]
                    }
                },
                x: {
                    ticks: { color: 'rgb(224,224,224)' },
                    grid: {
                        color: 'rgba(200, 200, 200, 0.5)',
                        lineWidth: 1,
                        borderDash: [5, 5]
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                },
                title: {
                    display: true,
                    text: 'Antal filmer per genre',
                    color: 'rgb(224,224,224)'
                }
            }
        }
    });
}

function seenDraw(data) {
    console.log("Genres from DB:", data);

    // Sort data by seenPercentage descending
    data.sort((a, b) => b.seenPercentage - a.seenPercentage);

    const labels = data.map(d => d.name);
    const seenPercentages = data.map(d => d.seenPercentage);

    const ctx = document.getElementById('seenGenres').getContext('2d');
    const genreChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Du har sätt',
                data: seenPercentages,
                backgroundColor: 'rgba(162, 65, 207, 0.5)',
                borderColor: 'rgb(145, 75, 192)',
                borderWidth: 1
            }]
        },
        options: {
            indexAxis: 'x', // keep this as 'x' for horizontal axis
            scales: {
                y: {
                    ticks: { color: 'rgb(224,224,224)' },
                    grid: {
                        color: 'rgba(200, 200, 200, 0.5)',
                        lineWidth: 1,
                        borderDash: [5, 5]
                    }
                },
                x: {
                    ticks: { color: 'rgb(224,224,224)' },
                    grid: {
                        color: 'rgba(200, 200, 200, 0.5)',
                        lineWidth: 1,
                        borderDash: [5, 5]
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                },
                title: {
                    display: true,
                    text: 'Procentuellt sädda filmer',
                    color: 'rgb(224,224,224)'
                }
            }
        }
    });
}

document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("filterForm");
    if (!form) return;

    const minYear = document.getElementById("minYear");
    const maxYear = document.getElementById("maxYear");

    const minYearLabel = document.getElementById("minYearLabel");
    const maxYearLabel = document.getElementById("maxYearLabel");

    // Uppdatera automatiskt vid val i dropdown-menyer
    form.querySelectorAll("select").forEach(select => {
        select.addEventListener("change", function () {
            form.requestSubmit();
        });
    });

    // Uppdatera årtalen visuellt under dragning
    function updateYears(changedSlider) {
        let min = parseInt(minYear.value, 10);
        let max = parseInt(maxYear.value, 10);

        if (min > max) {
            if (changedSlider === minYear) {
                maxYear.value = min;
            } else {
                minYear.value = max;
            }
        }

        minYearLabel.textContent = minYear.value;
        maxYearLabel.textContent = maxYear.value;
    }

    minYear.addEventListener("input", function () {
        updateYears(minYear);
    });

    maxYear.addEventListener("input", function () {
        updateYears(maxYear);
    });

    // Filtrera först när användaren släpper reglaget
    minYear.addEventListener("change", function () {
        form.requestSubmit();
    });

    maxYear.addEventListener("change", function () {
        form.requestSubmit();
    });

    updateYears();
});
