( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.blocks || ! wp.element || ! wp.blockEditor || ! wp.components || ! wp.i18n ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useEffect = wp.element.useEffect;
	var useRef = wp.element.useRef;
	var __ = wp.i18n.__;
	var blockEditor = wp.blockEditor;
	var components = wp.components;
	var ServerSideRender = wp.serverSideRender;
	var data = window.justeAvisWordPress || {};
	var definitions = data.attributes || {};
	var blockNames = {
		reviews: 'juste-avis/reviews',
		button: 'juste-avis/review-button',
	};

	var labels = {
		label: __( 'Button label', 'juste-avis' ),
		count: __( 'Number of reviews', 'juste-avis' ),
		sort: __( 'Sort order', 'juste-avis' ),
		layout: __( 'Layout', 'juste-avis' ),
		lang: __( 'Language', 'juste-avis' ),
		'auto-detect': __( 'Detect visitor browser language', 'juste-avis' ),
		'light-theme': __( 'Light theme', 'juste-avis' ),
		'dark-theme': __( 'Dark theme', 'juste-avis' ),
		'theme-mode': __( 'Theme behavior', 'juste-avis' ),
		appearance: __( 'Current appearance', 'juste-avis' ),
		'light-color-preset': __( 'Light color preset', 'juste-avis' ),
		'dark-color-preset': __( 'Dark color preset', 'juste-avis' ),
	};

	var paletteLabels = {
		surface: __( 'Surface', 'juste-avis' ),
		panel: __( 'Panel', 'juste-avis' ),
		inset: __( 'Inset', 'juste-avis' ),
		border: __( 'Border', 'juste-avis' ),
		highlight: __( 'Highlight', 'juste-avis' ),
		shadow: __( 'Shadow', 'juste-avis' ),
		text: __( 'Text', 'juste-avis' ),
		muted: __( 'Muted text', 'juste-avis' ),
		accent: __( 'Accent', 'juste-avis' ),
		'accent-text': __( 'Accent text', 'juste-avis' ),
		rating: __( 'Rating', 'juste-avis' ),
		provenance: __( 'Trust chip', 'juste-avis' ),
		'provenance-text': __( 'Trust chip text', 'juste-avis' ),
		cta: __( 'Button', 'juste-avis' ),
		'cta-text': __( 'Button text', 'juste-avis' ),
	};

	var valueLabels = {
		sort: {
			latest: __( 'Latest first', 'juste-avis' ),
			highest_justeavis: __( 'Highest JusteAvis Score first', 'juste-avis' ),
		},
		layout: {
			list: __( 'Testimonial list', 'juste-avis' ),
			badge: __( 'Score badge', 'juste-avis' ),
			strip: __( 'Compact score strip', 'juste-avis' ),
		},
		'light-theme': {
			classic: __( 'Aero light', 'juste-avis' ),
			frost: __( 'Mica frost', 'juste-avis' ),
		},
		'dark-theme': {
			dusk: __( 'Aero dusk', 'juste-avis' ),
			midnight: __( 'Midnight glass', 'juste-avis' ),
		},
		'theme-mode': {
			light: __( 'Light only', 'juste-avis' ),
			dark: __( 'Dark only', 'juste-avis' ),
			auto: __( 'Auto from visitor system', 'juste-avis' ),
			manual: __( 'Both, switched by API', 'juste-avis' ),
		},
		appearance: {
			light: __( 'Light', 'juste-avis' ),
			dark: __( 'Dark', 'juste-avis' ),
		},
		'light-color-preset': {
			default: __( 'Default colors', 'juste-avis' ),
			high_contrast: __( 'High contrast', 'juste-avis' ),
		},
		'dark-color-preset': {
			default: __( 'Default colors', 'juste-avis' ),
			high_contrast: __( 'High contrast', 'juste-avis' ),
		},
	};

	var languageLabels = {
		en: __( 'English', 'juste-avis' ),
		fr: __( 'French', 'juste-avis' ),
		bg: __( 'Bulgarian', 'juste-avis' ),
		hr: __( 'Croatian', 'juste-avis' ),
		cs: __( 'Czech', 'juste-avis' ),
		da: __( 'Danish', 'juste-avis' ),
		nl: __( 'Dutch', 'juste-avis' ),
		et: __( 'Estonian', 'juste-avis' ),
		fi: __( 'Finnish', 'juste-avis' ),
		de: __( 'German', 'juste-avis' ),
		el: __( 'Greek', 'juste-avis' ),
		hu: __( 'Hungarian', 'juste-avis' ),
		ga: __( 'Irish', 'juste-avis' ),
		it: __( 'Italian', 'juste-avis' ),
		lv: __( 'Latvian', 'juste-avis' ),
		lt: __( 'Lithuanian', 'juste-avis' ),
		mt: __( 'Maltese', 'juste-avis' ),
		pl: __( 'Polish', 'juste-avis' ),
		pt: __( 'Portuguese', 'juste-avis' ),
		ro: __( 'Romanian', 'juste-avis' ),
		sk: __( 'Slovak', 'juste-avis' ),
		sl: __( 'Slovenian', 'juste-avis' ),
		es: __( 'Spanish', 'juste-avis' ),
		sv: __( 'Swedish', 'juste-avis' ),
	};

	var panelTitles = {
		display: __( 'Display', 'juste-avis' ),
		button: __( 'Button', 'juste-avis' ),
		theme: __( 'Theme', 'juste-avis' ),
		'light-colors': __( 'Light colors', 'juste-avis' ),
		'dark-colors': __( 'Dark colors', 'juste-avis' ),
	};

	function defaultLabel( element ) {
		return element === 'reviews'
			? __( 'Use my JusteAvis widget settings', 'juste-avis' )
			: __( 'Default', 'juste-avis' );
	}

	function unsetHint( element ) {
		return element === 'reviews'
			? __( 'Leave unset to use my JusteAvis widget settings.', 'juste-avis' )
			: __( 'Leave unset to use the default.', 'juste-avis' );
	}

	function attributeLabel( name ) {
		if ( labels[ name ] ) {
			return labels[ name ];
		}

		var token = '';
		if ( name.indexOf( 'light-' ) === 0 ) {
			token = name.substring( 6 );
		} else if ( name.indexOf( 'dark-' ) === 0 ) {
			token = name.substring( 5 );
		}

		return paletteLabels[ token ] || name;
	}

	function optionLabel( name, value ) {
		if ( name === 'lang' ) {
			return languageLabels[ value ] || value;
		}

		if ( valueLabels[ name ] && valueLabels[ name ][ value ] ) {
			return valueLabels[ name ][ value ];
		}

		return value;
	}

	function attributeGroup( name, element ) {
		if ( element === 'reviews' && [ 'count', 'sort', 'layout', 'lang', 'auto-detect' ].indexOf( name ) !== -1 ) {
			return 'display';
		}

		if ( element === 'review-button' && [ 'label', 'lang' ].indexOf( name ) !== -1 ) {
			return 'button';
		}

		if ( name.indexOf( 'light-' ) === 0 && name !== 'light-theme' && name !== 'light-color-preset' ) {
			return 'light-colors';
		}

		if ( name.indexOf( 'dark-' ) === 0 && name !== 'dark-theme' && name !== 'dark-color-preset' ) {
			return 'dark-colors';
		}

		return 'theme';
	}

	function normalizeColor( value ) {
		if ( ! value || typeof value !== 'string' ) {
			return undefined;
		}

		var color = value.trim().toLowerCase();

		if ( /^#[0-9a-f]{6}$/.test( color ) ) {
			return color;
		}

		if ( /^#[0-9a-f]{3}$/.test( color ) ) {
			return '#' + color.charAt( 1 ) + color.charAt( 1 ) + color.charAt( 2 ) + color.charAt( 2 ) + color.charAt( 3 ) + color.charAt( 3 );
		}

		return value;
	}

	function updateAttribute( setAttributes, name, value ) {
		var update = {};
		update[ name ] = value === '' || value === null || typeof value === 'undefined' ? undefined : value;
		setAttributes( update );
	}

	function renderControl( name, definition, attributes, setAttributes, element ) {
		var value = attributes[ name ];
		var fallback = defaultLabel( element );

		if ( definition.type === 'enum' ) {
			var options = [ { label: fallback, value: '' } ];
			( definition.values || [] ).forEach( function ( candidate ) {
				options.push( { label: optionLabel( name, candidate ), value: candidate } );
			} );

			return el( components.SelectControl, {
				key: name,
				label: attributeLabel( name ),
				value: typeof value === 'string' ? value : '',
				options: options,
				onChange: function ( next ) {
					updateAttribute( setAttributes, name, next );
				},
			} );
		}

		if ( definition.type === 'integer' ) {
			return el( components.RangeControl, {
				key: name,
				label: attributeLabel( name ),
				value: typeof value === 'number' ? value : undefined,
				min: definition.min,
				max: definition.max,
				allowReset: true,
				help: unsetHint( element ),
				onChange: function ( next ) {
					updateAttribute( setAttributes, name, next );
				},
			} );
		}

		if ( definition.type === 'boolean' ) {
			return el( components.ToggleControl, {
				key: name,
				label: attributeLabel( name ),
				checked: value === true,
				help: __( 'Uses the visitor browser language when available.', 'juste-avis' ),
				onChange: function ( checked ) {
					updateAttribute( setAttributes, name, checked ? true : undefined );
				},
			} );
		}

		if ( definition.type === 'color' ) {
			return el(
				'div',
				{ key: name, className: 'juste-avis-color-field', role: 'group', 'aria-label': attributeLabel( name ) },
				el( 'p', { 'aria-hidden': true }, attributeLabel( name ) ),
				el( components.ColorPalette, {
					value: typeof value === 'string' ? value : undefined,
					colors: [],
					disableCustomColors: false,
					enableAlpha: false,
					clearable: true,
					'aria-label': attributeLabel( name ),
					onChange: function ( color ) {
						updateAttribute( setAttributes, name, color ? normalizeColor( color ) : undefined );
					},
				} )
			);
		}

		if ( definition.type === 'text' ) {
			return el( components.TextControl, {
				key: name,
				label: attributeLabel( name ),
				value: typeof value === 'string' ? value : '',
				placeholder: fallback,
				help: element === 'review-button' ? __( 'Leave empty to use the default label from JusteAvis.', 'juste-avis' ) : undefined,
				onChange: function ( next ) {
					updateAttribute( setAttributes, name, next.trim() === '' ? undefined : next );
				},
			} );
		}

		return null;
	}

	function ensureScript( doc, element ) {
		var url = data.scripts && data.scripts[ element ];
		if ( ! url || ! doc ) {
			return;
		}

		if ( doc.querySelector( 'script[data-juste-avis-script="' + element + '"]' ) ) {
			return;
		}

		var script = doc.createElement( 'script' );
		script.src = url;
		script.defer = true;
		script.setAttribute( 'data-juste-avis-script', element );
		( doc.head || doc.documentElement ).appendChild( script );
	}

	function handlePreviewLink( event ) {
		event.preventDefault();
	}

	function buildInspector( element, attributes, setAttributes ) {
		var groups = [ 'display', 'button', 'theme', 'light-colors', 'dark-colors' ];
		var panels = [];

		panels.push(
			el(
				components.PanelBody,
				{ key: 'connection', title: __( 'Connection', 'juste-avis' ), initialOpen: true },
				el( components.TextareaControl, {
					label: __( 'Widget embed code override', 'juste-avis' ),
					value: typeof attributes.embedCode === 'string' ? attributes.embedCode : '',
					help: __( 'Paste a JusteAvis embed code to use a different widget for this block. Leave empty to use the saved connection.', 'juste-avis' ),
					onChange: function ( next ) {
						setAttributes( { embedCode: next.trim() === '' ? undefined : next } );
					},
				} )
			)
		);

		groups.forEach( function ( group ) {
			var hasControls = false;
			var controls = [];
			Object.keys( definitions ).forEach( function ( name ) {
				var definition = definitions[ name ];
				if ( definition.elements.indexOf( element ) === -1 || attributeGroup( name, element ) !== group ) {
					return;
				}

				hasControls = true;
				var control = renderControl( name, definition, attributes, setAttributes, element );
				if ( control ) {
					controls.push( control );
				}
			} );

			if ( ! hasControls ) {
				return;
			}

			var children = [];
			if ( group === 'light-colors' || group === 'dark-colors' ) {
				children.push( el( 'p', { key: 'hint' }, unsetHint( element ) ) );
			}
			children = children.concat( controls );

			panels.push(
				el(
					components.PanelBody,
					{
						key: group,
						title: panelTitles[ group ],
						initialOpen: group === 'display' || group === 'button' || group === 'theme',
					},
					children
				)
			);
		} );

		return el( blockEditor.InspectorControls, null, panels );
	}

	function buildPreview( element, attributes, wrapperRef ) {
		var hasOverride = typeof attributes.embedCode === 'string' && attributes.embedCode.trim() !== '';

		if ( ! data.hasConnection && ! hasOverride ) {
			return el(
				'div',
				{ className: 'components-notice is-warning', role: 'status' },
				el(
					'p',
					{ className: 'components-notice__content' },
					__( 'No JusteAvis connection is configured yet. ', 'juste-avis' ),
					el(
						'a',
						{ href: data.settingsUrl, target: '_blank', rel: 'noopener' },
						__( 'Open JusteAvis settings', 'juste-avis' )
					)
				)
			);
		}

		if ( ! ServerSideRender ) {
			return el( 'p', null, __( 'The JusteAvis preview is unavailable.', 'juste-avis' ) );
		}

		return el(
			'div',
			{
				className: 'juste-avis-preview',
				ref: wrapperRef,
				onClickCapture: handlePreviewLink,
				onAuxClickCapture: handlePreviewLink,
			},
			el( ServerSideRender, {
				block: blockNames[ element === 'review-button' ? 'button' : 'reviews' ],
				attributes: attributes,
			} )
		);
	}

	function createEdit( element ) {
		return function Edit( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = blockEditor.useBlockProps( { className: 'juste-avis-block juste-avis-block--' + element } );
			var wrapperRef = useRef( null );

			// The preview may mount later, once a widget is connected; ensureScript adds the script only once.
			useEffect( function () {
				if ( wrapperRef.current ) {
					ensureScript( wrapperRef.current.ownerDocument, element );
				}
			} );

			return el(
				Fragment,
				null,
				buildInspector( element, attributes, setAttributes ),
				el(
					'div',
					blockProps,
					buildPreview( element, attributes, wrapperRef )
				)
			);
		};
	}

	wp.blocks.registerBlockType( blockNames.reviews, {
		edit: createEdit( 'reviews' ),
		save: function () {
			return null;
		},
	} );

	wp.blocks.registerBlockType( blockNames.button, {
		edit: createEdit( 'review-button' ),
		save: function () {
			return null;
		},
	} );
} )( window.wp );
