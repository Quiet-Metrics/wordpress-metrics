<?php
/**
 * Mode serveur : pages vues envoyées en PHP via le SDK embarqué, sans JavaScript.
 *
 * La décision de tracker se prend sur template_redirect (le contexte WordPress
 * est complet), l'envoi part sur le hook shutdown : jamais bloquant pour le
 * visiteur, timeout court, erreurs silencieuses.
 *
 * @package Quiet_Metrics
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tracking serveur des pages vues (insensible aux bloqueurs de publicité).
 */
class Quiet_Metrics_Server {

	/**
	 * Une visite était-elle déjà en cours sur ce navigateur au moment du hit ?
	 *
	 * Retenu sur template_redirect, où la fenêtre de visite est ouverte ou
	 * prolongée, et transmis au hit qui part sur shutdown : le cookie qu'on
	 * vient d'écrire ne doit pas se relire lui-même, sinon chaque hit se
	 * déclarerait en visite continue.
	 *
	 * @var bool
	 */
	private $visit_ongoing = false;

	/**
	 * Branche le hook si le mode serveur est actif et la clé publique posée.
	 */
	public function __construct() {
		$settings = quiet_metrics_get_settings();
		if ( ! in_array( $settings['mode'], array( 'server', 'both' ), true ) || '' === $settings['site_key'] ) {
			return;
		}
		add_action( 'template_redirect', array( $this, 'maybe_queue_pageview' ) );
	}

	/**
	 * Programme l'envoi en shutdown si la requête correspond à un vrai visiteur.
	 *
	 * La fenêtre de continuité de visite s'ouvre ICI et pas sur shutdown :
	 * shutdown s'exécute après l'envoi du gabarit, il y serait trop tard pour
	 * un Set-Cookie. Elle n'est ouverte que pour un hit mesuré, donc jamais
	 * chez quelqu'un qui a posé le marqueur d'exclusion : is_trackable_request()
	 * a déjà rendu la main, et handleVisitRequest() le revérifie.
	 *
	 * @return void
	 */
	public function maybe_queue_pageview() {
		if ( ! $this->is_trackable_request() ) {
			return;
		}
		quiet_metrics_require_client();
		if ( ! $this->is_html_response() || \QuietMetrics\Client::announcesPrefetch( $_SERVER['HTTP_SEC_PURPOSE'] ?? null, $_SERVER['HTTP_PURPOSE'] ?? null, $_SERVER['HTTP_X_MOZ'] ?? null ) ) {
			return;
		}
		$this->visit_ongoing = \QuietMetrics\Client::handleVisitRequest();
		add_action( 'shutdown', array( $this, 'send_pageview' ), 0 );
	}

	/**
	 * Exclusions : marqueur de refus, admin, AJAX, cron, REST, XML-RPC,
	 * prévisualisations, flux, robots, rôle exclu, chemin exclu.
	 *
	 * @return bool
	 */
	private function is_trackable_request() {
		// Le refus de la personne prime sur tout le reste : le marqueur
		// d'exclusion n'existe que pour arrêter la mesure.
		if ( ( $_SERVER['REQUEST_METHOD'] ?? '' ) !== 'GET' || quiet_metrics_visitor_opted_out() ) {
			return false;
		}
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
			return false;
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return false;
		}
		if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
			return false;
		}
		if ( is_preview() || is_customize_preview() ) {
			return false;
		}
		if ( is_feed() || is_robots() ) {
			return false;
		}
		if ( function_exists( 'is_favicon' ) && is_favicon() ) {
			return false;
		}
		if ( quiet_metrics_user_is_excluded() ) {
			return false;
		}

		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
		if ( quiet_metrics_path_is_excluded( $path ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Même règle avant le cookie et après le rendu : un document exclu ne doit
	 * pas faire passer la prochaine vraie page pour une visite déjà en cours.
	 *
	 * @return bool
	 */
	private function is_html_response() {
		$content_type = null;
		$disposition = null;
		foreach ( headers_list() as $header ) {
			if ( stripos( $header, 'Content-Type:' ) === 0 ) {
				$content_type = trim( substr( $header, 13 ) );
			} elseif ( stripos( $header, 'Content-Disposition:' ) === 0 ) {
				$disposition = trim( substr( $header, 20 ) );
			}
		}
		return \QuietMetrics\Client::isHtmlPageResponse( $_SERVER['REQUEST_METHOD'] ?? '', http_response_code() ?: 200, $content_type, $disposition );
	}

	/**
	 * Envoi de la page vue via le client embarqué (socket fire-and-forget,
	 * repli cURL court). Le contexte (URL, referrer, IP et User-Agent du
	 * visiteur, langue) est déduit de la requête courante par le SDK.
	 *
	 * La continuité de visite est transmise explicitement plutôt que relue par
	 * le SDK : les deux donneraient la même réponse, handleVisitRequest() ne
	 * touchant pas à `$_COOKIE`, mais la passer rend visible que la valeur date
	 * d'AVANT l'ouverture de la fenêtre, et non d'après.
	 *
	 * @return void
	 */
	public function send_pageview() {
		try {
			$status = http_response_code() ?: 200;
			if ( ! $this->is_html_response() ) {
				return;
			}
			$client = quiet_metrics_client();
			if ( null !== $client ) {
				$client->pageview( array( 'visit' => $this->visit_ongoing ) );
				$settings = quiet_metrics_get_settings();
				if ( 404 === $status && ! empty( $settings['track_404'] ) ) {
					$path = (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH );
					$client->event( '404', array( 'path' => $path ), array( 'visit' => $this->visit_ongoing ) );
				}
			}
		} catch ( \Throwable $e ) {
			// Silencieux par contrat : l'analytics ne casse jamais le site hôte.
			unset( $e );
		}
	}
}
