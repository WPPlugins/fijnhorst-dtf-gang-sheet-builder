<?php
/**
 * WooCommerce → GangSheet Builder settings.
 *
 * @package GangsheetBuilderForDtf
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gangsheet_Fijnhorst_Settings {
	const OPTION = 'gangsheet_fijnhorst_settings';

	/** @var Gangsheet_Fijnhorst_Api */
	private $api;

	public function __construct( Gangsheet_Fijnhorst_Api $api ) {
		$this->api = $api;
	}

	public function init() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_post_fijnhorst_gsb_buy', array( $this, 'buy' ) );
	}

	public static function defaults() {
		return array(
			'api_url'        => 'https://builder.fijnhorst.co.za',
			'unit'           => 'metric',
			'gap_mm'         => 5,
			'margin_mm'      => 6,
			'bleed_mm'       => 3,
			'roll_width_mm'  => 570,
			'output_format'  => 'both',
			'auto_mirror'    => 1,
			'chrome'         => 'light',
			'accent'         => '#2563EB',
			'logo_id'        => 0,
			'logo_url'       => '',
			'sizes_metric'   => array(
				array(
					'id'        => 'roll-1m',
					'label'     => '570 mm × 1 meter',
					'width_mm'  => 570,
					'height_mm' => 1000,
					'price'     => '25.00',
				),
				array(
					'id'        => 'roll-half',
					'label'     => '570 mm × 0.5 meter',
					'width_mm'  => 570,
					'height_mm' => 500,
					'price'     => '15.00',
				),
				array(
					'id'        => 'a3',
					'label'     => 'A3',
					'width_mm'  => 297,
					'height_mm' => 420,
					'price'     => '8.00',
				),
				array(
					'id'        => 'a4',
					'label'     => 'A4',
					'width_mm'  => 210,
					'height_mm' => 297,
					'price'     => '5.00',
				),
			),
			'sizes_imperial' => array(
				array(
					'id'        => '22x24',
					'label'     => '22 in × 24 in',
					'width_mm'  => 558.8,
					'height_mm' => 609.6,
					'price'     => '18.00',
				),
				array(
					'id'        => '22x36',
					'label'     => '22 in × 36 in',
					'width_mm'  => 558.8,
					'height_mm' => 914.4,
					'price'     => '28.00',
				),
				array(
					'id'        => '22x60',
					'label'     => '22 in × 60 in',
					'width_mm'  => 558.8,
					'height_mm' => 1524,
					'price'     => '45.00',
				),
			),
		);
	}

	public static function get() {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		return array_merge( self::defaults(), $stored );
	}

	/**
	 * The plugin's admin page.
	 *
	 * @return string
	 */
	public static function page_url() {
		return admin_url( 'admin.php?page=fijnhorst-gsb-settings' );
	}

	/**
	 * Starts a Polar checkout for a credit pack.
	 */
	public function buy() {
		check_admin_referer( 'fijnhorst_gsb_buy' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You cannot manage this shop.', 'fijnhorst-dtf-gang-sheet-builder' ) );
		}
		$pack     = isset( $_POST['pack'] ) ? sanitize_key( wp_unslash( $_POST['pack'] ) ) : '';
		$checkout = $this->api->checkout( $pack, self::page_url() );
		if ( is_wp_error( $checkout ) || empty( $checkout['url'] ) ) {
			wp_die( esc_html( is_wp_error( $checkout ) ? $checkout->get_error_message() : __( 'The checkout could not be started.', 'fijnhorst-dtf-gang-sheet-builder' ) ) );
		}
		$host = wp_parse_url( $checkout['url'], PHP_URL_HOST );
		if ( ! is_string( $host ) || ! preg_match( '/(^|\.)polar\.sh$/', $host ) ) {
			wp_die( esc_html__( 'The checkout address was not expected.', 'fijnhorst-dtf-gang-sheet-builder' ) );
		}
		add_filter(
			'allowed_redirect_hosts',
			static function ( $hosts ) use ( $host ) {
				$hosts[] = $host;
				return $hosts;
			}
		);
		wp_safe_redirect( esc_url_raw( $checkout['url'] ) );
		exit;
	}

	/**
	 * Credit balance, Buy buttons and recent orders.
	 */
	private function render_credits() {
		$notice = '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Return from the Polar checkout; the service checks the checkout belongs to this shop.
		if ( isset( $_GET['fijnhorst_gsb_checkout'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$checkout_id = sanitize_text_field( wp_unslash( $_GET['fijnhorst_gsb_checkout'] ) );
			$claim       = $this->api->claim_checkout( $checkout_id );
			if ( is_wp_error( $claim ) ) {
				$notice = $claim->get_error_message();
			} elseif ( ! empty( $claim['granted'] ) ) {
				/* translators: %d: number of credits */
				$notice = sprintf( __( 'Thank you. %d credits were added.', 'fijnhorst-dtf-gang-sheet-builder' ), (int) $claim['granted'] );
			} elseif ( ! empty( $claim['duplicate'] ) ) {
				$notice = __( 'Thank you. The credits from this checkout are in your balance.', 'fijnhorst-dtf-gang-sheet-builder' );
			} else {
				$notice = __( 'The payment is still being confirmed. Your credits will appear shortly.', 'fijnhorst-dtf-gang-sheet-builder' );
			}
		}
		$data = $this->api->wallet();
		?>
		<h2><?php echo esc_html__( 'Print-file credits', 'fijnhorst-dtf-gang-sheet-builder' ); ?></h2>
		<?php if ( '' !== $notice ) : ?>
			<div class="notice notice-info inline"><p><?php echo esc_html( $notice ); ?></p></div>
		<?php endif; ?>
		<p class="description"><?php echo esc_html__( 'The builder, every size and format, order emails and previews are free. Downloading or emailing the 300 DPI print files of an order uses 1 credit, whatever the size. Every shop gets 3 free credits each calendar month (they do not roll over); bought credits never expire. Free credits are used first.', 'fijnhorst-dtf-gang-sheet-builder' ); ?></p>
		<?php
		if ( is_wp_error( $data ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html( $data->get_error_message() ) . '</p></div>';
			return;
		}
		$wallet = isset( $data['wallet'] ) ? $data['wallet'] : array();
		?>
		<table class="widefat striped gangsheet-wallet">
			<tbody>
				<tr><th><?php echo esc_html__( 'Credits available', 'fijnhorst-dtf-gang-sheet-builder' ); ?></th><td><strong><?php echo esc_html( (string) ( isset( $wallet['total'] ) ? (int) $wallet['total'] : 0 ) ); ?></strong></td></tr>
				<tr><th><?php echo esc_html__( 'Free this month', 'fijnhorst-dtf-gang-sheet-builder' ); ?></th><td>
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: free credits left, 2: free credits per month */
							__( '%1$d of %2$d left', 'fijnhorst-dtf-gang-sheet-builder' ),
							isset( $wallet['freeRemaining'] ) ? (int) $wallet['freeRemaining'] : 0,
							isset( $wallet['freeMonthly'] ) ? (int) $wallet['freeMonthly'] : 3
						)
					);
					?>
				</td></tr>
				<tr><th><?php echo esc_html__( 'Bought credits', 'fijnhorst-dtf-gang-sheet-builder' ); ?></th><td><?php echo esc_html( (string) ( isset( $wallet['purchased'] ) ? (int) $wallet['purchased'] : 0 ) ); ?></td></tr>
			</tbody>
		</table>
		<?php if ( ! empty( $data['packs'] ) ) : ?>
			<p class="gangsheet-packs">
				<?php foreach ( $data['packs'] as $pack ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" target="_blank" style="display:inline-block;margin:0 8px 8px 0">
						<input type="hidden" name="action" value="fijnhorst_gsb_buy" />
						<input type="hidden" name="pack" value="<?php echo esc_attr( (string) $pack['id'] ); ?>" />
						<?php wp_nonce_field( 'fijnhorst_gsb_buy' ); ?>
						<button type="submit" class="button">
							<?php
							echo esc_html(
								sprintf(
									/* translators: 1: number of credits, 2: price in US dollars */
									__( 'Buy %1$d credits for $%2$s', 'fijnhorst-dtf-gang-sheet-builder' ),
									(int) $pack['credits'],
									number_format_i18n( (float) $pack['priceUsd'] )
								)
							);
							?>
						</button>
					</form>
				<?php endforeach; ?>
			</p>
			<p class="description"><?php echo esc_html__( 'One-time payments in US dollars through Polar. No subscription.', 'fijnhorst-dtf-gang-sheet-builder' ); ?></p>
		<?php endif; ?>
		<h3><?php echo esc_html__( 'Recent gang sheet orders', 'fijnhorst-dtf-gang-sheet-builder' ); ?></h3>
		<?php if ( empty( $data['orders'] ) ) : ?>
			<p><?php echo esc_html__( 'No paid gang sheet orders yet.', 'fijnhorst-dtf-gang-sheet-builder' ); ?></p>
		<?php else : ?>
			<table class="widefat striped">
				<thead><tr>
					<th><?php echo esc_html__( 'Order', 'fijnhorst-dtf-gang-sheet-builder' ); ?></th>
					<th><?php echo esc_html__( 'Date', 'fijnhorst-dtf-gang-sheet-builder' ); ?></th>
					<th><?php echo esc_html__( 'Sheets', 'fijnhorst-dtf-gang-sheet-builder' ); ?></th>
					<th><?php echo esc_html__( 'Print files', 'fijnhorst-dtf-gang-sheet-builder' ); ?></th>
				</tr></thead>
				<tbody>
					<?php foreach ( $data['orders'] as $row ) : ?>
						<?php
						$wc_order = wc_get_order( absint( $row['orderId'] ) );
						$edit     = $wc_order ? $wc_order->get_edit_order_url() : '';
						?>
						<tr>
							<td><?php if ( $edit ) : ?><a href="<?php echo esc_url( $edit ); ?>">#<?php echo esc_html( $wc_order->get_order_number() ); ?></a><?php else : ?>#<?php echo esc_html( (string) $row['orderId'] ); ?><?php endif; ?></td>
							<td><?php echo esc_html( mysql2date( get_option( 'date_format' ), (string) $row['createdAt'] ) ); ?></td>
							<td>
								<?php foreach ( (array) $row['sheets'] as $sheet ) : ?>
									<img src="<?php echo esc_url( (string) $sheet['previewUrl'] ); ?>" alt="" width="48" height="48" style="object-fit:contain;background:#f3efe6;vertical-align:middle" />
									<?php echo esc_html( (string) $sheet['label'] ); ?><br />
								<?php endforeach; ?>
							</td>
							<td><?php echo ! empty( $row['paid'] ) ? esc_html__( 'Paid, free to download again', 'fijnhorst-dtf-gang-sheet-builder' ) : esc_html__( 'Ready, uses 1 credit', 'fijnhorst-dtf-gang-sheet-builder' ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
		<?php
	}

	public static function api_base() {
		$settings = self::get();
		return untrailingslashit( trim( (string) $settings['api_url'] ) );
	}

	public function menu() {
		add_submenu_page(
			'woocommerce',
			__( 'GangSheet Builder', 'fijnhorst-dtf-gang-sheet-builder' ),
			__( 'GangSheet Builder', 'fijnhorst-dtf-gang-sheet-builder' ),
			'manage_woocommerce',
			'fijnhorst-gsb-settings',
			array( $this, 'render' )
		);
	}

	public function register() {
		register_setting(
			'gangsheet_fijnhorst',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	public function assets( $hook ) {
		if ( $hook !== 'woocommerce_page_fijnhorst-gsb-settings' ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'fijnhorst-gsb-admin', GANGSHEET_FIJNHORST_URL . 'assets/css/admin.css', array(), GANGSHEET_FIJNHORST_VERSION );
		wp_enqueue_script( 'fijnhorst-gsb-admin', GANGSHEET_FIJNHORST_URL . 'assets/js/admin.js', array( 'jquery' ), GANGSHEET_FIJNHORST_VERSION, true );
		wp_localize_script(
			'fijnhorst-gsb-admin',
			'fijnhorstGsbAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'i18n'    => array(
					'remove'    => __( 'Remove', 'fijnhorst-dtf-gang-sheet-builder' ),
					'logoTitle' => __( 'Shop logo', 'fijnhorst-dtf-gang-sheet-builder' ),
				),
			)
		);
	}

	/**
	 * @param mixed $input
	 * @return array
	 */
	public function sanitize( $input ) {
		$current = self::get();
		if ( ! is_array( $input ) ) {
			return $current;
		}

		$unit   = ( isset( $input['unit'] ) && $input['unit'] === 'imperial' ) ? 'imperial' : 'metric';
		$output = isset( $input['output_format'] ) ? $input['output_format'] : 'png';
		if ( ! in_array( $output, array( 'png', 'pdf', 'both' ), true ) ) {
			$output = 'png';
		}

		$accent = isset( $input['accent'] ) ? sanitize_hex_color( $input['accent'] ) : '';
		if ( ! $accent ) {
			$accent = '#2563EB';
		}
		$chrome = ( isset( $input['chrome'] ) && $input['chrome'] === 'dark' ) ? 'dark' : 'light';

		$logo_id  = isset( $input['logo_id'] ) ? absint( $input['logo_id'] ) : 0;
		$logo_url = isset( $input['logo_url'] ) ? esc_url_raw( $input['logo_url'] ) : '';
		if ( $logo_id ) {
			$attached = wp_get_attachment_url( $logo_id );
			if ( $attached ) {
				$logo_url = $attached;
			}
		}

		return array(
			'api_url'        => isset( $input['api_url'] ) ? untrailingslashit( esc_url_raw( trim( $input['api_url'] ) ) ) : '',
			'unit'           => $unit,
			'gap_mm'         => $this->length_to_mm( isset( $input['gap'] ) ? $input['gap'] : 0, $unit ),
			'margin_mm'      => $this->length_to_mm( isset( $input['margin'] ) ? $input['margin'] : 0, $unit ),
			'bleed_mm'       => $this->length_to_mm( isset( $input['bleed'] ) ? $input['bleed'] : 0, $unit ),
			'roll_width_mm'  => $this->length_to_mm( isset( $input['roll_width'] ) ? $input['roll_width'] : 570, $unit ),
			'output_format'  => $output,
			'auto_mirror'    => empty( $input['auto_mirror'] ) ? 0 : 1,
			'chrome'         => $chrome,
			'accent'         => $accent,
			'logo_id'        => $logo_id,
			'logo_url'       => $logo_url,
			'sizes_metric'   => $this->sanitize_sizes( isset( $input['sizes_metric'] ) ? $input['sizes_metric'] : array(), 'metric' ),
			'sizes_imperial' => $this->sanitize_sizes( isset( $input['sizes_imperial'] ) ? $input['sizes_imperial'] : array(), 'imperial' ),
		);
	}

	/**
	 * @param mixed  $rows
	 * @param string $unit
	 * @return array
	 */
	private function sanitize_sizes( $rows, $unit ) {
		if ( ! is_array( $rows ) ) {
			return array();
		}
		$clean = array();
		$seen  = array();
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$label  = isset( $row['label'] ) ? sanitize_text_field( $row['label'] ) : '';
			$width  = $this->length_to_mm( isset( $row['width'] ) ? $row['width'] : 0, $unit );
			$height = $this->length_to_mm( isset( $row['height'] ) ? $row['height'] : 0, $unit );
			if ( $label === '' || $width < 20 || $height < 20 ) {
				continue;
			}
			$id = isset( $row['id'] ) ? sanitize_title( $row['id'] ) : '';
			if ( $id === '' ) {
				$id = sanitize_title( $label );
			}
			if ( $id === '' || isset( $seen[ $id ] ) ) {
				$id = $id . '-' . ( count( $clean ) + 1 );
			}
			$seen[ $id ] = true;
			$price       = isset( $row['price'] ) ? wc_format_decimal( $row['price'] ) : '0';
			if ( $price === '' ) {
				$price = '0';
			}
			$clean[] = array(
				'id'        => $id,
				'label'     => $label,
				'width_mm'  => $width,
				'height_mm' => $height,
				'price'     => $price,
			);
		}
		return $clean;
	}

	/**
	 * @param mixed  $value
	 * @param string $unit
	 */
	private function length_to_mm( $value, $unit ) {
		$number = (float) wc_format_decimal( $value );
		if ( $number < 0 ) {
			$number = 0;
		}
		if ( $unit === 'imperial' ) {
			return round( $number * 25.4, 4 );
		}
		return round( $number, 4 );
	}

	public static function display_length( $mm, $unit ) {
		if ( $unit === 'imperial' ) {
			return rtrim( rtrim( number_format( (float) $mm / 25.4, 2, '.', '' ), '0' ), '.' );
		}
		return rtrim( rtrim( number_format( (float) $mm, 2, '.', '' ), '0' ), '.' );
	}

	public function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$settings   = self::get();
		$unit       = $settings['unit'] === 'imperial' ? 'imperial' : 'metric';
		$unit_label = $unit === 'imperial' ? 'in' : 'mm';
		?>
		<div class="wrap gangsheet-settings">
			<h1><?php echo esc_html__( 'Fijnhorst DTF Gang Sheet Builder', 'fijnhorst-dtf-gang-sheet-builder' ); ?></h1>
			<p><?php echo esc_html__( 'Sheet sizes and prices are yours. Checkout stays in WooCommerce.', 'fijnhorst-dtf-gang-sheet-builder' ); ?></p>
			<?php $this->render_credits(); ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'gangsheet_fijnhorst' ); ?>
				<h2><?php echo esc_html__( 'Connection', 'fijnhorst-dtf-gang-sheet-builder' ); ?></h2>
				<p class="description">
					<?php echo esc_html__( 'This plugin connects to the hosted Fijnhorst builder service. Sheet settings, uploaded artwork and order references are processed there.', 'fijnhorst-dtf-gang-sheet-builder' ); ?>
					<a href="<?php echo esc_url( 'https://builder.fijnhorst.co.za/terms' ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Terms of Service', 'fijnhorst-dtf-gang-sheet-builder' ); ?></a> ·
					<a href="<?php echo esc_url( 'https://builder.fijnhorst.co.za/privacy' ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Privacy Policy', 'fijnhorst-dtf-gang-sheet-builder' ); ?></a>
				</p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="fijnhorst_gsb_api_url"><?php echo esc_html__( 'Builder URL', 'fijnhorst-dtf-gang-sheet-builder' ); ?></label></th>
						<td>
							<input type="url" class="regular-text" id="fijnhorst_gsb_api_url" name="<?php echo esc_attr( self::OPTION ); ?>[api_url]" value="<?php echo esc_attr( $settings['api_url'] ); ?>" placeholder="https://builder.fijnhorst.co.za" />
							<p class="description"><?php echo esc_html__( 'Hosted builder service address. Keep the default unless Fijnhorst gives you a different address.', 'fijnhorst-dtf-gang-sheet-builder' ); ?></p>
						</td>
					</tr>
				</table>

				<h2><?php echo esc_html__( 'Units customers see', 'fijnhorst-dtf-gang-sheet-builder' ); ?></h2>
				<p>
					<label><input type="radio" name="<?php echo esc_attr( self::OPTION ); ?>[unit]" value="metric" <?php checked( $unit, 'metric' ); ?> /> <?php echo esc_html__( 'Metric (mm and meter)', 'fijnhorst-dtf-gang-sheet-builder' ); ?></label><br />
					<label><input type="radio" name="<?php echo esc_attr( self::OPTION ); ?>[unit]" value="imperial" <?php checked( $unit, 'imperial' ); ?> /> <?php echo esc_html__( 'Imperial (in)', 'fijnhorst-dtf-gang-sheet-builder' ); ?></label>
				</p>

				<h2><?php echo esc_html__( 'Output', 'fijnhorst-dtf-gang-sheet-builder' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="fijnhorst_gsb_roll"><?php echo esc_html__( 'Roll width', 'fijnhorst-dtf-gang-sheet-builder' ); ?></label></th>
						<td><input id="fijnhorst_gsb_roll" type="number" min="0" step="0.01" name="<?php echo esc_attr( self::OPTION ); ?>[roll_width]" value="<?php echo esc_attr( self::display_length( $settings['roll_width_mm'], $unit ) ); ?>" /> <?php echo esc_html( $unit_label ); ?></td>
					</tr>
					<tr>
						<th scope="row"><label for="fijnhorst_gsb_gap"><?php echo esc_html__( 'Spacing / gap', 'fijnhorst-dtf-gang-sheet-builder' ); ?></label></th>
						<td><input id="fijnhorst_gsb_gap" type="number" min="0" step="0.01" name="<?php echo esc_attr( self::OPTION ); ?>[gap]" value="<?php echo esc_attr( self::display_length( $settings['gap_mm'], $unit ) ); ?>" /> <?php echo esc_html( $unit_label ); ?></td>
					</tr>
					<tr>
						<th scope="row"><label for="fijnhorst_gsb_margin"><?php echo esc_html__( 'Sheet margin', 'fijnhorst-dtf-gang-sheet-builder' ); ?></label></th>
						<td><input id="fijnhorst_gsb_margin" type="number" min="0" step="0.01" name="<?php echo esc_attr( self::OPTION ); ?>[margin]" value="<?php echo esc_attr( self::display_length( $settings['margin_mm'], $unit ) ); ?>" /> <?php echo esc_html( $unit_label ); ?></td>
					</tr>
					<tr>
						<th scope="row"><label for="fijnhorst_gsb_bleed"><?php echo esc_html__( 'Bleed guide', 'fijnhorst-dtf-gang-sheet-builder' ); ?></label></th>
						<td><input id="fijnhorst_gsb_bleed" type="number" min="0" step="0.01" name="<?php echo esc_attr( self::OPTION ); ?>[bleed]" value="<?php echo esc_attr( self::display_length( $settings['bleed_mm'], $unit ) ); ?>" /> <?php echo esc_html( $unit_label ); ?></td>
					</tr>
					<tr>
						<th scope="row"><label for="fijnhorst_gsb_output"><?php echo esc_html__( 'Print file', 'fijnhorst-dtf-gang-sheet-builder' ); ?></label></th>
						<td>
							<select id="fijnhorst_gsb_output" name="<?php echo esc_attr( self::OPTION ); ?>[output_format]">
								<option value="png" <?php selected( $settings['output_format'], 'png' ); ?>><?php echo esc_html__( 'PNG', 'fijnhorst-dtf-gang-sheet-builder' ); ?></option>
								<option value="pdf" <?php selected( $settings['output_format'], 'pdf' ); ?>><?php echo esc_html__( 'PDF', 'fijnhorst-dtf-gang-sheet-builder' ); ?></option>
								<option value="both" <?php selected( $settings['output_format'], 'both' ); ?>><?php echo esc_html__( 'PNG and PDF', 'fijnhorst-dtf-gang-sheet-builder' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Auto-mirror for DTF', 'fijnhorst-dtf-gang-sheet-builder' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[auto_mirror]" value="1" <?php checked( (int) $settings['auto_mirror'], 1 ); ?> /> <?php echo esc_html__( 'Flip the print file horizontally so the transfer reads correctly.', 'fijnhorst-dtf-gang-sheet-builder' ); ?></label></td>
					</tr>
				</table>

				<h2><?php echo esc_html__( 'Sheet sizes and prices', 'fijnhorst-dtf-gang-sheet-builder' ); ?></h2>
				<p class="description"><?php echo esc_html__( 'Prices use your WooCommerce currency. Customers only see the list for the unit selected above. Example prices are a starting point — replace them.', 'fijnhorst-dtf-gang-sheet-builder' ); ?></p>
				<?php $this->size_table( 'sizes_metric', __( 'Metric sizes (mm)', 'fijnhorst-dtf-gang-sheet-builder' ), $settings['sizes_metric'], 'metric' ); ?>
				<?php $this->size_table( 'sizes_imperial', __( 'Imperial sizes (in)', 'fijnhorst-dtf-gang-sheet-builder' ), $settings['sizes_imperial'], 'imperial' ); ?>

				<h2><?php echo esc_html__( 'Branding', 'fijnhorst-dtf-gang-sheet-builder' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php echo esc_html__( 'Shop logo', 'fijnhorst-dtf-gang-sheet-builder' ); ?></th>
						<td>
							<input type="hidden" id="fijnhorst_gsb_logo_id" name="<?php echo esc_attr( self::OPTION ); ?>[logo_id]" value="<?php echo esc_attr( (string) $settings['logo_id'] ); ?>" />
							<input type="url" class="regular-text" id="fijnhorst_gsb_logo_url" name="<?php echo esc_attr( self::OPTION ); ?>[logo_url]" value="<?php echo esc_attr( $settings['logo_url'] ); ?>" placeholder="https://" />
							<button type="button" class="button" id="gangsheet-logo-pick"><?php echo esc_html__( 'Choose from the media library', 'fijnhorst-dtf-gang-sheet-builder' ); ?></button>
							<?php if ( $settings['logo_url'] !== '' ) : ?>
								<p><img class="gangsheet-logo-preview" src="<?php echo esc_url( $settings['logo_url'] ); ?>" alt="" /></p>
							<?php else : ?>
								<p><img class="gangsheet-logo-preview" src="" alt="" hidden /></p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="fijnhorst_gsb_accent"><?php echo esc_html__( 'Accent colour', 'fijnhorst-dtf-gang-sheet-builder' ); ?></label></th>
						<td>
							<input type="color" id="fijnhorst_gsb_accent" name="<?php echo esc_attr( self::OPTION ); ?>[accent]" value="<?php echo esc_attr( $settings['accent'] ); ?>" />
							<p class="description"><?php echo esc_html__( 'New shops start on Prepress Cobalt. Change it to match the store.', 'fijnhorst-dtf-gang-sheet-builder' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="fijnhorst_gsb_chrome"><?php echo esc_html__( 'Builder chrome', 'fijnhorst-dtf-gang-sheet-builder' ); ?></label></th>
						<td>
							<select id="fijnhorst_gsb_chrome" name="<?php echo esc_attr( self::OPTION ); ?>[chrome]">
								<option value="light" <?php selected( isset( $settings['chrome'] ) ? $settings['chrome'] : 'light', 'light' ); ?>><?php echo esc_html__( 'Light studio', 'fijnhorst-dtf-gang-sheet-builder' ); ?></option>
								<option value="dark" <?php selected( isset( $settings['chrome'] ) ? $settings['chrome'] : 'light', 'dark' ); ?>><?php echo esc_html__( 'Dark', 'fijnhorst-dtf-gang-sheet-builder' ); ?></option>
							</select>
							<p class="description"><?php echo esc_html__( 'Light matches a typical WooCommerce or Shopify storefront.', 'fijnhorst-dtf-gang-sheet-builder' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Save changes', 'fijnhorst-dtf-gang-sheet-builder' ) ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * @param string $key
	 * @param string $title
	 * @param array  $rows
	 * @param string $unit
	 */
	private function size_table( $key, $title, $rows, $unit ) {
		$option = self::OPTION;
		?>
		<h3><?php echo esc_html( $title ); ?></h3>
		<table class="widefat gangsheet-sizes" id="<?php echo esc_attr( $key ); ?>">
			<thead>
				<tr>
					<th><?php echo esc_html__( 'Label', 'fijnhorst-dtf-gang-sheet-builder' ); ?></th>
					<th><?php echo esc_html__( 'Width', 'fijnhorst-dtf-gang-sheet-builder' ); ?></th>
					<th><?php echo esc_html__( 'Height', 'fijnhorst-dtf-gang-sheet-builder' ); ?></th>
					<th><?php echo esc_html__( 'Price', 'fijnhorst-dtf-gang-sheet-builder' ); ?></th>
					<th></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $rows as $index => $row ) : ?>
					<tr>
						<td>
							<input type="hidden" name="<?php echo esc_attr( $option ); ?>[<?php echo esc_attr( $key ); ?>][<?php echo esc_attr( (string) $index ); ?>][id]" value="<?php echo esc_attr( $row['id'] ); ?>" />
							<input type="text" name="<?php echo esc_attr( $option ); ?>[<?php echo esc_attr( $key ); ?>][<?php echo esc_attr( (string) $index ); ?>][label]" value="<?php echo esc_attr( $row['label'] ); ?>" />
						</td>
						<td><input type="number" step="0.01" min="0" name="<?php echo esc_attr( $option ); ?>[<?php echo esc_attr( $key ); ?>][<?php echo esc_attr( (string) $index ); ?>][width]" value="<?php echo esc_attr( self::display_length( $row['width_mm'], $unit ) ); ?>" /></td>
						<td><input type="number" step="0.01" min="0" name="<?php echo esc_attr( $option ); ?>[<?php echo esc_attr( $key ); ?>][<?php echo esc_attr( (string) $index ); ?>][height]" value="<?php echo esc_attr( self::display_length( $row['height_mm'], $unit ) ); ?>" /></td>
						<td><input type="text" name="<?php echo esc_attr( $option ); ?>[<?php echo esc_attr( $key ); ?>][<?php echo esc_attr( (string) $index ); ?>][price]" value="<?php echo esc_attr( $row['price'] ); ?>" /></td>
						<td><button type="button" class="button-link gangsheet-remove-row"><?php echo esc_html__( 'Remove', 'fijnhorst-dtf-gang-sheet-builder' ); ?></button></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p><button type="button" class="button gangsheet-add-row" data-table="<?php echo esc_attr( $key ); ?>" data-option="<?php echo esc_attr( $option ); ?>"><?php echo esc_html__( 'Add size', 'fijnhorst-dtf-gang-sheet-builder' ); ?></button></p>
		<?php
	}
}
