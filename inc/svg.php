<?php
/**
 * SVG uploads, for administrators only (the two logos: rasb-logo.svg and
 * rasb-logo-white.svg, the project rules section 2). WordPress refuses SVG by
 * default; no plugin is installed for this (plugins stay as they are).
 *
 * Every SVG is cleaned when it is uploaded: <script>, <foreignObject>,
 * <iframe>, <embed>, <object>, event attributes (onload…), javascript: and
 * outside links (href / xlink:href not starting with "#") are removed. A
 * file that cannot be read as SVG is refused.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'upload_mimes',
	function ( $mimes ) {
		if ( current_user_can( 'manage_options' ) ) {
			$mimes['svg'] = 'image/svg+xml';
		}
		return $mimes;
	}
);

add_filter(
	'wp_check_filetype_and_ext',
	function ( $data, $file, $filename ) {
		if ( current_user_can( 'manage_options' ) && 'svg' === strtolower( pathinfo( (string) $filename, PATHINFO_EXTENSION ) ) ) {
			$data['ext']             = 'svg';
			$data['type']            = 'image/svg+xml';
			$data['proper_filename'] = false;
		}
		return $data;
	},
	10,
	3
);

add_filter( 'wp_handle_upload_prefilter', 'rasb_svg_clean_upload' );
/**
 * Cleans an uploaded SVG in place, or refuses it.
 *
 * @param array $file Upload ($_FILES entry).
 * @return array
 */
function rasb_svg_clean_upload( $file ) {
	$name = isset( $file['name'] ) ? (string) $file['name'] : '';
	if ( 'svg' !== strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) ) {
		return $file;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		$file['error'] = __( 'Only administrators can upload SVG files.', 'rasb' );
		return $file;
	}
	$path  = isset( $file['tmp_name'] ) ? (string) $file['tmp_name'] : '';
	$clean = is_readable( $path ) ? rasb_svg_clean( (string) file_get_contents( $path ) ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- uploaded temp file.
	if ( '' === $clean ) {
		$file['error'] = __( 'This SVG file could not be read.', 'rasb' );
		return $file;
	}
	file_put_contents( $path, $clean ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- uploaded temp file.
	return $file;
}

/**
 * Cleaned SVG markup ('' when it is not a valid SVG).
 *
 * @param string $svg SVG markup.
 * @return string
 */
function rasb_svg_clean( $svg ) {
	if ( '' === trim( $svg ) || ! class_exists( 'DOMDocument' ) || preg_match( '/<!ENTITY/i', $svg ) ) {
		return '';
	}
	$internal = libxml_use_internal_errors( true );
	$dom      = new DOMDocument();
	$ok       = $dom->loadXML( $svg, LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $internal );
	if ( ! $ok || ! $dom->documentElement || 'svg' !== strtolower( $dom->documentElement->localName ) ) {
		return '';
	}
	$xp = new DOMXPath( $dom );
	foreach ( iterator_to_array( $xp->query( '//*[local-name()="script" or local-name()="foreignObject" or local-name()="iframe" or local-name()="embed" or local-name()="object" or local-name()="handler"]' ) ) as $node ) {
		$node->parentNode->removeChild( $node );
	}
	foreach ( iterator_to_array( $xp->query( '//*' ) ) as $el ) {
		foreach ( iterator_to_array( $el->attributes ) as $attr ) {
			$name  = strtolower( $attr->localName );
			$value = trim( (string) $attr->value );
			if ( 0 === strpos( $name, 'on' ) ) {
				$el->removeAttributeNode( $attr );
			} elseif ( 'href' === $name && '' !== $value && '#' !== $value[0] ) {
				$el->removeAttributeNode( $attr );
			} elseif ( preg_match( '/javascript:|data:text\/html/i', $value ) ) {
				$el->removeAttributeNode( $attr );
			}
		}
	}
	return (string) $dom->saveXML( $dom->documentElement );
}

add_filter( 'wp_generate_attachment_metadata', 'rasb_svg_metadata', 10, 2 );
/**
 * Width / height of an SVG attachment (from its viewBox), so the logo gets
 * width / height attributes and the Media Library shows it.
 *
 * @param array $meta          Metadata.
 * @param int   $attachment_id Attachment ID.
 * @return array
 */
function rasb_svg_metadata( $meta, $attachment_id ) {
	if ( 'image/svg+xml' !== get_post_mime_type( $attachment_id ) ) {
		return $meta;
	}
	$path = get_attached_file( $attachment_id );
	$svg  = $path && is_readable( $path ) ? (string) file_get_contents( $path, false, null, 0, 4096 ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local upload.
	if ( preg_match( '/viewBox\s*=\s*"\s*[-\d.]+[\s,]+[-\d.]+[\s,]+([\d.]+)[\s,]+([\d.]+)\s*"/i', $svg, $m ) ) {
		$meta           = is_array( $meta ) ? $meta : array();
		$meta['width']  = (int) round( (float) $m[1] );
		$meta['height'] = (int) round( (float) $m[2] );
		$meta['file']   = _wp_relative_upload_path( $path );
	}
	return $meta;
}
