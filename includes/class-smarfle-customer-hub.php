<?php
/**
 * Smarfle Customer Hub: "Pay your invoice", "Customer login", "Join our maintenance plan" and "Refer a friend" for the
 * business's customers. Pay your invoice and Refer a friend ask Smarfle to email the customer's own link to the email
 * on file (nothing about the customer comes back to the website); Join a plan opens the business's own Stripe
 * Checkout; Customer login is a link. One block, one Elementor widget and one shortcode, drawn by one renderer.
 *
 * @package Smarfle_Customer_Hub
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-smarfle-hub-render.php';

/**
 * The plugin.
 */
final class Smarfle_Customer_Hub {

	const SLUG = 'smarfle-customer-hub';

	/**
	 * Hooks, once the shared core has loaded.
	 */
	public static function init() {
		$core = class_exists( 'Smarfle_Core', false ) ? Smarfle_Core::instance() : null;
		if ( ! $core ) {
			return;
		}
		$core->register_plugin(
			self::SLUG,
			array(
				'name'            => 'Customer Hub',
				'version'         => SMARFLE_CUSTOMER_HUB_VERSION,
				'section'         => array( __CLASS__, 'render_section' ),
				'credit_question' => array( __CLASS__, 'credit_question' ),
			)
		);
		add_action( 'init', array( __CLASS__, 'register_blocks' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_elementor' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SMARFLE_CUSTOMER_HUB_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * The question asked before the "Powered by Smarfle" line can show under this plugin's blocks.
	 *
	 * @return string
	 */
	public static function credit_question() {
		return __( 'Show a small "Powered by Smarfle" line under your Smarfle customer hub?', 'smarfle-customer-hub' );
	}

	/**
	 * "Settings" next to Deactivate on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . Smarfle_Core::PAGE ) ) . '">' . esc_html__( 'Settings', 'smarfle-customer-hub' ) . '</a>' );
		return $links;
	}

	/* ------------------------------------------------------------------ Block, shortcode, Elementor */

	/**
	 * Registers the block (drawn on the server) and the shortcode.
	 */
	public static function register_blocks() {
		$url = plugins_url( 'assets/', SMARFLE_CUSTOMER_HUB_FILE );
		$min = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
		wp_register_style( 'smarfle-customer-hub', $url . 'customer-hub' . $min . '.css', array(), SMARFLE_CUSTOMER_HUB_VERSION );
		wp_register_script( 'smarfle-customer-hub', $url . 'customer-hub' . $min . '.js', array(), SMARFLE_CUSTOMER_HUB_VERSION, array( 'in_footer' => true ) );
		wp_register_script(
			'smarfle-hub-editor',
			$url . 'editor' . $min . '.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
			SMARFLE_CUSTOMER_HUB_VERSION,
			array( 'in_footer' => true )
		);
		wp_set_script_translations( 'smarfle-hub-editor', 'smarfle-customer-hub' );
		register_block_type( SMARFLE_CUSTOMER_HUB_DIR . '/blocks/customer-hub', array( 'render_callback' => array( 'Smarfle_Hub_Render', 'block' ) ) );
		add_shortcode( 'smarfle_customer_hub', array( 'Smarfle_Hub_Render', 'shortcode' ) );
	}

	/**
	 * Elementor widget (only when Elementor is active).
	 *
	 * @param object $widgets_manager Elementor's widgets manager.
	 */
	public static function register_elementor( $widgets_manager ) {
		require_once __DIR__ . '/elementor/class-smarfle-hub-elementor.php';
		$widgets_manager->register( new Smarfle_Hub_Elementor() );
	}

	/* ------------------------------------------------------------------ The site's own endpoints */

	/**
	 * POST /wp-json/smarfle/v1/hub-link and /hub-plan. Any visitor can ask for their link or join a plan, so the forms
	 * carry a nonce from GET /wp-json/smarfle/v1/hub-nonce, asked for when a form opens (a page served from a cache
	 * never holds an expired one). Then the checks in Smarfle_Visitor_Guard. The browser never talks to Smarfle and
	 * never sees the site key.
	 */
	public static function register_routes() {
		register_rest_route(
			'smarfle/v1',
			'/hub-link',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'link' ),
				'permission_callback' => array( __CLASS__, 'has_hub_nonce' ),
			)
		);
		register_rest_route(
			'smarfle/v1',
			'/hub-plan',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'plan' ),
				'permission_callback' => array( __CLASS__, 'has_hub_nonce' ),
			)
		);
		register_rest_route(
			'smarfle/v1',
			'/hub-nonce',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'hub_nonce' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * A fresh nonce for the hub forms (never cached).
	 *
	 * @return WP_REST_Response
	 */
	public static function hub_nonce() {
		$res = new WP_REST_Response( array( 'nonce' => wp_create_nonce( 'smarfle_hub_form' ) ) );
		$res->header( 'Cache-Control', 'no-store' );
		return $res;
	}

	/**
	 * True when a hub form request carries a valid nonce.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return bool
	 */
	public static function has_hub_nonce( $r ) {
		$nonce = $r->get_param( 'smarfle_nonce' );
		return is_string( $nonce ) && false !== wp_verify_nonce( sanitize_text_field( $nonce ), 'smarfle_hub_form' );
	}

	/**
	 * A text parameter.
	 *
	 * @param WP_REST_Request $r   Request.
	 * @param string          $key Name.
	 * @param int             $max Max length.
	 * @return string
	 */
	private static function text( $r, $key, $max = 200 ) {
		$v = $r->get_param( $key );
		return is_scalar( $v ) ? substr( sanitize_text_field( (string) $v ), 0, $max ) : '';
	}

	/**
	 * A JSON answer that is never cached.
	 *
	 * @param array $data   Body.
	 * @param int   $status HTTP status.
	 * @return WP_REST_Response
	 */
	private static function reply( $data, $status = 200 ) {
		$res = new WP_REST_Response( $data, $status );
		$res->header( 'Cache-Control', 'no-store' );
		return $res;
	}

	/**
	 * Visitor checks shared by both endpoints; null when the request may go on.
	 *
	 * @param WP_REST_Request $r    Request.
	 * @param string          $kind Kind for the per-visitor count.
	 * @return WP_REST_Response|null
	 */
	private static function guard( $r, $kind ) {
		$guard = Smarfle_Visitor_Guard::check( $r, $kind );
		if ( 'spam' === $guard ) {
			return self::reply( array( 'ok' => true ) );
		}
		if ( 'too_many' === $guard ) {
			return self::reply(
				array(
					'ok'      => false,
					'message' => __( 'Too many requests from this device. Please try again later or call us.', 'smarfle-customer-hub' ),
				),
				429
			);
		}
		$core = Smarfle_Core::instance();
		if ( ! $core->is_live() || ! Smarfle_Visitor_Guard::take_site_day() ) {
			return self::reply( array( 'ok' => false ), 503 );
		}
		return null;
	}

	/**
	 * Pay your invoice / Refer a friend: Smarfle emails the customer's own link to the email on file.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return WP_REST_Response
	 */
	public static function link( $r ) {
		$kind = 'refer' === $r->get_param( 'kind' ) ? 'refer' : 'pay';
		$stop = self::guard( $r, 'hub-' . $kind );
		if ( $stop ) {
			return $stop;
		}
		$contact = self::text( $r, 'contact', 254 );
		if ( '' === $contact ) {
			return self::reply( array( 'ok' => false ), 400 );
		}
		$res = Smarfle_Api::call(
			'POST',
			'/customer-link',
			array(
				'kind'    => $kind,
				'contact' => $contact,
			),
			array( 'type' => 'action' )
		);
		if ( $res['ok'] && ! empty( $res['data']['ok'] ) ) {
			Smarfle_Core::instance()->count( 'pay' === $kind ? 'pay_links' : 'referrals' );
			return self::reply( array( 'ok' => true ) );
		}
		return self::reply( array( 'ok' => false ), 400 === $res['status'] ? 400 : 503 );
	}

	/**
	 * Join a plan: the visitor's details go to Smarfle, which answers with the business's own Stripe Checkout page.
	 *
	 * @param WP_REST_Request $r Request.
	 * @return WP_REST_Response
	 */
	public static function plan( $r ) {
		$stop = self::guard( $r, 'hub-plan' );
		if ( $stop ) {
			return $stop;
		}
		$service = self::text( $r, 'plan', 40 );
		$name    = self::text( $r, 'name', 120 );
		$email   = sanitize_email( self::text( $r, 'email', 254 ) );
		$page    = esc_url_raw( self::text( $r, 'page_url', 500 ) );
		$page    = $page && wp_parse_url( $page, PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST ) ? $page : '';
		if ( ! preg_match( '/^[0-9a-f-]{36}$/i', $service ) || '' === $name || ! is_email( $email ) || '' === $page ) {
			return self::reply(
				array(
					'ok'      => false,
					'message' => __( 'Please fill in your name and a valid email.', 'smarfle-customer-hub' ),
				),
				400
			);
		}
		$res = Smarfle_Api::call(
			'POST',
			'/plan',
			array(
				'service_id' => $service,
				'fields'     => array(
					'name'  => $name,
					'email' => $email,
					'phone' => self::text( $r, 'phone', 40 ),
				),
				'return_url' => $page,
				'page_url'   => $page,
				'page_title' => self::text( $r, 'page_title', 200 ),
			),
			array(
				'type'    => 'action',
				'timeout' => 20,
			)
		);
		$url = $res['ok'] && ! empty( $res['data']['ok'] ) && isset( $res['data']['url'] ) ? (string) $res['data']['url'] : '';
		// Only a Stripe Checkout page.
		if ( '' !== $url && 'checkout.stripe.com' === wp_parse_url( $url, PHP_URL_HOST ) && 'https' === wp_parse_url( $url, PHP_URL_SCHEME ) ) {
			Smarfle_Core::instance()->count( 'plans' );
			return self::reply(
				array(
					'ok'  => true,
					'url' => esc_url_raw( $url ),
				)
			);
		}
		return self::reply( array( 'ok' => false ), 503 );
	}

	/* ------------------------------------------------------------------ The Smarfle page */

	/**
	 * The Customer Hub checklist.
	 *
	 * @param Smarfle_Core $core The core.
	 */
	public static function render_section( $core ) {
		$hub     = Smarfle_Hub_Render::hub( $core->site_data() );
		$link    = function ( $path, $label ) use ( $core ) {
			return ' <a href="' . esc_url( $core->app_url( $path ) ) . '" target="_blank" rel="noopener">' . esc_html( $label ) . '</a>';
		};
		$allowed = array(
			'a' => array(
				'href'   => true,
				'target' => true,
				'rel'    => true,
			),
		);
		echo '<h2>' . esc_html__( 'Customer Hub', 'smarfle-customer-hub' ) . '</h2><ol class="smarfle-checklist">';
		echo '<li><strong>' . esc_html__( 'Pay your invoice', 'smarfle-customer-hub' ) . '</strong><br>';
		if ( ! $core->is_connected() ) {
			echo esc_html__( 'Connect to Smarfle above: customers type the email or phone you have on file and Smarfle emails them their invoices page.', 'smarfle-customer-hub' );
		} elseif ( $hub['pay_online'] ) {
			echo '<span class="smarfle-checklist__done">' . esc_html__( 'Ready: card and bank payments are on.', 'smarfle-customer-hub' ) . '</span> ' . esc_html__( 'The link goes only to the email on file; nothing about the customer shows on the website.', 'smarfle-customer-hub' );
		} else {
			echo esc_html__( 'Customers can view their invoices; to let them pay online, connect Stripe in Smarfle.', 'smarfle-customer-hub' ) . wp_kses( $link( '/org-settings?tab=integrations', __( 'Open Integrations', 'smarfle-customer-hub' ) ), $allowed );
		}
		echo '</li><li><strong>' . esc_html__( 'Join our maintenance plan', 'smarfle-customer-hub' ) . '</strong><br>';
		if ( $core->is_connected() && ! empty( $hub['plans'] ) ) {
			echo '<span class="smarfle-checklist__done">' . esc_html(
				sprintf(
					/* translators: %d: number of plans. */
					_n( '%d plan ready.', '%d plans ready.', count( $hub['plans'] ), 'smarfle-customer-hub' ),
					count( $hub['plans'] )
				)
			) . '</span> ' . esc_html__( 'Customers pay by card on your own Stripe page; the plan shows on the customer in Smarfle.', 'smarfle-customer-hub' );
		} elseif ( $core->is_connected() ) {
			echo esc_html__( 'No plan to sell yet: a plan is a recurring service shown on your website, with Stripe connected in Smarfle.', 'smarfle-customer-hub' ) . wp_kses( $link( '/services', __( 'Open Services', 'smarfle-customer-hub' ) ), $allowed );
		} else {
			echo esc_html__( 'Your recurring services show here once connected.', 'smarfle-customer-hub' );
		}
		echo '</li><li><strong>' . esc_html__( 'Refer a friend', 'smarfle-customer-hub' ) . '</strong><br>';
		if ( $core->is_connected() && $hub['referrals'] ) {
			echo '<span class="smarfle-checklist__done">' . esc_html__( 'Your referral program is on.', 'smarfle-customer-hub' ) . '</span> ' . esc_html__( 'Customers get their personal referral link by email.', 'smarfle-customer-hub' );
		} elseif ( $core->is_connected() ) {
			echo esc_html__( 'Your referral program is off in Smarfle, so this button stays hidden.', 'smarfle-customer-hub' ) . wp_kses( $link( '/org-settings', __( 'Turn it on in Company Settings', 'smarfle-customer-hub' ) ), $allowed );
		} else {
			echo esc_html__( 'Shows once connected, when your Smarfle referral program is on.', 'smarfle-customer-hub' );
		}
		echo '</li><li><strong>' . esc_html__( 'Add the block', 'smarfle-customer-hub' ) . '</strong><br>';
		echo esc_html__( 'Add the "Smarfle customer hub" block (or Elementor widget, or the [smarfle_customer_hub] shortcode) to a page, and pick which buttons show. Customer login opens your Smarfle customer portal.', 'smarfle-customer-hub' );
		echo '</li></ol>';
	}
}
