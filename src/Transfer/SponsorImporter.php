<?php
/**
 * Sponsor import.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Transfer;

use DateTimeImmutable;
use SponMan\SponsorManager\Database\Repositories\CategoryRepository;
use SponMan\SponsorManager\Database\Repositories\ProjectRepository;
use SponMan\SponsorManager\Database\Repositories\SponsorRepository;
use SponMan\SponsorManager\Sponsors\SponsorOptions;
use SponMan\SponsorManager\Sponsors\CategoryService;
use SponMan\SponsorManager\Sponsors\ProjectService;
use SponMan\SponsorManager\Sponsors\SponsorService;

/**
 * Imports sponsors from an uploaded CSV file in three steps: stage the file, choose which column
 * fills which field, then check and import.
 *
 * The uploaded file is never stored in the uploads folder. Its rows are kept for one hour in
 * transients that belong to the importing user. Large files are processed in several requests;
 * the progress of such a run is kept the same way. Every row goes through SponsorService::save(),
 * so imported values are validated and cleaned exactly like values typed into the sponsor form.
 *
 * @phpstan-type Staged array{file: string, header: list<string>, samples: list<list<string>>, total: int, chunks: int, mapping: array<int, string>, mode: string, create_missing: bool}
 * @phpstan-type Progress array{persist: bool, offset: int, total: int, done: bool}
 * @phpstan-type RowResult array{line: int, name: string, action: string, messages: list<string>}
 * @phpstan-type Report array{file: string, counts: array{create: int, update: int, skip: int, error: int}, rows: list<RowResult>, hidden: int}
 */
final class SponsorImporter {

	public const MODE_SKIP   = 'skip';
	public const MODE_UPDATE = 'update';

	public const TRANSIENT_PREFIX = 'sponman_import_';

	/**
	 * Files up to this many rows are checked and imported in one request, larger ones in steps.
	 */
	public const SYNC_LIMIT = 500;

	/**
	 * Rows per stored part of a staged file.
	 */
	private const STORE_CHUNK = 250;

	/**
	 * How long a staged file and its reports are kept, in seconds.
	 */
	private const LIFETIME = 3600;

	/**
	 * Largest number of rows listed individually in a report.
	 */
	private const REPORT_ROWS = 300;

	/**
	 * Constructor.
	 *
	 * @param SponsorService     $service    Sponsor service.
	 * @param SponsorRepository  $sponsors   Sponsor repository.
	 * @param CategoryRepository $categories Category repository.
	 * @param ProjectRepository  $projects   Project repository.
	 * @param CategoryService    $category_service Creates missing categories.
	 * @param ProjectService     $project_service  Creates missing projects.
	 */
	public function __construct(
		private SponsorService $service,
		private SponsorRepository $sponsors,
		private CategoryRepository $categories,
		private ProjectRepository $projects,
		private CategoryService $category_service,
		private ProjectService $project_service,
	) {}

	/**
	 * Reads an uploaded file and keeps its rows for the next steps, replacing an earlier upload.
	 *
	 * @param int    $user_id   Importing user.
	 * @param string $file_name Original file name, for display only.
	 * @param string $contents  File contents.
	 *
	 * @return string Error code from Csv::parse(), "" on success.
	 */
	public function stage( int $user_id, string $file_name, string $contents ): string {
		$parsed = Csv::parse( $contents );

		if ( '' !== $parsed['error'] ) {
			return $parsed['error'];
		}

		$this->discard( $user_id );

		// Nothing from the file is stored before it was sanitized.
		$header = array_map( 'sanitize_text_field', $parsed['header'] );
		$rows   = array_map( fn( array $cells ): array => array_map( [ $this, 'sanitize_cell' ], $cells ), $parsed['rows'] );

		$chunks = array_chunk( $rows, self::STORE_CHUNK );
		foreach ( $chunks as $index => $chunk ) {
			set_transient( $this->key( $user_id, 'rows_' . $index ), $chunk, self::LIFETIME );
		}

		set_transient(
			$this->key( $user_id ),
			[
				'file'           => mb_substr( sanitize_file_name( $file_name ), 0, 100 ),
				'header'         => $header,
				'samples'        => array_slice( $rows, 0, 3 ),
				'total'          => count( $rows ),
				'chunks'         => count( $chunks ),
				'mapping'        => SponsorFields::guess( $header ),
				'mode'           => self::MODE_SKIP,
				'create_missing' => false,
			],
			self::LIFETIME
		);

		return '';
	}

	/**
	 * Sanitizes one cell of an uploaded file. Which field a column fills is chosen later, so the
	 * cell keeps what the richest field (the public description) may contain: the HTML allowed in
	 * posts. SponsorService::save() sanitizes each value again for its field.
	 *
	 * @param string $value Cell value.
	 */
	private function sanitize_cell( string $value ): string {
		// A lone "<" is encoded first, as sanitize_text_field() does; wp_kses_post() would read "a < b" as a tag.
		// It also encodes every single "&" and ">". Both are turned back so that plain text such as "A & B"
		// stays as typed; an "&amp;" that would form another entity, e.g. "&amp;#58;", stays encoded.
		$clean = str_replace( '&gt;', '>', wp_kses_post( wp_pre_kses_less_than( $value ) ) );

		return (string) preg_replace( '/&amp;(?!(?:[a-z][a-z0-9]*|#[0-9]+|#x[0-9a-f]+);)/i', '&', $clean );
	}

	/**
	 * The staged import of a user, or null if there is none (any more).
	 *
	 * @param int $user_id Importing user.
	 *
	 * @return Staged|null
	 */
	public function staged( int $user_id ): ?array {
		$data = get_transient( $this->key( $user_id ) );

		if ( ! is_array( $data ) || ! isset( $data['header'], $data['total'], $data['chunks'] ) || ! is_array( $data['header'] ) ) {
			return null;
		}

		$header = $this->strings( $data['header'] );

		return [
			'file'           => isset( $data['file'] ) && is_string( $data['file'] ) ? $data['file'] : '',
			'header'         => $header,
			'samples'        => $this->string_rows( $data['samples'] ?? [] ),
			'total'          => max( 0, (int) $data['total'] ),
			'chunks'         => max( 0, (int) $data['chunks'] ),
			'mapping'        => $this->clean_mapping( $data['mapping'] ?? [], count( $header ) ),
			'mode'           => self::MODE_UPDATE === ( $data['mode'] ?? '' ) ? self::MODE_UPDATE : self::MODE_SKIP,
			'create_missing' => true === ( $data['create_missing'] ?? false ),
		];
	}

	/**
	 * Stores the column assignment and the handling of existing sponsors. A check that was
	 * already made belongs to the old assignment and is dropped.
	 *
	 * @param int    $user_id Importing user.
	 * @param mixed  $mapping Submitted assignment: column index => field name.
	 * @param string $mode    MODE_SKIP or MODE_UPDATE.
	 * @param bool   $create_missing Whether categories and projects that do not exist are created. The caller checks the capability.
	 *
	 * @return string "" on success, "missing" without a staged file, "no_key" if neither name nor sponsor number is assigned.
	 */
	public function plan( int $user_id, mixed $mapping, string $mode, bool $create_missing = false ): string {
		$staged = $this->staged( $user_id );

		if ( null === $staged ) {
			return 'missing';
		}

		$staged['mapping'] = $this->clean_mapping( $mapping, count( $staged['header'] ) );
		$staged['mode']    = self::MODE_UPDATE === $mode ? self::MODE_UPDATE : self::MODE_SKIP;

		$staged['create_missing'] = $create_missing;

		set_transient( $this->key( $user_id ), $staged, self::LIFETIME );
		delete_transient( $this->key( $user_id, 'run' ) );

		return in_array( 'name', $staged['mapping'], true ) || in_array( 'sponsor_number', $staged['mapping'], true ) ? '' : 'no_key';
	}

	/**
	 * Forgets the staged file of a user and a run in progress.
	 *
	 * @param int $user_id Importing user.
	 */
	public function discard( int $user_id ): void {
		$staged = $this->staged( $user_id );
		$chunks = null !== $staged ? $staged['chunks'] : 0;

		for ( $index = 0; $index < $chunks; $index++ ) {
			delete_transient( $this->key( $user_id, 'rows_' . $index ) );
		}

		delete_transient( $this->key( $user_id ) );
		delete_transient( $this->key( $user_id, 'run' ) );
	}

	/**
	 * Starts a run over the staged file: a check (nothing is saved) or the import itself.
	 *
	 * @param int  $user_id Importing user.
	 * @param bool $persist False to only check, true to import.
	 *
	 * @return bool False without a staged file.
	 */
	public function begin( int $user_id, bool $persist ): bool {
		$staged = $this->staged( $user_id );

		if ( null === $staged ) {
			return false;
		}

		set_transient(
			$this->key( $user_id, 'run' ),
			[
				'persist' => $persist,
				'offset'  => 0,
				'total'   => $staged['total'],
				'seen'    => [],
				'report'  => [
					'file'   => $staged['file'],
					'counts' => [
						'create' => 0,
						'update' => 0,
						'skip'   => 0,
						'error'  => 0,
					],
					'rows'   => [],
					'hidden' => 0,
				],
			],
			self::LIFETIME
		);

		return true;
	}

	/**
	 * How far the current run of a user is.
	 *
	 * @param int $user_id Importing user.
	 *
	 * @return Progress|null Null if no run was started.
	 */
	public function progress( int $user_id ): ?array {
		$run = $this->run( $user_id );

		return null === $run ? null : [
			'persist' => $run['persist'],
			'offset'  => $run['offset'],
			'total'   => $run['total'],
			'done'    => $run['offset'] >= $run['total'],
		];
	}

	/**
	 * Processes the next rows of the current run.
	 *
	 * A finished import stores its report and forgets the staged file; a finished check keeps
	 * both, so the import can follow.
	 *
	 * @param int  $user_id     Importing user.
	 * @param bool $can_publish Whether the user may publish sponsors on the website.
	 * @param int  $limit       Largest number of rows to process.
	 *
	 * @return Progress|null Null if there is no run or the staged file is gone.
	 */
	public function advance( int $user_id, bool $can_publish, int $limit ): ?array {
		$run    = $this->run( $user_id );
		$staged = $this->staged( $user_id );

		if ( null === $run || null === $staged ) {
			return null;
		}

		if ( $run['offset'] < $run['total'] ) {
			$rows = $this->rows( $user_id, $run['offset'], max( 1, $limit ) );

			if ( [] === $rows ) {
				return null;
			}

			$lookups = $this->lookups();
			$report  = $run['report'];
			$seen    = $run['seen'];

			foreach ( $rows as $index => $cells ) {
				// Line 1 is the header.
				$result = $this->row( $run['offset'] + $index + 2, $cells, $staged['mapping'], $staged['mode'], $run['persist'], $can_publish, $lookups, $seen, $staged['create_missing'] );

				switch ( $result['action'] ) {
					case 'create':
						++$report['counts']['create'];
						break;
					case 'update':
						++$report['counts']['update'];
						break;
					case 'skip':
						++$report['counts']['skip'];
						break;
					default:
						++$report['counts']['error'];
				}

				// Rows that went through without a remark are only counted.
				if ( [] === $result['messages'] && in_array( $result['action'], [ 'create', 'update' ], true ) ) {
					continue;
				}

				if ( count( $report['rows'] ) < self::REPORT_ROWS ) {
					$report['rows'][] = $result;
				} else {
					++$report['hidden'];
				}
			}

			$run['offset'] += count( $rows );
			$run['report']  = $report;
			$run['seen']    = $seen;
		}

		$done = $run['offset'] >= $run['total'];

		if ( $done && $run['persist'] ) {
			set_transient( $this->key( $user_id, 'result' ), $run['report'], self::LIFETIME );
			$this->discard( $user_id );
		} else {
			set_transient( $this->key( $user_id, 'run' ), $run, self::LIFETIME );
		}

		return [
			'persist' => $run['persist'],
			'offset'  => $run['offset'],
			'total'   => $run['total'],
			'done'    => $done,
		];
	}

	/**
	 * Checks or imports the whole staged file in one go. Meant for small files.
	 *
	 * @param int  $user_id     Importing user.
	 * @param bool $persist     False to only check, true to import.
	 * @param bool $can_publish Whether the user may publish sponsors on the website.
	 *
	 * @return Report|null Null without a staged file.
	 */
	public function process( int $user_id, bool $persist, bool $can_publish ): ?array {
		if ( ! $this->begin( $user_id, $persist ) ) {
			return null;
		}

		do {
			$progress = $this->advance( $user_id, $can_publish, self::STORE_CHUNK );
		} while ( null !== $progress && ! $progress['done'] );

		if ( null === $progress ) {
			return null;
		}

		return $persist ? $this->last_report( $user_id ) : $this->check_report( $user_id );
	}

	/**
	 * The report of a finished check, as long as the assignment was not changed since.
	 *
	 * @param int $user_id Importing user.
	 *
	 * @return Report|null
	 */
	public function check_report( int $user_id ): ?array {
		$run = $this->run( $user_id );

		return null !== $run && ! $run['persist'] && $run['offset'] >= $run['total'] ? $run['report'] : null;
	}

	/**
	 * The report of the last import of a user.
	 *
	 * @param int $user_id Importing user.
	 *
	 * @return Report|null
	 */
	public function last_report( int $user_id ): ?array {
		return $this->clean_report( get_transient( $this->key( $user_id, 'result' ) ) );
	}

	/**
	 * The current run of a user with clean types.
	 *
	 * @param int $user_id Importing user.
	 *
	 * @return array{persist: bool, offset: int, total: int, seen: array<string, int>, report: Report}|null
	 */
	private function run( int $user_id ): ?array {
		$data   = get_transient( $this->key( $user_id, 'run' ) );
		$report = is_array( $data ) ? $this->clean_report( $data['report'] ?? null ) : null;

		if ( ! is_array( $data ) || null === $report ) {
			return null;
		}

		$seen = [];
		foreach ( (array) ( $data['seen'] ?? [] ) as $key => $line ) {
			$seen[ (string) $key ] = (int) $line;
		}

		return [
			'persist' => true === ( $data['persist'] ?? false ),
			'offset'  => max( 0, (int) ( $data['offset'] ?? 0 ) ),
			'total'   => max( 0, (int) ( $data['total'] ?? 0 ) ),
			'seen'    => $seen,
			'report'  => $report,
		];
	}

	/**
	 * Rows of the staged file.
	 *
	 * @param int $user_id Importing user.
	 * @param int $offset  First row, counted from 0.
	 * @param int $limit   Largest number of rows.
	 *
	 * @return list<list<string>> Fewer rows than asked for at the end of the file or if the rows have expired.
	 */
	private function rows( int $user_id, int $offset, int $limit ): array {
		$rows    = [];
		$index   = intdiv( $offset, self::STORE_CHUNK );
		$missing = $limit;

		while ( $missing > 0 ) {
			$chunk = get_transient( $this->key( $user_id, 'rows_' . $index ) );

			if ( ! is_array( $chunk ) || [] === $chunk ) {
				break;
			}

			$start   = max( 0, $offset - $index * self::STORE_CHUNK );
			$rows    = array_merge( $rows, array_slice( $this->string_rows( $chunk ), $start, $missing ) );
			$missing = $limit - count( $rows );
			++$index;
		}

		return $rows;
	}

	/**
	 * Name of a transient of a user.
	 *
	 * @param int    $user_id Importing user.
	 * @param string $part    "" for the staged file, otherwise run, result or rows_<n>.
	 */
	private function key( int $user_id, string $part = '' ): string {
		return self::TRANSIENT_PREFIX . $user_id . ( '' !== $part ? '_' . $part : '' );
	}

	/**
	 * A list of strings from stored data.
	 *
	 * @param mixed $values Stored value.
	 *
	 * @return list<string>
	 */
	private function strings( mixed $values ): array {
		return array_values( array_map( static fn( $value ): string => is_scalar( $value ) ? (string) $value : '', is_array( $values ) ? $values : [] ) );
	}

	/**
	 * A list of rows from stored data.
	 *
	 * @param mixed $rows Stored value.
	 *
	 * @return list<list<string>>
	 */
	private function string_rows( mixed $rows ): array {
		$clean = [];

		foreach ( is_array( $rows ) ? $rows : [] as $row ) {
			if ( is_array( $row ) ) {
				$clean[] = $this->strings( $row );
			}
		}

		return $clean;
	}

	/**
	 * A report from stored data.
	 *
	 * @param mixed $data Stored value.
	 *
	 * @return Report|null
	 */
	private function clean_report( mixed $data ): ?array {
		if ( ! is_array( $data ) || ! isset( $data['counts'], $data['rows'] ) || ! is_array( $data['counts'] ) || ! is_array( $data['rows'] ) ) {
			return null;
		}

		$rows = [];
		foreach ( $data['rows'] as $row ) {
			if ( is_array( $row ) ) {
				$rows[] = [
					'line'     => (int) ( $row['line'] ?? 0 ),
					'name'     => is_string( $row['name'] ?? null ) ? $row['name'] : '',
					'action'   => is_string( $row['action'] ?? null ) ? $row['action'] : 'error',
					'messages' => array_values( array_filter( (array) ( $row['messages'] ?? [] ), 'is_string' ) ),
				];
			}
		}

		return [
			'file'   => is_string( $data['file'] ?? null ) ? $data['file'] : '',
			'counts' => [
				'create' => (int) ( $data['counts']['create'] ?? 0 ),
				'update' => (int) ( $data['counts']['update'] ?? 0 ),
				'skip'   => (int) ( $data['counts']['skip'] ?? 0 ),
				'error'  => (int) ( $data['counts']['error'] ?? 0 ),
			],
			'rows'   => $rows,
			'hidden' => (int) ( $data['hidden'] ?? 0 ),
		];
	}

	/**
	 * Checks or imports one row.
	 *
	 * @param int                                  $line        Line number in the file.
	 * @param list<string>                         $cells       Cells of the row.
	 * @param array<int, string>                   $mapping     Column index => field name.
	 * @param string                               $mode        MODE_SKIP or MODE_UPDATE.
	 * @param bool                                 $persist     Whether to save.
	 * @param bool                                 $can_publish Whether the user may publish.
	 * @param array<string, array<string, string>> $lookups     Normalized label => stored value, per field.
	 * @param array<string, int>                   $seen        Sponsors already found in this file: key => line.
	 * @param bool                                 $create_missing Whether unknown categories and projects are created.
	 *
	 * @return RowResult
	 */
	private function row( int $line, array $cells, array $mapping, string $mode, bool $persist, bool $can_publish, array &$lookups, array &$seen, bool $create_missing = false ): array {
		$raw = [];
		foreach ( $mapping as $index => $field ) {
			if ( '' !== $field ) {
				$raw[ $field ] = Csv::unguard( $cells[ $index ] ?? '' );
			}
		}

		$name     = $raw['name'] ?? '';
		$number   = $raw['sponsor_number'] ?? '';
		$label    = '' !== $name ? $name : $number;
		$errors   = [];
		$messages = [];
		$values   = [];
		$missing  = [];

		foreach ( $raw as $field => $value ) {
			if ( '' === $value ) {
				continue;
			}

			switch ( $field ) {
				case 'sponsor_type':
				case 'status':
				case 'country':
					$key = $lookups[ $field ][ SponsorFields::normalize( $value ) ] ?? '';
					if ( '' === $key ) {
						/* translators: 1: column name, 2: value from the file */
						$errors[] = sprintf( __( '%1$s: "%2$s" is not a known value.', 'sponman' ), SponsorFields::all()[ $field ], $value );
					} else {
						$values[ $field ] = $key;
					}
					break;

				case 'first_contact_date':
				case 'sponsor_since':
					$date = $this->date( $value );
					if ( '' === $date ) {
						/* translators: 1: column name, 2: value from the file */
						$errors[] = sprintf( __( '%1$s: "%2$s" is not a date. Use 2026-03-31 or 31.03.2026.', 'sponman' ), SponsorFields::all()[ $field ], $value );
					} else {
						$values[ $field ] = $date;
					}
					break;

				case 'is_public':
					$flag = $lookups['is_public'][ SponsorFields::normalize( $value ) ] ?? '';
					if ( '' === $flag ) {
						/* translators: 1: column name, 2: value from the file */
						$errors[] = sprintf( __( '%1$s: "%2$s" is not understood. Use yes or no.', 'sponman' ), SponsorFields::all()[ $field ], $value );
					} else {
						$values[ $field ] = 'yes' === $flag ? '1' : '';
					}
					break;

				case 'sort_order':
					if ( 1 !== preg_match( '/^-?\d{1,6}$/', $value ) ) {
						/* translators: 1: column name, 2: value from the file */
						$errors[] = sprintf( __( '%1$s: "%2$s" is not a whole number.', 'sponman' ), SponsorFields::all()[ $field ], $value );
					} else {
						$values[ $field ] = $value;
					}
					break;

				case 'categories':
				case 'projects':
					$ids = [];
					foreach ( explode( SponsorFields::LIST_SEPARATOR, $value ) as $entry ) {
						$entry = trim( $entry );
						if ( '' === $entry ) {
							continue;
						}

						$id = $lookups[ $field ][ SponsorFields::normalize( $entry ) ] ?? '';
						if ( '' === $id && $create_missing ) {
							// Created further down, once it is clear that the sponsor itself is imported.
							$missing[ $field ][ SponsorFields::normalize( $entry ) ] ??= $entry;
						} elseif ( '' === $id ) {
							/* translators: 1: column name, 2: value from the file */
							$messages[] = sprintf( __( '%1$s: "%2$s" does not exist and is left out.', 'sponman' ), SponsorFields::all()[ $field ], $entry );
						} else {
							$ids[] = $id;
						}
					}
					$values[ $field ] = $ids;
					break;

				default:
					$values[ $field ] = $value;
			}
		}

		// The same sponsor twice in one file is almost always a mistake in the file.
		$key = '' !== $number ? 'n:' . mb_strtolower( $number ) : 'm:' . mb_strtolower( $name );
		if ( 'm:' !== $key ) {
			if ( isset( $seen[ $key ] ) ) {
				/* translators: %d: line number */
				$errors[] = sprintf( __( 'Same sponsor as in line %d of this file.', 'sponman' ), $seen[ $key ] );
			} else {
				$seen[ $key ] = $line;
			}
		}

		// A sponsor number identifies the sponsor; without one the name does.
		$existing_id = 0;
		if ( '' !== $number ) {
			$existing_id = $this->sponsors->id_by_number( $number );
		} elseif ( '' !== $name ) {
			$matches = $this->sponsors->ids_by_name( $name );
			if ( count( $matches ) > 1 ) {
				$errors[] = __( 'Several sponsors have this name. Add the sponsor number to the file to say which one is meant.', 'sponman' );
			} elseif ( 1 === count( $matches ) ) {
				$existing_id = $matches[0];
			}
		}

		if ( [] !== $errors ) {
			return $this->result( $line, $label, 'error', array_merge( $errors, $messages ) );
		}

		if ( $existing_id > 0 && self::MODE_SKIP === $mode ) {
			return $this->result( $line, $label, 'skip', [ __( 'Already exists and is left unchanged.', 'sponman' ) ] );
		}

		$existing = $existing_id > 0 ? $this->sponsors->find( $existing_id ) : null;

		foreach ( $missing as $field => $entries ) {
			foreach ( $entries as $normalized => $entry ) {
				// An earlier row of this file may have created it in the meantime.
				$id = $lookups[ $field ][ $normalized ] ?? '';

				if ( '' === $id && $persist ) {
					$created = 'categories' === $field
						? $this->category_service->save( 0, [ 'name' => $entry ] )
						: $this->project_service->save(
							0,
							[
								'name'      => $entry,
								'is_active' => '1',
							]
						);

					if ( $created->ok() ) {
						$id                               = (string) $created->id;
						$lookups[ $field ][ $normalized ] = $id;
					}
				}

				if ( '' !== $id ) {
					$list             = isset( $values[ $field ] ) && is_array( $values[ $field ] ) ? $values[ $field ] : [];
					$list[]           = $id;
					$values[ $field ] = $list;
				}

				if ( ! $persist ) {
					/* translators: 1: column name, 2: value from the file */
					$messages[] = sprintf( __( '%1$s: "%2$s" does not exist yet and will be created.', 'sponman' ), SponsorFields::all()[ $field ], $entry );
				} elseif ( '' === $id ) {
					/* translators: 1: column name, 2: value from the file */
					$messages[] = sprintf( __( '%1$s: "%2$s" could not be created and is left out.', 'sponman' ), SponsorFields::all()[ $field ], $entry );
				}
			}
		}

		// When updating, fields without a column and empty cells keep their current value.
		$form   = null !== $existing ? $values + $this->service->form_values( $existing ) : $values;
		$saved  = $this->service->save( null !== $existing ? $existing->id : 0, $form, $can_publish, $persist );
		$action = null !== $existing ? 'update' : 'create';

		if ( [] !== $saved->errors ) {
			return $this->result( $line, $label, 'error', array_merge( array_values( $saved->errors ), $messages ) );
		}

		if ( $persist && ! $saved->ok() ) {
			return $this->result( $line, $label, 'error', [ __( 'The sponsor could not be saved. Please try again.', 'sponman' ) ] );
		}

		if ( ! $can_publish && isset( $values['is_public'] ) && '1' === $values['is_public'] && ( null === $existing || ! $existing->is_public ) ) {
			$messages[] = __( 'Not published: publishing sponsors requires an additional permission.', 'sponman' );
		}

		return $this->result( $line, $label, $action, $messages );
	}

	/**
	 * Writes the listed lines of a report as CSV, to fix the file in a spreadsheet program.
	 *
	 * @param resource              $stream    Open stream.
	 * @param Report                $report    Report of a check or an import.
	 * @param array<string, string> $labels    Action => translated result.
	 * @param string                $delimiter One of Csv::DELIMITERS.
	 *
	 * @return int Number of lines written.
	 */
	public function write_report( $stream, array $report, array $labels, string $delimiter = ';' ): int {
		$delimiter = in_array( $delimiter, Csv::DELIMITERS, true ) ? $delimiter : ';';

		$head = [ __( 'Line', 'sponman' ), __( 'Sponsor', 'sponman' ), __( 'Result', 'sponman' ), __( 'Remarks', 'sponman' ) ];

		fwrite( $stream, "\xEF\xBB\xBF" . Csv::line( $head, $delimiter ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Writes to the download stream.

		foreach ( $report['rows'] as $row ) {
			$cells = [ (string) $row['line'], $row['name'], $labels[ $row['action'] ] ?? $row['action'], implode( ' | ', $row['messages'] ) ];

			fwrite( $stream, Csv::line( $cells, $delimiter ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Writes to the download stream.
		}

		return count( $report['rows'] );
	}

	/**
	 * One row of a report.
	 *
	 * @param int          $line     Line number.
	 * @param string       $name     Sponsor name or number.
	 * @param string       $action   One of create, update, skip, error.
	 * @param list<string> $messages Remarks.
	 *
	 * @return RowResult
	 */
	private function result( int $line, string $name, string $action, array $messages ): array {
		return [
			'line'     => $line,
			'name'     => mb_substr( sanitize_text_field( $name ), 0, 100 ),
			'action'   => $action,
			'messages' => $messages,
		];
	}

	/**
	 * Values a file may contain for fields with fixed choices: stored key and translated label.
	 *
	 * @return array<string, array<string, string>>
	 */
	private function lookups(): array {
		$lookups = [
			'sponsor_type' => [],
			'status'       => [],
			'country'      => [],
			'categories'   => [],
			'projects'     => [],
			'is_public'    => [],
		];

		$choices = [
			'sponsor_type' => SponsorOptions::types(),
			'status'       => SponsorOptions::statuses(),
			'country'      => SponsorOptions::countries(),
		];

		foreach ( $choices as $field => $options ) {
			foreach ( $options as $key => $label ) {
				$lookups[ $field ][ SponsorFields::normalize( $label ) ]        = (string) $key;
				$lookups[ $field ][ SponsorFields::normalize( (string) $key ) ] = (string) $key;
			}
		}

		foreach ( $this->categories->all() as $category ) {
			$lookups['categories'][ SponsorFields::normalize( $category->slug ) ] = (string) $category->id;
			$lookups['categories'][ SponsorFields::normalize( $category->name ) ] = (string) $category->id;
		}

		foreach ( $this->projects->all() as $project ) {
			$lookups['projects'][ SponsorFields::normalize( $project->slug ) ] = (string) $project->id;
			$lookups['projects'][ SponsorFields::normalize( $project->name ) ] = (string) $project->id;
		}

		$yes = [ 'yes', 'y', 'ja', 'j', '1', 'true', 'x', __( 'Yes', 'sponman' ) ];
		$no  = [ 'no', 'n', 'nein', '0', 'false', __( 'No', 'sponman' ) ];

		foreach ( $yes as $word ) {
			$lookups['is_public'][ SponsorFields::normalize( $word ) ] = 'yes';
		}
		foreach ( $no as $word ) {
			$lookups['is_public'][ SponsorFields::normalize( $word ) ] = 'no';
		}

		return $lookups;
	}

	/**
	 * Reads a date written as 2026-03-31 or 31.03.2026.
	 *
	 * @param string $value Value from the file.
	 *
	 * @return string The date as Y-m-d, "" if it is not a real date.
	 */
	private function date( string $value ): string {
		foreach ( [ 'Y-m-d', 'd.m.Y', 'j.n.Y' ] as $format ) {
			$date = DateTimeImmutable::createFromFormat( '!' . $format, $value );

			if ( false !== $date && $date->format( $format ) === $value ) {
				return $date->format( 'Y-m-d' );
			}
		}

		return '';
	}

	/**
	 * Keeps only assignments to known fields, each field once.
	 *
	 * @param mixed $mapping Assignment: column index => field name.
	 * @param int   $columns Number of columns in the file.
	 *
	 * @return array<int, string>
	 */
	private function clean_mapping( mixed $mapping, int $columns ): array {
		$fields = SponsorFields::all();
		$clean  = [];
		$used   = [];

		for ( $index = 0; $index < $columns; $index++ ) {
			$field = is_array( $mapping ) && isset( $mapping[ $index ] ) && is_string( $mapping[ $index ] ) ? $mapping[ $index ] : '';

			if ( ! isset( $fields[ $field ] ) || isset( $used[ $field ] ) ) {
				$field = '';
			} else {
				$used[ $field ] = true;
			}

			$clean[ $index ] = $field;
		}

		return $clean;
	}
}
