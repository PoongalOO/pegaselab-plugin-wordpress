<?php
/**
 * Réglages du plugin (Réglages > PégaseLab) : portail, mode de jeu et hauteur par défaut, apparence de la carte et
 * éléments affichés. Une seule option, pegaselab_reglages, tableau validé à l'enregistrement.
 */

if (!defined('ABSPATH')) {
	exit;
}

class Pegaselab_Reglages {

	const OPTION = 'pegaselab_reglages';
	const PAGE = 'pegaselab';

	/** Modes de jeu : dans l'article sous la carte, en plein écran, dans un nouvel onglet */
	const MODES = ['article', 'pleinecran', 'onglet'];

	/** Éléments de la carte qu'on peut masquer */
	const ELEMENTS = ['image', 'description', 'auteur', 'niveaux', 'categories', 'licence', 'qrcode', 'catalogue'];

	/**
	 * Réglages par défaut
	 *
	 * @return array<string, mixed>
	 */
	public static function defaut() {
		return [
			'portail' => PEGASELAB_PORTAIL,
			'mode' => 'article',
			'hauteur' => 600,
			'couleur' => '#0086a1',
			'couleur_texte' => '#ffffff',
			'arrondi' => 12,
			'elements' => self::ELEMENTS,
		];
	}

	/**
	 * Réglages enregistrés, complétés par les valeurs par défaut
	 *
	 * @return array<string, mixed>
	 */
	public static function tous() {
		$reglages = get_option(self::OPTION, []);

		return array_merge(self::defaut(), is_array($reglages) ? $reglages : []);
	}

	/**
	 * Un réglage
	 *
	 * @param string $cle
	 * @return mixed
	 */
	public static function valeur($cle) {
		$reglages = self::tous();

		return $reglages[$cle] ?? null;
	}

	/** Adresse du portail, sans barre finale */
	public static function portail() {
		$portail = untrailingslashit((string) self::valeur('portail'));

		return preg_match('~^https?://[^/?#]+$~i', $portail) ? $portail : PEGASELAB_PORTAIL;
	}

	/** Élément de la carte à afficher d'après les réglages */
	public static function afficher($element) {
		return in_array($element, (array) self::valeur('elements'), true);
	}

	public static function menu() {
		add_options_page(
			__('PégaseLab', 'pegaselab'),
			__('PégaseLab', 'pegaselab'),
			'manage_options',
			self::PAGE,
			[__CLASS__, 'page']
		);
	}

	/**
	 * @param array<string|int, string> $liens
	 * @return array<string|int, string>
	 */
	public static function lien_extensions($liens) {
		array_unshift($liens, '<a href="' . esc_url(admin_url('options-general.php?page=' . self::PAGE)) . '">' . esc_html__('Settings', 'pegaselab') . '</a>');

		return $liens;
	}

	public static function enregistrer() {
		register_setting(self::PAGE, self::OPTION, [
			'type' => 'array',
			'sanitize_callback' => [__CLASS__, 'valider'],
			'default' => self::defaut(),
		]);
	}

	/**
	 * Validation des réglages envoyés : une valeur invalide garde l'ancienne et affiche une erreur
	 *
	 * @param mixed $envoi
	 * @return array<string, mixed>
	 */
	public static function valider($envoi) {
		$anciens = self::tous();
		$envoi = is_array($envoi) ? wp_unslash($envoi) : [];
		$reglages = $anciens;

		$portail = untrailingslashit(trim((string) ($envoi['portail'] ?? '')));
		if ($portail === '') {
			$reglages['portail'] = PEGASELAB_PORTAIL;
		} elseif (preg_match('~^https?://[^/?#\s]+$~i', $portail)) {
			$reglages['portail'] = esc_url_raw($portail);
		} else {
			add_settings_error(self::OPTION, 'portail', __('Enter the portal address without a path, for example https://pegaselab.org.', 'pegaselab'));
		}

		$mode = (string) ($envoi['mode'] ?? '');
		$reglages['mode'] = in_array($mode, self::MODES, true) ? $mode : 'article';

		$hauteur = (int) ($envoi['hauteur'] ?? 0);
		if ($hauteur >= 300 && $hauteur <= 2000) {
			$reglages['hauteur'] = $hauteur;
		} else {
			add_settings_error(self::OPTION, 'hauteur', __('Enter a height between 300 and 2000 pixels.', 'pegaselab'));
		}

		foreach (['couleur', 'couleur_texte'] as $cle) {
			$couleur = sanitize_hex_color((string) ($envoi[$cle] ?? ''));
			if ($couleur) {
				$reglages[$cle] = strtolower($couleur);
			} else {
				add_settings_error(self::OPTION, $cle, __('Enter a colour in the #RRGGBB format.', 'pegaselab'));
			}
		}

		$arrondi = (string) ($envoi['arrondi'] ?? '');
		if (preg_match('/^\d{1,2}$/', $arrondi) && (int) $arrondi <= 40) {
			$reglages['arrondi'] = (int) $arrondi;
		} else {
			add_settings_error(self::OPTION, 'arrondi', __('Enter a number of pixels between 0 and 40.', 'pegaselab'));
		}

		$elements = isset($envoi['elements']) && is_array($envoi['elements']) ? array_map('strval', $envoi['elements']) : [];
		$reglages['elements'] = array_values(array_intersect(self::ELEMENTS, $elements));

		return $reglages;
	}

	/** Page Réglages > PégaseLab */
	public static function page() {
		if (!current_user_can('manage_options')) {
			return;
		}
		$r = self::tous();
		$nom = self::OPTION;
		$modes = [
			'article' => __('In the post, below the card', 'pegaselab'),
			'pleinecran' => __('Full screen', 'pegaselab'),
			'onglet' => __('In a new tab', 'pegaselab'),
		];
		$elements = [
			'image' => __('Image', 'pegaselab'),
			'description' => __('Description', 'pegaselab'),
			'auteur' => __('Author', 'pegaselab'),
			'niveaux' => __('Levels', 'pegaselab'),
			'categories' => __('Subjects', 'pegaselab'),
			'licence' => __('Licence', 'pegaselab'),
			'qrcode' => __('QR code to open the trail in the PégaseLab app', 'pegaselab'),
			'catalogue' => __('“See in the catalogue” link', 'pegaselab'),
		];
		?>
		<div class="wrap">
			<h1><?php esc_html_e('PégaseLab', 'pegaselab'); ?></h1>
			<p>
				<?php
				printf(
					/* translators: 1: shortcode example, 2: block name */
					esc_html__('In a post or a page, the shortcode %1$s or the %2$s block shows the card of a PégaseLab trail: a trail from the catalogue, or a trail whose author chose web embedding.', 'pegaselab'),
					'<code>[pegase code="27xwn"]</code>',
					'<strong>' . esc_html__('PégaseLab trail', 'pegaselab') . '</strong>'
				);
				?>
				<?php esc_html_e('Optional settings:', 'pegaselab'); ?>
				<code>jeu="non"</code>, <code>mode="article|pleinecran|onglet"</code>, <code>hauteur="600"</code>.
			</p>
			<form action="options.php" method="post">
				<?php settings_fields(self::PAGE); ?>

				<h2><?php esc_html_e('Portal', 'pegaselab'); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="pegaselab_portail"><?php esc_html_e('PégaseLab portal address', 'pegaselab'); ?></label></th>
						<td>
							<input type="url" class="regular-text" id="pegaselab_portail" name="<?php echo esc_attr($nom); ?>[portail]" value="<?php echo esc_attr($r['portail']); ?>" placeholder="https://pegaselab.org" />
							<p class="description"><?php esc_html_e('Leave empty for pegaselab.org.', 'pegaselab'); ?></p>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e('Game', 'pegaselab'); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e('Where the trail is played', 'pegaselab'); ?></th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><?php esc_html_e('Where the trail is played', 'pegaselab'); ?></legend>
								<?php foreach ($modes as $valeur => $libelle) : ?>
									<label><input type="radio" name="<?php echo esc_attr($nom); ?>[mode]" value="<?php echo esc_attr($valeur); ?>" <?php checked($r['mode'], $valeur); ?> /> <?php echo esc_html($libelle); ?></label><br />
								<?php endforeach; ?>
								<p class="description"><?php esc_html_e('By default; a post can choose otherwise with mode="…".', 'pegaselab'); ?></p>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="pegaselab_hauteur"><?php esc_html_e('Game height (pixels)', 'pegaselab'); ?></label></th>
						<td>
							<input type="number" class="small-text" id="pegaselab_hauteur" name="<?php echo esc_attr($nom); ?>[hauteur]" min="300" max="2000" step="10" value="<?php echo esc_attr($r['hauteur']); ?>" />
							<p class="description"><?php esc_html_e('Initial height of the game in the post. It then adjusts to the content of the game.', 'pegaselab'); ?></p>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e('Card appearance', 'pegaselab'); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="pegaselab_couleur"><?php esc_html_e('Main colour', 'pegaselab'); ?></label></th>
						<td><input type="color" id="pegaselab_couleur" name="<?php echo esc_attr($nom); ?>[couleur]" value="<?php echo esc_attr($r['couleur']); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="pegaselab_couleur_texte"><?php esc_html_e('Button text colour', 'pegaselab'); ?></label></th>
						<td><input type="color" id="pegaselab_couleur_texte" name="<?php echo esc_attr($nom); ?>[couleur_texte]" value="<?php echo esc_attr($r['couleur_texte']); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="pegaselab_arrondi"><?php esc_html_e('Corner radius (pixels)', 'pegaselab'); ?></label></th>
						<td><input type="number" class="small-text" id="pegaselab_arrondi" name="<?php echo esc_attr($nom); ?>[arrondi]" min="0" max="40" value="<?php echo esc_attr($r['arrondi']); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e('Displayed items', 'pegaselab'); ?></th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><?php esc_html_e('Displayed items', 'pegaselab'); ?></legend>
								<?php foreach ($elements as $valeur => $libelle) : ?>
									<label><input type="checkbox" name="<?php echo esc_attr($nom); ?>[elements][]" value="<?php echo esc_attr($valeur); ?>" <?php checked(in_array($valeur, (array) $r['elements'], true)); ?> /> <?php echo esc_html($libelle); ?></label><br />
								<?php endforeach; ?>
							</fieldset>
						</td>
					</tr>
				</table>

				<p class="description">
					<?php
					printf(
						/* translators: 1: CSS variable examples, 2: template path in the theme */
						esc_html__('To go further: redefine the CSS variables of the card (%1$s) in your theme, or copy the plugin template templates/carte.php to %2$s in your theme and edit it.', 'pegaselab'),
						'<code>--pegaselab-accent</code>, <code>--pegaselab-fond</code>…',
						'<code>pegaselab/carte.php</code>'
					);
					?>
				</p>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
