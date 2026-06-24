<?php
/**
 * Product edit screen metabox.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Admin;

use HotPrice\Data\Repository;
use HotPrice\Security\Capabilities;
use HotPrice\Security\Nonce;
use HotPrice\Security\Sanitizer;

defined( 'ABSPATH' ) || exit;

final class ProductMetabox {

	public function hook(): void {
		add_action( 'add_meta_boxes', [ $this, 'register' ] );
		add_action( 'save_post_product', [ $this, 'save' ], 10, 2 );
	}

	public function register(): void {
		add_meta_box(
			'hot_price_metabox',
			__( 'Hot Price', 'hot-price' ),
			[ $this, 'render' ],
			'product',
			'side',
			'default'
		);
	}

	public function render( \WP_Post $post ): void {
		if ( ! Capabilities::user_can_review() ) {
			return;
		}
		$product  = wc_get_product( $post->ID );
		$exclude  = $product ? '1' === (string) $product->get_meta( '_hot_price_exclude' ) : false;
		$override = $product ? $product->get_meta( '_hot_price_override' ) : [];
		if ( ! is_array( $override ) ) {
			$override = [];
		}
		$snapshots = ( new Repository() )->latest_snapshots( $post->ID, 0, 5 );

		require HOT_PRICE_PATH . 'templates/admin/product-metabox.php';
	}

	public function save( int $post_id, \WP_Post $post ): void {
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! Capabilities::user_can_review() ) {
			return;
		}
		if ( ! current_user_can( 'edit_product', $post_id ) ) {
			return;
		}
		if ( empty( $_POST['_hot_price_metabox_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_POST['_hot_price_metabox_nonce'] ) ), Nonce::ACTION_METABOX ) ) {
			return;
		}

		$exclude = ! empty( $_POST['hot_price_exclude'] );
		update_post_meta( $post_id, '_hot_price_exclude', $exclude ? '1' : '0' );

		$override = [];
		if ( isset( $_POST['hot_price_override_undercut'] ) && '' !== $_POST['hot_price_override_undercut'] ) {
			$override['undercut'] = Sanitizer::percent( wp_unslash( $_POST['hot_price_override_undercut'] ) );
		}
		if ( isset( $_POST['hot_price_override_floor'] ) && '' !== $_POST['hot_price_override_floor'] ) {
			$override['floor'] = Sanitizer::decimal( wp_unslash( $_POST['hot_price_override_floor'] ), 2 );
		}

		if ( empty( $override ) ) {
			delete_post_meta( $post_id, '_hot_price_override' );
		} else {
			update_post_meta( $post_id, '_hot_price_override', $override );
		}

		unset( $post );
	}
}
