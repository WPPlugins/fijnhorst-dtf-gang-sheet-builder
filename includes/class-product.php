<?php
/**
 * Product editor checkbox and the storefront button.
 *
 * @package GangsheetBuilderForDtf
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gangsheet_Fijnhorst_Product {
	/** @var Gangsheet_Fijnhorst_Api */
	private $api;

	public function __construct( Gangsheet_Fijnhorst_Api $api ) {
		$this->api = $api;
	}

	public function init() {
		add_action( 'woocommerce_product_options_general_product_data', array( $this, 'checkbox' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save' ) );
		add_action( 'wp', array( $this, 'maybe_replace_cart_button' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'wp_ajax_fijnhorst_gsb_create_session', array( $this, 'ajax_session' ) );
		add_action( 'wp_ajax_nopriv_fijnhorst_gsb_create_session', array( $this, 'ajax_session' ) );
	}

	public function checkbox() {
		woocommerce_wp_checkbox(
			array(
				'id'          => '_fijnhorst_gsb_enabled',
				'label'       => __( 'GangSheet Builder', 'fijnhorst-dtf-gang-sheet-builder' ),
				'description' => __( 'Enable GangSheet Builder on this simple product.', 'fijnhorst-dtf-gang-sheet-builder' ),
			)
		);
	}

	/**
	 * @param WC_Product $product
	 */
	public function save( $product ) {
		// WooCommerce verifies the product edit nonce before woocommerce_admin_process_product_object runs.
		$enabled = isset( $_POST['_fijnhorst_gsb_enabled'] ) ? 'yes' : 'no'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$product->update_meta_data( '_fijnhorst_gsb_enabled', $enabled );
	}

	public function maybe_replace_cart_button() {
		if ( ! is_product() ) {
			return;
		}
		$product = wc_get_product( get_queried_object_id() );
		if ( ! $product || $product->get_meta( '_fijnhorst_gsb_enabled' ) !== 'yes' || ! $product->is_type( 'simple' ) ) {
			return;
		}
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'button' ), 30 );
	}

	public function button() {
		global $product;
		if ( ! $product ) {
			return;
		}
		echo '<button type="button" class="button alt gangsheet-open" data-product-id="' . esc_attr( (string) $product->get_id() ) . '">';
		echo esc_html__( 'Open GangSheet Builder', 'fijnhorst-dtf-gang-sheet-builder' );
		echo '</button>';
		echo '<div class="gangsheet-modal" id="gangsheet-modal" hidden>';
		echo '<div class="gangsheet-modal-card" role="dialog" aria-modal="true" aria-label="' . esc_attr__( 'GangSheet Builder', 'fijnhorst-dtf-gang-sheet-builder' ) . '">';
		echo '<button type="button" class="gangsheet-close">' . esc_html__( 'Close', 'fijnhorst-dtf-gang-sheet-builder' ) . '</button>';
		echo '<iframe class="gangsheet-frame" title="' . esc_attr__( 'GangSheet Builder', 'fijnhorst-dtf-gang-sheet-builder' ) . '"></iframe>';
		echo '</div></div>';
	}

	public function assets() {
		if ( ! is_product() ) {
			return;
		}
		$product = wc_get_product( get_queried_object_id() );
		if ( ! $product || $product->get_meta( '_fijnhorst_gsb_enabled' ) !== 'yes' ) {
			return;
		}
		wp_enqueue_style( 'fijnhorst-gsb-storefront', GANGSHEET_FIJNHORST_URL . 'assets/css/storefront.css', array(), GANGSHEET_FIJNHORST_VERSION );
		wp_enqueue_script( 'fijnhorst-gsb-storefront', GANGSHEET_FIJNHORST_URL . 'assets/js/storefront.js', array(), GANGSHEET_FIJNHORST_VERSION, true );
		wp_localize_script(
			'fijnhorst-gsb-storefront',
			'fijnhorstGsbStore',
			array(
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'fijnhorst_gsb_storefront' ),
				'productId' => $product->get_id(),
				'i18n'      => array(
					'openFailed' => __( 'The builder could not be opened.', 'fijnhorst-dtf-gang-sheet-builder' ),
					'cartFailed' => __( 'The sheet was not added to the cart.', 'fijnhorst-dtf-gang-sheet-builder' ),
				),
			)
		);
	}

	public function ajax_session() {
		check_ajax_referer( 'fijnhorst_gsb_storefront', 'nonce' );
		$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
		$product    = wc_get_product( $product_id );
		if ( ! $product || $product->get_meta( '_fijnhorst_gsb_enabled' ) !== 'yes' || ! $product->is_type( 'simple' ) ) {
			wp_send_json_error( array( 'message' => __( 'GangSheet Builder is not enabled on this product.', 'fijnhorst-dtf-gang-sheet-builder' ) ), 400 );
		}
		$session = $this->api->create_session();
		if ( is_wp_error( $session ) ) {
			wp_send_json_error( array( 'message' => $session->get_error_message() ) );
		}
		if ( empty( $session['embedUrl'] ) ) {
			wp_send_json_error( array( 'message' => __( 'The builder did not return an embed address.', 'fijnhorst-dtf-gang-sheet-builder' ) ) );
		}
		wp_send_json_success(
			array(
				'embedUrl' => esc_url_raw( $session['embedUrl'] ),
			)
		);
	}
}
