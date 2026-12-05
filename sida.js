// sida.js – används av index.html och en.html. Egen fil (inte <script> i sidan): .htaccess tillåter bara skript från filer
// på webbplatsen (Content-Security-Policy), så att inskjuten kod aldrig körs.
// (Formuläret "Skapa konto" skickas till konto.php, som själv visar fel och Mitt konto.)
document.getElementById("year").textContent = new Date().getFullYear();
