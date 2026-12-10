# Quiet Metrics pour WordPress

![Quiet Metrics : plugin WordPress](art/banner.png)

> 🇬🇧 [English version](README.md)

Plugin WordPress officiel de Quiet Metrics (QuietSystems) : mesure d'audience sans cookie d'identification ni de traçabilité : un script léger dans le navigateur par défaut, l'envoi par le serveur en option avancée. Aucune dépendance Composer chez l'utilisateur final : le SDK PHP et le tracker JS sont embarqués.

## Installation

Installation manuelle (développeurs, agences) :

```bash
cp -R packages/wordpress-plugin /chemin/du/site/wp-content/plugins/quiet-metrics
```

Puis :

1. Activez « Quiet Metrics » dans Extensions.
2. Ouvrez Réglages > Quiet Metrics et collez la clé publique du site (`qm_pub_...`).
3. Laissez le mode de collecte sur `script`, le défaut.

Aucun `composer install` : `includes/Client.php` et `includes/Tracker.php` sont des copies embarquées du SDK cœur ([php-metrics](https://github.com/Quiet-Metrics/php-metrics)) et `assets/qm.js` une copie du tracker ([tracker-js](https://github.com/Quiet-Metrics/tracker-js)).

## Configuration

Tout se passe dans Réglages > Quiet Metrics (option unique `quiet_metrics_settings`) :

| Réglage | Défaut | Rôle |
|---|---|---|
| Clé publique du site | vide | identifie le site (`qm_pub_...`), rien n'est envoyé sans elle |
| Clé secrète | vide | mode serveur signé (HMAC) : IP, User-Agent et horodatage du visiteur font foi |
| URL du service | `https://quietmetrics.dev` | instance Quiet Metrics qui reçoit les hits sur `/api/v1/collect` |
| Mode de collecte | script | `script`, `server` ou `both` |
| Rôles exclus | administrateur, éditeur | utilisateurs connectés jamais comptés (les deux modes) |
| Chemins exclus | vide | préfixes d'URL, un par ligne (ex. `/preprod`) |

## Usage

### Mode script (par défaut)

Le plugin enqueue la copie locale `assets/qm.js` avec `defer` et les attributs `data-site` et `data-endpoint`. Le `data-endpoint` pointe vers `{service}/api/v1/collect` : le navigateur du visiteur envoie directement au service, qui voit donc l'IP et le navigateur du visiteur lui-même, sans signature. Un bloqueur de publicité peut l'arrêter. Si le site impose une Content-Security-Policy, ajoutez l'adresse du service à `connect-src`.

Événements déclarés dans le HTML : `data-qm-event="Nom"` sur un élément compte un clic dessus, sur un `<form>` compte une soumission, sans lire aucun champ. Les propriétés viennent des attributs `data-qm-event-<clé>`.

Événement personnalisé côté navigateur (file d'attente intégrée, appelable avant le chargement du script) :

```html
<script>
  qm('inscription', { plan: 'pro' });
</script>
```

### Mode serveur (option avancée)

Chaque page vue d'un visiteur non exclu est envoyée par PHP : décision sur `template_redirect`, envoi sur `shutdown` via le SDK embarqué (socket fire-and-forget, repli cURL 400 ms, erreurs silencieuses). Zéro JavaScript, rien à bloquer côté navigateur. Son prix : il compte chaque page servie, y compris aux robots qui n'exécutent pas le JavaScript. Nos filtres en écartent une partie, pas tous : sur un site très visité par les robots, les chiffres peuvent être gonflés, parfois fortement.

Événement personnalisé côté PHP, dans un thème ou un plugin :

```php
add_action( 'woocommerce_thankyou', function ( $order_id ) {
    quiet_metrics_event( 'achat', array( 'commande' => $order_id ) );
} );
```

Le SDK embarqué reste utilisable directement si besoin d'options avancées (mêmes signatures que `quiet-metrics/php-metrics`) :

```php
$client = quiet_metrics_client(); // \QuietMetrics\Client|null
if ( $client !== null ) {
    $client->pageview( array( 'url' => 'https://monsite.fr/page-virtuelle' ) );
}
```

## S'exclure de la mesure

Un visiteur peut demander à ne plus être compté, sans compte et sans écrire à personne : il visite une page de votre site avec `?qm_ignore=1`, et `?qm_ignore=0` le remet dans la mesure.

```
https://monsite.fr/?qm_ignore=1     ne plus être compté
https://monsite.fr/?qm_ignore=0     être compté à nouveau
```

Le marqueur est un **cookie propriétaire de votre site**, nommé `qm_ignore` et valant `1` (`path=/`, `samesite=lax`, `secure` en https, cinq ans). Le plugin s'en charge, sans réglage à toucher : il pose ou retire le marqueur, et plus rien ne part tant qu'il est là.

Il ne contient aucun identifiant (sa valeur est la même chez tout le monde), il n'est jamais transmis à Quiet Metrics, et il n'existe que pour arrêter la mesure : c'est un marqueur de refus, pas un traceur. Le tracker JS écrit en plus la même valeur en `localStorage`, mais un SDK serveur ne lit que le cookie : une seule visite suffit donc pour les trois modes de collecte du plugin, script, serveur et les deux.

Cela ne remplace pas les rôles et les chemins exclus des réglages : ceux-là appartiennent à l'administrateur du site, le marqueur appartient au visiteur.

## Continuité de visite

Quand l'empreinte visiteur change en cours de visite (4G puis wifi), la même personne compterait sinon pour deux visiteurs uniques le même jour. Un second **cookie propriétaire de votre site** ferme cet écart : `qm_visit`, valant `1` (`path=/`, `samesite=lax`, `secure` en https), sur une fenêtre glissante de dix minutes repoussée à chaque hit mesuré. Chaque hit reporte dans la clé `c` du payload s'il était déjà là.

Sa valeur est constante, la même chez tout le monde : elle n'identifie personne, elle dit seulement qu'une visite est déjà en cours sur ce navigateur. Il n'est jamais écrit chez quelqu'un qui a posé le marqueur d'exclusion, ni quand rien n'est mesuré. Le plugin s'en charge sans réglage à toucher, en mode serveur comme en mode script.

À savoir si votre site est mis en cache : une réponse mesurée porte désormais un en-tête `Set-Cookie`, que certains reverse proxys et CDN prennent comme une raison de ne pas stocker la réponse.

## Crawl SEO

L'onglet SEO de Quiet Metrics n'explore qu'un site qui prouve appartenir au compte qui l'a déclaré. Avec les clés publique et secrète renseignées dans les réglages, autorisez le crawl et le plugin sert cette preuve automatiquement sur `/.well-known/quietmetrics.json`, soit dans `wp-config.php` :

```php
define( 'QUIET_METRICS_SEO_CRAWL', true );
```

soit par l'environnement du serveur : `QUIET_METRICS_SEO_CRAWL=true`. La constante l'emporte quand les deux existent. Le document vaut `{"site_verification":["<jeton>"]}`, où le jeton est un HMAC-SHA256 calculé avec la clé **secrète** (jamais la clé elle-même ; la clé publique ne conviendrait pas, puisqu'elle se lit dans le HTML de vos pages).

Il est servi tôt, sur `init`, aux seuls `GET` et `HEAD` sur ce chemin exact, avec `Content-Type: application/json` et `Cache-Control: no-store`. Éteint par défaut : sans la constante ni la variable, ou sans clé secrète, le plugin ne sert rien à cette adresse, WordPress la traite comme d'habitude, et aucun crawl n'a lieu. Le réglage vit hors de l'administration à dessein : exposer la preuve est une décision de l'hébergeur du site, pas un choix éditorial. Une règle du serveur web qui bloque les chemins commençant par un point doit laisser passer `/.well-known/`.

## Widget du tableau de bord (0.7.0)

Avec un jeton de lecture, le plugin affiche les chiffres du site dans le tableau de bord de WordPress : visiteurs par jour cumulés, pages vues et sessions sur les 30 derniers jours avec leur évolution sur la période précédente, une tendance des visiteurs, les cinq pages les plus vues, et un lien vers Quiet Metrics.

L'API de lecture, donc le widget, est réservée aux plans Pro et Agence et à l'essai en cours : sur un autre plan, le widget indique que l'accès a été refusé.

1. Dans Quiet Metrics, **Espace membre → Jetons API**, créez un jeton restreint à ce site. Il ne fait que lire les statistiques et reste distinct des clés de collecte.
2. Collez-le dans Réglages > Quiet Metrics > « Jeton de lecture ». Le champ est masqué et ne réaffiche jamais le jeton enregistré : laissez-le vide pour le conserver, ou cochez la case pour le supprimer.

Le jeton vit dans sa propre option, `quiet_metrics_read_token`, non autoloadée, et n'est envoyé que côté serveur à l'URL du service configurée (`wp_remote_get()`, délai de cinq secondes). Les réponses sont gardées dix minutes dans un transient dont le nom est une empreinte. Une valeur précédente `null` ou nulle se lit « Pas de comparaison », jamais une baisse ; un jeton refusé ou un service injoignable affichent un message neutre. Le widget est montré aux utilisateurs qui ont `manage_options` ; le filtre `quiet_metrics_dashboard_capability` change cette capacité.

## Comment ça marche

- Sont ignorés en mode serveur : requêtes admin, AJAX, cron, REST, XML-RPC, prévisualisations, flux, robots, rôles exclus et chemins exclus. En mode script, les rôles exclus ne reçoivent pas le script et les chemins exclus sont passés au tracker via `data-exclude`.
- Avec la clé secrète, le SDK signe chaque hit : en-têtes `X-QM-Timestamp` et `X-QM-Signature` (HMAC SHA-256 de `{timestamp}.{corps}`), conformément à la spec `docs/05-api-et-sdk.md` du monorepo.
- La désinstallation (`uninstall.php`) supprime l'option `quiet_metrics_settings`, y compris en multisite. Le plugin ne crée aucune table.

## Assets du répertoire wordpress.org

Le dossier [`.wordpress-org/`](.wordpress-org/) contient les visuels aux formats officiels du répertoire de plugins, prêts pour le dossier SVN `assets/` lors de la soumission : `banner-1544x500.png` (retina), `banner-772x250.png`, `icon-256x256.png`, `icon-128x128.png` (source `icon.svg`).

## Licence

GPLv2 ou ultérieure (exigence du répertoire wordpress.org). Le SDK embarqué provient du package `quiet-metrics/php-metrics`, publié sous licence MIT, compatible GPL.

Un plugin [QuietSystems](https://quietsystems.dev) pour [Quiet Metrics](https://quietmetrics.dev).

## Pages vues et erreurs (0.4.0)

Les pages vues automatiques sont les documents HTML/XHTML affichés en réponse à un `GET`, y compris les erreurs 404/500. Les redirections, réponses vides (204/205), PDF, JSON et pièces jointes sont exclus, ainsi que l’AJAX, les préchargements annoncés et les visiteurs exclus.

À partir de la version **0.4.0**, `Pages introuvables` active en plus un événement `404` avec le chemin de la page. Cette option est désactivée par défaut : chaque événement supplémentaire consomme le quota. Activez-la côté serveur ou via `data-404` dans le script sur une même page, pour éviter un double événement. Le suivi ne voit pas les pages servies par un cache qui contourne PHP.
