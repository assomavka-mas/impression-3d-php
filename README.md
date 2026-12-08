# FiGiKO – site PHP (figiko.com)

Site de William Aubert (FiGiKO, impression 3D), réécrit en PHP sans WordPress : mêmes adresses, même apparence.

- Pages : `src/pages.php` + `templates/` ; articles et créations de la boutique en base SQLite (`storage/site.sqlite`),
  importés automatiquement au premier lancement depuis `src/posts.php` et `src/products.php`.
- Administration : `/admin/` (articles, boutique, réalisations, comptes, sauvegarde). Premier compte : clé dans `storage/setup-key.txt`.
- Hébergement Hostinger : racine du site = ce dossier (le `.htaccess` renvoie vers `public/`). Ne jamais supprimer `storage/` ni `public/uploads/`.
- Version de test (sous-domaine) : non indexée automatiquement ; seul `figiko.com` est indexable.
- Commande en ligne : pour l'instant par le formulaire de contact prérempli (bouton « Commander ») ; paiement en ligne prévu plus tard.
