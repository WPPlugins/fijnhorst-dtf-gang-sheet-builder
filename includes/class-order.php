<?php
/**
 * Paid orders: the service builds the print file, the shop owner gets a free email
 * with a preview, and the order screen releases the full-resolution file with a credit.
 *
 * @package GangsheetBuilderForDtf
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Order hooks, the order screen box and print-file downloads.
 */
class Gangsheet_Fijnhorst_Order {
	/**
	 * Service client.
	 *
	 * @var Gangsheet_Fijnhorst_Api
	 */
	private $api;

	/**
	 * @param Gangsheet_Fijnhorst_Api $api Service client.
	 */
	public function __construct( Gangsheet_Fijnhorst_Api $api ) {
		$this->api = $api;
	}

	/**
	 * Registers hooks.
	 */
	public function init() {
		add_action( 'woocommerce_order_status_processing', array( $this, 'notify' ) );
		add_action( 'woocommerce_order_status_completed', array( $this, 'notify' ) );
		add_action( 'woocommerce_payment_complete', array( $this, 'notify' ) );
		add_action( 'add_meta_boxes', array( $this, 'metabox' ) );
		add_action( 'admin_post_fijnhorst_gsb_download', array( $this, 'download' ) );
		add_action( 'admin_notices', array( $this, 'notice' ) );
	}

	/**
	 * Sends a paid order to the service and emails the shop owner a preview.
	 *
	 * @param int $order_id Order ID.
	 */
	public function notify( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || 'yes' === $order->get_meta( '_fijnhorst_gsb_notified' ) ) {
			return;
		}
		$sheets = array();
		foreach ( $order->get_items() as $item ) {
			if ( ! is_a( $item, 'WC_Order_Item_Product' ) ) {
				continue;
			}
			$sheet_id = (string) $item->get_meta( '_fijnhorst_gsb_sheet_id' );
			$token    = (string) $item->get_meta( '_fijnhorst_gsb_token' );
			if ( '' !== $sheet_id && '' !== $token ) {
				$sheets[] = array(
					'sheetId' => $sheet_id,
					'token'   => $token,
				);
			}
		}
		if ( ! $sheets ) {
			return;
		}
		$result = $this->api->notify_order( $order, $sheets );
		if ( is_wp_error( $result ) ) {
			$order->add_order_note(
				sprintf(
					/* translators: %s: error from the hosted builder */
					__( 'The gang sheet print file could not be prepared: %s', 'fijnhorst-dtf-gang-sheet-builder' ),
					$result->get_error_message()
				)
			);
			return;
		}
		$order->update_meta_data( '_fijnhorst_gsb_notified', 'yes' );
		$order->save();
		$order->add_order_note( __( 'The gang sheet print file is ready on the order screen.', 'fijnhorst-dtf-gang-sheet-builder' ) );
		$this->email_owner( $order, isset( $result['sheets'] ) && is_array( $result['sheets'] ) ? $result['sheets'] : array(), isset( $result['wallet'] ) ? $result['wallet'] : array() );
	}

	/**
	 * Free order notification to the shop's admin email address.
	 *
	 * @param WC_Order $order  Order.
	 * @param array    $sheets Sheets with label and previewUrl.
	 * @param array    $wallet Credit balance.
	 */
	private function email_owner( $order, $sheets, $wallet ) {
		$to = (string) get_option( 'admin_email' );
		if ( '' === $to ) {
			return;
		}
		$link = $order->get_edit_order_url();
		/* translators: 1: shop name, 2: order number */
		$subject = sprintf( __( '[%1$s] Gang sheet order #%2$s is ready', 'fijnhorst-dtf-gang-sheet-builder' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $order->get_order_number() );
		$html    = '<p>' . esc_html__( 'A paid order has a gang sheet. Here is a low-resolution preview:', 'fijnhorst-dtf-gang-sheet-builder' ) . '</p>';
		foreach ( $sheets as $sheet ) {
			$label = isset( $sheet['label'] ) ? (string) $sheet['label'] : '';
			$html .= '<p><strong>' . esc_html( $label ) . '</strong><br />';
			if ( ! empty( $sheet['previewUrl'] ) ) {
				$html .= '<img src="' . esc_url( $sheet['previewUrl'] ) . '" alt="' . esc_attr( $label ) . '" style="max-width:480px;height:auto;background:#f3efe6" />';
			}
			$html .= '</p>';
		}
		$html .= '<p><a href="' . esc_url( $link ) . '">' . esc_html__( 'Open the order to download the 300 DPI print file', 'fijnhorst-dtf-gang-sheet-builder' ) . '</a></p>';
		if ( isset( $wallet['total'] ) ) {
			$html .= '<p>' . esc_html(
				sprintf(
					/* translators: %d: number of credits */
					_n( 'Downloading uses 1 credit for this order. You have %d credit.', 'Downloading uses 1 credit for this order. You have %d credits.', (int) $wallet['total'], 'fijnhorst-dtf-gang-sheet-builder' ),
					(int) $wallet['total']
				)
			) . '</p>';
		}
		wp_mail( $to, $subject, $html, array( 'Content-Type: text/html; charset=UTF-8' ) );
	}

	/**
	 * Adds the print-file box to the order screen.
	 */
	public function metabox() {
		$screen = $this->order_screen();
		if ( '' === $screen ) {
			return;
		}
		add_meta_box(
			'gangsheet-fijnhorst',
			__( 'Gang sheet print files', 'fijnhorst-dtf-gang-sheet-builder' ),
			array( $this, 'render_metabox' ),
			$screen,
			'normal',
			'default'
		);
	}

	/**
	 * @param WP_Post|WC_Order $post_or_order Order or post.
	 */
	public function render_metabox( $post_or_order ) {
		$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );
		if ( ! $order ) {
			return;
		}
		$found = false;
		foreach ( $order->get_items() as $item ) {
			if ( ! is_a( $item, 'WC_Order_Item_Product' ) ) {
				continue;
			}
			$sheet_id = (string) $item->get_meta( '_fijnhorst_gsb_sheet_id' );
			if ( '' === $sheet_id ) {
				continue;
			}
			$found = true;
			echo '<div class="gangsheet-order-file">';
			$label = (string) $item->get_meta( '_fijnhorst_gsb_label' );
			$this->render_sheet( $order, $sheet_id, $label, (string) $item->get_meta( '_fijnhorst_gsb_preview' ) );
			echo '</div>';
		}
		if ( ! $found ) {
			echo '<p>' . esc_html__( 'This order has no gang sheet.', 'fijnhorst-dtf-gang-sheet-builder' ) . '</p>';
		} elseif ( 'yes' === $order->get_meta( '_fijnhorst_gsb_released' ) ) {
			echo '<p class="description">' . esc_html__( 'The print files of this order are paid for. Downloading again is free.', 'fijnhorst-dtf-gang-sheet-builder' ) . '</p>';
		} else {
			echo '<p class="description">' . esc_html__( 'Downloading or emailing the 300 DPI files uses 1 credit for this order, whatever the size. Free monthly credits are used first, and later downloads of this order are free.', 'fijnhorst-dtf-gang-sheet-builder' ) . ' <a href="' . esc_url( Gangsheet_Fijnhorst_Settings::page_url() ) . '">' . esc_html__( 'Credits', 'fijnhorst-dtf-gang-sheet-builder' ) . '</a></p>';
		}
	}

	/**
	 * @param WC_Order $order    Order.
	 * @param string   $sheet_id Sheet ID.
	 * @param string   $label    Size label.
	 * @param string   $preview  Low-resolution preview URL.
	 */
	private function render_sheet( $order, $sheet_id, $label, $preview ) {
		echo '<div class="gangsheet-order-line">';
		if ( '' !== $preview ) {
			echo '<img src="' . esc_url( $preview ) . '" alt="" width="120" height="120" style="object-fit:contain;background:#f3efe6" />';
		}
		echo '<p><strong>' . esc_html( '' !== $label ? $label : $sheet_id ) . '</strong></p>';
		if ( ! $order->is_paid() ) {
			echo '<p>' . esc_html__( 'The 300 DPI file is available once the order is paid.', 'fijnhorst-dtf-gang-sheet-builder' ) . '</p>';
		} else {
			$order_id = $order->get_id();
			echo '<p>';
			echo '<a class="button" href="' . esc_url( $this->action_url( $order_id, $sheet_id, 'png', 'download' ) ) . '">' . esc_html__( 'Download 300 DPI PNG', 'fijnhorst-dtf-gang-sheet-builder' ) . '</a> ';
			echo '<a class="button" href="' . esc_url( $this->action_url( $order_id, $sheet_id, 'pdf', 'download' ) ) . '">' . esc_html__( 'Download PDF', 'fijnhorst-dtf-gang-sheet-builder' ) . '</a> ';
			echo '<a class="button" href="' . esc_url( $this->action_url( $order_id, $sheet_id, 'png', 'email' ) ) . '">' . esc_html__( 'Email me the file link', 'fijnhorst-dtf-gang-sheet-builder' ) . '</a>';
			echo '</p>';
		}
		echo '</div>';
	}

	/**
	 * @param int    $order_id Order ID.
	 * @param string $sheet_id Sheet ID.
	 * @param string $format   png or pdf.
	 * @param string $purpose  download or email.
	 * @return string
	 */
	private function action_url( $order_id, $sheet_id, $format, $purpose ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action'   => 'fijnhorst_gsb_download',
					'order_id' => absint( $order_id ),
					'sheet_id' => rawurlencode( $sheet_id ),
					'format'   => $format,
					'purpose'  => $purpose,
				),
				admin_url( 'admin-post.php' )
			),
			'fijnhorst_gsb_download_' . $sheet_id
		);
	}

	/**
	 * Downloads or emails the full-resolution print file. The file stays on the
	 * hosted builder until this point; the service uses a credit the first time.
	 */
	public function download() {
		$sheet_id = isset( $_GET['sheet_id'] ) ? sanitize_text_field( wp_unslash( $_GET['sheet_id'] ) ) : '';
		$order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
		$format   = ( isset( $_GET['format'] ) && 'pdf' === sanitize_key( wp_unslash( $_GET['format'] ) ) ) ? 'pdf' : 'png';
		$purpose  = ( isset( $_GET['purpose'] ) && 'email' === sanitize_key( wp_unslash( $_GET['purpose'] ) ) ) ? 'email' : 'download';
		check_admin_referer( 'fijnhorst_gsb_download_' . $sheet_id );
		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			wp_die( esc_html__( 'You cannot download print files.', 'fijnhorst-dtf-gang-sheet-builder' ) );
		}
		$order = wc_get_order( $order_id );
		if ( ! $order || ! $order->is_paid() || ! $this->order_has_sheet( $order, $sheet_id ) ) {
			wp_die( esc_html__( 'That print file is not on a paid order.', 'fijnhorst-dtf-gang-sheet-builder' ) );
		}
		if ( 'yes' !== $order->get_meta( '_fijnhorst_gsb_notified' ) ) {
			$this->notify( $order_id );
			$order = wc_get_order( $order_id );
		}
		$link = $this->api->file_link( $order_id, $sheet_id, $format, $purpose );
		if ( is_wp_error( $link ) ) {
			if ( 402 === $this->api->status( $link ) ) {
				wp_die(
					wp_kses_post(
						'<p>' . esc_html( $link->get_error_message() ) . '</p><p><a class="button button-primary" href="' . esc_url( Gangsheet_Fijnhorst_Settings::page_url() ) . '">' . esc_html__( 'Buy credits', 'fijnhorst-dtf-gang-sheet-builder' ) . '</a></p>'
					),
					esc_html__( 'No credits left', 'fijnhorst-dtf-gang-sheet-builder' ),
					array( 'response' => 402 )
				);
			}
			wp_die( esc_html( $link->get_error_message() ) );
		}
		if ( empty( $link['url'] ) || ! $this->api->host_is_allowed( $link['url'] ) ) {
			wp_die( esc_html__( 'The download host does not match the builder URL.', 'fijnhorst-dtf-gang-sheet-builder' ) );
		}
		if ( 'yes' !== $order->get_meta( '_fijnhorst_gsb_released' ) ) {
			$order->update_meta_data( '_fijnhorst_gsb_released', 'yes' );
			$order->save();
			if ( ! empty( $link['charged'] ) ) {
				$order->add_order_note( __( 'Gang sheet print files released (1 credit used).', 'fijnhorst-dtf-gang-sheet-builder' ) );
			}
		}
		if ( 'email' === $purpose ) {
			$to = (string) get_option( 'admin_email' );
			/* translators: %s: order number */
			$subject = sprintf( __( 'Print file for gang sheet order #%s', 'fijnhorst-dtf-gang-sheet-builder' ), $order->get_order_number() );
			$days    = isset( $link['expiresInSeconds'] ) ? max( 1, (int) round( (int) $link['expiresInSeconds'] / DAY_IN_SECONDS ) ) : 7;
			$message = sprintf(
				/* translators: 1: download link, 2: number of days */
				__( "Download the 300 DPI print file here:\n%1\$s\n\nThe link works for %2\$d days.", 'fijnhorst-dtf-gang-sheet-builder' ),
				esc_url_raw( $link['url'] ),
				$days
			);
			$sent = wp_mail( $to, $subject, $message );
			wp_safe_redirect( add_query_arg( 'fijnhorst_gsb_mailed', $sent ? '1' : '0', $order->get_edit_order_url() ) );
			exit;
		}
		// The file lives on the builder host, which is not this shop. Allow only that host for this redirect.
		$host = wp_parse_url( $link['url'], PHP_URL_HOST );
		add_filter(
			'allowed_redirect_hosts',
			static function ( $hosts ) use ( $host ) {
				$hosts[] = $host;
				return $hosts;
			}
		);
		wp_safe_redirect( esc_url_raw( $link['url'] ) );
		exit;
	}

	/**
	 * Notice after emailing a file link.
	 */
	public function notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		if ( ! isset( $_GET['fijnhorst_gsb_mailed'] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$ok = '1' === sanitize_key( wp_unslash( $_GET['fijnhorst_gsb_mailed'] ) );
		echo '<div class="notice ' . ( $ok ? 'notice-success' : 'notice-error' ) . ' is-dismissible"><p>';
		echo $ok ? esc_html__( 'The print file link was emailed to the admin address.', 'fijnhorst-dtf-gang-sheet-builder' ) : esc_html__( 'WordPress could not send the email.', 'fijnhorst-dtf-gang-sheet-builder' );
		echo '</p></div>';
	}

	/**
	 * @param WC_Order $order    Order.
	 * @param string   $sheet_id Sheet ID.
	 * @return bool
	 */
	private function order_has_sheet( $order, $sheet_id ) {
		foreach ( $order->get_items() as $item ) {
			if ( is_a( $item, 'WC_Order_Item_Product' ) && (string) $item->get_meta( '_fijnhorst_gsb_sheet_id' ) === $sheet_id ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * @return string
	 */
	private function order_screen() {
		if ( function_exists( 'wc_get_page_screen_id' ) ) {
			return wc_get_page_screen_id( 'shop-order' );
		}
		return 'shop_order';
	}
}
