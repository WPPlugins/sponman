<?php
/**
 * CSV reading and writing.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Transfer;

/**
 * Writes CSV lines that are safe to open in spreadsheet programs and reads uploaded CSV text.
 */
final class Csv {

	public const DELIMITERS  = [ ';', ',', "\t" ];
	public const MAX_BYTES   = 5242880;
	public const MAX_ROWS    = 10000;
	public const MAX_COLUMNS = 60;

	/**
	 * Characters that make a spreadsheet program treat a cell as a formula.
	 */
	private const FORMULA_START = [ '=', '+', '-', '@', "\t", "\r" ];

	/**
	 * Protects a cell against formula injection: a leading apostrophe makes spreadsheet programs
	 * show the value as text instead of running it.
	 *
	 * @param string $value Cell value.
	 */
	public static function guard( string $value ): string {
		return '' !== $value && in_array( $value[0], self::FORMULA_START, true ) ? "'" . $value : $value;
	}

	/**
	 * Removes the apostrophe added by guard(), so an exported file can be imported again unchanged.
	 *
	 * @param string $value Cell value.
	 */
	public static function unguard( string $value ): string {
		return strlen( $value ) > 1 && "'" === $value[0] && in_array( $value[1], self::FORMULA_START, true ) ? substr( $value, 1 ) : $value;
	}

	/**
	 * One CSV line, with every cell guarded and quoted where needed.
	 *
	 * @param list<string> $cells     Cell values.
	 * @param string       $delimiter Delimiter.
	 */
	public static function line( array $cells, string $delimiter ): string {
		$out = [];

		foreach ( $cells as $cell ) {
			$cell  = self::guard( $cell );
			$out[] = 1 === preg_match( '/["\r\n]|^\s|\s$/', $cell ) || str_contains( $cell, $delimiter )
				? '"' . str_replace( '"', '""', $cell ) . '"'
				: $cell;
		}

		return implode( $delimiter, $out ) . "\r\n";
	}

	/**
	 * Reads CSV text: first line is the header, empty lines are skipped.
	 *
	 * Error codes: empty, binary, too_large, no_header, too_many_columns, too_many_rows, no_rows.
	 *
	 * @param string $contents File contents.
	 *
	 * @return array{error: string, header: list<string>, rows: list<list<string>>}
	 */
	public static function parse( string $contents ): array {
		$fail = static fn( string $code ): array => [
			'error'  => $code,
			'header' => [],
			'rows'   => [],
		];

		if ( strlen( $contents ) > self::MAX_BYTES ) {
			return $fail( 'too_large' );
		}

		if ( str_starts_with( $contents, "\xEF\xBB\xBF" ) ) {
			$contents = substr( $contents, 3 );
		}

		if ( '' === trim( $contents ) ) {
			return $fail( 'empty' );
		}

		// Spreadsheet programs and images contain NUL bytes; text files do not.
		if ( str_contains( $contents, "\0" ) ) {
			return $fail( 'binary' );
		}

		// Files saved by older spreadsheet programs are often Windows-1252 instead of UTF-8.
		if ( ! mb_check_encoding( $contents, 'UTF-8' ) ) {
			$contents = mb_convert_encoding( $contents, 'UTF-8', 'Windows-1252' );
		}

		$first_line = strtok( $contents, "\r\n" );
		$delimiter  = ';';
		$most       = 0;
		foreach ( self::DELIMITERS as $candidate ) {
			$count = substr_count( false !== $first_line ? $first_line : '', $candidate );
			if ( $count > $most ) {
				$most      = $count;
				$delimiter = $candidate;
			}
		}

		$handle = fopen( 'php://temp', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- In-memory stream, no file access.
		if ( false === $handle ) {
			return $fail( 'empty' );
		}
		fwrite( $handle, $contents ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- In-memory stream.
		rewind( $handle );

		$header = [];
		$rows   = [];

		while ( true ) {
			$cells = fgetcsv( $handle, null, $delimiter, '"', '' );

			if ( false === $cells ) {
				break;
			}

			$cells = array_map( static fn( $cell ): string => trim( (string) $cell ), $cells );

			if ( '' === implode( '', $cells ) ) {
				continue;
			}

			if ( [] === $header ) {
				if ( count( $cells ) > self::MAX_COLUMNS ) {
					fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- In-memory stream.
					return $fail( 'too_many_columns' );
				}
				$header = array_values( $cells );
				continue;
			}

			if ( count( $rows ) >= self::MAX_ROWS ) {
				fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- In-memory stream.
				return $fail( 'too_many_rows' );
			}

			// Every row gets exactly as many cells as the header has columns.
			$rows[] = array_slice( array_pad( array_values( $cells ), count( $header ), '' ), 0, count( $header ) );
		}

		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- In-memory stream.

		if ( [] === $header || '' === implode( '', $header ) ) {
			return $fail( 'no_header' );
		}

		if ( [] === $rows ) {
			return $fail( 'no_rows' );
		}

		return [
			'error'  => '',
			'header' => $header,
			'rows'   => $rows,
		];
	}
}
