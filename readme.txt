=== Quiet Metrics ===
Contributors: quietmetrics
Tags: analytics, statistiques, audience, rgpd, privacy
Requires at least: 5.5
Tested up to: 6.8
Stable tag: 0.8.1
Requires PHP: 8.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Mesure d'audience sans cookie de pistage pour WordPress : un script léger par défaut, l'envoi par le serveur en option avancée.

== Description ==

Quiet Metrics connecte votre site WordPress au service de mesure d'audience Quiet Metrics, édité par QuietSystems. La mesure se fait sans cookie d'identification ni de traçabilité : rien de ce qui est écrit chez le visiteur ne le distingue de quiconque, et aucun identifiant ni empreinte persistante n'est posé sur son appareil. Deux cookies existent, valant `1` chez tout le monde : le marqueur d'exclusion, que le visiteur pose lui-même pour cesser d'être compté, et un cookie de continuité de visite de dix minutes, qui dit seulement qu'une visite est déjà en cours (voir la FAQ). Cette absence de cookie de mesure ne vaut pas à elle seule exemption de consentement : évaluez vos finalités, les fonctions activées et votre base légale.

* **Mode script (recommandé, réglage d'origine)** : le fichier qm.js est une copie locale servie par votre propre site, et les visites partent du navigateur directement vers le service Quiet Metrics. Il compte aussi les pages servies par un cache pleine page et permet de déclarer des événements dans le HTML (`data-qm-event`), formulaires compris. Un visiteur qui utilise un bloqueur de publicité peut ne pas être compté. Si votre site impose une Content-Security-Policy, ajoutez l'adresse du service à `connect-src`.
* **Mode serveur (option avancée)** : les pages vues sont envoyées par PHP en fin de requête, sans JavaScript. Aucun bloqueur de publicité ne l'arrête, mais il compte chaque page servie, y compris aux robots qui n'exécutent pas le JavaScript : sur un site très visité par les robots, les chiffres peuvent être gonflés, parfois fortement. Avec la clé secrète, les hits sont signés (HMAC) et le service prend en compte l'IP et le navigateur du visiteur.
* **Exclusions** : rôles connectés (administrateurs et éditeurs par défaut) et préfixes de chemins (un par ligne).
* **Exclusion à la demande du visiteur** : une visite sur `?qm_ignore=1` et il cesse d'être compté, `?qm_ignore=0` le remet dans la mesure. Rien à régler : le plugin s'en charge pour les trois modes de collecte.
* **Widget du tableau de bord** : avec un jeton de lecture, les chiffres des 30 derniers jours (visiteurs par jour cumulés, pages vues, sessions, pages les plus vues) dans le tableau de bord de WordPress, pour les administrateurs. Demande un compte Quiet Metrics au plan Pro ou Agence, ou en essai.
* **Événements personnalisés** : `<button data-qm-event="Devis">` ou `<form data-qm-event="Contact">` dans le HTML, qm('inscription', {plan: 'pro'}) en JavaScript (mode script), quiet_metrics_event('achat', array('montant' => 49)) côté PHP. Une soumission de formulaire est comptée sans lire aucun champ.

= Service externe =

Ce plugin envoie les données de mesure au service Quiet Metrics configuré dans Réglages > Quiet Metrics (par défaut https://quietmetrics.dev), sur le endpoint /api/v1/collect. Sont transmis : URL de la page vue, referrer, langue, largeur d'écran (mode script), nom et propriétés d'événement, ainsi que l'adresse IP et le User-Agent du visiteur, utilisés par le service pour la déduction technique (visiteur unique, appareil, pays) puis jetés, jamais stockés en clair.

Si un jeton de lecture est renseigné, le widget du tableau de bord interroge aussi l'API de lecture du même service (/api/v1/stats/{clé publique}/summary, /timeseries et /breakdown), côté serveur, avec ce jeton : rien d'autre n'est transmis que la clé publique du site et la période demandée. Les réponses, des chiffres agrégés, sont gardées dix minutes en cache.

Aucune donnée n'est envoyée tant que la clé publique du site n'est pas renseignée dans les réglages. Éditeur : QuietSystems (https://quietsystems.dev). Service : https://quietmetrics.dev.

== Installation ==

1. Téléversez le dossier du plugin dans wp-content/plugins/, ou installez-le depuis l'écran Extensions.
2. Activez « Quiet Metrics ».
3. Ouvrez Réglages > Quiet Metrics et collez la clé publique de votre site (qm_pub_...), disponible dans votre tableau de bord Quiet Metrics.
4. Laissez le mode de collecte sur « Script », le réglage d'origine. Le mode serveur est une option avancée, décrite plus bas.

== Frequently Asked Questions ==

= Le plugin dépose-t-il des cookies ? =

Deux, et aucun des deux n'identifie qui que ce soit : leur valeur est la même chez tout le monde. Aucun identifiant ni empreinte persistante n'est écrit sur l'appareil, le comptage reposant sur une empreinte pseudonyme quotidienne calculée par le service et jamais stockée chez le visiteur.

Le premier est le marqueur d'exclusion, et c'est le visiteur qui le demande : en chargeant n'importe quelle page de votre site avec `?qm_ignore=1`, il cesse d'être compté ; avec `?qm_ignore=0`, il revient dans la mesure. Le marqueur est alors un cookie propriétaire de votre site, nommé `qm_ignore` et valant `1` (`path=/`, `samesite=lax`, `secure` en https, cinq ans), doublé en `localStorage` par le tracker. Il ne contient aucun identifiant, sa valeur étant la même chez tout le monde, il n'est jamais transmis à Quiet Metrics, et il n'existe que pour arrêter la mesure : c'est un marqueur de refus, pas un traceur.

Le second est le cookie de continuité de visite, posé par la mesure : `qm_visit`, valant `1` (`path=/`, `samesite=lax`, `secure` en https, dix minutes repoussées à chaque page vue). Il évite de compter deux visiteurs uniques pour une seule personne dont la connexion change en cours de visite (4G puis wifi). Sa valeur étant la même chez tout le monde, il n'identifie personne ; seule sa présence remonte, sous la forme d'un booléen dans le hit. Il n'est jamais posé chez un visiteur qui a mis le marqueur d'exclusion, ni sur une requête qui n'est pas mesurée. Il ne relève pas du même régime que le marqueur de refus : c'est un cookie de mesure d'audience, à traiter comme tel dans votre politique de cookies.

Voir la documentation du service pour le détail de la méthode de comptage.

= Un visiteur peut-il demander à ne plus être compté ? =

Oui, sans compte et sans écrire à personne : il charge n'importe quelle page de votre site avec `?qm_ignore=1` (par exemple `https://votresite.fr/?qm_ignore=1`) et il cesse d'être compté ; `?qm_ignore=0` le remet dans la mesure. Une seule visite couvre les trois modes de collecte, script, serveur ou les deux. C'est aussi le moyen le plus simple de vous exclure vous-même de vos propres statistiques, depuis n'importe quel navigateur.

Cela ne remplace pas les rôles et les chemins exclus des réglages : ceux-là appartiennent à l'administrateur du site, le marqueur appartient au visiteur.

= À quoi sert la clé secrète ? =

Elle permet de signer les hits (HMAC SHA-256) pour que le service fasse foi de l'IP, du User-Agent et de l'horodatage du visiteur transmis dans le payload, plutôt que de ceux de votre serveur. Le mode serveur se signe avec cette clé ; sans elle, il compte avec les informations de la connexion sortante de votre serveur, la clé est donc indispensable à ce mode. Le mode script n'en a pas besoin : c'est le navigateur du visiteur qui envoie.

= Puis-je exclure certaines pages ou certains utilisateurs ? =

Oui. Les rôles cochés dans les réglages (administrateurs et éditeurs par défaut) ne sont jamais comptés, et le champ « chemins exclus » accepte un préfixe d'URL par ligne (par exemple /preprod).

= Qu'est-ce que le crawl SEO ? =

L'onglet SEO de Quiet Metrics n'explore que les sites qui prouvent appartenir au compte qui les a déclarés. Avec les clés publique et secrète renseignées, ajoutez `define( 'QUIET_METRICS_SEO_CRAWL', true );` dans wp-config.php (ou la variable d'environnement `QUIET_METRICS_SEO_CRAWL=true`) : le plugin sert alors cette preuve sur `/.well-known/quietmetrics.json`. Elle porte une empreinte HMAC de la clé secrète, jamais la clé elle-même. Sans ce réglage, rien n'est servi à cette adresse et aucun crawl n'a lieu.

= Quel mode de collecte choisir ? =

Le script, sauf raison précise. Il ne compte que les navigateurs qui affichent vraiment la page ; son prix : un visiteur qui utilise un bloqueur de publicité peut ne pas être compté. Le mode serveur n'est arrêté par aucun bloqueur, mais il compte aussi les robots qui n'exécutent pas le JavaScript, ce qui peut gonfler les chiffres. Passer à cette version ne change pas le mode d'un site déjà réglé.

= Le mode « les deux » ne compte-t-il pas double ? =

Parfois si. Le service ne garde qu'une page vue reçue des deux côtés que si les deux envois arrivent à moins de 2 secondes d'écart avec la même IP : il faut la clé secrète, et que votre serveur voie l'IP réelle du visiteur (ni proxy ni CDN devant lui). Une page lente ou un CDN suffisent à compter deux fois : préférez un seul mode.

== Changelog ==

= 0.8.1 =
* Settings and listing now say which mode to pick: script is recommended and stays the default; server mode is an advanced option that also counts bots that do not run JavaScript.
* No behaviour change: updating does not change the mode of a site that is already configured.
* Embeds tracker 0.6.0 and PHP client 0.8.0; nothing changes for WordPress sites, which do not offer render proof.

= 0.8.0 =
* Script mode works: the browser sends visits straight to the Quiet Metrics service (the unsigned relay through the site's REST route is gone). Add the service address to `connect-src` if the site sets a Content-Security-Policy.
* Events declared in the HTML: `data-qm-event="Name"` on an element counts a click, on a form counts a submission, without reading any field. Embedded tracker 0.5.0.

= 0.7.0 =
* Breaking: PHP 8.3 minimum (versions below are no longer security-supported). On an older PHP the plugin stays inactive and shows an admin notice.
* Dashboard widget: daily visitors (summed), page views, sessions, trend and top pages over the last 30 days, read server side with a read token kept in its own non-autoloaded option. Shown to users with manage_options (filter: quiet_metrics_dashboard_capability).

= 0.6.0 =
* SEO crawl: with `QUIET_METRICS_SEO_CRAWL` set to true (wp-config.php constant or environment variable) and the secret key filled in, the plugin serves the ownership proof at /.well-known/quietmetrics.json. Off by default. Embedded PHP SDK 0.6.0.

= 0.5.0 =
* Only what Quiet Metrics reads leaves the site: page address reduced to its origin, path and campaign parameters, referrer reduced to its origin, in both modes.
* Outbound link and download events no longer carry the link's query string. Embedded PHP SDK 0.5.0, tracker 0.4.0.

= 0.4.0 =
* Server pageviews use a shared HTML response policy, including rendered error pages.
* Optional 404 events, disabled by default. Embedded PHP SDK 0.4.0.

= 0.1.1 =
* Bannière, visuels du répertoire et icône repris à la charte Quiet Metrics.
* L'icône utilise désormais le sceau de la marque, lisible en petite taille.
* Aucun changement de code.

= 0.1.0 =
* Version initiale.
* Mode script first-party : qm.js servi localement, relais des hits par la route REST quiet-metrics/v1/collect.
* Mode serveur : pageviews envoyées en PHP via le SDK embarqué (non bloquant, signé HMAC avec la clé secrète).
* Réglages : clés, URL du service, mode de collecte, rôles exclus, chemins exclus.
* Fonction quiet_metrics_event() pour les événements personnalisés côté PHP.
