// Checks for the front-end logic in assets/view.js. Run: node tests/view.test.js
const assert = require( 'node:assert/strict' );
const { matches, nearest, distanceKm, worthKeeping } = require( '../assets/view.js' );

let passed = 0;
function check( name, fn ) {
	fn();
	passed++;
	console.log( 'ok   ' + name );
}

const newcastle = { country: 'GB', region: 'England', region_code: 'ENG', city: 'Newcastle upon Tyne', latitude: 54.97, longitude: -1.61, radius_km: 5 };

check( 'a country rule matches, case-insensitively', () => assert.equal( matches( { countries: 'gb, IE' }, newcastle ), true ) );
check( 'a region matches by name or code', () => {
	assert.equal( matches( { regions: 'England' }, newcastle ), true );
	assert.equal( matches( { regions: 'eng' }, newcastle ), true );
} );
check( 'every field set must match (country AND city)', () => {
	assert.equal( matches( { countries: 'GB', cities: 'Newcastle upon Tyne' }, newcastle ), true );
	assert.equal( matches( { countries: 'GB', cities: 'Leeds' }, newcastle ), false );
} );
check( 'an empty rule never matches', () => assert.equal( matches( { countries: ' , ' }, newcastle ), false ) );
check( 'an unknown visitor matches nothing', () => assert.equal( matches( { countries: 'GB' }, {} ), false ) );

check( 'distance: Newcastle to London is about 400 km', () => {
	const km = distanceKm( 54.97, -1.61, 51.507, -0.128 );
	assert.ok( km > 390 && km < 405, km );
} );

const stores = [
	{ latitude: 51.507, longitude: -0.128 }, // London
	{ latitude: 54.906, longitude: -1.383 }, // Sunderland
	{ latitude: 54.776, longitude: -1.575 }, // Durham
];
check( 'locations are sorted nearest first', () => {
	assert.deepEqual( nearest( newcastle, stores ).order.map( ( e ) => e.index ), [ 1, 2, 0 ] );
} );
check( 'nearest is claimed when the gap is bigger than the accuracy radius', () => {
	assert.equal( nearest( newcastle, stores ).certain, true );
} );
check( 'nearest is not claimed when the position is too vague to tell', () => {
	assert.equal( nearest( Object.assign( {}, newcastle, { radius_km: 100 } ), stores ).certain, false );
} );
check( 'nearest is not claimed when the accuracy is unknown (Cloudflare)', () => {
	assert.equal( nearest( Object.assign( {}, newcastle, { radius_km: null } ), stores ).certain, false );
} );
check( 'no coordinates, no sorting', () => assert.equal( nearest( { country: 'GB' }, stores ), null ) );

check( 'an unknown visitor is not remembered for the visit', () => {
	assert.equal( worthKeeping( { country: '', city: null } ), false );
	assert.equal( worthKeeping( null ), false );
	assert.equal( worthKeeping( newcastle ), true );
} );

console.log( '\nAll ' + passed + ' checks passed.' );
