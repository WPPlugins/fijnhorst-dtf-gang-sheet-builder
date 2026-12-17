<?php
/**
 * Puts a verified sheet into the native WooCommerce cart.
 * The price comes from the signed token, not from the browser.
 *
 * @package GangsheetBuilderForDtf
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gangsheet_Fijnhorst_Cart {
	/** @var Gangsheet_Fijnhorst_Api */
	private $api;

	public function __construct( Gangsheet_Fijnhorst_Api $api ) {
		$this->api = $api;
	}

	public function init() {
		add_action( 'wp_ajax_fijnhorst_gsb_add_to_cart', array( $this, 'ajax_add' ) );
		add_action( 'wp_ajax_nopriv_fijnhorst_gsb_add_to_cart', array( $this, 'ajax_add' ) );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'price' ), 20 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'item_data' ), 10, 2 );
		add_filter( 'woocommerce_cart_item_thumbnail', array( $this, 'thumbnail' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'order_item' ), 10, 3 );
	}

	public function ajax_add() {
		check_ajax_referer( 'fijnhorst_gsb_storefront', 'nonce' );
		$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
		$token      = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		$token      = trim( $token );
		if ( ! preg_match( '/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/', $token ) ) {
			wp_send_json_error( array( 'message' => __( 'The sheet token was not valid.', 'fijnhorst-dtf-gang-sheet-builder' ) ), 400 );
		}

		$product = wc_get_product( $product_id );
		if ( ! $product || $product->get_meta( '_fijnhorst_gsb_enabled' ) !== 'yes' || ! $product->is_type( 'simple' ) ) {
			wp_send_json_error( array( 'message' => __( 'This product cannot take a gang sheet.', 'fijnhorst-dtf-gang-sheet-builder' ) ), 400 );
		}

		$verified = $this->api->verify_cart( $token );
		if ( is_wp_error( $verified ) ) {
			wp_send_json_error( array( 'message' => $verified->get_error_message() ) );
		}
		if ( empty( $verified['sheetId'] ) || ! isset( $verified['label'], $verified['price'] ) ) {
			wp_send_json_error( array( 'message' => __( 'The builder did not confirm the sheet.', 'fijnhorst-dtf-gang-sheet-builder' ) ) );
		}
		$verified['previewUrl'] = isset( $verified['previewUrl'] ) ? (string) $verified['previewUrl'] : '';

		$added = WC()->cart->add_to_cart(
			$product_id,
			1,
			0,
			array(),
			array(
				'fijnhorst_gsb_token'    => $token,
				'fijnhorst_gsb_sheet_id' => sanitize_text_field( $verified['sheetId'] ),
				'fijnhorst_gsb_label'    => sanitize_text_field( $verified['label'] ),
				'fijnhorst_gsb_price'    => wc_format_decimal( $verified['price'] ),
				'fijnhorst_gsb_preview'  => esc_url_raw( $verified['previewUrl'] ),
				'fijnhorst_gsb_unique'   => sanitize_text_field( $verified['sheetId'] ),
			)
		);

		if ( ! $added ) {
			wp_send_json_error( array( 'message' => __( 'WooCommerce could not add the sheet to the cart.', 'fijnhorst-dtf-gang-sheet-builder' ) ) );
		}

		wp_send_json_success(
			array(
				'cartUrl' => wc_get_cart_url(),
				'message' => __( 'Added to cart.', 'fijnhorst-dtf-gang-sheet-builder' ),
			)
		);
	}

	/**
	 * @param WC_Cart $cart
	 */
	public function price( $cart ) {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}
		foreach ( $cart->get_cart() as $item ) {
			if ( isset( $item['fijnhorst_gsb_price'] ) && isset( $item['data'] ) && is_object( $item['data'] ) ) {
				$item['data']->set_price( (float) $item['fijnhorst_gsb_price'] );
			}
		}
	}

	/**
	 * @param array $data
	 * @param array $item
	 * @return array
	 */
	public function item_data( $data, $item ) {
		if ( ! empty( $item['fijnhorst_gsb_label'] ) ) {
			$data[] = array(
				'name'  => __( 'Sheet', 'fijnhorst-dtf-gang-sheet-builder' ),
				'value' => esc_html( $item['fijnhorst_gsb_label'] ),
			);
		}
		return $data;
	}

	/**
	 * @param string $thumbnail
	 * @param array  $item
	 * @return string
	 */
	public function thumbnail( $thumbnail, $item ) {
		if ( empty( $item['fijnhorst_gsb_preview'] ) ) {
			return $thumbnail;
		}
		return '<img src="' . esc_url( $item['fijnhorst_gsb_preview'] ) . '" alt="" class="gangsheet-cart-thumb" />';
	}

	/**
	 * @param WC_Order_Item_Product $item
	 * @param string                $cart_item_key
	 * @param array                 $values
	 */
	public function order_item( $item, $cart_item_key, $values ) {
		unset( $cart_item_key );
		if ( empty( $values['fijnhorst_gsb_sheet_id'] ) ) {
			return;
		}
		$item->add_meta_data( __( 'Sheet size', 'fijnhorst-dtf-gang-sheet-builder' ), $values['fijnhorst_gsb_label'], true );
		$item->add_meta_data( '_fijnhorst_gsb_label', $values['fijnhorst_gsb_label'], true );
		$item->add_meta_data( '_fijnhorst_gsb_sheet_id', $values['fijnhorst_gsb_sheet_id'], true );
		$item->add_meta_data( '_fijnhorst_gsb_token', $values['fijnhorst_gsb_token'], true );
		$item->add_meta_data( '_fijnhorst_gsb_preview', $values['fijnhorst_gsb_preview'], true );
	}
}
