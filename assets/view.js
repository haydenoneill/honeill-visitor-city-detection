/*
 * Honeill Visitor City Detection: front end.
 * Pages may be cached, so the server never decides who sees what. This script asks the REST
 * endpoint where the visitor is (once per visit), then shows or hides "Show for location" blocks
 * and sorts "Nearest location" lists. Without JavaScript, "show" blocks stay hidden, "hide" blocks
 * stay visible and lists keep their admin order.
 */
( function () {
	'use strict';

	function list( value ) {
		return String( value || '' )
			.split( ',' )
			.map( function ( item ) {
				return item.trim().toLowerCase();
			} )
			.filter( Boolean );
	}

	/** True when the visitor matches every field the rule sets (and the rule sets at least one). */
	function matches( rule, visitor ) {
		var countries = list( rule.countries );
		var regions = list( rule.regions );
		var cities = list( rule.cities );
		if ( ! countries.length && ! regions.length && ! cities.length ) {
			return false;
		}
		var has = function ( wanted, values ) {
			return ! wanted.length || values.some( function ( value ) {
				return value && wanted.indexOf( String( value ).toLowerCase() ) !== -1;
			} );
		};
		return has( countries, [ visitor.country ] ) &&
			has( regions, [ visitor.region, visitor.region_code ] ) &&
			has( cities, [ visitor.city ] );
	}

	function distanceKm( lat1, lng1, lat2, lng2 ) {
		var rad = Math.PI / 180;
		var a = Math.pow( Math.sin( ( lat2 - lat1 ) * rad / 2 ), 2 ) +
			Math.cos( lat1 * rad ) * Math.cos( lat2 * rad ) * Math.pow( Math.sin( ( lng2 - lng1 ) * rad / 2 ), 2 );
		return 6371.0088 * 2 * Math.atan2( Math.sqrt( a ), Math.sqrt( 1 - a ) );
	}

	/**
	 * Locations sorted by distance. "certain" is false when the visitor's position is too vague to
	 * tell the nearest two apart (their gap is smaller than the accuracy radius), so the page should
	 * say "near you" rather than "nearest".
	 */
	function nearest( visitor, locations ) {
		if ( typeof visitor.latitude !== 'number' || typeof visitor.longitude !== 'number' ) {
			return null;
		}
		var sorted = locations.map( function ( location, index ) {
			return { index: index, km: distanceKm( visitor.latitude, visitor.longitude, location.latitude, location.longitude ) };
		} ).sort( function ( a, b ) {
			return a.km - b.km;
		} );
		var radius = typeof visitor.radius_km === 'number' ? visitor.radius_km : 0;
		var certain = sorted.length < 2 || sorted[ 1 ].km - sorted[ 0 ].km > radius;
		return { order: sorted, certain: certain };
	}

	/** Only a real answer is kept for the visit; "unknown" (for example before a database is installed) is asked again next page. */
	function worthKeeping( visitor ) {
		// Kept for the visit only once the City data is really in use; until then, ask again next page.
		return !! ( visitor && visitor.country && visitor.city_ready !== false );
	}

	if ( typeof module !== 'undefined' && module.exports ) {
		module.exports = { matches: matches, nearest: nearest, distanceKm: distanceKm, worthKeeping: worthKeeping };
		return;
	}

	var config = window.honeillVisitorCity || {};
	var KEY = 'honeillVisitorCity';

	function track( label ) {
		if ( ! config.track || ! label ) {
			return;
		}
		if ( typeof window.wp_has_consent === 'function' && ! window.wp_has_consent( 'statistics' ) ) {
			return;
		}
		window.dataLayer = window.dataLayer || [];
		window.dataLayer.push( { event: 'vcd_location_variant_shown', variant: label } );
	}

	function applyShow( visitor ) {
		document.querySelectorAll( '.honeill-city-show' ).forEach( function ( block ) {
			var match = matches( block.dataset, visitor );
			var visible = block.dataset.mode === 'hide' ? ! match : match;
			block.hidden = ! visible;
			if ( visible && block.dataset.mode !== 'hide' ) {
				track( block.dataset.label );
			}
		} );
	}

	function applyNearest( visitor ) {
		document.querySelectorAll( '.honeill-city-nearest' ).forEach( function ( block ) {
			var listEl = block.querySelector( 'ul' );
			var items = Array.prototype.slice.call( listEl.children );
			var result = nearest( visitor, items.map( function ( item ) {
				return { latitude: parseFloat( item.dataset.lat ), longitude: parseFloat( item.dataset.lng ) };
			} ) );
			if ( ! result ) {
				return;
			}
			var count = parseInt( block.dataset.count, 10 ) || 0;
			result.order.forEach( function ( entry, position ) {
				var item = items[ entry.index ];
				item.hidden = count > 0 && position >= count;
				listEl.appendChild( item );
			} );
			var first = items[ result.order[ 0 ].index ];
			if ( result.certain && first ) {
				first.classList.add( 'is-nearest' );
				var badge = document.createElement( 'span' );
				badge.className = 'honeill-city-nearest__badge';
				badge.textContent = config.i18n.nearest;
				first.insertBefore( badge, first.firstChild );
			}
			var status = block.querySelector( '[role="status"]' );
			if ( status ) {
				status.textContent = result.certain ? config.i18n.sortedCertain : config.i18n.sortedApprox;
			}
		} );
	}

	function apply( visitor ) {
		applyShow( visitor );
		applyNearest( visitor );
	}

	function load() {
		if ( ! document.querySelector( '.honeill-city-show, .honeill-city-nearest' ) || ! config.rest || ! window.fetch ) {
			return;
		}
		try {
			var saved = JSON.parse( window.sessionStorage.getItem( KEY ) || 'null' );
			if ( worthKeeping( saved ) ) {
				apply( saved );
				return;
			}
		} catch ( e ) {}
		window.fetch( config.rest, { credentials: 'omit', cache: 'no-store' } )
			.then( function ( response ) {
				return response.ok ? response.json() : Promise.reject( response.status );
			} )
			.then( function ( visitor ) {
				try {
					if ( worthKeeping( visitor ) ) {
						window.sessionStorage.setItem( KEY, JSON.stringify( visitor ) );
					}
				} catch ( e ) {}
				apply( visitor );
			} )
			.catch( function () {} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', load );
	} else {
		load();
	}
} )();
