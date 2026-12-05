#!/usr/bin/env python3
"""
Traduction française du plugin : remplit languages/pegaselab-fr_FR.po à partir de languages/pegaselab.pot.

Usage (voir README.md, « Traductions ») :
    python3 outils/traduction_fr.py
puis compiler avec WP-CLI : wp i18n make-mo languages ; wp i18n make-json languages --no-purge

Une chaîne du modèle sans traduction ici fait échouer le script : rien n'est oublié en silence.
"""
import re
import sys
from pathlib import Path

RACINE = Path(__file__).resolve().parent.parent

# (contexte, chaîne anglaise) -> traduction ; pour un pluriel, la chaîne anglaise du singulier et un tuple
FR = {
    ('', 'PégaseLab'): 'PégaseLab',
    ('', 'https://github.com/PoongalOO/pegaselab-plugin-wordpress'): 'https://github.com/PoongalOO/pegaselab-plugin-wordpress',
    ('', 'Shows the card of a PégaseLab trail in your posts and pages, and lets visitors play it without leaving your site. Shortcode [pegase code="27xwn"] and a block for the block editor.'):
        'Affiche dans vos articles et vos pages la carte d’un parcours PégaseLab, et permet à vos visiteurs d’y jouer sans quitter votre site. Raccourci [pegase code="27xwn"] et bloc pour l’éditeur de blocs.',
    ('', 'Poongaloo'): 'Poongaloo',
    ('block title', 'PégaseLab trail'): 'Parcours PégaseLab',
    ('block description', 'Card of a PégaseLab trail, that visitors can play without leaving the page.'):
        'Carte d’un parcours PégaseLab, auquel les visiteurs peuvent jouer sans quitter la page.',
    ('block keyword', 'pegaselab'): 'pegaselab',
    ('block keyword', 'trail'): 'parcours',
    ('block keyword', 'escape game'): 'escape game',
    # réglages
    ('', 'Settings'): 'Réglages',
    ('', 'Enter the portal address without a path, for example https://pegaselab.org.'): 'Indiquez l’adresse du portail, sans chemin : par exemple https://pegaselab.org.',
    ('', 'Enter a height between 300 and 2000 pixels.'): 'Indiquez une hauteur entre 300 et 2000 pixels.',
    ('', 'Enter a colour in the #RRGGBB format.'): 'Indiquez une couleur au format #RRGGBB.',
    ('', 'Enter a number of pixels between 0 and 40.'): 'Indiquez un nombre de pixels entre 0 et 40.',
    ('', 'In the post, below the card'): 'Dans l’article, sous la carte',
    ('', 'Full screen'): 'En plein écran',
    ('', 'In a new tab'): 'Dans un nouvel onglet',
    ('', 'Image'): 'Image',
    ('', 'Description'): 'Description',
    ('', 'Author'): 'Auteur',
    ('', 'Levels'): 'Niveaux',
    ('', 'Subjects'): 'Disciplines',
    ('', 'Licence'): 'Licence',
    ('', 'QR code to open the trail in the PégaseLab app'): 'QR code pour ouvrir le parcours dans l’application PégaseLab',
    ('', '“See in the catalogue” link'): 'Lien « Voir au catalogue »',
    ('', 'In a post or a page, the shortcode %1$s or the %2$s block shows the card of a PégaseLab trail: a trail from the catalogue, or a trail whose author chose web embedding.'):
        'Dans un article ou une page, le raccourci %1$s ou le bloc %2$s affiche la carte d’un parcours PégaseLab : un parcours du catalogue, ou un parcours dont l’auteur a choisi l’intégration web.',
    ('', 'PégaseLab trail'): 'Parcours PégaseLab',
    ('', 'Optional settings:'): 'Paramètres facultatifs :',
    ('', 'Portal'): 'Portail',
    ('', 'PégaseLab portal address'): 'Adresse du portail PégaseLab',
    ('', 'Leave empty for pegaselab.org.'): 'Laisser vide pour pegaselab.org.',
    ('', 'Game'): 'Jeu',
    ('', 'Where the trail is played'): 'Où se joue le parcours',
    ('', 'By default; a post can choose otherwise with mode="…".'): 'Par défaut ; un article peut choisir autrement avec mode="…".',
    ('', 'Game height (pixels)'): 'Hauteur du jeu (pixels)',
    ('', 'Initial height of the game in the post. It then adjusts to the content of the game.'): 'Hauteur de départ du jeu dans l’article. Elle s’ajuste ensuite au contenu du jeu.',
    ('', 'Card appearance'): 'Apparence de la carte',
    ('', 'Main colour'): 'Couleur principale',
    ('', 'Button text colour'): 'Couleur du texte des boutons',
    ('', 'Corner radius (pixels)'): 'Arrondi des angles (pixels)',
    ('', 'Displayed items'): 'Éléments affichés',
    ('', 'To go further: redefine the CSS variables of the card (%1$s) in your theme, or copy the plugin template templates/carte.php to %2$s in your theme and edit it.'):
        'Pour aller plus loin : redéfinir les variables CSS de la carte (%1$s) dans le thème, ou copier le gabarit templates/carte.php du plugin dans %2$s du thème pour le modifier.',
    # carte
    ('', 'This trail is not available at the moment.'): 'Ce parcours n’est pas disponible pour l’instant.',
    ('', 'Invalid trail code: letters, digits, hyphen and underscore only, for example code="27xwn".'):
        'Code de parcours invalide : lettres, chiffres, tiret et souligné seulement, par exemple code="27xwn".',
    ('', 'This trail cannot be embedded: unknown code, trail offline, or its author no longer allows embedding. An online trail can be embedded if it is in the PégaseLab catalogue, or if its author ticked “Intégration web” (web embedding) in the “Diffusion” tab.'):
        'Ce parcours ne peut pas être intégré : code inconnu, parcours hors ligne, ou son auteur ne propose plus de l’intégrer. Un parcours en ligne est intégrable s’il est au catalogue PégaseLab, ou si son auteur a coché « Intégration web » dans l’onglet Diffusion.',
    ('', 'The PégaseLab portal is not responding at the moment. The card will appear as soon as it is reachable again.'):
        'Le portail PégaseLab ne répond pas pour l’instant. La carte apparaîtra dès qu’il sera de nouveau joignable.',
    ('', 'PégaseLab trail “%s” not displayed.'): 'Parcours PégaseLab « %s » non affiché.',
    ('', 'Play (new tab)'): 'Jouer (nouvel onglet)',
    ('', 'Play'): 'Jouer',
    ('', 'Levels:'): 'Niveaux :',
    ('', 'Author:'): 'Auteur :',
    ('', 'Close the game'): 'Fermer le jeu',
    ('', 'See in the catalogue'): 'Voir au catalogue',
    ('', 'Open in the PégaseLab app'): 'Ouvrir dans l’application PégaseLab',
    ('', 'Scan this QR code with the PégaseLab app to add the trail to your device.'): 'Scannez ce QR code avec l’application PégaseLab pour ajouter le parcours sur votre appareil.',
    ('', 'QR code of the trail for the PégaseLab app'): 'QR code du parcours pour l’application PégaseLab',
    ('', 'Code'): 'Code',
    # listes du catalogue : libellés du portail
    ('', 'French'): 'Français',
    ('', 'Literature'): 'Littérature',
    ('', 'Philosophy'): 'Philosophie',
    ('', 'Languages'): 'Langues',
    ('', 'Mathematics'): 'Mathématiques',
    ('', 'Physics and chemistry'): 'Physique-chimie',
    ('', 'Life and Earth sciences'): 'Sciences de la Vie et de la Terre',
    ('', 'Technology'): 'Technologie',
    ('', 'Computer science'): 'Informatique',
    ('', 'History, geography and citizenship'): 'Histoire-géographie et citoyenneté',
    ('', 'Arts and culture'): 'Arts et culture',
    ('', 'Information literacy'): 'Documentation',
    ('', 'Economics and social sciences'): 'Sciences économiques et sociales',
    ('', 'Physical education'): 'Activités physiques et sportives',
    ('', 'Vocational education'): 'Enseignement professionnel',
    ('', 'Media and information literacy'): 'Éducation aux médias et à l’information',
    ('', 'Sustainable development'): 'Éducation au développement durable',
    ('subject', 'Other'): 'Autre',
    ('', 'Nursery school'): 'Maternelle',
    ('', 'Primary school'): 'Élémentaire',
    ('', 'Lower secondary school'): 'Collège',
    ('', 'Upper secondary school'): 'Lycée',
    ('level', 'Other'): 'Autre',
    ('', 'Higher education'): 'Enseignement supérieur',
    ('', 'Nursery (3 years)'): 'PS',
    ('', 'Nursery (4 years)'): 'MS',
    ('', 'Reception'): 'GS',
    ('', 'Year 2'): 'CP',
    ('', 'Year 3'): 'CE1',
    ('', 'Year 4'): 'CE2',
    ('', 'Year 5'): 'CM1',
    ('', 'Year 6'): 'CM2',
    ('', 'Year 7'): '6e',
    ('', 'Year 8'): '5e',
    ('', 'Year 9'): '4e',
    ('', 'Year 10'): '3e',
    ('', 'Year 11'): '2de',
    ('', 'Year 12'): '1re',
    ('', 'Year 13'): 'Terminale',
    ('', 'Post-secondary'): 'Post-bac',
    ('class', 'Other'): 'Autre',
    # recherche et bloc
    ('', 'The PégaseLab catalogue is not responding at the moment. Please try again later.'): 'Le catalogue PégaseLab ne répond pas pour l’instant. Réessayez dans un moment.',
    ('', 'Author: %s'): 'Auteur : %s',
    ('', 'Levels: %s'): 'Niveaux : %s',
    ('', 'Choose'): 'Choisir',
    ('', 'No trail in the catalogue matches this search.'): 'Aucun parcours du catalogue ne correspond à cette recherche.',
    ('', '%d trail found'): ('%d parcours trouvé', '%d parcours trouvés'),
    ('', 'Search the PégaseLab catalogue, or enter the code of a trail. A trail outside the catalogue can be embedded if its author chose web embedding: ask the author for its code.'):
        'Cherchez dans le catalogue PégaseLab, ou indiquez le code d’un parcours. Un parcours hors catalogue est intégrable si son auteur a choisi l’intégration web : demandez-lui son code.',
    ('', 'Search the catalogue'): 'Chercher dans le catalogue',
    ('', 'Name, author, keyword or code of the trail'): 'Nom, auteur, mot-clé ou code du parcours',
    ('', 'Search'): 'Chercher',
    ('', 'Or enter the code of the trail'): 'Ou indiquez le code du parcours',
    ('', 'Use this code'): 'Utiliser ce code',
    ('', 'More trails'): 'Plus de parcours',
    ('', 'Cancel'): 'Annuler',
    ('', 'Change trail'): 'Changer de parcours',
    ('', 'Trail'): 'Parcours',
    ('', 'Trail code'): 'Code du parcours',
    ('', 'Show the “Play” button'): 'Afficher le bouton « Jouer »',
    ('', 'Default (settings)'): 'Par défaut (réglages)',
    ('', '0: default height (settings).'): '0 : hauteur par défaut (réglages).',
}


def echapper(texte):
    return texte.replace('\\', '\\\\').replace('"', '\\"')


def lire_chaine(lignes, i):
    """Chaîne PO sur une ou plusieurs lignes, à partir de la ligne i ; renvoie (texte, ligne suivante)"""
    texte = re.match(r'^\w+(?:\[\d\])? "(.*)"$', lignes[i]).group(1)
    i += 1
    while i < len(lignes) and lignes[i].startswith('"'):
        texte += lignes[i][1:-1]
        i += 1
    return bytes(texte, 'utf-8').decode('unicode_escape').encode('latin-1').decode('utf-8') if '\\' in texte else texte, i


def main():
    lignes = (RACINE / 'languages/pegaselab.pot').read_text(encoding='utf-8').split('\n')
    sortie, manquantes, i, contexte = [], [], 0, ''
    while i < len(lignes):
        ligne = lignes[i]
        if ligne.startswith('msgctxt '):
            contexte, i = lire_chaine(lignes, i)
            sortie.append('msgctxt "' + echapper(contexte) + '"')
            continue
        if ligne.startswith('msgid ') and not ligne.startswith('msgid_plural'):
            msgid, i = lire_chaine(lignes, i)
            sortie.append('msgid "' + echapper(msgid) + '"')
            pluriel = None
            if i < len(lignes) and lignes[i].startswith('msgid_plural '):
                pluriel, i = lire_chaine(lignes, i)
                sortie.append('msgid_plural "' + echapper(pluriel) + '"')
            while i < len(lignes) and lignes[i].startswith('msgstr'):
                i += 1
                while i < len(lignes) and lignes[i].startswith('"'):
                    i += 1
            if msgid == '':
                entete = ['Project-Id-Version: PégaseLab', 'Language: fr_FR', 'MIME-Version: 1.0',
                          'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: 8bit',
                          'Plural-Forms: nplurals=2; plural=(n > 1);', 'X-Domain: pegaselab']
                sortie.append('msgstr ""')
                sortie.extend('"' + echapper(e) + '\\n"' for e in entete)
            else:
                traduction = FR.get((contexte, msgid))
                if traduction is None:
                    manquantes.append((contexte, msgid))
                    traduction = ''
                if pluriel is not None:
                    singulier, plur = traduction if isinstance(traduction, tuple) else (traduction, traduction)
                    sortie.append('msgstr[0] "' + echapper(singulier) + '"')
                    sortie.append('msgstr[1] "' + echapper(plur) + '"')
                else:
                    sortie.append('msgstr "' + echapper(traduction) + '"')
            contexte = ''
            continue
        sortie.append(ligne)
        i += 1
    if manquantes:
        for c, m in manquantes:
            print('Traduction manquante :', repr(c), repr(m), file=sys.stderr)
        sys.exit(1)
    (RACINE / 'languages/pegaselab-fr_FR.po').write_text('\n'.join(sortie), encoding='utf-8')
    print('languages/pegaselab-fr_FR.po écrit')


main()
