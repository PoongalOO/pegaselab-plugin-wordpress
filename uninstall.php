<?php
/**
 * Désinstallation du plugin PégaseLab : réglages, fiches en cache et copies des images.
 * Les contenus gardent leurs raccourcis [pegase] et leurs blocs, qui ne s'affichent plus.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
	exit;
}

/**
 * Supprime les données du plugin
 */
function pegaselab_desinstaller() {
	global $wpdb, $wp_filesystem;

	delete_option('pegaselab_reglages');

	// fiches en cache : transients pegaselab_fiche_<md5>, sans liste à parcourir
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- suppression ponctuelle à la désinstallation
	$wpdb->query($wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like('_transient_pegaselab_') . '%',
		$wpdb->esc_like('_transient_timeout_pegaselab_') . '%'
	));

	// copies des images
	$dossiers = wp_upload_dir(null, false);
	$dossier = trailingslashit($dossiers['basedir']) . 'pegaselab';
	if (is_dir($dossier)) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		if (WP_Filesystem() && $wp_filesystem) {
			$wp_filesystem->rmdir($dossier, true);
		}
	}
}

pegaselab_desinstaller();
