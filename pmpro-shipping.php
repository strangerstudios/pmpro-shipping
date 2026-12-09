<?php
/*
Plugin Name: Paid Memberships Pro - Mailing Add On
Plugin URI: https://www.paidmembershipspro.com/add-ons/shipping-address-membership-checkout/
Description: Add mailing or shipping address to the checkout page and other locations.
Version: 2.0.3
Author: Paid Memberships Pro
Author URI: https://www.paidmembershipspro.com
Text Domain: pmpro-shipping
Domain Path: /languages
*/

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PMPRO_SHIPPING_VERSION', '2.0.3' );

/**
 * Load plugin textdomain.
 */
function pmproship_pmpro_load_textdomain() {
	load_plugin_textdomain( 'pmpro-shipping', false, basename( dirname( __FILE__ ) ) . '/languages' );
}

add_action( 'init', 'pmproship_pmpro_load_textdomain' );

include_once( plugin_dir_path( __FILE__ ) . 'includes/deprecated.php' );

/**
 * Set up user fields for shipping address.
 *
 * @since 1.2
 */
function pmproship_add_user_fields() {
	global $pmpro_countries, $pmpro_default_country;

	// Don't break if PMPro is out of date or not loaded.
	if ( ! function_exists( 'pmpro_add_user_field' ) ) {
		return false;
	}

	// Get the list of level IDs that should have shipping fields.
	$all_levels      = pmpro_getAllLevels( true );
	$shipping_levels = array();
	foreach( $all_levels as $level_id => $level ) {
		if ( ! empty( get_option( 'pmpro_shipping_hidden_level_' . $level_id, false ) ) ) {
			continue;
		}
		$shipping_levels[] = $level_id;
	}

	// If the mailing address is hidden for every level, don't add the fields. An empty levels array would show them for all levels.
	if ( ! empty( $all_levels ) && empty( $shipping_levels ) ) {
		return false;
	}

	// Add a user field group to put our fields into.
	pmpro_add_field_group( 'pmproship', esc_html__( 'Mailing Address', 'pmpro-shipping' ) );

	// Show the "same as billing" checkbox.
	pmpro_add_user_field(
		'pmproship',
		new PMPro_Field(
			'pmproship_same_billing_address',
			'checkbox',
			array(
				'label' => esc_html__( 'Copy the billing address used above.', 'pmpro-shipping' ),
				'profile' => false,
				'required' => false,
				'levels' => $shipping_levels,
			)
		)
	);

	// Add text shipping address fields.
	$text_fields_map = array(
		'pmpro_sfirstname' => esc_html__( 'First Name', 'pmpro-shipping' ),
		'pmpro_slastname' => esc_html__( 'Last Name', 'pmpro-shipping' ),
		'pmpro_saddress1' => esc_html__( 'Address 1', 'pmpro-shipping' ),
		'pmpro_saddress2' => esc_html__( 'Address 2', 'pmpro-shipping' ),
		'pmpro_scity' => esc_html__( 'City', 'pmpro-shipping' ),
		'pmpro_sstate' => esc_html__( 'State', 'pmpro-shipping' ),
		'pmpro_szipcode' => esc_html__( 'Postal Code', 'pmpro-shipping' ), 
		'pmpro_sphone' => esc_html__( 'Phone', 'pmpro-shipping' ),
	);
	foreach( $text_fields_map as $meta_name => $label ) {
		pmpro_add_user_field(
			'pmproship',
			new PMPro_Field(
				$meta_name,
				'text',
				array(
					'label' => $label,
					'profile' => true,
					'required' => $meta_name !== 'pmpro_saddress2',
					'levels' => $shipping_levels,
					'memberslistcsv' => true,
				)
			)
		);
	}

	// Add a select field for country.
	pmpro_add_user_field(
		'pmproship',
		new PMPro_Field(
			'pmpro_scountry',
			'select',
			array(
				'label' => esc_html__( 'Country', 'pmpro-shipping' ),
				'profile' => true,
				'required' => true,
				'levels' => $shipping_levels,
				'options' => $pmpro_countries,
				'memberslistcsv' => true,
				'value' => $pmpro_default_country,
			)
		)
	);
}
add_action( 'init', 'pmproship_add_user_fields' );

/**
 * Adding shipping address to confirmation page
 */
function pmproship_pmpro_confirmation_message( $confirmation_message, $pmpro_invoice ) {
	global $current_user;

	// Don't show the mailing address if it is hidden for the checkout level.
	if ( ! empty( $pmpro_invoice->membership_id ) && ! empty( get_option( 'pmpro_shipping_hidden_level_' . $pmpro_invoice->membership_id, false ) ) ) {
		return $confirmation_message;
	}

	//does the user have a shipping address?
	$sfirstname = get_user_meta( $current_user->ID, "pmpro_sfirstname", true );
	$slastname  = get_user_meta( $current_user->ID, "pmpro_slastname", true );
	$saddress1  = get_user_meta( $current_user->ID, "pmpro_saddress1", true );
	$saddress2  = get_user_meta( $current_user->ID, "pmpro_saddress2", true );
	$scity      = get_user_meta( $current_user->ID, "pmpro_scity", true );
	$sstate     = get_user_meta( $current_user->ID, "pmpro_sstate", true );
	$szipcode   = get_user_meta( $current_user->ID, "pmpro_szipcode", true );
	$sphone   	= get_user_meta( $current_user->ID, "pmpro_sphone", true );
	$scountry   = get_user_meta( $current_user->ID, "pmpro_scountry", true );

	$shipping_address = pmpro_formatAddress( esc_html( trim( $sfirstname . ' ' . $slastname ) ), esc_html( $saddress1 ), esc_html( $saddress2 ), esc_html( $scity ), esc_html( $sstate ), esc_html( $szipcode ), esc_html( $scountry ), esc_html( $sphone ) );

	// Don't show an empty heading if the user has no mailing address.
	if ( empty( $shipping_address ) ) {
		return $confirmation_message;
	}

	$confirmation_message .= '<h2>' . __( 'Mailing Information:', 'pmpro-shipping' ) . '</h2><p>' . $shipping_address . '</p>';


	return $confirmation_message;
}
add_filter( "pmpro_confirmation_message", "pmproship_pmpro_confirmation_message", 10, 2 );

/**
 * Adding shipping address to confirmation email
 */
function pmproship_pmpro_email_body( $body, $pmpro_email ) {

	global $wpdb;

	// Init variables
	$user_id          = null;
	$shipping_address = null;

	//get the user_id from the email
	$user = isset( $pmpro_email->data['user_email'] ) ? get_user_by( 'email', $pmpro_email->data['user_email'] ) : null;

	if ( ! empty( $user ) ) {
		$user_id = $user->ID;
	}

	if ( class_exists( 'MemberOrder' ) ) {
		//Get the order from the email. We need to determine if the user coming matches with order user.
		$order_id = isset( $pmpro_email->data['order_id'] ) ? $pmpro_email->data['order_id'] : null;
		//if we have an order_id, we can get the user_id from the order
		if( ! empty( $order_id ) ) {
			$order = new MemberOrder( $order_id );

			// Don't add the mailing address if it is hidden for the order's level.
			if ( ! empty( $order->membership_id ) && ! empty( get_option( 'pmpro_shipping_hidden_level_' . $order->membership_id, false ) ) ) {
				return $body;
			}

			//If the user id from the order is different from the user id from the email, we will use the user id from the order.
			if( $user_id != $order->user_id ) {
				$user_id = $order->user_id;
			}
		}
	}

	if ( ! empty( $user_id ) ) {
		//does the user being emailed have a shipping address?
		$sfirstname = get_user_meta( $user_id, "pmpro_sfirstname", true );
		$slastname  = get_user_meta( $user_id, "pmpro_slastname", true );
		$saddress1  = get_user_meta( $user_id, "pmpro_saddress1", true );
		$saddress2  = get_user_meta( $user_id, "pmpro_saddress2", true );
		$scity      = get_user_meta( $user_id, "pmpro_scity", true );
		$sstate     = get_user_meta( $user_id, "pmpro_sstate", true );
		$szipcode   = get_user_meta( $user_id, "pmpro_szipcode", true );
		$sphone  	= get_user_meta( $user_id, "pmpro_sphone", true );
		$scountry   = get_user_meta( $user_id, "pmpro_scountry", true );

		$shipping_address = pmpro_formatAddress( esc_html( trim( $sfirstname . ' ' . $slastname ) ), esc_html( $saddress1 ), esc_html( $saddress2 ), esc_html( $scity ), esc_html( $sstate ), esc_html( $szipcode ), esc_html( $scountry ), esc_html( $sphone ) );

		if ( ! empty( $shipping_address ) ) {
			//squeeze the shipping address above the billing information or above the log link
			if ( strpos( $body, "Billing Information:" ) ) {
				$body = str_replace( "Billing Information:", __( "Mailing Address", "pmpro-shipping" ) . ":<br />" . $shipping_address . "<br /><br />" . __( "Billing Information", "pmpro-shipping" ) . ":", $body );
			} else {
				$body = str_replace( "Log in to your membership", __( "Mailing Address", "pmpro-shipping" ) . ":<br />" . $shipping_address . "<br /><br />" . __( "Log in to your membership", "pmpro-shipping" ), $body );
			}
		}
	}

	return $body;
}
add_filter( "pmpro_email_body", "pmproship_pmpro_email_body", 10, 2 );

/**
 * Add shipping address column to members list
*/
//heading
function pmproship_pmpro_memberslist_extra_cols_header() {
	?>
    <th><?php esc_html_e( 'Mailing Address', 'pmpro-shipping' ); ?></th>
	<?php
}
add_action( "pmpro_memberslist_extra_cols_header", "pmproship_pmpro_memberslist_extra_cols_header" );

//columns
function pmproship_pmpro_memberslist_extra_cols_body( $theuser ) {
	?>
    <td>
		<?php
		if ( empty( $theuser->pmpro_sfirstname ) ) {
			$theuser->pmpro_sfirstname = "";
		}
		if ( empty( $theuser->pmpro_slastname ) ) {
			$theuser->pmpro_slastname = "";
		}
		echo esc_html( trim( $theuser->pmpro_sfirstname . " " . $theuser->pmpro_slastname ) );
		?><br/>
		<?php if ( ! empty( $theuser->pmpro_saddress1 ) ) { ?>
			<?php echo esc_html( $theuser->pmpro_saddress1 ); ?><br/>
			<?php if ( ! empty( $theuser->pmpro_saddress2 ) ) {
				echo esc_html( $theuser->pmpro_saddress2 ) . "<br />";
			} ?>
			<?php if ( $theuser->pmpro_scity && $theuser->pmpro_sstate ) { ?>
				<?php echo esc_html( $theuser->pmpro_scity ) ?>, <?php echo esc_html( $theuser->pmpro_sstate ) ?> <?php echo esc_html( $theuser->pmpro_szipcode ) ?> <?php if ( ! empty( $theuser->pmpro_scountry ) )
					echo esc_html( $theuser->pmpro_scountry ) ?><br/>
			<?php } ?>
		<?php } ?>
		<?php if ( ! empty( $theuser->pmpro_sphone ) ) {
			echo esc_html( formatPhone( $theuser->pmpro_sphone ) );
		} ?>
    </td>
	<?php
}

add_action( "pmpro_memberslist_extra_cols_body", "pmproship_pmpro_memberslist_extra_cols_body" );

/**
 * Add checkbox to hide shipping address on some levels.
 */
function pmproship_pmpro_membership_level_after_other_settings() {
	$level_id = isset( $_REQUEST['edit'] ) ? intval( $_REQUEST['edit'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only: selects which level's setting to display on the edit level page.
	if ( $level_id > 0 ) {
		$hide_shipping = get_option( 'pmpro_shipping_hidden_level_' . $level_id );
	} else {
		$hide_shipping = false;
	}
	?>
	<hr />
	<h2><?php esc_html_e( 'Mailing Address', 'pmpro-shipping' ); ?></h2>
	<p>
		<?php
		$shipping_link = '<a title="' . esc_attr__( 'Mailing Address Add On Documentation', 'pmpro-shipping' ) . '" target="_blank" rel="nofollow noopener" href="https://www.paidmembershipspro.com/add-ons/shipping-address-membership-checkout/?utm_source=plugin&utm_medium=pmpro-shipping&utm_campaign=add-ons">' . esc_html__( 'Mailing Addresses', 'pmpro-shipping' ) . '</a>';
		printf( esc_html__( 'Learn more about %s.', 'pmpro-shipping' ), $shipping_link ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		?>
	</p>
	<table class="form-table">
		<tbody>
		<tr>
			<th scope="row" valign="top"><label for="hide_shipping"><?php esc_html_e( 'Hide Mailing Address', 'pmpro-shipping' ); ?></label></th>
			<td>
				<input type="checkbox" id="hide_shipping" name="hide_shipping" value="1" <?php checked( $hide_shipping, 1 ); ?> />
				<label for="hide_shipping"><?php esc_html_e( 'Check this if you DO NOT want to ask for a mailing address with this level.', 'pmpro-shipping' ); ?></label>
			</td>
		</tr>
		</tbody>
	</table>
	<?php
}

add_action( 'pmpro_membership_level_after_other_settings', 'pmproship_pmpro_membership_level_after_other_settings' );

/**
 * Save hide mailing setting when the level is saved/added
 */
 function pmproship_pmpro_save_membership_level( $level_id ) {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Nonce and capability verified by PMPro core before pmpro_save_membership_level fires (adminpages/membershiplevels.php check_admin_referer).
	if ( isset( $_REQUEST['hide_shipping'] ) ) {
		$hide_shipping = intval( $_REQUEST['hide_shipping'] );
	} else {
		$hide_shipping = 0;
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	update_option( 'pmpro_shipping_hidden_level_' . $level_id, $hide_shipping );
}

add_action( "pmpro_save_membership_level", "pmproship_pmpro_save_membership_level" );

/**
 * Load our javascript on the checkout page only.
 */
function pmproship_load_js() {
	if ( function_exists( 'pmpro_is_checkout' ) && pmpro_is_checkout() ) {
		wp_enqueue_script( 'pmproship', plugins_url( 'js/pmpro-shipping.js', __FILE__ ), array( 'jquery' ), PMPRO_SHIPPING_VERSION );
	}
}
add_action( 'wp_enqueue_scripts', 'pmproship_load_js' );

/**
 * Function to add links to the plugin row meta
 */
function pmproship_plugin_row_meta( $links, $file ) {
	if ( strpos( $file, 'pmpro-shipping.php' ) !== false ) {
		$new_links = array(
			'<a href="' . esc_url( 'https://www.paidmembershipspro.com/add-ons/shipping-address-membership-checkout/' ) . '" title="' . esc_attr( __( 'View Documentation', 'pmpro-shipping' ) ) . '">' . __( 'Docs', 'pmpro-shipping' ) . '</a>',
			'<a href="' . esc_url( 'https://paidmembershipspro.com/support/' ) . '" title="' . esc_attr( __( 'Visit Customer Support Forum', 'pmpro-shipping' ) ) . '">' . __( 'Support', 'pmpro-shipping' ) . '</a>',
		);
		$links     = array_merge( $links, $new_links );
	}

	return $links;
}
add_filter( 'plugin_row_meta', 'pmproship_plugin_row_meta', 10, 2 );
