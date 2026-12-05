/**
 * Bloc « Parcours PégaseLab » de l'éditeur de blocs.
 *
 * Écrit sans compilation (wp.element.createElement) pour ne demander aucun outil de construction.
 * - Sans parcours : recherche dans le catalogue (route REST pegaselab/v1/recherche, par le serveur du site), ou code
 *   saisi directement.
 * - Avec un parcours : aperçu de la carte rendue par le serveur (le même rendu que sur le site), réglages du jeu dans
 *   la barre latérale, et bouton « Changer de parcours » dans la barre d'outils.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var useRef = wp.element.useRef;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var _n = wp.i18n._n;
	var be = wp.blockEditor;
	var c = wp.components;
	var ServerSideRender = wp.serverSideRender;
	var apiFetch = wp.apiFetch;
	var addQueryArgs = wp.url.addQueryArgs;

	var CODE = /^[0-9A-Za-z_-]{1,40}$/;

	var icone = el(
		'svg',
		{ xmlns: 'http://www.w3.org/2000/svg', viewBox: '196 208 604 604', width: 24, height: 24 },
		el( 'path', { d: 'M206 274 L207 277 L220 290 L220 291 L221 291 L230 300 L241 313 L261 333 L261 334 L265 337 L656 337 L657 338 L660 338 L664 340 L670 341 L672 343 L675 343 L687 350 L696 358 L707 373 L708 377 L711 382 L711 385 L714 390 L714 396 L715 397 L716 407 L717 408 L717 419 L716 420 L716 426 L715 427 L714 436 L713 439 L711 441 L710 447 L708 449 L708 451 L704 457 L704 459 L698 467 L687 477 L684 478 L678 483 L670 487 L668 487 L663 490 L657 490 L656 491 L644 492 L643 493 L557 493 L556 492 L553 492 L552 493 L501 493 L500 492 L489 493 L486 492 L485 493 L460 493 L459 494 L459 745 L460 746 L464 745 L468 741 L472 739 L475 736 L478 735 L483 730 L486 729 L497 720 L501 718 L506 713 L523 702 L529 697 L531 693 L531 688 L530 687 L530 683 L531 682 L531 560 L534 557 L537 557 L538 558 L544 558 L545 557 L550 557 L551 558 L646 558 L647 557 L660 557 L661 556 L673 555 L681 552 L689 551 L692 549 L702 546 L721 536 L738 523 L747 514 L748 514 L750 511 L751 511 L763 495 L767 487 L771 482 L773 476 L776 471 L776 469 L778 467 L782 455 L782 452 L783 451 L783 448 L786 439 L787 420 L788 419 L788 412 L787 411 L787 396 L786 395 L785 382 L783 378 L782 371 L779 362 L777 359 L777 357 L773 350 L772 346 L770 344 L770 342 L767 339 L767 337 L764 334 L763 331 L754 319 L753 319 L751 316 L738 304 L729 297 L721 293 L719 291 L698 281 L695 281 L690 278 L686 278 L685 277 L677 276 L676 275 L670 275 L669 274 L654 273 L653 272 L209 272 Z', fill: '#0086a1' } ),
		el( 'path', { d: 'M309 382 L309 384 L310 384 L328 403 L328 404 L340 416 L340 417 L346 422 L346 423 L358 435 L358 436 L366 444 L367 444 L368 446 L372 448 L597 448 L598 447 L601 447 L602 448 L605 448 L606 447 L629 447 L630 448 L641 448 L642 447 L649 446 L658 440 L666 430 L670 421 L670 405 L666 397 L655 385 L644 380 L310 380 Z', fill: '#06d6df' } )
	);

	/** Un résultat de la recherche, avec son bouton « Choisir » */
	function Resultat( props ) {
		var p = props.parcours;
		var details = [];
		if ( p.auteur ) {
			details.push( sprintf( /* translators: %s: author of the trail */ __( 'Author: %s', 'pegaselab' ), p.auteur ) );
		}
		if ( p.niveaux ) {
			details.push( sprintf( /* translators: %s: school levels of the trail */ __( 'Levels: %s', 'pegaselab' ), p.niveaux ) );
		}
		return el(
			'li',
			{ className: 'pegaselab-bloc__parcours' },
			el( 'div', { className: 'pegaselab-bloc__media' }, p.image ? el( 'img', { src: p.image, alt: '', loading: 'lazy', onError: function ( e ) { e.target.remove(); } } ) : null ),
			el(
				'div',
				{ className: 'pegaselab-bloc__corps' },
				el( 'p', { className: 'pegaselab-bloc__type' }, p.type ),
				el( 'p', { className: 'pegaselab-bloc__nom' }, p.nom ),
				details.length ? el( 'p', { className: 'pegaselab-bloc__details' }, details.join( ' · ' ) ) : null,
				p.description ? el( 'p', { className: 'pegaselab-bloc__description' }, p.description ) : null,
				el(
					'div',
					{ className: 'pegaselab-bloc__actions' },
					el( c.Button, { variant: 'primary', isPrimary: true, onClick: function () { props.choisir( p.code ); } }, __( 'Choose', 'pegaselab' ) ),
					el( 'code', null, p.code ),
					p.catalogue ? el( c.ExternalLink, { href: p.catalogue }, __( 'See in the catalogue', 'pegaselab' ) ) : null
				)
			)
		);
	}

	/** Recherche dans le catalogue, ou saisie directe du code */
	function Recherche( props ) {
		var etat = useState( { q: '', page: 1, parcours: [], total: 0, chargement: true, erreur: '' } );
		var r = etat[ 0 ];
		var majR = etat[ 1 ];
		var saisie = useState( '' );
		var q = useState( '' );
		var numero = useRef( 0 );

		function lancer( texte, page ) {
			var demande = ++numero.current;
			majR( function ( avant ) {
				return Object.assign( {}, avant, { q: texte, page: page, chargement: true, erreur: '', parcours: page === 1 ? [] : avant.parcours } );
			} );
			apiFetch( { path: addQueryArgs( '/pegaselab/v1/recherche', { q: texte, page: page } ) } )
				.then( function ( donnees ) {
					if ( demande !== numero.current ) {
						return;
					}
					majR( function ( avant ) {
						return Object.assign( {}, avant, {
							chargement: false,
							total: donnees.total || 0,
							parcours: ( page === 1 ? [] : avant.parcours ).concat( donnees.parcours || [] ),
						} );
					} );
				} )
				.catch( function ( erreur ) {
					if ( demande === numero.current ) {
						majR( function ( avant ) {
							return Object.assign( {}, avant, { chargement: false, erreur: ( erreur && erreur.message ) || __( 'The PégaseLab catalogue is not responding at the moment. Please try again later.', 'pegaselab' ) } );
						} );
					}
				} );
		}

		useEffect( function () {
			lancer( '', 1 );
		}, [] );

		var code = saisie[ 0 ].trim();
		var statut = r.chargement
			? el( c.Spinner )
			: r.erreur
				? el( c.Notice, { status: 'error', isDismissible: false }, r.erreur )
				: el( 'p', { className: 'pegaselab-bloc__statut', role: 'status' }, r.total === 0
					? __( 'No trail in the catalogue matches this search.', 'pegaselab' )
					: sprintf( /* translators: %d: number of trails found */ _n( '%d trail found', '%d trails found', r.total, 'pegaselab' ), r.total ) );

		return el(
			c.Placeholder,
			{ icon: icone, label: __( 'PégaseLab trail', 'pegaselab' ), instructions: __( 'Search the PégaseLab catalogue, or enter the code of a trail. A trail outside the catalogue can be embedded if its author chose web embedding: ask the author for its code.', 'pegaselab' ), className: 'pegaselab-bloc' },
			el(
				'div',
				{ className: 'pegaselab-bloc__recherche' },
				el(
					'form',
					{ className: 'pegaselab-bloc__formulaire', role: 'search', onSubmit: function ( e ) { e.preventDefault(); lancer( q[ 0 ], 1 ); } },
					el( c.TextControl, { label: __( 'Search the catalogue', 'pegaselab' ), placeholder: __( 'Name, author, keyword or code of the trail', 'pegaselab' ), value: q[ 0 ], onChange: q[ 1 ], type: 'search' } ),
					el( c.Button, { variant: 'secondary', isSecondary: true, type: 'submit' }, __( 'Search', 'pegaselab' ) )
				),
				el(
					'form',
					{ className: 'pegaselab-bloc__formulaire', onSubmit: function ( e ) { e.preventDefault(); if ( CODE.test( code ) ) { props.choisir( code ); } } },
					el( c.TextControl, { label: __( 'Or enter the code of the trail', 'pegaselab' ), placeholder: '27xwn', value: saisie[ 0 ], onChange: saisie[ 1 ] } ),
					el( c.Button, { variant: 'secondary', isSecondary: true, type: 'submit', disabled: !CODE.test( code ) }, __( 'Use this code', 'pegaselab' ) )
				),
				statut,
				el( 'ul', { className: 'pegaselab-bloc__liste' }, r.parcours.map( function ( p ) {
					return el( Resultat, { key: p.code, parcours: p, choisir: props.choisir } );
				} ) ),
				!r.chargement && r.parcours.length < r.total
					? el( c.Button, { variant: 'secondary', isSecondary: true, onClick: function () { lancer( r.q, r.page + 1 ); } }, __( 'More trails', 'pegaselab' ) )
					: null,
				props.annuler ? el( c.Button, { variant: 'tertiary', isTertiary: true, onClick: props.annuler }, __( 'Cancel', 'pegaselab' ) ) : null
			)
		);
	}

	function Edition( props ) {
		var a = props.attributes;
		var changer = useState( false );
		var blockProps = be.useBlockProps();

		function choisir( code ) {
			props.setAttributes( { code: code } );
			changer[ 1 ]( false );
		}

		if ( !a.code || changer[ 0 ] ) {
			return el( 'div', blockProps, el( Recherche, { choisir: choisir, annuler: a.code ? function () { changer[ 1 ]( false ); } : null } ) );
		}

		return el(
			'div',
			blockProps,
			el(
				be.BlockControls,
				null,
				el( c.ToolbarGroup, null, el( c.ToolbarButton, { icon: 'search', label: __( 'Change trail', 'pegaselab' ), onClick: function () { changer[ 1 ]( true ); } } ) )
			),
			el(
				be.InspectorControls,
				null,
				el(
					c.PanelBody,
					{ title: __( 'Trail', 'pegaselab' ) },
					el( c.TextControl, { label: __( 'Trail code', 'pegaselab' ), value: a.code, onChange: function ( v ) { props.setAttributes( { code: v.trim() } ); } } ),
					el( c.Button, { variant: 'secondary', isSecondary: true, onClick: function () { changer[ 1 ]( true ); } }, __( 'Change trail', 'pegaselab' ) )
				),
				el(
					c.PanelBody,
					{ title: __( 'Game', 'pegaselab' ) },
					el( c.ToggleControl, { label: __( 'Show the “Play” button', 'pegaselab' ), checked: a.jeu, onChange: function ( v ) { props.setAttributes( { jeu: v } ); } } ),
					a.jeu ? el( c.SelectControl, {
						label: __( 'Where the trail is played', 'pegaselab' ),
						value: a.mode,
						options: [
							{ value: '', label: __( 'Default (settings)', 'pegaselab' ) },
							{ value: 'article', label: __( 'In the post, below the card', 'pegaselab' ) },
							{ value: 'pleinecran', label: __( 'Full screen', 'pegaselab' ) },
							{ value: 'onglet', label: __( 'In a new tab', 'pegaselab' ) },
						],
						onChange: function ( v ) { props.setAttributes( { mode: v } ); },
					} ) : null,
					a.jeu ? el( c.RangeControl, {
						label: __( 'Game height (pixels)', 'pegaselab' ),
						help: __( '0: default height (settings).', 'pegaselab' ),
						value: a.hauteur,
						min: 0,
						max: 2000,
						step: 10,
						onChange: function ( v ) { props.setAttributes( { hauteur: v || 0 } ); },
					} ) : null
				)
			),
			el( c.Disabled, null, el( ServerSideRender, { block: 'pegaselab/carte', attributes: a } ) )
		);
	}

	wp.blocks.registerBlockType( 'pegaselab/carte', {
		icon: icone,
		edit: Edition,
		save: function () {
			return null;
		},
	} );
} )( window.wp );
