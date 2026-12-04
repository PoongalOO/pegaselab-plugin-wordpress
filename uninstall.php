<?php
/**
 * Désinstallation du plugin PégaseLab : réglages, fiches en cache et copies des images.
 * Les contenus gardent leurs raccourcis [pegase] et leurs blocs, qui ne s'affichent plus.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
	exit;
}

delete_option('pegaselab_reglages');

global $wpdb;
$wpdb->query($wpdb->prepare(
	"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
	$wpdb->esc_like('_transient_pegaselab_') . '%',
	$wpdb->esc_like('_transient_timeout_pegaselab_') . '%'
));

$dossiers = wp_upload_dir(null, false);
$dossier = trailingslashit($dossiers['basedir']) . 'pegaselab';
if (is_dir($dossier)) {
	foreach ((array) glob($dossier . '/*') as $fichier) {
		if (is_file($fichier)) {
			wp_delete_file($fichier);
		}
	}
	@rmdir($dossier);
}
