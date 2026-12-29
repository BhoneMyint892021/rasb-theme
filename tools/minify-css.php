<?php
/**
 * Makes assets/css/main.min.css from assets/css/main.css.
 *
 * Run it before each commit that changes main.css (command line only):
 *
 *     php tools/minify-css.php
 *
 * (tools/minify-css.py does exactly the same where PHP is not installed:
 * python tools/minify-css.py.) The theme loads main.min.css only while its
 * first line holds the md5 of the current main.css (inc/assets.php,
 * rasb_css_file()), so a forgotten run never serves old styles: main.css is
 * used instead.
 *
 * Safe minifying only: comments go, whitespace is collapsed, and spaces are
 * removed only around { } ; , > and after ":" (never before ":", so
 * ":lang(th) :is(h1)" keeps its descendant space; never around + or -, so
 * calc() keeps working). Quoted strings are never touched.
 *
 * @package RASB
 */

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

$rasb_dir = dirname( __DIR__ );
$rasb_src = $rasb_dir . '/assets/css/main.css';
$rasb_out = $rasb_dir . '/assets/css/main.min.css';

$rasb_css  = str_replace( "\r\n", "\n", (string) file_get_contents( $rasb_src ) );
$rasb_hash = md5( $rasb_css );

// 1. One pass, left to right: comments go, quoted strings are put aside
// (an apostrophe in a comment never starts a string).
$rasb_strings = array();
$rasb_css     = preg_replace_callback(
	'#/\*.*?\*/|"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'#s',
	static function ( $m ) use ( &$rasb_strings ) {
		if ( 0 === strpos( $m[0], '/*' ) ) {
			return ' ';
		}
		$rasb_strings[] = $m[0];
		return "\x01" . ( count( $rasb_strings ) - 1 ) . "\x01";
	},
	$rasb_css
);
// 2. Whitespace, spaces around { } ; , > and after ":".
$rasb_css = preg_replace( '/\s+/', ' ', $rasb_css );
$rasb_css = preg_replace( '/\s*([{};,>])\s*/', '$1', $rasb_css );
$rasb_css = preg_replace( '/:\s+/', ':', $rasb_css );
$rasb_css = str_replace( ';}', '}', trim( $rasb_css ) );
// 3. Strings back.
$rasb_css = preg_replace_callback(
	"/\x01(\\d+)\x01/",
	static function ( $m ) use ( $rasb_strings ) {
		return $rasb_strings[ (int) $m[1] ];
	},
	$rasb_css
);

file_put_contents( $rasb_out, '/* rasb-min source:' . $rasb_hash . " (made by tools/minify-css from main.css, do not edit) */\n" . $rasb_css . "\n" );
printf( "main.min.css: %d bytes (main.css %d bytes)\n", filesize( $rasb_out ), filesize( $rasb_src ) );
