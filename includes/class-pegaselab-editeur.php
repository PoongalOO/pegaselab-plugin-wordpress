<?php
/**
 * Éditeur de blocs : bloc « Parcours PégaseLab » (blocks/carte), avec une recherche dans le catalogue qui passe par le
 * serveur du site (route REST pegaselab/v1/recherche, réservée aux personnes qui peuvent modifier les contenus).
 */

if (!defined('ABSPATH')) {
	exit;
}

class Pegaselab_Editeur {

	/** Poignée du script de l'éditeur, nommée par WordPress d'après block.json */
	const SCRIPT = 'pegaselab-carte-editor-script';

	public static function bloc() {
		register_block_type(PEGASELAB_DOSSIER . 'blocks/carte', [
			'render_callback' => ['Pegaselab_Carte', 'bloc'],
		]);
		// traductions du script, livrées avec le plugin (languages/pegaselab-<locale>-<poignée>.json)
		wp_set_script_translations(self::SCRIPT, 'pegaselab', PEGASELAB_DOSSIER . 'languages');
	}

	public static function routes() {
		register_rest_route('pegaselab/v1', '/recherche', [
			'methods' => WP_REST_Server::READABLE,
			'callback' => [__CLASS__, 'rechercher'],
			'permission_callback' => function () {
				return current_user_can('edit_posts');
			},
			'args' => [
				'q' => ['type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field'],
				'page' => ['type' => 'integer', 'default' => 1, 'minimum' => 1],
			],
		]);
	}

	/**
	 * Résultats de recherche réduits à ce qu'affiche le bloc
	 *
	 * @param WP_REST_Request $requete
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rechercher($requete) {
		$resultat = Pegaselab_Portail::rechercher((string) $requete['q'], (int) $requete['page']);
		if (isset($resultat['erreur'])) {
			return new WP_Error('pegaselab_reseau', __('The PégaseLab catalogue is not responding at the moment. Please try again later.', 'pegaselab'), ['status' => 502]);
		}

		$parcours = [];
		foreach ($resultat['parcours'] as $fiche) {
			$code = Pegaselab_Portail::code($fiche['code'] ?? '');
			if ($code === '') {
				continue;
			}
			$parcours[] = [
				'code' => $code,
				'raccourci' => '[pegase code="' . $code . '"]',
				'nom' => (string) ($fiche['nom'] ?? ''),
				'type' => (string) ($fiche['activite']['nom'] ?? ''),
				'auteur' => (string) ($fiche['auteur'] ?? ''),
				'niveaux' => Pegaselab_Carte::libelles($fiche['niveaux'] ?? [], 'niveaux'),
				'description' => wp_trim_words((string) ($fiche['description'] ?? ''), 35),
				'image' => Pegaselab_Carte::lien($fiche['image'] ?? ''),
				'catalogue' => Pegaselab_Carte::lien($fiche['liens']['catalogue'] ?? ''),
			];
		}

		return rest_ensure_response([
			'total' => $resultat['total'],
			'page' => $resultat['page'],
			'parPage' => $resultat['parPage'],
			'parcours' => $parcours,
		]);
	}
}
