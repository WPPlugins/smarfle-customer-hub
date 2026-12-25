<?php
/**
 * Elementor widget: Smarfle customer hub (drawn by the same renderer as the block and the shortcode).
 *
 * @package Smarfle_Customer_Hub
 */

defined( 'ABSPATH' ) || exit;

/**
 * The customer hub widget.
 */
class Smarfle_Hub_Elementor extends \Elementor\Widget_Base {

	/**
	 * Widget id.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'smarfle-customer-hub';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Smarfle customer hub', 'smarfle-customer-hub' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-person';
	}

	/**
	 * Widget categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'general' );
	}

	/**
	 * Search keywords.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'pay invoice', 'customer portal', 'maintenance plan', 'referral', 'smarfle' );
	}

	/**
	 * Settings: heading and which buttons show.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'smarfle_content', array( 'label' => __( 'Customer hub', 'smarfle-customer-hub' ) ) );
		$this->add_control(
			'heading',
			array(
				'label' => __( 'Heading (optional)', 'smarfle-customer-hub' ),
				'type'  => \Elementor\Controls_Manager::TEXT,
			)
		);
		foreach ( array(
			'show_pay'   => __( 'Pay your invoice', 'smarfle-customer-hub' ),
			'show_login' => __( 'Customer login', 'smarfle-customer-hub' ),
			'show_plans' => __( 'Join our maintenance plan (when you have plans)', 'smarfle-customer-hub' ),
			'show_refer' => __( 'Refer a friend (when your referral program is on)', 'smarfle-customer-hub' ),
		) as $key => $label ) {
			$this->add_control(
				$key,
				array(
					'label'   => $label,
					'type'    => \Elementor\Controls_Manager::SWITCHER,
					'default' => 'yes',
				)
			);
		}
		$this->end_controls_section();
	}

	/**
	 * Prints the hub.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$yes  = function ( $key ) use ( $s ) {
			return ! isset( $s[ $key ] ) || 'yes' === $s[ $key ];
		};
		$html = Smarfle_Hub_Render::render(
			array(
				'heading'   => isset( $s['heading'] ) ? $s['heading'] : '',
				'showPay'   => $yes( 'show_pay' ),
				'showLogin' => $yes( 'show_login' ),
				'showPlans' => $yes( 'show_plans' ),
				'showRefer' => $yes( 'show_refer' ),
			)
		);
		echo wp_kses( $html, Smarfle_Core::allowed_html() );
	}
}
