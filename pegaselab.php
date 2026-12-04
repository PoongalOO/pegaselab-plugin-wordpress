<?php
/**
 * Plugin Name:       PégaseLab
 * Plugin URI:        https://github.com/PoongalOO/pegaselab-plugin-wordpress
 * Description:       Shows the card of a PégaseLab catalogue trail in your posts and pages, and lets visitors play it without leaving your site. Shortcode [pegase code="27xwn"] and a block for the block editor.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Poongaloo
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       pegaselab
 * Domain Path:       /languages
 *
 * Plugin PégaseLab pour WordPress (lot 3 de docs/PROPOSITION-INTEGRATION-SPIP.md du dépôt PégaseLab).
 *
 * La carte d'un parcours est construite par le site, à partir de la fiche JSON du portail
 * (GET <portail>/api/integration/v1/parcours/{code}, format v1 : docs/INTEGRATION-API.md du dépôt PégaseLab).
 * La fiche est gardée en cache (transients) et l'image copiée dans wp-content/uploads/pegaselab/ : les visiteurs ne
 * contactent le portail que pour jouer (iframe créée au clic).
 *
 * Code compatible PHP 7.4 à 8.4, WordPress 6.0 et suivants.
 */

if (!defined('ABSPATH')) {
	exit;
}

define('PEGASELAB_VERSION', '1.0.0');
define('PEGASELAB_FICHIER', __FILE__);
define('PEGASELAB_DOSSIER', plugin_dir_path(__FILE__));

/** Portail par défaut ; peut être défini dans wp-config.php */
if (!defined('PEGASELAB_PORTAIL')) {
	define('PEGASELAB_PORTAIL', 'https://pegaselab.org');
}

/** Durée de cache d'une fiche, en secondes */
if (!defined('PEGASELAB_CACHE')) {
	define('PEGASELAB_CACHE', HOUR_IN_SECONDS);
}

/** Durée de cache d'une réponse « parcours absent du catalogue », en secondes */
if (!defined('PEGASELAB_CACHE_ABSENT')) {
	define('PEGASELAB_CACHE_ABSENT', 5 * MINUTE_IN_SECONDS);
}

require_once PEGASELAB_DOSSIER . 'includes/class-pegaselab-reglages.php';
require_once PEGASELAB_DOSSIER . 'includes/class-pegaselab-portail.php';
require_once PEGASELAB_DOSSIER . 'includes/class-pegaselab-carte.php';
require_once PEGASELAB_DOSSIER . 'includes/class-pegaselab-editeur.php';

add_action('init', 'pegaselab_init');
add_action('admin_menu', ['Pegaselab_Reglages', 'menu']);
add_action('admin_init', ['Pegaselab_Reglages', 'enregistrer']);
add_action('rest_api_init', ['Pegaselab_Editeur', 'routes']);
add_filter('plugin_action_links_' . plugin_basename(__FILE__), ['Pegaselab_Reglages', 'lien_extensions']);

/**
 * Traductions, feuille de style et scripts de la carte, raccourci [pegase] et bloc
 */
function pegaselab_init() {
	// traduction française livrée avec le plugin (languages/), utile tant que translate.wordpress.org ne la fournit pas
	load_plugin_textdomain('pegaselab', false, dirname(plugin_basename(PEGASELAB_FICHIER)) . '/languages'); // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound

	wp_register_style('pegaselab', plugins_url('assets/css/pegaselab.css', PEGASELAB_FICHIER), [], PEGASELAB_VERSION);
	wp_register_script('pegaselab', plugins_url('assets/js/pegaselab.js', PEGASELAB_FICHIER), [], PEGASELAB_VERSION, true);

	add_shortcode('pegase', ['Pegaselab_Carte', 'raccourci']);
	Pegaselab_Editeur::bloc();
}
