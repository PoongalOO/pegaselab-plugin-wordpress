<?php
/**
 * Carte d'un parcours : raccourci [pegase code="…"] et rendu du bloc « Parcours PégaseLab ».
 *
 * Le gabarit est templates/carte.php ; un thème le remplace en ajoutant son propre pegaselab/carte.php. Le gabarit
 * reçoit $fiche (fiche v1 du portail) et $carte (cette classe, pour les réglages et les libellés).
 */

if (!defined('ABSPATH')) {
	exit;
}

class Pegaselab_Carte {

	/** Paramètres de la carte : code, mode de jeu (vide si jeu="non"), hauteur du jeu */
	public $code;
	public $mode;
	public $hauteur;

	/**
	 * @param string $code
	 * @param string $mode
	 * @param int $hauteur
	 */
	private function __construct($code, $mode, $hauteur) {
		$this->code = $code;
		$this->mode = $mode;
		$this->hauteur = $hauteur;
	}

	/**
	 * Raccourci [pegase code="27xwn" jeu="non" mode="article|pleinecran|onglet" hauteur="700"]
	 *
	 * @param array<string, string>|string $attributs
	 * @return string
	 */
	public static function raccourci($attributs) {
		$attributs = shortcode_atts(['code' => '', 'jeu' => '', 'mode' => '', 'hauteur' => ''], is_array($attributs) ? $attributs : [], 'pegase');

		return self::rendre($attributs['code'], $attributs['jeu'], $attributs['mode'], $attributs['hauteur']);
	}

	/**
	 * Rendu du bloc pegaselab/carte
	 *
	 * @param array<string, mixed> $attributs
	 * @return string
	 */
	public static function bloc($attributs) {
		$html = self::rendre(
			$attributs['code'] ?? '',
			empty($attributs['jeu']) && isset($attributs['jeu']) ? 'non' : '',
			$attributs['mode'] ?? '',
			$attributs['hauteur'] ?? ''
		);

		return $html === '' ? '' : '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}

	/**
	 * Carte du parcours, ou message s'il n'est pas disponible : discret pour les visiteurs, détaillé pour les personnes
	 * qui peuvent modifier les contenus
	 *
	 * @param mixed $code
	 * @param mixed $jeu
	 * @param mixed $mode
	 * @param mixed $hauteur
	 * @return string
	 */
	public static function rendre($code, $jeu, $mode, $hauteur) {
		$code = trim((string) $code);
		if ($code === '' && !current_user_can('edit_posts')) {
			return '';
		}
		wp_enqueue_style('pegaselab');
		$fiche = Pegaselab_Portail::fiche($code);
		if (isset($fiche['erreur'])) {
			return self::indisponible($code, (string) $fiche['erreur']);
		}

		$carte = new self(Pegaselab_Portail::code($fiche['code'] ?? $code), self::mode($mode, $jeu), self::hauteur($hauteur));
		if ($carte->mode === 'article' || $carte->mode === 'pleinecran') {
			wp_enqueue_script('pegaselab');
		}

		$gabarit = locate_template('pegaselab/carte.php');
		if ($gabarit === '') {
			$gabarit = PEGASELAB_DOSSIER . 'templates/carte.php';
		}
		ob_start();
		self::inclure($gabarit, $fiche, $carte);

		return (string) ob_get_clean();
	}

	/**
	 * @param string $gabarit
	 * @param array<string, mixed> $fiche
	 * @param Pegaselab_Carte $carte
	 */
	private static function inclure($gabarit, $fiche, $carte) {
		include $gabarit;
	}

	/**
	 * Message « parcours indisponible »
	 *
	 * @param string $code
	 * @param string $erreur code, absent ou reseau
	 * @return string
	 */
	private static function indisponible($code, $erreur) {
		if (!current_user_can('edit_posts')) {
			return '<div class="pegaselab-indisponible">' . esc_html__('This trail is not available at the moment.', 'pegaselab') . '</div>';
		}
		$messages = [
			'code' => __('Invalid trail code: letters, digits, hyphen and underscore only, for example code="27xwn".', 'pegaselab'),
			'absent' => __('This trail cannot be embedded: unknown code, trail offline, or its author no longer allows embedding. An online trail can be embedded if it is in the PégaseLab catalogue, or if its author ticked “Intégration web” (web embedding) in the “Diffusion” tab.', 'pegaselab'),
			'reseau' => __('The PégaseLab portal is not responding at the moment. The card will appear as soon as it is reachable again.', 'pegaselab'),
		];

		/* translators: %s: trail code */
		$titre = sprintf(__('PégaseLab trail “%s” not displayed.', 'pegaselab'), $code);

		// pas de crochets dans les messages : WordPress 6.0 relit le contenu rendu comme des raccourcis
		return '<div class="pegaselab-indisponible pegaselab-indisponible--detail"><strong>' . esc_html($titre)
			. '</strong><br />' . esc_html($messages[$erreur] ?? $messages['reseau']) . '</div>';
	}

	/**
	 * Mode de jeu : celui du raccourci ou du bloc, sinon celui des réglages ; aucun avec jeu="non"
	 *
	 * @param mixed $mode
	 * @param mixed $jeu
	 * @return string article, pleinecran, onglet ou chaîne vide
	 */
	public static function mode($mode, $jeu = '') {
		if (in_array(strtolower((string) $jeu), ['non', 'no', '0', 'false'], true)) {
			return '';
		}
		if (in_array((string) $mode, Pegaselab_Reglages::MODES, true)) {
			return (string) $mode;
		}
		$defaut = (string) Pegaselab_Reglages::valeur('mode');

		return in_array($defaut, Pegaselab_Reglages::MODES, true) ? $defaut : 'article';
	}

	/**
	 * Hauteur de l'iframe du jeu, en pixels (300 à 2000) : celle du raccourci ou du bloc, sinon celle des réglages
	 *
	 * @param mixed $hauteur
	 * @return int
	 */
	public static function hauteur($hauteur) {
		$hauteur = (int) $hauteur ?: (int) Pegaselab_Reglages::valeur('hauteur');

		return max(300, min(2000, $hauteur ?: 600));
	}

	/** Adresse du jeu (iframe ou nouvel onglet), construite à partir du portail configuré */
	public function url_jouer() {
		return Pegaselab_Reglages::portail() . '/integrer/' . rawurlencode($this->code);
	}

	/** Élément de la carte à afficher d'après les réglages */
	public function afficher($element) {
		return Pegaselab_Reglages::afficher($element);
	}

	/** Libellé du bouton de jeu */
	public function libelle_jouer() {
		return $this->mode === 'onglet' ? __('Play (new tab)', 'pegaselab') : __('Play', 'pegaselab');
	}

	/**
	 * Variables CSS tirées des réglages, pour l'attribut style : seulement celles qui diffèrent des valeurs par défaut,
	 * pour que les variables CSS du thème s'appliquent tant qu'elles n'ont pas été changées
	 */
	public function style() {
		$defaut = Pegaselab_Reglages::defaut();
		$style = [];
		foreach (['couleur' => '--pegaselab-accent', 'couleur_texte' => '--pegaselab-accent-texte'] as $cle => $variable) {
			$couleur = strtolower((string) Pegaselab_Reglages::valeur($cle));
			if ($couleur !== $defaut[$cle] && preg_match('/^#[0-9a-f]{3}([0-9a-f]{3})?$/', $couleur)) {
				$style[] = $variable . ': ' . $couleur;
			}
		}
		$arrondi = (int) Pegaselab_Reglages::valeur('arrondi');
		if ($arrondi !== (int) $defaut['arrondi'] && $arrondi >= 0 && $arrondi <= 40) {
			$style[] = '--pegaselab-arrondi: ' . $arrondi . 'px';
		}

		return implode('; ', $style);
	}

	/**
	 * Libellés traduits d'une liste de la fiche (catégories, niveaux, classes), par leur identifiant ; à défaut, le
	 * libellé français de la fiche
	 *
	 * @param mixed $elements liste de {id, libelle}
	 * @param string $liste categories, niveaux ou classes
	 * @return string
	 */
	public static function libelles($elements, $liste) {
		if (!is_array($elements)) {
			return '';
		}
		$traductions = self::listes()[$liste] ?? [];
		$libelles = [];
		foreach ($elements as $element) {
			if (is_array($element)) {
				$libelles[] = $traductions[(int) ($element['id'] ?? 0)] ?? (string) ($element['libelle'] ?? '');
			}
		}

		return implode(', ', array_filter($libelles));
	}

	/** Lien http(s) sûr, chaîne vide sinon */
	public static function lien($url) {
		$url = (string) $url;

		return preg_match('#^https?://#i', $url) ? $url : '';
	}

	/** Copie locale de l'image du parcours, chaîne vide sans image */
	public function image($url) {
		return Pegaselab_Portail::image_locale($url);
	}

	/**
	 * Libellés des listes du catalogue, traduisibles (les identifiants sont ceux du portail)
	 *
	 * @return array<string, array<int, string>>
	 */
	public static function listes() {
		return [
			'categories' => [
				1 => __('French', 'pegaselab'),
				2 => __('Literature', 'pegaselab'),
				3 => __('Philosophy', 'pegaselab'),
				4 => __('Languages', 'pegaselab'),
				5 => __('Mathematics', 'pegaselab'),
				6 => __('Physics and chemistry', 'pegaselab'),
				7 => __('Life and Earth sciences', 'pegaselab'),
				8 => __('Technology', 'pegaselab'),
				9 => __('Computer science', 'pegaselab'),
				10 => __('History, geography and citizenship', 'pegaselab'),
				11 => __('Arts and culture', 'pegaselab'),
				12 => __('Information literacy', 'pegaselab'),
				13 => __('Economics and social sciences', 'pegaselab'),
				14 => __('Physical education', 'pegaselab'),
				15 => __('Vocational education', 'pegaselab'),
				16 => __('Media and information literacy', 'pegaselab'),
				17 => __('Sustainable development', 'pegaselab'),
				18 => _x('Other', 'subject', 'pegaselab'),
			],
			'niveaux' => [
				1 => __('Nursery school', 'pegaselab'),
				2 => __('Primary school', 'pegaselab'),
				3 => __('Lower secondary school', 'pegaselab'),
				4 => __('Upper secondary school', 'pegaselab'),
				5 => _x('Other', 'level', 'pegaselab'),
				6 => __('Higher education', 'pegaselab'),
			],
			'classes' => [
				1 => __('Nursery (3 years)', 'pegaselab'),
				2 => __('Nursery (4 years)', 'pegaselab'),
				3 => __('Reception', 'pegaselab'),
				4 => __('Year 2', 'pegaselab'),
				5 => __('Year 3', 'pegaselab'),
				6 => __('Year 4', 'pegaselab'),
				7 => __('Year 5', 'pegaselab'),
				8 => __('Year 6', 'pegaselab'),
				9 => __('Year 7', 'pegaselab'),
				10 => __('Year 8', 'pegaselab'),
				11 => __('Year 9', 'pegaselab'),
				12 => __('Year 10', 'pegaselab'),
				13 => __('Year 11', 'pegaselab'),
				14 => __('Year 12', 'pegaselab'),
				15 => __('Year 13', 'pegaselab'),
				16 => __('Post-secondary', 'pegaselab'),
				17 => _x('Other', 'class', 'pegaselab'),
			],
		];
	}
}
