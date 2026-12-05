<?php
/**
 * Carte d'un parcours PégaseLab intégrable. Le lien « Voir au catalogue » n'apparaît que pour un parcours au
 * catalogue.
 *
 * Pour la personnaliser : copier ce fichier dans le thème, sous pegaselab/carte.php, et le modifier.
 *
 * Variables :
 * - $fiche : fiche du parcours au format v1 du portail (voir README.md) ;
 * - $carte : Pegaselab_Carte, avec $carte->mode (article, pleinecran, onglet, ou vide sans bouton « Jouer »),
 *   $carte->hauteur, $carte->url_jouer(), $carte->afficher('image'), $carte->libelles($liste, 'niveaux'),
 *   $carte->image($url), $carte->lien($url) et $carte->style().
 *
 * Les textes de la fiche viennent du portail : toujours les échapper (esc_html, esc_attr, esc_url).
 *
 * @var array<string, mixed> $fiche
 * @var Pegaselab_Carte $carte
 */

if (!defined('ABSPATH')) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- variables locales : le gabarit est inclus dans Pegaselab_Carte::inclure()

$nom = (string) ($fiche['nom'] ?? '');
$liens = is_array($fiche['liens'] ?? null) ? $fiche['liens'] : [];
$image = $carte->afficher('image') ? $carte->image($fiche['image'] ?? '') : '';
$niveaux = $carte->afficher('niveaux') ? $carte->libelles($fiche['niveaux'] ?? [], 'niveaux') : '';
$categories = $carte->afficher('categories') ? $carte->libelles($fiche['categories'] ?? [], 'categories') : '';
$auteur = $carte->afficher('auteur') ? (string) ($fiche['auteur'] ?? '') : '';
$description = $carte->afficher('description') ? wp_trim_words((string) ($fiche['description'] ?? ''), 70) : '';
$catalogue = $carte->afficher('catalogue') ? $carte->lien($liens['catalogue'] ?? '') : '';
$qrcode = $carte->afficher('qrcode') ? $carte->lien($liens['qrcode'] ?? '') : '';
$licence = $carte->afficher('licence') && is_array($fiche['licence'] ?? null) ? (string) ($fiche['licence']['libelle'] ?? '') : '';
$style = $carte->style();
?>
<div class="pegaselab-carte" data-pegaselab-carte<?php echo $style !== '' ? ' style="' . esc_attr($style) . '"' : ''; ?> lang="<?php echo esc_attr((string) ($fiche['langue'] ?? 'fr')); ?>">
	<div class="pegaselab-carte__principal">
		<?php if ($image !== '') : ?>
			<div class="pegaselab-carte__media"><img class="pegaselab-carte__image" src="<?php echo esc_url($image); ?>" alt="" loading="lazy" /></div>
		<?php endif; ?>
		<div class="pegaselab-carte__corps">
			<p class="pegaselab-carte__type"><?php echo esc_html((string) ($fiche['activite']['nom'] ?? '')); ?></p>
			<p class="pegaselab-carte__titre"><?php echo esc_html($nom); ?></p>
			<?php if ($niveaux !== '') : ?>
				<p class="pegaselab-carte__niveaux"><span class="pegaselab-carte__libelle"><?php esc_html_e('Levels:', 'pegaselab'); ?></span> <?php echo esc_html($niveaux); ?></p>
			<?php endif; ?>
			<?php if ($auteur !== '') : ?>
				<p class="pegaselab-carte__auteur"><span class="pegaselab-carte__libelle"><?php esc_html_e('Author:', 'pegaselab'); ?></span> <?php echo esc_html($auteur); ?></p>
			<?php endif; ?>
			<?php if ($description !== '') : ?>
				<p class="pegaselab-carte__description"><?php echo esc_html($description); ?></p>
			<?php endif; ?>
			<?php if ($categories !== '') : ?>
				<p class="pegaselab-carte__categories"><?php echo esc_html($categories); ?></p>
			<?php endif; ?>

			<div class="pegaselab-carte__actions">
				<?php if ($carte->mode !== '') : ?>
					<a class="pegaselab-bouton" href="<?php echo esc_url($carte->url_jouer()); ?>" target="_blank" rel="noopener"
						data-pegaselab-jouer="<?php echo esc_attr($carte->mode); ?>" data-pegaselab-hauteur="<?php echo esc_attr((string) $carte->hauteur); ?>"
						data-pegaselab-titre="<?php echo esc_attr($nom); ?>"
						data-pegaselab-fermer="<?php esc_attr_e('Close the game', 'pegaselab'); ?>"><?php echo esc_html($carte->libelle_jouer()); ?></a>
				<?php endif; ?>
				<?php if ($catalogue !== '') : ?>
					<a class="pegaselab-lien" href="<?php echo esc_url($catalogue); ?>" target="_blank" rel="noopener"><?php esc_html_e('See in the catalogue', 'pegaselab'); ?></a>
				<?php endif; ?>
			</div>

			<?php if ($qrcode !== '') : ?>
				<details class="pegaselab-carte__qrcode">
					<summary><?php esc_html_e('Open in the PégaseLab app', 'pegaselab'); ?></summary>
					<p><?php esc_html_e('Scan this QR code with the PégaseLab app to add the trail to your device.', 'pegaselab'); ?></p>
					<img src="<?php echo esc_url($qrcode); ?>" alt="<?php esc_attr_e('QR code of the trail for the PégaseLab app', 'pegaselab'); ?>" width="180" height="210" loading="lazy" />
				</details>
			<?php endif; ?>

			<p class="pegaselab-carte__pied">
				<?php if ($licence !== '') : ?>
					<span class="pegaselab-carte__licence"><?php echo esc_html($licence); ?></span>
				<?php endif; ?>
				<span class="pegaselab-carte__code"><?php esc_html_e('Code', 'pegaselab'); ?> <?php echo esc_html($carte->code); ?></span>
			</p>
		</div>
	</div>
	<?php if ($carte->mode === 'article' || $carte->mode === 'pleinecran') : ?>
		<div class="pegaselab-carte__jeu" data-pegaselab-zone hidden></div>
	<?php endif; ?>
</div>
