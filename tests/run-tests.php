<?php
/**
 * Plain-PHP unit tests for Penalis Event domain policy rules.
 *
 * Run via: `php tests/run-tests.php`
 *
 * @package Penalis_Event
 */

define( 'ABSPATH', __DIR__ . '/../' );

require_once __DIR__ . '/../includes/class-policy.php';

$passed = 0;
$failed = 0;

/**
 * Simple assertion helper.
 *
 * @param bool   $condition Assertion condition.
 * @param string $message   Description.
 * @return void
 */
function assert_true( $condition, $message ) {
	global $passed, $failed;
	if ( $condition ) {
		++$passed;
	} else {
		++$failed;
		fwrite( STDERR, "FAIL: {$message}\n" );
	}
}

/**
 * Equality assertion helper.
 *
 * @param mixed  $expected Expected value.
 * @param mixed  $actual   Actual value.
 * @param string $message  Description.
 * @return void
 */
function assert_same( $expected, $actual, $message ) {
	$ok = ( $expected === $actual );
	if ( ! $ok ) {
		$msg = sprintf( '%s (expected %s, got %s)', $message, var_export( $expected, true ), var_export( $actual, true ) );
		assert_true( false, $msg );
		return;
	}
	assert_true( true, $message );
}

// 1. Indonesian phone normalization & validation
assert_same( '6281234567890', Penalis_Event_Policy::normalize_phone( '0812-3456-7890' ), 'Normalizes leading 0 mobile number' );
assert_same( '6281234567890', Penalis_Event_Policy::normalize_phone( '+62 812 3456 7890' ), 'Normalizes +62 mobile number' );
assert_same( '6281234567890', Penalis_Event_Policy::normalize_phone( '6281234567890' ), 'Preserves canonical 628 number' );
assert_same( '6281234567890', Penalis_Event_Policy::normalize_phone( '81234567890' ), 'Normalizes bare 8xx mobile number' );
assert_true( Penalis_Event_Policy::is_valid_phone( '6281234567890' ), 'Valid Indonesian mobile number accepted' );
assert_true( ! Penalis_Event_Policy::is_valid_phone( '12345' ), 'Short phone rejected' );

// 2. Instagram normalization & validation
assert_same( 'penalis.id', Penalis_Event_Policy::normalize_instagram( '@Penalis.ID' ), 'Strips @ and lowercases handle' );
assert_same( 'penalis.id', Penalis_Event_Policy::normalize_instagram( 'https://www.instagram.com/Penalis.ID/?hl=id' ), 'Extracts handle from full IG URL' );
assert_true( Penalis_Event_Policy::is_valid_instagram( 'penalis_komunitas.1' ), 'Valid IG handle accepted' );
assert_true( ! Penalis_Event_Policy::is_valid_instagram( 'bad handle!' ), 'Invalid IG handle rejected' );

// 3. Slug normalization
assert_same( 'hari-raya-tulisan', Penalis_Event_Policy::normalize_slug( 'Hari Raya Tulisan!' ), 'Normalizes series slug' );
assert_same( 'fragmen-2', Penalis_Event_Policy::normalize_slug( '  Fragmen 2  ' ), 'Normalizes edition slug' );

// 4. Ticket token generation, hashing, and extraction
$raw_token = Penalis_Event_Policy::generate_ticket_token();
assert_same( 48, strlen( $raw_token ), 'Generated ticket token is 48 hex chars (192 bits)' );
$hash = Penalis_Event_Policy::hash_ticket_token( $raw_token );
assert_same( 64, strlen( $hash ), 'Ticket token hash is 64-char SHA-256 hex' );
assert_same( $raw_token, Penalis_Event_Policy::extract_token_from_input( $raw_token ), 'Extracts bare token' );
assert_same( $raw_token, Penalis_Event_Policy::extract_token_from_input( 'https://penalis.com/event/t/' . $raw_token . '/' ), 'Extracts token from full ticket URL' );
assert_same( '', Penalis_Event_Policy::extract_token_from_input( 'not-a-valid-token' ), 'Rejects malformed token' );

// 5. Ticket code formatting
assert_same( 'PEN-HRT2-0042', Penalis_Event_Policy::format_ticket_code( 'Hari Raya Tulisan', 'fragmen-2', 42 ), 'Formats readable ticket code' );
assert_same( 'PEN-BK1-0001', Penalis_Event_Policy::format_ticket_code( 'Bahas Karya', 'edisi-1', 1 ), 'Pads sequence to 4 digits' );

// 6. CSV formula injection neutralization
assert_same( "'=SUM(A1:A2)", Penalis_Event_Policy::sanitize_csv_cell( '=SUM(A1:A2)' ), 'Prefixes leading =' );
assert_same( "'+6281234", Penalis_Event_Policy::sanitize_csv_cell( '+6281234' ), 'Prefixes leading +' );
assert_same( "'@penalis", Penalis_Event_Policy::sanitize_csv_cell( '@penalis' ), 'Prefixes leading @' );
assert_same( 'Raka Pratama', Penalis_Event_Policy::sanitize_csv_cell( 'Raka Pratama' ), 'Leaves normal text untouched' );

// 7. Attendance category parsing
$cats = Penalis_Event_Policy::parse_categories( "Umum\nPemilik Karya\nUmum\n  Pembahas Karya " );
assert_same( array( 'Umum', 'Pemilik Karya', 'Pembahas Karya' ), $cats, 'Deduplicates and trims newline categories' );
assert_same( Penalis_Event_Policy::default_attendance_categories(), Penalis_Event_Policy::parse_categories( '' ), 'Falls back to default categories when empty' );

// 8. Indonesian date & time formatting
assert_same( 'Senin, 14 Desember 2026', Penalis_Event_Policy::format_indonesian_date( '2026-12-14' ), 'Formats Indonesian date' );
assert_same( '14:00 – 17:00 WIB', Penalis_Event_Policy::format_time_range( '14:00', '17:00' ), 'Formats WIB time range' );

echo sprintf( "Penalis Event tests: %d passed, %d failed\n", $passed, $failed );
exit( $failed > 0 ? 1 : 0 );
