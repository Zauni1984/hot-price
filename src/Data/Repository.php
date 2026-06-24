<?php
/**
 * Repository for plugin custom tables.
 *
 * All queries use $wpdb->prepare with placeholders.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Data;

use HotPrice\Data\Models\PriceSnapshot;
use HotPrice\Data\Models\ScanLog;
use HotPrice\Data\Models\Suggestion;

defined( 'ABSPATH' ) || exit;

final class Repository {

	public function suggestions_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'hp_suggestions';
	}

	public function snapshots_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'hp_price_snapshots';
	}

	public function logs_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'hp_scan_logs';
	}

	public function insert_suggestion( Suggestion $suggestion ): int {
		global $wpdb;
		$wpdb->insert( $this->suggestions_table(), $suggestion->to_row() ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->insert_id;
	}

	public function update_suggestion_status( int $id, string $status, ?int $user_id = null ): void {
		global $wpdb;
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$this->suggestions_table(),
			[
				'status'     => $status,
				'decided_at' => current_time( 'mysql', true ),
				'decided_by' => $user_id,
			],
			[ 'id' => $id ],
			[ '%s', '%s', '%d' ],
			[ '%d' ]
		);
	}

	public function find_suggestion( int $id ): ?Suggestion {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . $this->suggestions_table() . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ? Suggestion::from_row( $row ) : null;
	}

	/**
	 * @return array{rows: list<Suggestion>, total: int}
	 */
	public function list_suggestions( array $args = [] ): array {
		global $wpdb;
		$args = wp_parse_args(
			$args,
			[
				'status'   => 'pending',
				'per_page' => 20,
				'page'     => 1,
				'orderby'  => 'created_at',
				'order'    => 'DESC',
				'search'   => '',
			]
		);

		$where  = [ '1=1' ];
		$values = [];

		if ( '' !== $args['status'] && 'all' !== $args['status'] ) {
			$where[]  = 'status = %s';
			$values[] = $args['status'];
		}
		if ( '' !== $args['search'] ) {
			$where[]  = 'product_id IN (SELECT ID FROM ' . $wpdb->posts . ' WHERE post_title LIKE %s)';
			$values[] = '%' . $wpdb->esc_like( (string) $args['search'] ) . '%';
		}

		$orderby = in_array( $args['orderby'], [ 'created_at', 'product_id', 'status' ], true ) ? $args['orderby'] : 'created_at';
		$order   = 'ASC' === strtoupper( (string) $args['order'] ) ? 'ASC' : 'DESC';
		$per     = max( 1, (int) $args['per_page'] );
		$page    = max( 1, (int) $args['page'] );
		$offset  = ( $page - 1 ) * $per;

		$where_sql = implode( ' AND ', $where );

		$sql_rows  = 'SELECT * FROM ' . $this->suggestions_table() . ' WHERE ' . $where_sql . " ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
		$sql_count = 'SELECT COUNT(*) FROM ' . $this->suggestions_table() . ' WHERE ' . $where_sql;

		$rows_values  = array_merge( $values, [ $per, $offset ] );
		$count_values = $values;

		$rows = $wpdb->get_results( $wpdb->prepare( $sql_rows, $rows_values ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$total = $count_values
			? (int) $wpdb->get_var( $wpdb->prepare( $sql_count, $count_values ) ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			: (int) $wpdb->get_var( $sql_count ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared

		$out = [];
		foreach ( (array) $rows as $row ) {
			$out[] = Suggestion::from_row( $row );
		}

		return [
			'rows'  => $out,
			'total' => $total,
		];
	}

	public function find_pending_for_product( int $product_id, int $variation_id ): ?Suggestion {
		global $wpdb;
		$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				'SELECT * FROM ' . $this->suggestions_table() . ' WHERE product_id = %d AND variation_id = %d AND status = %s ORDER BY created_at DESC LIMIT 1', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$product_id,
				$variation_id,
				Suggestion::STATUS_PENDING
			),
			ARRAY_A
		);
		return $row ? Suggestion::from_row( $row ) : null;
	}

	public function insert_snapshot( PriceSnapshot $snapshot ): int {
		global $wpdb;
		$wpdb->insert( $this->snapshots_table(), $snapshot->to_row() ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->insert_id;
	}

	/**
	 * @return list<PriceSnapshot>
	 */
	public function latest_snapshots( int $product_id, int $variation_id, int $limit = 20 ): array {
		global $wpdb;
		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				'SELECT * FROM ' . $this->snapshots_table() . ' WHERE product_id = %d AND variation_id = %d ORDER BY fetched_at DESC LIMIT %d', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$product_id,
				$variation_id,
				max( 1, $limit )
			),
			ARRAY_A
		);
		$out = [];
		foreach ( (array) $rows as $row ) {
			$out[] = PriceSnapshot::from_row( $row );
		}
		return $out;
	}

	public function insert_log( ScanLog $log ): int {
		global $wpdb;
		$wpdb->insert( $this->logs_table(), $log->to_row() ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->insert_id;
	}

	public function purge_old_logs( int $days ): int {
		global $wpdb;
		$days = max( 1, $days );
		$cut  = gmdate( 'Y-m-d H:i:s', time() - ( $days * DAY_IN_SECONDS ) );
		return (int) $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				'DELETE FROM ' . $this->logs_table() . ' WHERE created_at < %s', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$cut
			)
		);
	}

	public function count_pending(): int {
		global $wpdb;
		return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				'SELECT COUNT(*) FROM ' . $this->suggestions_table() . ' WHERE status = %s', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				Suggestion::STATUS_PENDING
			)
		);
	}

	public function count_snapshots_since( string $since_mysql ): int {
		global $wpdb;
		return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				'SELECT COUNT(DISTINCT product_id, variation_id) FROM ' . $this->snapshots_table() . ' WHERE fetched_at >= %s', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$since_mysql
			)
		);
	}

	/**
	 * @return list<array{provider:string, query:string, http_status:int, result_count:int, duration_ms:int, error:?string, created_at:string}>
	 */
	public function recent_logs( int $limit = 100 ): array {
		global $wpdb;
		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				'SELECT provider, query, http_status, result_count, duration_ms, error, created_at FROM ' . $this->logs_table() . ' ORDER BY created_at DESC LIMIT %d', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				max( 1, $limit )
			),
			ARRAY_A
		);
		return is_array( $rows ) ? $rows : [];
	}

	public function rollback_applied( int $hours ): int {
		global $wpdb;
		$hours = max( 1, $hours );
		$cut   = gmdate( 'Y-m-d H:i:s', time() - ( $hours * HOUR_IN_SECONDS ) );
		$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				'SELECT id, product_id, variation_id FROM ' . $this->suggestions_table() . " WHERE status = 'applied' AND decided_at >= %s ORDER BY decided_at DESC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$cut
			),
			ARRAY_A
		);
		return is_array( $rows ) ? count( $rows ) : 0;
	}
}
