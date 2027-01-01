/* Live version of inc/plan.php. Keep the two in step; tests/parity.js compares them. */
( function ( root ) {
	'use strict';
	const n = ( v ) => String( Math.floor( v * 10 + 0.5 ) / 10 );
	const rect = ( x, y, w, h, fill, more = '' ) =>
		`<rect x="${ n( x ) }" y="${ n( y ) }" width="${ n( w ) }" height="${ n( h ) }" fill="${ fill }"${ more }/>`;
	const TONES = {
		treated: [ '#c9b27c', '#d1bb87', '#c0a972', '#d6c18f', '#c5ad76' ],
		cedar: [ '#bd7a45', '#c6854f', '#b3703c', '#cc8f5a', '#b97540' ],
		composite: [ '#85807a', '#8a857f', '#817c76', '#8d8882', '#837e78' ],
	};
	const DARK = { treated: '#7d6a3d', cedar: '#6e3f1e', composite: '#4b4743' };

	function estimate( deck, rates ) {
		const area = deck.width * deck.depth;
		const diagonal = deck.boards === 'diagonal';
		const span = deck.boards === 'out' ? deck.depth : deck.width;
		const steps = Math.max( 0, Math.ceil( deck.height / 7.5 ) - 1 );
		const rail = deck.height >= 24 ? deck.width + 2 * deck.depth - 4 : 0;
		const cost = area * rates[ deck.material ] + steps * rates.step + rail * rates.rail;
		return {
			area,
			boards: Math.ceil( ( ( ( area * 12 ) / 5.625 ) * ( diagonal ? 1.15 : 1.1 ) ) / 16 ),
			joists: Math.ceil( ( span * 12 ) / ( diagonal ? 12 : 16 ) ) + 1,
			steps,
			rail,
			low: Math.floor( ( cost * 0.88 ) / 100 + 0.5 ) * 100,
			high: Math.floor( ( cost * 1.12 ) / 100 + 0.5 ) * 100,
		};
	}

	function tape( x, y, len, down ) {
		let s = down ? rect( x, y, 8, len, '#ffd21f' ) : rect( x, y, len, 8, '#ffd21f' );
		for ( let i = 12; i < len; i += 12 ) {
			const t = i % 48 === 0 ? 7 : 4;
			s += down ? rect( x, y + i, t, 0.9, '#1a1f1c' ) : rect( x + i, y, 0.9, t, '#1a1f1c' );
		}
		return s;
	}
	function tag( cx, cy, text, fs ) {
		const w = fs * ( text.length * 0.56 + 0.9 );
		return rect( cx - w / 2, cy - fs * 0.75, w, fs * 1.5, '#ffd21f', ' rx="2"' ) +
			`<text x="${ n( cx ) }" y="${ n( cy + fs * 0.35 ) }" font-size="${ fs }" font-weight="700" text-anchor="middle" fill="#1a1f1c">${ text }</text>`;
	}

	/* Everything inside the <svg>, plus its viewBox. */
	function plan( deck, id ) {
		const tone = TONES[ deck.material ], dark = DARK[ deck.material ];
		const w = deck.width * 12, d = deck.depth * 12;
		const steps = Math.max( 0, Math.ceil( deck.height / 7.5 ) - 1 ), run = steps * 11;
		const vw = Math.max( w + 112, 300 ), vx = ( w - vw ) / 2 + 12, vy = -52, vh = d + run + 98;
		const fs = Number( n( Math.max( vw, vh ) / 27 ) );
		const drop = 5 + deck.height * 0.22, sx = Math.floor( ( w - 48 ) * 0.7 );
		let s = rect( -1500, -600, 3400, 2400, '#3c7a4a' );
		for ( let x = -1500; x < 1900; x += 96 ) s += rect( x, -600, 48, 2400, '#42834f' );
		for ( const b of [ [ -34, 20, 19 ], [ -62, 14, 15 ], [ w + 52, 18, 20 ], [ w + 84, 13, 14 ] ] ) {
			s += `<circle cx="${ b[ 0 ] + 5 }" cy="${ b[ 1 ] + 6 }" r="${ b[ 2 ] }" fill="#1d4429" opacity=".55"/><circle cx="${ b[ 0 ] }" cy="${ b[ 1 ] }" r="${ b[ 2 ] }" fill="#24563a"/><circle cx="${ b[ 0 ] - 4 }" cy="${ b[ 1 ] - 4 }" r="${ n( b[ 2 ] * 0.62 ) }" fill="#35724b"/>`;
		}
		s += rect( drop, 0, w, d + drop, '#12301c', ' opacity=".5"' );
		for ( let i = 0; i < steps; i++ ) {
			const y = d + i * 11;
			s += rect( sx + 4, y + 4, 48, 11, '#12301c', ' opacity=".4"' );
			s += rect( sx, y, 48, 11, dark ) + rect( sx, y + 1, 48, 4.5, tone[ i % 5 ] ) + rect( sx, y + 6, 48, 4.3, tone[ ( i + 2 ) % 5 ] );
		}
		s += rect( 0, 0, w, d, dark );
		if ( deck.boards === 'along' ) {
			for ( let i = 0; i * 5.625 < d; i++ ) {
				const y = i * 5.625, h = Math.min( 4.9, d - y );
				s += rect( 0, y, w, h, tone[ ( i * 7 ) % 5 ] );
				for ( let x = 96 + ( i % 3 ) * 48; x < w; x += 192 ) s += rect( x, y, 0.8, h, dark );
			}
		} else if ( deck.boards === 'out' ) {
			for ( let i = 0; i * 5.625 < w; i++ ) {
				const x = i * 5.625, h = Math.min( 4.9, w - x );
				s += rect( x, 0, h, d, tone[ ( i * 7 ) % 5 ] );
				for ( let y = 96 + ( i % 3 ) * 48; y < d; y += 192 ) s += rect( x, y, h, 0.8, dark );
			}
		} else {
			const r = ( w + d ) * 0.71;
			s += `<clipPath id="${ id }"><rect width="${ w }" height="${ d }"/></clipPath><g clip-path="url(#${ id })"><g transform="translate(${ n( w / 2 ) } ${ n( d / 2 ) }) rotate(45)">`;
			for ( let i = 0; i * 5.625 < r; i++ ) s += rect( -r, i * 5.625 - r / 2, 2 * r, 4.9, tone[ ( i * 7 ) % 5 ] );
			s += '</g></g>';
		}
		s += `<path d="M0 0V${ d }H${ w }V0" fill="none" stroke="${ dark }" stroke-width="2.4"/>`;
		if ( deck.height >= 24 ) {
			s += `<path d="M3 0V${ d - 3 }H${ sx }M${ sx + 48 } ${ d - 3 }H${ w - 3 }V0" fill="none" stroke="#f4f1ea" stroke-width="2.6"/>`;
			for ( const p of [ [ 3, d - 3 ], [ w - 3, d - 3 ], [ sx, d - 3 ], [ sx + 48, d - 3 ], [ 3, d / 2 ], [ w - 3, d / 2 ] ] ) {
				s += rect( p[ 0 ] - 2.8, p[ 1 ] - 2.8, 5.6, 5.6, '#ffffff' );
			}
		}
		if ( w >= 120 && d >= 96 ) {
			const r = 38, cx = Math.floor( w * 0.3 ), cy = Math.floor( d * 0.5 );
			s += `<circle cx="${ cx + 9 }" cy="${ cy + 10 }" r="36" fill="#000" opacity=".28"/>`;
			for ( let i = 0; i < 8; i++ ) {
				const a = ( i * 45 + 22.5 ) * 0.0174533, b = ( i * 45 + 67.5 ) * 0.0174533;
				s += `<path d="M${ cx } ${ cy }L${ n( cx + r * Math.cos( a ) ) } ${ n( cy + r * Math.sin( a ) ) }L${ n( cx + r * Math.cos( b ) ) } ${ n( cy + r * Math.sin( b ) ) }Z" fill="${ i % 2 ? '#ffffff' : i > 2 && i < 7 ? '#f6f0df' : '#e6e2d6' }"/>`;
			}
			s += `<circle cx="${ cx }" cy="${ cy }" r="2.6" fill="#33413a"/>`;
		}
		s += rect( -1500, 0, 3400, 9, '#0e1f16', ' opacity=".28"' ) + rect( -1500, -600, 3400, 594, '#47505a' );
		for ( let y = -16; y > -130; y -= 10 ) s += rect( -1500, y, 3400, 1.2, '#39414a' );
		s += rect( -1500, -7, 3400, 7, '#eef0ee' );
		const ty = d + run + 20;
		s += tape( 0, ty, w, false ) + tape( w + 26, 0, d, true );
		s += tag( w / 2, ty + 4, deck.width + ' ft', fs ) + tag( w + 30, d / 2, deck.depth + ' ft', fs );
		return { viewBox: [ vx, vy, vw, vh ].map( n ).join( ' ' ), inner: s };
	}

	if ( typeof module !== 'undefined' ) {
		module.exports = { estimate, plan };
		return;
	}

	function start( form ) {
		const rates = JSON.parse( form.dataset.rates );
		const words = JSON.parse( form.dataset.words );
		const svg = form.querySelector( '.tread-plan' );
		const money = ( v ) => '$' + v.toLocaleString( 'en-US' );
		const out = ( key ) => form.querySelector( `[data-out="${ key }"]` );
		let frame = 0;
		const update = () => {
			frame = 0;
			const data = new FormData( form );
			const deck = {
				width: Number( data.get( 'tread_width' ) ),
				depth: Number( data.get( 'tread_depth' ) ),
				height: Number( data.get( 'tread_height' ) ),
				material: data.get( 'tread_material' ),
				boards: data.get( 'tread_boards' ),
			};
			const e = estimate( deck, rates );
			const drawing = plan( deck, form.id + '-clip' );
			svg.setAttribute( 'viewBox', drawing.viewBox );
			svg.innerHTML = drawing.inner; // Built only from numbers and fixed strings.
			svg.setAttribute( 'aria-label', words.alt.replace( '%1$d', deck.width ).replace( '%2$d', deck.depth ).replace( '%3$s', words[ deck.material ].toLowerCase() ).replace( '%4$d', deck.height ) );
			out( 'width' ).textContent = deck.width + ' ft';
			out( 'depth' ).textContent = deck.depth + ' ft';
			out( 'height' ).textContent = deck.height + ' in';
			out( 'price' ).textContent = `${ money( e.low ) } to ${ money( e.high ) }`;
			out( 'area' ).textContent = e.area;
			out( 'boards' ).textContent = e.boards;
			out( 'joists' ).textContent = e.joists;
			out( 'steps' ).textContent = e.steps;
			out( 'rail' ).textContent = e.rail;
		};
		form.addEventListener( 'input', () => { if ( ! frame ) frame = requestAnimationFrame( update ); } );
		update(); // The browser may have restored earlier choices.
	}
	root.document.querySelectorAll( 'form.tread-estimator' ).forEach( start );
} )( typeof window === 'undefined' ? {} : window );
