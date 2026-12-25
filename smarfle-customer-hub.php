<?php
/**
 * Plugin Name:       Smarfle Customer Hub
 * Plugin URI:        https://www.smarfle.com/features/integrations
 * Description:       "Pay your invoice", "Customer login", "Join our maintenance plan" and "Refer a friend" buttons for your customers, from your Smarfle account. Pay links go only to the email on file; plans are paid through your own Stripe account. For US home service and local businesses with a Smarfle account.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Smarfle
 * Author URI:        https://www.smarfle.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       smarfle-customer-hub
 *
 * @package Smarfle_Customer_Hub
 */

defined( 'ABSPATH' ) || exit;

define( 'SMARFLE_CUSTOMER_HUB_VERSION', '1.0.0' );
define( 'SMARFLE_CUSTOMER_HUB_FILE', __FILE__ );
define( 'SMARFLE_CUSTOMER_HUB_DIR', __DIR__ );

// The shared Smarfle core (one connection for every Smarfle plugin on the site; the newest copy loads).
require_once __DIR__ . '/includes/core/loader.php';
smarfle_core_register( '1.3.4', __DIR__ . '/includes/core', plugins_url( 'includes/core', __FILE__ ) );

require_once __DIR__ . '/includes/class-smarfle-customer-hub.php';
add_action( 'plugins_loaded', array( 'Smarfle_Customer_Hub', 'init' ) );

/**
 * Deactivated and no other Smarfle plugin left active: stop the shared background jobs (the connection is kept, so
 * turning a Smarfle plugin back on needs no new connection).
 */
function smarfle_customer_hub_deactivate() {
	foreach ( (array) get_option( 'active_plugins', array() ) as $smarfle_plugin ) {
		if ( 0 === strpos( (string) $smarfle_plugin, 'smarfle-' ) && plugin_basename( __FILE__ ) !== $smarfle_plugin ) {
			return;
		}
	}
	wp_clear_scheduled_hook( 'smarfle_weekly_refresh' );
	wp_clear_scheduled_hook( 'smarfle_retry_queue' );
}
register_deactivation_hook( __FILE__, 'smarfle_customer_hub_deactivate' );
