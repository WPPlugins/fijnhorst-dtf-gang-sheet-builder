<?php
/**
 * Boots the connector.
 *
 * @package GangsheetBuilderForDtf
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gangsheet_Fijnhorst_Plugin {
	/** @var self|null */
	private static $instance = null;

	/** @var Gangsheet_Fijnhorst_Api */
	private $api;

	public static function instance() {
		if ( self::$instance === null ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function init() {
		$this->api = new Gangsheet_Fijnhorst_Api();
		add_action( 'init', array( 'Gangsheet_Fijnhorst_Api', 'answer_challenge' ), 1 );
		( new Gangsheet_Fijnhorst_Settings( $this->api ) )->init();
		( new Gangsheet_Fijnhorst_Product( $this->api ) )->init();
		( new Gangsheet_Fijnhorst_Cart( $this->api ) )->init();
		( new Gangsheet_Fijnhorst_Order( $this->api ) )->init();
	}
}
