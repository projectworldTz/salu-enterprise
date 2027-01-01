<?php
/**
 * Builds the interface translation files (.mo) from the source lists in languages/src/.
 *
 * Run from the command line (PHP CLI, no gettext tools needed):
 *   php languages/build-mo.php
 *
 * Each source line is:  English text|||translation
 * A literal \n inside a line means a line break. Lines without a translation stay English.
 *
 * Output: languages/salu-dxbtz-sw_TZ.mo and languages/salu-dxbtz-fr_FR.mo
 * A matching .po file is written next to each .mo for translators.
 */

if ( PHP_SAPI !== 'cli' ) {
	exit( "Run this script from the command line.\n" );
}

$dir = __DIR__;
$map = array(
	'sw'    => 'sw_TZ',
	'fr'    => 'fr_FR',
);

foreach ( $map as $code => $locale ) {
	$src = $dir . '/src/' . $code . '.txt';
	if ( ! file_exists( $src ) ) {
		fwrite( STDERR, "Missing $src\n" );
		exit( 1 );
	}

	$entries = array();
	$lines   = file( $src, FILE_IGNORE_NEW_LINES );
	foreach ( $lines as $n => $line ) {
		if ( '' === trim( $line ) ) {
			continue;
		}
		$parts = explode( '|||', $line, 2 );
		if ( 2 !== count( $parts ) ) {
			fwrite( STDERR, "Line " . ( $n + 1 ) . " in $src has no |||\n" );
			exit( 1 );
		}
		$msgid  = str_replace( '\\n', "\n", $parts[0] );
		$msgstr = str_replace( '\\n', "\n", $parts[1] );
		if ( '' === $msgstr ) {
			continue;
		}
		$entries[ $msgid ] = $msgstr;
	}

	ksort( $entries, SORT_STRING );

	// Write the .mo binary (GNU gettext format, little-endian).
	$ids    = '';
	$strs   = '';
	$offs   = array();
	foreach ( $entries as $id => $str ) {
		$offs[] = array( strlen( $id ), strlen( $ids ), strlen( $str ), strlen( $strs ) );
		$ids   .= $id . "\0";
		$strs  .= $str . "\0";
	}
	$n_entries = count( $entries );
	$keys_start = 28; // header is 7 words (28 bytes)
	$vals_start = $keys_start + $n_entries * 8;
	$ids_start  = $vals_start + $n_entries * 8;
	$strs_start = $ids_start + strlen( $ids );

	$table_orig = '';
	$table_tran = '';
	foreach ( $offs as $o ) {
		$table_orig .= pack( 'VV', $o[0], $ids_start + $o[1] );
		$table_tran .= pack( 'VV', $o[2], $strs_start + $o[3] );
	}

	// Hash table size 0; its offset points just after the translation table (as readers expect).
	$mo  = pack( 'V7', 0x950412de, 0, $n_entries, $keys_start, $vals_start, 0, $ids_start );
	$mo .= $table_orig . $table_tran . $ids . $strs;
	file_put_contents( $dir . '/salu-dxbtz-' . $locale . '.mo', $mo );

	// Write a .po file for translators (same strings, readable).
	$po  = "# SALU DXBTZ interface translation: $locale\n";
	$po .= "msgid \"\"\nmsgstr \"\"\n";
	$po .= "\"Project-Id-Version: SALU DXBTZ\\n\"\n";
	$po .= "\"Language: $locale\\n\"\n";
	$po .= "\"MIME-Version: 1.0\\n\"\n";
	$po .= "\"Content-Type: text/plain; charset=UTF-8\\n\"\n";
	$po .= "\"Content-Transfer-Encoding: 8bit\\n\"\n\n";
	foreach ( $entries as $id => $str ) {
		$po .= 'msgid ' . po_quote( $id ) . "\n";
		$po .= 'msgstr ' . po_quote( $str ) . "\n\n";
	}
	file_put_contents( $dir . '/salu-dxbtz-' . $locale . '.po', $po );

	echo $locale, ': ', $n_entries, " strings\n";
}

/**
 * Quotes a string for a .po file, keeping line breaks.
 *
 * @param string $s Text.
 * @return string
 */
function po_quote( $s ) {
	$s = str_replace( array( '\\', '"' ), array( '\\\\', '\\"' ), $s );
	$s = str_replace( "\n", '\\n', $s );
	return '"' . $s . '"';
}
