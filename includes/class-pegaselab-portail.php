<?php
/**
 * Échanges avec le portail PégaseLab (contrat v1, docs/INTEGRATION-API.md du dépôt PégaseLab) :
 * - fiche d'un parcours, gardée en cache (transient) ; si le portail ne répond pas, la dernière fiche connue sert ;
 * - recherche dans le catalogue, pour le bloc de l'éditeur ;
 * - copie locale de l'image d'un parcours (wp-content/uploads/pegaselab/), pour que les visiteurs ne contactent pas le
 *   portail en affichant la carte.
 */

if (!defined('ABSPATH')) {
	exit;
}

class Pegaselab_Portail {

	/** Une fiche connue reste disponible ce temps-là quand le portail ne répond pas */
	const CONSERVATION = 30 * DAY_IN_SECONDS;

	/** Taille maximale d'une réponse ou d'une image, en octets */
	const TAILLE_MAX = 2000000;

	/** Fiches déjà lues pendant la requête */
	private static $memo = [];

	/**
	 * Code de parcours valide (lettres, chiffres, tiret et souligné), chaîne vide sinon
	 *
	 * @param mixed $code
	 * @return string
	 */
	public static function code($code) {
		$code = trim((string) $code);

		return preg_match('/^[0-9A-Za-z_-]{1,40}$/', $code) ? $code : '';
	}

	/**
	 * Fiche d'un parcours du catalogue (format v1), ou ['erreur' => 'code'|'absent'|'reseau']
	 *
	 * @param mixed $code
	 * @return array<string, mixed>
	 */
	public static function fiche($code) {
		$code = self::code($code);
		if ($code === '') {
			return ['erreur' => 'code'];
		}
		$portail = Pegaselab_Reglages::portail();
		$cle = 'pegaselab_fiche_' . md5($portail . '|' . $code);
		if (isset(self::$memo[$cle])) {
			return self::$memo[$cle];
		}

		$copie = get_transient($cle);
		if (is_array($copie) && isset($copie['fiche'], $copie['lu']) && is_array($copie['fiche'])) {
			$delai = isset($copie['fiche']['erreur']) ? PEGASELAB_CACHE_ABSENT : PEGASELAB_CACHE;
			if (time() - (int) $copie['lu'] < $delai) {
				return self::$memo[$cle] = $copie['fiche'];
			}
		} else {
			$copie = null;
		}

		$reponse = self::lire($portail . '/api/integration/v1/parcours/' . rawurlencode($code));
		$statut = (int) wp_remote_retrieve_response_code($reponse);

		if ($statut === 200) {
			$fiche = json_decode((string) wp_remote_retrieve_body($reponse), true);
			if (is_array($fiche) && (int) ($fiche['version'] ?? 0) === 1 && ($fiche['code'] ?? '') !== '') {
				set_transient($cle, ['fiche' => $fiche, 'lu' => time()], self::CONSERVATION);

				return self::$memo[$cle] = $fiche;
			}
		}
		if ($statut === 404) {
			$absent = ['erreur' => 'absent'];
			set_transient($cle, ['fiche' => $absent, 'lu' => time()], PEGASELAB_CACHE_ABSENT);

			return self::$memo[$cle] = $absent;
		}

		// portail injoignable : la dernière fiche connue plutôt qu'une carte vide
		if ($copie !== null && !isset($copie['fiche']['erreur'])) {
			return self::$memo[$cle] = $copie['fiche'];
		}

		return self::$memo[$cle] = ['erreur' => 'reseau'];
	}

	/**
	 * Recherche dans le catalogue (GET <portail>/api/integration/v1/parcours?q=…). Pas de cache : seuls les rédacteurs
	 * s'en servent, et le portail garde la réponse cinq minutes.
	 *
	 * @param string $q
	 * @param int $page
	 * @return array<string, mixed>
	 */
	public static function rechercher($q, $page = 1) {
		$requete = http_build_query([
			'q' => mb_substr(trim((string) $q), 0, 200),
			'page' => max(1, (int) $page),
			'parPage' => 10,
		]);
		$reponse = self::lire(Pegaselab_Reglages::portail() . '/api/integration/v1/parcours?' . $requete);
		$resultat = (int) wp_remote_retrieve_response_code($reponse) === 200 ? json_decode((string) wp_remote_retrieve_body($reponse), true) : null;
		if (!is_array($resultat) || (int) ($resultat['version'] ?? 0) !== 1 || !is_array($resultat['parcours'] ?? null)) {
			return ['erreur' => 'reseau'];
		}

		return [
			'total' => (int) ($resultat['total'] ?? 0),
			'page' => (int) ($resultat['page'] ?? 1),
			'parPage' => (int) ($resultat['parPage'] ?? 10),
			'parcours' => array_values(array_filter($resultat['parcours'], 'is_array')),
		];
	}

	/**
	 * Copie locale de l'image d'un parcours, servie par le site : adresse de la copie, chaîne vide si l'image ne vient pas
	 * du portail configuré ou ne peut pas être copiée
	 *
	 * @param mixed $url
	 * @return string
	 */
	public static function image_locale($url) {
		$url = (string) $url;
		$extension = strtolower(pathinfo((string) wp_parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
		$extensions = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp'];
		if (!isset($extensions[$extension]) || strpos($url, Pegaselab_Reglages::portail() . '/') !== 0) {
			return '';
		}
		$dossiers = wp_upload_dir(null, false);
		if (!empty($dossiers['error'])) {
			return '';
		}
		$nom = md5($url) . '.' . $extension;
		$dossier = trailingslashit($dossiers['basedir']) . 'pegaselab';
		$fichier = $dossier . '/' . $nom;
		$adresse = trailingslashit($dossiers['baseurl']) . 'pegaselab/' . $nom;
		if (file_exists($fichier)) {
			return $adresse;
		}

		$reponse = self::lire($url);
		$contenu = (int) wp_remote_retrieve_response_code($reponse) === 200 ? (string) wp_remote_retrieve_body($reponse) : '';
		$infos = $contenu !== '' ? @getimagesizefromstring($contenu) : false;
		if (!$infos || ($infos['mime'] ?? '') !== $extensions[$extension] || !wp_mkdir_p($dossier)) {
			return '';
		}
		// écriture dans un fichier temporaire puis renommage : jamais d'image à moitié écrite
		$temporaire = $fichier . '.' . wp_generate_password(8, false) . '.tmp';
		if (file_put_contents($temporaire, $contenu) === false || !rename($temporaire, $fichier)) {
			wp_delete_file($temporaire);

			return '';
		}

		return $adresse;
	}

	/**
	 * Requête GET vers le portail configuré
	 *
	 * @param string $url
	 * @return array<string, mixed>|WP_Error
	 */
	private static function lire($url) {
		return wp_remote_get($url, [
			'timeout' => 10,
			'redirection' => 2,
			'limit_response_size' => self::TAILLE_MAX,
			'headers' => ['Accept' => 'application/json, image/*'],
			'user-agent' => 'PegaseLab-WordPress/' . PEGASELAB_VERSION . '; ' . home_url('/'),
		]);
	}
}
