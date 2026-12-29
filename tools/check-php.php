<?php
/**
 * Theme check before a commit (CLI only): `php tools/check-php.php`.
 *
 * 1. php -l on every PHP file of the theme.
 * 2. Function and constant names declared twice ANYWHERE in the theme
 *    (php -l checks one file at a time and misses it; WordPress then stops
 *    every page with "Cannot redeclare …", as in 0.6.0).
 * 3. PHP functions without the rasb_ prefix (could clash with WordPress or
 *    a plugin). Functions inside <script> blocks are JavaScript: ignored.
 *
 * Exit code 0 = all good, 1 = something to fix.
 *
 * @package RASB
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$root  = dirname( __DIR__ );
$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
$funcs = array();
$cons  = array();
$bad   = 0;

foreach ( $files as $file ) {
	$path = (string) $file;
	if ( '.php' !== substr( $path, -4 ) || false !== strpos( $path, '/.git/' ) ) {
		continue;
	}
	$rel = substr( $path, strlen( $root ) + 1 );
	$out = array();
	exec( escapeshellarg( PHP_BINARY ) . ' -l ' . escapeshellarg( $path ) . ' 2>&1', $out, $code );
	if ( 0 !== $code ) {
		echo "LINT  {$rel}: " . implode( ' ', $out ) . "\n";
		++$bad;
	}
	// PHP code only: drop <script>…</script> blocks (JavaScript).
	$src = preg_replace( '#<script\b.*?</script>#is', '', (string) file_get_contents( $path ) );
	foreach ( preg_split( '/\R/', $src ) as $i => $line ) {
		if ( preg_match( '/^\s*function\s+&?\s*([A-Za-z_]\w*)\s*\(/', $line, $m ) ) {
			$funcs[ strtolower( $m[1] ) ][] = "{$rel}:" . ( $i + 1 );
		}
		if ( preg_match( "/\\bdefine\\(\\s*'([A-Z0-9_]+)'/", $line, $m ) || preg_match( '/^\s*const\s+([A-Z0-9_]+)\s*=/', $line, $m ) ) {
			$cons[ $m[1] ][] = "{$rel}:" . ( $i + 1 );
		}
	}
}

foreach ( $funcs as $name => $where ) {
	if ( count( $where ) > 1 ) {
		echo "DUPLICATE function {$name}(): " . implode( ', ', $where ) . "\n";
		++$bad;
	}
	if ( 0 !== strpos( $name, 'rasb_' ) ) {
		echo "NO PREFIX function {$name}(): " . implode( ', ', $where ) . "\n";
		++$bad;
	}
}
foreach ( $cons as $name => $where ) {
	if ( count( $where ) > 1 ) {
		echo "DUPLICATE constant {$name}: " . implode( ', ', $where ) . "\n";
		++$bad;
	}
}

printf( "%d functions, %d constants checked: %s\n", count( $funcs ), count( $cons ), $bad ? "{$bad} problem(s)" : 'all good' );
exit( $bad ? 1 : 0 );
