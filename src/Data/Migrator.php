<?php
/**
 * Schema migrator using dbDelta.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Data;

defined( 'ABSPATH' ) || exit;

final class Migrator {

	public function install(): void {
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		global $wpdb;

		$charset = $wpdb->get_charset_collate();
		$prefix  = $wpdb->prefix;

		$sql = [];

		$sql[] = "CREATE TABLE {$prefix}hp_suggestions (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			product_id BIGINT(20) UNSIGNED NOT NULL,
			variation_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			current_regular_net DECIMAL(20,6) NOT NULL DEFAULT 0,
			current_sale_net DECIMAL(20,6) DEFAULT NULL,
			suggested_regular_net DECIMAL(20,6) DEFAULT NULL,
			suggested_sale_net DECIMAL(20,6) DEFAULT NULL,
			sale_from DATETIME DEFAULT NULL,
			sale_to DATETIME DEFAULT NULL,
			competitor_min_gross DECIMAL(20,6) NOT NULL DEFAULT 0,
			competitor_min_net DECIMAL(20,6) NOT NULL DEFAULT 0,
			competitor_sample_json LONGTEXT NULL,
			strategy_key VARCHAR(64) NOT NULL DEFAULT '',
			status VARCHAR(20) NOT NULL DEFAULT 'pending',
			created_at DATETIME NOT NULL,
			decided_at DATETIME DEFAULT NULL,
			decided_by BIGINT(20) UNSIGNED DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY status_product (status, product_id),
			KEY product_variation (product_id, variation_id),
			KEY created_at (created_at)
		) {$charset};";

		$sql[] = "CREATE TABLE {$prefix}hp_price_snapshots (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			product_id BIGINT(20) UNSIGNED NOT NULL,
			variation_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			provider VARCHAR(40) NOT NULL,
			external_id VARCHAR(190) NOT NULL DEFAULT '',
			title TEXT NULL,
			url TEXT NULL,
			price_gross DECIMAL(20,6) NOT NULL DEFAULT 0,
			currency CHAR(3) NOT NULL DEFAULT 'EUR',
			shipping_gross DECIMAL(20,6) DEFAULT NULL,
			match_score TINYINT UNSIGNED NOT NULL DEFAULT 0,
			match_type VARCHAR(10) NOT NULL DEFAULT 'title',
			fetched_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY product_variation_time (product_id, variation_id, fetched_at),
			KEY provider_time (provider, fetched_at)
		) {$charset};";

		$sql[] = "CREATE TABLE {$prefix}hp_scan_logs (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			provider VARCHAR(40) NOT NULL,
			query TEXT NULL,
			http_status SMALLINT NOT NULL DEFAULT 0,
			result_count INT NOT NULL DEFAULT 0,
			duration_ms INT NOT NULL DEFAULT 0,
			error TEXT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY created_at (created_at)
		) {$charset};";

		foreach ( $sql as $statement ) {
			dbDelta( $statement );
		}

		update_option( 'hot_price_db_version', HOT_PRICE_DB_VERSION, false );
	}

	public function maybe_upgrade(): void {
		$installed = get_option( 'hot_price_db_version', '0' );
		if ( version_compare( (string) $installed, HOT_PRICE_DB_VERSION, '<' ) ) {
			$this->install();
		}
	}
}
