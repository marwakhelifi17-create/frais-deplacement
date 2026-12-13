# Refonte Landing Page – fichiers modifiés

Nouveaux : includes/landing.php (vue), assets/css/landing.css, assets/js/landing.js, assets/images/favicon.svg
Modifiés : index.php (visiteur -> landing, connecté -> tableau de bord), auth/login.php (traitement POST inchangé ;
erreur -> retour landing modale ouverte ; GET -> landing), auth/logout.php (retour landing), auth/register.php (après inscription -> modale de connexion)
Inchangés : base de données, rôles, pages employe/ manager/ admin/, includes/auth.php, fonctions.php, header/footer.

Installation : copier le dossier frais_deplacement dans C:\xampp\htdocs\ (écrase l'ancien), démarrer Apache + MySQL, ouvrir http://localhost/frais_deplacement/
Comptes de test (mot de passe "password") : admin@frais.test, manager@frais.test, youssef@frais.test
