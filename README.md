# PégaseLab pour WordPress

Ce plugin affiche, dans un article ou une page WordPress, la carte d'un parcours [PégaseLab](https://pegaselab.org) :
un parcours publié au catalogue, ou un parcours dont l'auteur a choisi l'intégration web. Les visiteurs peuvent y jouer
sans quitter le site.

```
[pegase code="27xwn"]
```

- **Compatibilité :** WordPress 6.0 et suivants, PHP 7.4 et suivants.
- **Licence :** GPL-3.0-or-later.
- **Langues :** anglais et français.
- **Plugin SPIP équivalent :** [plugin_spip_pegaselab](https://github.com/PoongalOO/plugin_spip_pegaselab).

## Installation

1. Copier le dossier du plugin dans `wp-content/plugins/pegaselab/`, puis l'activer dans **Extensions**.
   Avec WP-CLI : `wp plugin activate pegaselab`.
2. Le régler si besoin dans **Réglages > PégaseLab**.

## Utilisation

### Le bloc « Parcours PégaseLab »

Dans l'éditeur de blocs, ajouter le bloc **Parcours PégaseLab** (catégorie « Contenus embarqués »).
- **Choisir un parcours :** le bloc cherche dans le catalogue, par nom, auteur, mot-clé ou code. Chaque résultat montre
  l'image, le type, l'auteur, les niveaux et la description du parcours. On peut aussi indiquer directement un code.
- **Aperçu :** une fois le parcours choisi, le bloc montre la carte telle qu'elle apparaîtra sur le site.
- **Réglages du bloc**, dans la barre latérale : afficher ou non le bouton « Jouer », où se joue le parcours et la
  hauteur du jeu.
- **Changer de parcours :** bouton de la barre d'outils du bloc.

### Le raccourci `[pegase]`

Il fonctionne partout où WordPress traite les raccourcis : éditeur classique, bloc « Code court », widgets…

| Raccourci | Effet |
| --- | --- |
| `[pegase code="27xwn"]` | Carte et bouton « Jouer », selon les réglages |
| `[pegase code="27xwn" jeu="non"]` | Carte seule, sans bouton « Jouer » |
| `[pegase code="27xwn" mode="article"]` | Le jeu s'ouvre dans l'article, sous la carte |
| `[pegase code="27xwn" mode="pleinecran"]` | Le jeu s'ouvre en plein écran |
| `[pegase code="27xwn" mode="onglet"]` | Le jeu s'ouvre dans un nouvel onglet |
| `[pegase code="27xwn" hauteur="700"]` | Hauteur de départ du jeu, en pixels (de 300 à 2000) |

Le code d'un parcours figure sur sa fiche dans le catalogue PégaseLab. Le bouton « Intégrer » de la fiche donne aussi le
raccourci à copier. Pour un parcours qui n'est pas au catalogue, son auteur trouve le raccourci dans l'onglet
**Diffusion** de l'éditeur, une fois la case **« Intégration web »** cochée ; la recherche du bloc, elle, ne montre que
les parcours du catalogue.

**Quels parcours peut-on intégrer ?** Un parcours en ligne, si son auteur l'a mis **au catalogue** ou a coché
**« Intégration web »** dans l'onglet Diffusion : jeu de piste, escape game, ExpressLab, visite guidée, et les parcours
des extensions qui le proposent (codes `ext-…`, comme Escape Place ou Diaporama). L'intégration est libre et gratuite.
Un parcours inconnu, hors ligne, ou dont l'auteur ne propose plus l'intégration n'est pas affiché :
- les visiteurs voient « Ce parcours n'est pas disponible pour l'instant » ;
- les personnes qui peuvent modifier les contenus voient aussi la raison.

## Personnaliser la carte

On peut personnaliser la carte à trois niveaux, du plus simple au plus complet.

### 1. La page de réglages

Dans **Réglages > PégaseLab**, on règle :
- l'adresse du portail ;
- le mode de jeu par défaut et la hauteur du jeu ;
- la couleur principale, la couleur du texte des boutons et l'arrondi des angles ;
- les éléments affichés : image, description, auteur, niveaux, disciplines, licence, QR code et lien vers le catalogue
  (seulement pour un parcours au catalogue).

### 2. Les variables CSS

Dans la feuille de style du thème, ou dans **Apparence > Personnaliser > CSS additionnel** :

```css
.pegaselab-carte {
	--pegaselab-accent: #c0392b;        /* couleur principale */
	--pegaselab-accent-texte: #ffffff;  /* texte des boutons */
	--pegaselab-fond: #fffaf0;
	--pegaselab-texte: #222;
	--pegaselab-discret: #666;
	--pegaselab-bordure: #e5d9c3;
	--pegaselab-arrondi: 4px;
	--pegaselab-ombre: none;
	--pegaselab-largeur-image: 180px;
}
```

Une couleur ou un arrondi changés dans la page de réglages sont posés sur la carte elle-même (attribut `style`), et
l'emportent sur ces variables. Tant qu'ils gardent leur valeur par défaut, ce sont les variables du thème qui
s'appliquent.

### 3. Le gabarit

Copier `templates/carte.php` du plugin dans le thème, sous `pegaselab/carte.php`, puis le modifier : WordPress utilisera
cette copie. Dans un thème enfant, la copie va dans le thème enfant.

Le gabarit reçoit deux variables :
- `$fiche` : la fiche du parcours, au format v1 du portail (tableau ci-dessous) ;
- `$carte` : un objet `Pegaselab_Carte`, avec :
  - `$carte->code` et `$carte->hauteur` ;
  - `$carte->mode` : `article`, `pleinecran`, `onglet`, ou vide sans bouton « Jouer » ;
  - `$carte->url_jouer()`, `$carte->libelle_jouer()` et `$carte->style()` ;
  - `$carte->afficher('image')` : vrai si l'élément est à afficher, d'après les réglages ;
  - `$carte->image($url)` : copie locale de l'image ;
  - `$carte->libelles($liste, 'niveaux')` (ou `'categories'`, `'classes'`) : libellés traduits ;
  - `$carte->lien($url)` : adresse sûre, ou chaîne vide.

Les textes de la fiche viennent du portail. Il faut toujours les échapper : `esc_html()`, `esc_attr()`, `esc_url()`.

**Contenu de la fiche (format v1)**

| Champ | Contenu |
| --- | --- |
| `code`, `nom`, `langue` | Code, nom et langue du parcours |
| `activite` | `{code, nom}` : jeu de piste, escape game… |
| `description`, `auteur` | Textes bruts, sans balises |
| `datePublication` | `AAAA-MM-JJ`, ou `null` |
| `image` | Adresse de l'image, ou `null` |
| `categories`, `niveaux`, `classes` | Listes de `{id, libelle}` |
| `motsCles` | Liste de mots-clés |
| `licence` | `{id, libelle, texte}`, ou `null` |
| `jouableEnIframe` | Toujours `true` pour l'instant |
| `liens` | `{jouer, catalogue, qrcode, lecteur}` |

**Jouer dans l'article.** Le script du plugin fait fonctionner tout lien qui porte
`data-pegaselab-jouer="article"` (ou `"pleinecran"`), à condition que la même carte (`[data-pegaselab-carte]`)
contienne une zone `[data-pegaselab-zone]`. Le script y crée l'iframe du jeu au clic, puis ajuste sa hauteur à celle
qu'envoie le jeu. Sans script, ce lien ouvre simplement le jeu dans un nouvel onglet.

## Vie privée et cache

- **La carte est construite par le serveur du site.** La fiche est lue sur le portail, puis gardée une heure en cache
  (transients). L'image est copiée dans `wp-content/uploads/pegaselab/`. Afficher la carte ne fait donc pas contacter
  le portail par les visiteurs.
- **Le portail n'est contacté par le visiteur que s'il lance le jeu :** l'iframe n'est créée qu'au clic sur « Jouer ».
  Le portail compte alors la partie à part, avec le domaine du site, jamais l'adresse de la page. Cela permet à
  l'auteur du parcours de voir sur quels sites son parcours est joué.
- **La recherche du bloc passe par le serveur du site** (route REST `pegaselab/v1/recherche`, réservée aux personnes qui
  peuvent modifier les contenus).
- **Si le portail ne répond pas,** la dernière fiche connue continue de servir.
- **Constantes à définir dans `wp-config.php`, si besoin :**
  - `PEGASELAB_PORTAIL` : portail par défaut ;
  - `PEGASELAB_CACHE` : durée de cache d'une fiche, en secondes (3600 par défaut) ;
  - `PEGASELAB_CACHE_ABSENT` : durée de cache d'un parcours absent, c'est-à-dire non intégrable (300 par défaut).
- **À la désinstallation,** le plugin supprime ses réglages, les fiches en cache et les copies des images. Les contenus
  gardent leurs raccourcis et leurs blocs, qui ne s'affichent plus.

## Pour les développeurs

- **Sans compilation :** le script du bloc (`blocks/carte/editor.js`) est écrit sans JSX ni outil de construction.
  Ses dépendances sont déclarées dans `blocks/carte/editor.asset.php`.
- **Traductions :** les chaînes sources sont en anglais (domaine `pegaselab`). Après un changement de chaîne :

  ```sh
  wp i18n make-pot . languages/pegaselab.pot --slug=pegaselab --domain=pegaselab --exclude=languages,outils
  python3 outils/traduction_fr.py      # remplit languages/pegaselab-fr_FR.po ; échoue s'il manque une traduction
  wp i18n make-mo languages
  wp i18n make-json languages          # traductions du script du bloc
  ```

- **Contrat du portail :** la fiche JSON, la recherche, la page de jeu `/integrer/{code}` et le message de hauteur
  `pegaselab:hauteur` sont décrits dans `docs/INTEGRATION-API.md`, dans le dépôt de PégaseLab.
