<?php
/**
 * Mode script : enqueue de la copie locale du tracker, qui envoie ses hits
 * directement au service Quiet Metrics.
 *
 * Le fichier assets/qm.js est servi par le site du client ; data-endpoint
 * pointe vers {service}/api/v1/collect, comme une installation sans
 * WordPress. C'est le navigateur du visiteur qui envoie : le service voit son
 * IP et son navigateur, sans signature. Aucun relais par le serveur
 * WordPress : relayé sans signature, chaque hit porterait l'IP du serveur
 * et le service ne la croit pas sans requête signée.
 *
 * @package Quiet_Metrics
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueue du tracker et attributs de sa balise.
 */
class Quiet_Metrics_Tracker {

	const HANDLE = 'quiet-metrics';

	/**
	 * Branche les hooks si le mode script est actif.
	 */
	public function __construct() {
		$settings = quiet_metrics_get_settings();
		if ( ! in_array( $settings['mode'], array( 'script', 'both' ), true ) ) {
			return;
		}

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_tracker' ) );
		add_filter( 'script_loader_tag', array( $this, 'add_tracker_attributes' ), 10, 3 );
	}

	/**
	 * Enqueue de la copie locale de qm.js (jamais pour les rôles exclus).
	 *
	 * @return void
	 */
	public function enqueue_tracker() {
		$settings = quiet_metrics_get_settings();
		if ( '' === $settings['site_key'] || quiet_metrics_user_is_excluded() ) {
			return;
		}
		wp_enqueue_script( self::HANDLE, QUIET_METRICS_PLUGIN_URL . 'assets/qm.js', array(), QUIET_METRICS_VERSION, true );
		// File d'attente : qm('evenement', {...}) reste appelable avant le chargement du script.
		wp_add_inline_script( self::HANDLE, 'window.qm=window.qm||function(){(window.qm.q=window.qm.q||[]).push(arguments)};', 'before' );
	}

	/**
	 * Ajoute defer + attributs data-* attendus par qm.js sur la balise script.
	 *
	 * @param string $tag    Balise script générée.
	 * @param string $handle Handle du script.
	 * @param string $src    URL du script.
	 * @return string
	 */
	public function add_tracker_attributes( $tag, $handle, $src ) {
		if ( self::HANDLE !== $handle ) {
			return $tag;
		}
		$settings   = quiet_metrics_get_settings();
		$attributes = sprintf(
			' defer data-site="%s" data-endpoint="%s"',
			esc_attr( $settings['site_key'] ),
			esc_attr( untrailingslashit( $settings['service_url'] ) . '/api/v1/collect' )
		);
		$paths = quiet_metrics_excluded_paths();
		if ( array() !== $paths ) {
			$attributes .= sprintf( ' data-exclude="%s"', esc_attr( implode( ',', $paths ) ) );
		}
		return str_replace( ' src=', $attributes . ' src=', $tag );
	}
}
