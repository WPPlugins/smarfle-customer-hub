<?php
/**
 * One renderer for the customer hub: block, Elementor widget and shortcode. What shows comes from the saved weekly
 * business info (portal link, online payments, referral program, plans), so drawing the buttons costs no call; only a
 * visitor's request does. When the account is inactive, Pay, Plans and Refer turn into Call us / Email us (agreed
 * fallback) and Customer login stays.
 *
 * @package Smarfle_Customer_Hub
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders the hub.
 */
final class Smarfle_Hub_Render {

	/**
	 * The hub part of the saved business info, cleaned.
	 *
	 * @param array $site Business info.
	 * @return array login_url, pay_online, referrals, plans.
	 */
	public static function hub( $site ) {
		$h     = isset( $site['hub'] ) && is_array( $site['hub'] ) ? $site['hub'] : array();
		$plans = array();
		foreach ( isset( $h['plans'] ) && is_array( $h['plans'] ) ? array_slice( $h['plans'], 0, 20 ) : array() as $p ) {
			if ( ! is_array( $p ) || empty( $p['id'] ) || ! preg_match( '/^[0-9a-f-]{36}$/i', (string) $p['id'] ) || empty( $p['name'] ) || empty( $p['price'] ) ) {
				continue;
			}
			$interval = isset( $p['interval'] ) && in_array( $p['interval'], array( 'weekly', 'monthly', 'quarterly', 'annually' ), true ) ? $p['interval'] : '';
			if ( '' === $interval ) {
				continue;
			}
			$plans[] = array(
				'id'       => (string) $p['id'],
				'name'     => substr( sanitize_text_field( (string) $p['name'] ), 0, 80 ),
				'price'    => (float) $p['price'],
				'interval' => $interval,
			);
		}
		$login = isset( $h['login_url'] ) ? esc_url_raw( (string) $h['login_url'] ) : '';
		return array(
			'login_url'  => $login,
			'pay_online' => ! empty( $h['pay_online'] ),
			'referrals'  => ! empty( $h['referrals'] ),
			'plans'      => $plans,
		);
	}

	/**
	 * Block render callback.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function block( $attributes ) {
		return Smarfle_Core::block_wrap( self::render( is_array( $attributes ) ? $attributes : array() ) );
	}

	/**
	 * [smarfle_customer_hub buttons="pay,login,plans,refer" heading=""]
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$a    = shortcode_atts(
			array(
				'buttons' => 'pay,login,plans,refer',
				'heading' => '',
			),
			$atts,
			'smarfle_customer_hub'
		);
		$list = array_map( 'trim', explode( ',', strtolower( (string) $a['buttons'] ) ) );
		return self::render(
			array(
				'heading'   => $a['heading'],
				'showPay'   => in_array( 'pay', $list, true ),
				'showLogin' => in_array( 'login', $list, true ),
				'showPlans' => in_array( 'plans', $list, true ),
				'showRefer' => in_array( 'refer', $list, true ),
			)
		);
	}

	/**
	 * "$129 every 3 months".
	 *
	 * @param array $p Plan.
	 * @return string
	 */
	private static function price( $p ) {
		$amount = '$' . ( floor( $p['price'] ) === $p['price'] ? number_format( $p['price'], 0 ) : number_format( $p['price'], 2 ) );
		$every  = array(
			/* translators: %s: price. */
			'weekly'    => __( '%s a week', 'smarfle-customer-hub' ),
			/* translators: %s: price. */
			'monthly'   => __( '%s a month', 'smarfle-customer-hub' ),
			/* translators: %s: price. */
			'quarterly' => __( '%s every 3 months', 'smarfle-customer-hub' ),
			/* translators: %s: price. */
			'annually'  => __( '%s a year', 'smarfle-customer-hub' ),
		);
		return sprintf( $every[ $p['interval'] ], $amount );
	}

	/**
	 * The buttons and their small forms.
	 *
	 * @param array $a heading, showPay, showLogin, showPlans, showRefer.
	 * @return string
	 */
	public static function render( $a ) {
		$core = Smarfle_Core::instance();
		$site = $core->site_data();
		if ( ! $core->is_connected() || empty( $site ) ) {
			if ( ! current_user_can( 'edit_posts' ) ) {
				return '';
			}
			wp_enqueue_style( 'smarfle-customer-hub' );
			return '<div class="smarfle-editor-note"><p>' . esc_html__( 'Smarfle customer hub: connect this website to Smarfle (Smarfle menu) to show Pay your invoice, Customer login, plans and referrals. Visitors see nothing until then.', 'smarfle-customer-hub' ) . '</p><p><a href="' . esc_url( admin_url( 'admin.php?page=' . Smarfle_Core::PAGE ) ) . '">' . esc_html__( 'Open the Smarfle settings', 'smarfle-customer-hub' ) . '</a></p></div>';
		}
		$on   = function ( $key ) use ( $a ) {
			return ! isset( $a[ $key ] ) || (bool) $a[ $key ];
		};
		$hub  = self::hub( $site );
		$live = $core->is_live();
		$d    = preg_replace( '/\D/', '', isset( $site['business']['phone'] ) ? (string) $site['business']['phone'] : '' );
		$d    = 11 === strlen( $d ) && '1' === $d[0] ? substr( $d, 1 ) : $d;
		$tel  = 10 === strlen( $d ) ? 'tel:+1' . $d : '';
		$ph   = 10 === strlen( $d ) ? '(' . substr( $d, 0, 3 ) . ') ' . substr( $d, 3, 3 ) . '-' . substr( $d, 6 ) : '';
		// Email us only with the address the owner typed on the Smarfle page (never the site's admin email).
		$typed = sanitize_email( (string) $core->settings()['fallback_email'] );
		$mail  = is_email( $typed ) ? 'mailto:' . $typed : '';

		$parts = array();
		if ( $on( 'showPay' ) && $live ) {
			$parts['pay'] = $hub['pay_online'] ? __( 'Pay your invoice', 'smarfle-customer-hub' ) : __( 'See your invoices', 'smarfle-customer-hub' );
		}
		if ( $on( 'showLogin' ) && '' !== $hub['login_url'] ) {
			$parts['login'] = __( 'Customer login', 'smarfle-customer-hub' );
		}
		if ( $on( 'showPlans' ) && $live && ! empty( $hub['plans'] ) ) {
			$parts['plans'] = __( 'Join our maintenance plan', 'smarfle-customer-hub' );
		}
		if ( $on( 'showRefer' ) && $live && $hub['referrals'] ) {
			$parts['refer'] = __( 'Refer a friend', 'smarfle-customer-hub' );
		}
		// Inactive account: what needs Smarfle becomes Call us / Email us (Customer login stays).
		$fallback = ! $live && ( $on( 'showPay' ) || $on( 'showPlans' ) || $on( 'showRefer' ) ) && ( '' !== $tel || '' !== $mail );
		if ( empty( $parts ) && ! $fallback ) {
			return '';
		}

		wp_enqueue_style( 'smarfle-customer-hub' );
		wp_enqueue_script( 'smarfle-customer-hub' );
		$config  = array(
			'endpoints' => array(
				'link'  => esc_url_raw( rest_url( 'smarfle/v1/hub-link' ) ),
				'plan'  => esc_url_raw( rest_url( 'smarfle/v1/hub-plan' ) ),
				'nonce' => esc_url_raw( rest_url( 'smarfle/v1/hub-nonce' ) ),
			),
			'call'      => array(
				'url'   => $tel,
				/* translators: %s: business phone number. */
				'label' => '' !== $ph ? sprintf( __( 'Call us: %s', 'smarfle-customer-hub' ), $ph ) : '',
			),
			'strings'   => array(
				'sending'  => __( 'Sending...', 'smarfle-customer-hub' ),
				'sent'     => __( 'Thanks. If you are in our records, we just emailed your link to the email we have on file. No email on file? Call us.', 'smarfle-customer-hub' ),
				'missing'  => __( 'Please enter your email or phone number.', 'smarfle-customer-hub' ),
				'error'    => __( 'That did not go through. Please try again or call us.', 'smarfle-customer-hub' ),
				'fields'   => __( 'Please fill in your name and a valid email.', 'smarfle-customer-hub' ),
				'opening'  => __( 'Opening the secure payment page...', 'smarfle-customer-hub' ),
				'joined'   => __( 'Thanks for joining! We will be in touch to schedule your first visit.', 'smarfle-customer-hub' ),
				'canceled' => __( 'Checkout was canceled. You can join any time.', 'smarfle-customer-hub' ),
			),
		);
		$heading = isset( $a['heading'] ) ? trim( sanitize_text_field( (string) $a['heading'] ) ) : '';
		$uid     = wp_unique_id( 'smarfle-hub-' );
		$hp      = '<p class="smarfle-hp" aria-hidden="true"><label>' . esc_html__( 'Leave this empty', 'smarfle-customer-hub' ) . ' <input type="text" name="smarfle_hp" tabindex="-1" autocomplete="off" value=""></label></p>';

		$html = '<div class="smarfle-hub-wrap"><div class="smarfle-hub" data-smarfle-hub="' . esc_attr( wp_json_encode( $config ) ) . '">';
		if ( '' !== $heading ) {
			$html .= '<h3 class="smarfle-hub__heading">' . esc_html( $heading ) . '</h3>';
		}
		$html .= '<p class="smarfle-hub__notice" role="status" aria-live="polite" hidden></p>';
		$html .= '<div class="smarfle-hub__buttons">';
		foreach ( $parts as $key => $label ) {
			if ( 'login' === $key ) {
				$html .= '<a class="smarfle-hub__button wp-element-button" href="' . esc_url( $hub['login_url'] ) . '">' . esc_html( $label ) . '</a>';
			} else {
				$html .= '<button type="button" class="smarfle-hub__button wp-element-button" data-panel="' . esc_attr( $uid . '-' . $key ) . '" aria-pressed="false">' . esc_html( $label ) . '</button>';
			}
		}
		if ( $fallback ) {
			if ( '' !== $tel ) {
				/* translators: %s: business phone number. */
				$html .= '<a class="smarfle-hub__button wp-element-button" href="' . esc_attr( $tel ) . '">' . esc_html( sprintf( __( 'Call us: %s', 'smarfle-customer-hub' ), $ph ) ) . '</a>';
			}
			if ( '' !== $mail ) {
				$html .= '<a class="smarfle-hub__button wp-element-button" href="' . esc_attr( $mail ) . '">' . esc_html__( 'Email us', 'smarfle-customer-hub' ) . '</a>';
			}
		}
		$html .= '</div>';

		foreach ( array( 'pay', 'refer' ) as $kind ) {
			if ( ! isset( $parts[ $kind ] ) ) {
				continue;
			}
			$intro = 'pay' === $kind
				? __( 'Enter the email or phone number we have on file. We will email you a link to your invoices.', 'smarfle-customer-hub' )
				: __( 'Enter the email or phone number we have on file. We will email you your personal referral link to share with friends.', 'smarfle-customer-hub' );
			$html .= '<form class="smarfle-hub__panel" id="' . esc_attr( $uid . '-' . $kind ) . '" data-kind="' . esc_attr( $kind ) . '" novalidate hidden>';
			$html .= '<p>' . esc_html( $intro ) . '</p>';
			$html .= '<label class="smarfle-hub__label" for="' . esc_attr( $uid . '-' . $kind . '-c' ) . '">' . esc_html__( 'Email or phone', 'smarfle-customer-hub' ) . '</label>';
			$html .= '<span class="smarfle-hub__row"><input class="smarfle-hub__input" id="' . esc_attr( $uid . '-' . $kind . '-c' ) . '" type="text" name="contact" maxlength="254" autocomplete="email"><button type="submit" class="smarfle-hub__send wp-element-button">' . esc_html__( 'Email me the link', 'smarfle-customer-hub' ) . '</button></span>';
			$html .= $hp . '<p class="smarfle-hub__status" role="status" aria-live="polite"></p></form>';
		}
		if ( isset( $parts['plans'] ) ) {
			$html .= '<form class="smarfle-hub__panel" id="' . esc_attr( $uid . '-plans' ) . '" data-kind="plan" novalidate hidden>';
			$html .= '<div class="smarfle-hub__plans" role="radiogroup" aria-label="' . esc_attr__( 'Choose your plan', 'smarfle-customer-hub' ) . '"><p class="smarfle-hub__label">' . esc_html__( 'Choose your plan', 'smarfle-customer-hub' ) . '</p>';
			foreach ( $hub['plans'] as $i => $p ) {
				$html .= '<label class="smarfle-hub__plan"><input type="radio" name="plan" value="' . esc_attr( $p['id'] ) . '"' . ( 0 === $i ? ' checked' : '' ) . '> <span><strong>' . esc_html( $p['name'] ) . '</strong> ' . esc_html( self::price( $p ) ) . '</span></label>';
			}
			$html .= '</div>';
			foreach ( array(
				'name'  => array( __( 'Name', 'smarfle-customer-hub' ), 'text', 'name' ),
				'email' => array( __( 'Email', 'smarfle-customer-hub' ), 'email', 'email' ),
				'phone' => array( __( 'Phone (optional)', 'smarfle-customer-hub' ), 'tel', 'tel' ),
			) as $field => $f ) {
				$html .= '<p class="smarfle-hub__field"><label for="' . esc_attr( $uid . '-' . $field ) . '">' . esc_html( $f[0] ) . '</label><input class="smarfle-hub__input" id="' . esc_attr( $uid . '-' . $field ) . '" type="' . esc_attr( $f[1] ) . '" name="' . esc_attr( $field ) . '" autocomplete="' . esc_attr( $f[2] ) . '" maxlength="' . ( 'email' === $field ? '254' : '120' ) . '"></p>';
			}
			$html .= $hp . '<p><button type="submit" class="smarfle-hub__send wp-element-button">' . esc_html__( 'Continue to payment', 'smarfle-customer-hub' ) . '</button></p>';
			$html .= '<p class="smarfle-hub__note">' . esc_html__( 'You pay by card on a secure Stripe page.', 'smarfle-customer-hub' ) . '</p>';
			$html .= '<p class="smarfle-hub__status" role="status" aria-live="polite"></p></form>';
		}
		$html .= '</div>' . $core->credit_html( 'smarfle-customer-hub' ) . '</div>';
		return $html;
	}
}
