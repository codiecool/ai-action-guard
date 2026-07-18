<?php
/**
 * Static preflight checks for AI Action Guard (no WP bootstrap).
 *
 * Usage: php bin/preflight.php
 */

declare(strict_types=1);

$root = dirname( __DIR__ );
$errors = array();
$ok = array();

function aag_assert( bool $cond, string $pass, string $fail ) : void {
	global $errors, $ok;
	if ( $cond ) {
		$ok[] = $pass;
	} else {
		$errors[] = $fail;
	}
}

$main = $root . '/ai-action-guard.php';
aag_assert( is_readable( $main ), 'Main plugin file exists', 'Missing ai-action-guard.php' );

$hdr = is_readable( $main ) ? (string) file_get_contents( $main ) : '';
aag_assert( false !== strpos( $hdr, 'Text Domain:       ai-action-guard' ), 'Text domain set', 'Missing text domain in header' );
aag_assert( false !== strpos( $hdr, 'License:           GPL-2.0-or-later' ), 'GPL license header', 'Missing GPL license header' );
aag_assert( (bool) preg_match( "/Version:\\s+(\\d+\\.\\d+\\.\\d+)/", $hdr, $vm ), 'Version in header', 'Missing version in header' );

$readme = $root . '/readme.txt';
aag_assert( is_readable( $readme ), 'readme.txt exists', 'Missing readme.txt' );
$rt = is_readable( $readme ) ? (string) file_get_contents( $readme ) : '';
if ( ! empty( $vm[1] ) ) {
	aag_assert( false !== strpos( $rt, 'Stable tag: ' . $vm[1] ), 'Stable tag matches header ' . $vm[1], 'readme Stable tag mismatch with plugin header' );
}
aag_assert( false !== strpos( $rt, '== Screenshots ==' ), 'Screenshots section present', 'Add == Screenshots == to readme.txt' );

aag_assert( is_readable( $root . '/LICENSE' ), 'LICENSE file present', 'Add LICENSE (GPL-2.0)' );
aag_assert( is_readable( $root . '/uninstall.php' ), 'uninstall.php present', 'Add uninstall.php' );
aag_assert( is_readable( $root . '/.wordpress-org/banner-772x250.png' ), 'Banner asset present', 'Missing .wordpress-org/banner-772x250.png' );
aag_assert( is_readable( $root . '/.wordpress-org/icon-128x128.png' ), 'Icon asset present', 'Missing .wordpress-org/icon-128x128.png' );

$required = array(
	'includes/class-plugin.php',
	'includes/class-interceptor.php',
	'includes/class-queue.php',
	'includes/admin/class-admin.php',
	'assets/css/admin.css',
	'assets/js/admin.js',
);
foreach ( $required as $rel ) {
	aag_assert( is_readable( $root . '/' . $rel ), "Found $rel", "Missing $rel" );
}

// Ban obvious insecure patterns in PHP (rough).
$rii = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root . '/includes' ) );
foreach ( $rii as $file ) {
	if ( ! $file->isFile() || 'php' !== $file->getExtension() ) {
		continue;
	}
	$code = (string) file_get_contents( $file->getPathname() );
	if ( preg_match( '/\beval\s*\(/', $code ) ) {
		$errors[] = 'eval() found in ' . $file->getFilename();
	}
	if ( preg_match( '/\bextract\s*\(\s*\$_(GET|POST|REQUEST)/', $code ) ) {
		$errors[] = 'extract on request vars in ' . $file->getFilename();
	}
}

echo "AI Action Guard preflight\n";
echo str_repeat( '-', 40 ) . "\n";
foreach ( $ok as $line ) {
	echo "[OK]  $line\n";
}
foreach ( $errors as $line ) {
	echo "[ERR] $line\n";
}
echo str_repeat( '-', 40 ) . "\n";
echo count( $errors ) ? ( 'FAILED: ' . count( $errors ) . " issue(s)\n" ) : "PASSED\n";
exit( count( $errors ) ? 1 : 0 );
