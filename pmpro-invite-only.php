<?php
/**
 * Plugin Name: Paid Memberships Pro - Invite Only Membership Add On
 * Plugin URI: https://www.paidmembershipspro.com/add-ons/pmpro-invite-only-membership/
 * Description: Require an invite code to sign up for the specified Membership Levels (works for free or paid levels).
 * Version: 1.0.1
 * Author: Paid Memberships Pro
 * Author URI: https://www.paidmembershipspro.com
 * Text Domain: pmpro-invite-only
 * Domain Path: /languages
 * License: GPL-3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PMPROIO_MIN_PMPRO_VERSION', '3.9' );

/*
	Deprecated: set up Invite Only in the "Invite Only Settings" section of the Edit Membership Level screen.
	The globals and constants below still work for levels that haven't been saved with that section,
	but they will be removed in a future major release.

	Set an array with the level ids which should require invite codes and generate them.

	e.g.
	global $pmproio_invite_required_levels;
	$pmproio_invite_required_levels = array(1,2,3);

	The above is the only required global setting to get pmpro-invite-only working. Below are some optional settings.

	Should only specific levels be given invite codes to share?

	global $pmproio_invite_given_levels;
	$pmproio_invite_given_levels = array(1);	//defaults to $pmproio_invite_required_levels
	
	Set the number of invite codes to be created at checkout (and maximum a user can get without admin intervention)
	define('PMPROIO_CODES', 10);	//defaults to 1

	Set the number of times each code can be used.
	define('PMPROIO_CODES_USES', 1);	//defaults to unlimited
*/

//Set default values.
function pmproio_init_defaults()
{
	global $pmproio_invite_levels, $pmproio_invite_required_levels, $pmproio_invite_given_levels;

	//which levels require invites?
	if(isset($pmproio_invite_levels) && !isset($pmproio_invite_required_levels))
		$pmproio_invite_required_levels = $pmproio_invite_levels;

	//which levels are given invite codes?
	if(!isset($pmproio_invite_given_levels))
		$pmproio_invite_given_levels = $pmproio_invite_required_levels;

	//how many codes to give?
	if(!defined('PMPROIO_CODES'))
		define('PMPROIO_CODES', 1);

	//how many times can a code be used
	if(!defined('PMPROIO_CODES_USES'))
		define('PMPROIO_CODES_USES', false);
}
add_action('init', 'pmproio_init_defaults', 99);

/**
 * Load plugin textdomain.
 */
function pmproio_load_plugin_text_domain() {
	load_plugin_textdomain( 'pmpro-invite-only', false, basename( dirname( __FILE__ ) ) . '/languages' ); 
}
add_action( 'plugins_loaded', 'pmproio_load_plugin_text_domain');

/**
 * Check whether the active version of PMPro supports Invite Only level settings.
 *
 * @since 1.0
 *
 * @return bool True if PMPro is active and at least PMPROIO_MIN_PMPRO_VERSION.
 */
function pmproio_supports_level_settings() {
	return defined( 'PMPRO_VERSION' ) && version_compare( PMPRO_VERSION, PMPROIO_MIN_PMPRO_VERSION, '>=' );
}

/**
 * Set up the level settings, or show an update notice if PMPro is too old.
 *
 * Code-based setup keeps working on older versions of PMPro either way.
 *
 * @since 1.0
 */
function pmproio_level_settings_init() {
	if ( ! defined( 'PMPRO_VERSION' ) ) {
		return;
	}

	if ( ! pmproio_supports_level_settings() ) {
		add_action( 'admin_notices', 'pmproio_needs_core_upgrade_notice' );
		return;
	}

	require_once dirname( __FILE__ ) . '/includes/level-settings.php';
}
add_action( 'plugins_loaded', 'pmproio_level_settings_init', 20 );

/**
 * Show a notice on the Membership Levels screen when PMPro is too old for level settings.
 *
 * @since 1.0
 */
function pmproio_needs_core_upgrade_notice() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check of the current admin page to decide whether to show a notice.
	if ( ! isset( $_REQUEST['page'] ) || 'pmpro-membershiplevels' !== sanitize_text_field( wp_unslash( $_REQUEST['page'] ) ) ) {
		return;
	}

	if ( ! current_user_can( 'pmpro_membershiplevels' ) ) {
		return;
	}
	?>
	<div class="notice notice-warning">
		<p>
			<strong><?php esc_html_e( 'Invite Only Membership', 'pmpro-invite-only' ); ?>:</strong>
			<?php
			echo esc_html(
				sprintf(
					/* translators: %s: Minimum required Paid Memberships Pro version. */
					__( 'Update Paid Memberships Pro to version %s or later to manage invite settings on each membership level. Invite settings from custom code still work until then.', 'pmpro-invite-only' ),
					PMPROIO_MIN_PMPRO_VERSION
				)
			);
			?>
		</p>
	</div>
	<?php
}

/**
 * Get the Invite Only settings for a membership level.
 *
 * Settings saved on the Edit Membership Level screen are used first, even if they turn
 * everything off. Levels that haven't been saved use the code-based globals and constants.
 *
 * @since 1.0
 *
 * @param int $level_id The membership level ID.
 * @return array {
 *     @type bool   $require_invite Whether checkout for this level requires an invite code.
 *     @type bool   $give_codes     Whether members of this level get invite codes to share.
 *     @type int    $codes          Number of codes each member gets.
 *     @type int    $code_uses      Number of times each code can be used. 0 for unlimited.
 *     @type string $source         Where the settings came from: 'saved', 'code', or 'default'.
 * }
 */
function pmproio_get_level_settings( $level_id ) {
	global $pmproio_invite_levels, $pmproio_invite_required_levels, $pmproio_invite_given_levels;

	$level_id = (int) $level_id;
	$saved    = empty( $level_id ) ? false : get_pmpro_membership_level_meta( $level_id, 'pmproio_level_settings', true );

	if ( is_array( $saved ) ) {
		$settings = array(
			'require_invite' => ! empty( $saved['require_invite'] ),
			'give_codes'     => ! empty( $saved['give_codes'] ),
			'codes'          => isset( $saved['codes'] ) ? max( 1, (int) $saved['codes'] ) : 1,
			'code_uses'      => isset( $saved['code_uses'] ) ? max( 0, (int) $saved['code_uses'] ) : 0,
			'source'         => 'saved',
		);
	} else {
		if ( isset( $pmproio_invite_required_levels ) ) {
			$required_levels = (array) $pmproio_invite_required_levels;
		} elseif ( isset( $pmproio_invite_levels ) ) {
			$required_levels = (array) $pmproio_invite_levels;
		} else {
			$required_levels = array();
		}
		$given_levels = isset( $pmproio_invite_given_levels ) ? (array) $pmproio_invite_given_levels : $required_levels;

		$require_invite = in_array( $level_id, array_map( 'intval', $required_levels ), true );
		$give_codes     = in_array( $level_id, array_map( 'intval', $given_levels ), true );

		$settings = array(
			'require_invite' => $require_invite,
			'give_codes'     => $give_codes,
			'codes'          => defined( 'PMPROIO_CODES' ) ? max( 1, (int) PMPROIO_CODES ) : 1,
			'code_uses'      => defined( 'PMPROIO_CODES_USES' ) ? max( 0, (int) PMPROIO_CODES_USES ) : 0,
			'source'         => ( $require_invite || $give_codes ) ? 'code' : 'default',
		);
	}

	/**
	 * Filter the Invite Only settings for a membership level.
	 *
	 * @since 1.0
	 *
	 * @param array $settings The level settings. See pmproio_get_level_settings().
	 * @param int   $level_id The membership level ID.
	 */
	return apply_filters( 'pmproio_level_settings', $settings, $level_id );
}

/**
 * Check whether checkout for a level requires an invite code.
 *
 * @since 1.0 Uses pmproio_get_level_settings().
 *
 * @param int $level_id The membership level ID.
 * @return bool
 */
function pmproio_isInviteLevel( $level_id ) {
	$settings = pmproio_get_level_settings( $level_id );
	return ! empty( $settings['require_invite'] );
}

/**
 * Check whether members of a level get invite codes to share.
 *
 * @since 1.0 Uses pmproio_get_level_settings().
 *
 * @param int $level_id The membership level ID.
 * @return bool
 */
function pmproio_isInviteGivenLevel( $level_id ) {
	$settings = pmproio_get_level_settings( $level_id );
	return ! empty( $settings['give_codes'] );
}

/**
 * Get the invite code limits for a member, based on their levels that give invite codes.
 *
 * With multiple levels, the most generous settings apply: the highest number of codes, and
 * the highest number of uses per code (unlimited wins). A member with no levels that give
 * codes, such as one whose codes were added by an admin, gets the defaults from custom code.
 *
 * @since 1.0
 *
 * @param int $user_id The user ID.
 * @return array {
 *     @type bool $gives_codes Whether the member holds a level that gives invite codes.
 *     @type int  $codes       Number of codes the member should have.
 *     @type int  $code_uses   Number of times each code can be used. 0 for unlimited.
 * }
 */
function pmproio_get_member_code_settings( $user_id ) {
	$member_settings = array(
		'gives_codes' => false,
		'codes'       => 0,
		'code_uses'   => 0,
	);

	$levels = empty( $user_id ) ? array() : pmpro_getMembershipLevelsForUser( $user_id );
	if ( ! empty( $levels ) ) {
		foreach ( $levels as $level ) {
			$settings = pmproio_get_level_settings( $level->id );
			if ( empty( $settings['give_codes'] ) ) {
				continue;
			}

			$codes     = (int) $settings['codes'];
			$code_uses = (int) $settings['code_uses'];

			$member_settings['codes'] = max( $member_settings['codes'], $codes );

			// 0 means unlimited, so it wins over any limit.
			if ( ! $member_settings['gives_codes'] ) {
				$member_settings['code_uses'] = $code_uses;
			} elseif ( 0 !== $member_settings['code_uses'] ) {
				$member_settings['code_uses'] = empty( $code_uses ) ? 0 : max( $member_settings['code_uses'], $code_uses );
			}

			$member_settings['gives_codes'] = true;
		}
	}

	if ( ! $member_settings['gives_codes'] ) {
		$defaults                     = pmproio_get_level_settings( 0 );
		$member_settings['codes']     = (int) $defaults['codes'];
		$member_settings['code_uses'] = (int) $defaults['code_uses'];
	}

	return $member_settings;
}

//get invite codes
function pmproio_getInviteCodes($user_id = null, $sort_codes = false)
{
    global $current_user, $wpdb;

    if(empty($user_id))
        $user_id = $current_user->ID;

    //return if we still don't have a user id
    if(empty($user_id))
        return false;

    $codes = get_user_meta($user_id, 'pmpro_invite_code', true);

    //no codes
	if(empty($codes))
		return false;

    //return unsorted codes unless specified otherwise
    if(!$sort_codes)
        return $codes;

    //sort codes
    $unused_codes = array();
    $used_codes = array();
	$code_count = array();

	//figure out used codes
	foreach($codes as $code)
    {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Code is escaped with esc_sql() inside quotes; no caching needed.
        $user_ids = $wpdb->get_col("SELECT user_id FROM " . $wpdb->usermeta . " WHERE meta_key LIKE 'pmpro_invite_code_at_signup' AND UPPER(meta_value) = '" . esc_sql( strtoupper( $code ) ) . "'");
	    if(!empty($user_ids)) {

		    $used_codes[$code] = $user_ids;

		    //add to code count
		    $code_count[$code] = count($user_ids);
	    }
    }

	//figure out unused codes
	$unused_codes    = $codes;
	$member_settings = pmproio_get_member_code_settings( $user_id );
	if ( ! empty( $member_settings['code_uses'] ) )
	{
		foreach($unused_codes as $key => $code)
		{
			if(!empty($code_count[$code]) && $code_count[$code] >= $member_settings['code_uses'])
				unset($unused_codes[$key]);
		}
	}

    //add used codes to array
    $codes = array('unused' => $unused_codes, 'used' => $used_codes);

    return $codes;
}

//save invite codes
function pmproio_saveInviteCodes($new_codes, $user_id = null)
{
	global $current_user;

    if(empty($user_id))
        $user_id = $current_user->ID;

    //only continue if we have a user id and new codes
    if(empty($user_id) || empty($new_codes))
        return false;

    $old_codes = pmproio_getInviteCodes($user_id);
    if(empty($old_codes))
        $old_codes = array();

    $codes = array_merge($old_codes, $new_codes);

    //update user meta
    if(update_user_meta($user_id, 'pmpro_invite_code', $codes))
        return true;
    else
        return false;
}

//create new invite codes
function pmproio_createInviteCodes($user_id = null, $admin_override = false, $admin_quantity = 0)
{
    global $current_user;

    if(empty($user_id))
        $user_id = $current_user->ID;

    //only continue if we have a user id
    if(empty($user_id))
        return false;

    //get old codes
    $old_codes = pmproio_getInviteCodes($user_id);
    if(empty($old_codes))
        $old_codes = array();
    $new_codes = array();

	if($admin_override && current_user_can("manage_options"))
	{
		$quantity = $admin_quantity;
	}
	else
	{
		$member_settings = pmproio_get_member_code_settings( $user_id );
		$quantity        = $member_settings['codes'];
	}

	//how many do we need to make?
	$quantity = $quantity - count($old_codes);


	if($quantity > 0)
	{
		$old_codes_upper = array_map( 'strtoupper', $old_codes );

		for($i=0; $i<$quantity; $i++)
		{
			//8-character user_id part of code for easy searching later
			$id_part = strtoupper( str_pad( dechex( $user_id ), 8, '0', STR_PAD_LEFT ) );

			//random scramble part
			$scramble = strtoupper(md5(AUTH_KEY . $user_id . time() . wp_generate_password( 20, false ) . SECURE_AUTH_KEY));

			$code = $id_part . substr( $scramble, 0, 10 );

			//if code is a duplicate or number, try again
			if(in_array($code, $old_codes_upper, true) || in_array($code, $new_codes, true) || is_numeric($code)) {
				$i--;
				continue;
			}

			//code is ok, add it to array
			$new_codes[] = $code;
		}
	}

	return $new_codes;
}

//check if an invite code is valid
function pmproio_checkInviteCode($invite_code)
{
    global $wpdb;

	$invite_code = strtoupper( trim( (string) $invite_code ) );

	//check for user from code
    $user_id = pmproio_getUserFromInviteCode($invite_code);

	//no user? not a real code
	if(empty($user_id))
		return false;

    if ( ! pmproio_can_share_invite_codes( $user_id ) )
        return false;

    $member_settings = pmproio_get_member_code_settings( $user_id );

    //has code already been used?
    if( ! empty( $member_settings['code_uses'] ) )
	{
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Code is escaped with esc_sql() inside quotes; no caching needed.
		$used = $wpdb->get_var("SELECT COUNT(user_id) FROM " . $wpdb->usermeta . " WHERE meta_key LIKE 'pmpro_invite_code_at_signup' AND UPPER(meta_value) = '" . esc_sql($invite_code) . "'");

		//valid if we didn't hit use limit yet
		if(!empty($used) && $used >= $member_settings['code_uses'])
			return false;
	}

	//got here, must be valid
    return true;
}

/**
 * Get the user ID of the member who owns an invite code.
 *
 * Current codes are 18 characters: an 8-character hex user ID followed by
 * 10 random characters. Older codes are 14 characters with a hex user ID of 4 characters, or
 * more for user IDs of 65,536 and higher. For older codes, each prefix length is tried until
 * the decoded user has the code saved, which covers old codes for user IDs up to 16,777,215.
 * Codes are matched without regard to case.
 *
 * @since 0.5.1 Verifies that the user owns the code and supports user IDs over 65,535.
 *
 * @param string $invite_code The invite code.
 * @return int The user ID, or 0 if no user owns the code.
 */
function pmproio_getUserFromInviteCode($invite_code)
{
	$invite_code    = strtoupper( trim( (string) $invite_code ) );
	$prefix_lengths = ( 18 === strlen( $invite_code ) ) ? array( 8 ) : array( 4, 5, 6 );

	foreach ( $prefix_lengths as $prefix_length ) {
		$id_part = substr( $invite_code, 0, $prefix_length );
		if ( strlen( $id_part ) !== $prefix_length || ! ctype_xdigit( $id_part ) ) {
			continue;
		}

		$user_id = (int) hexdec( $id_part );
		if ( ! empty( $user_id ) && pmproio_user_has_invite_code( $user_id, $invite_code ) ) {
			return $user_id;
		}
	}

	return 0;
}

/**
 * Check whether an invite code is saved for a user, without regard to case.
 *
 * @since 0.5.1
 *
 * @param int    $user_id     The user ID.
 * @param string $invite_code The invite code.
 * @return bool
 */
function pmproio_user_has_invite_code( $user_id, $invite_code ) {
	$codes = pmproio_getInviteCodes( $user_id );
	if ( empty( $codes ) || ! is_array( $codes ) ) {
		return false;
	}

	return in_array( strtoupper( $invite_code ), array_map( 'strtoupper', $codes ), true );
}

/**
 * Check whether a member is waiting for approval of a level (Approvals Add On).
 *
 * @since 0.5.1
 *
 * @param int $user_id  The user ID.
 * @param int $level_id The level ID.
 * @return bool True if the level requires approval and the member isn't approved for it.
 */
function pmproio_is_awaiting_approval( $user_id, $level_id ) {
	if ( ! class_exists( 'PMPro_Approvals' ) ) {
		return false;
	}

	return PMPro_Approvals::requiresApproval( $level_id ) && ! PMPro_Approvals::isApproved( $user_id, $level_id );
}

/**
 * Check whether a member can share invite codes based on approval status (Approvals Add On).
 *
 * Only the member's levels that give invite codes are considered. A member passes if at least
 * one of those levels doesn't require approval or they've been approved for it. Members with no
 * levels that give codes pass this check; pmproio_can_share_invite_codes() rejects them separately.
 *
 * @since 0.5.1
 *
 * @param int $user_id The user ID.
 * @return bool
 */
function pmproio_is_approved_inviter( $user_id ) {
	if ( ! class_exists( 'PMPro_Approvals' ) ) {
		return true;
	}

	$levels = pmpro_getMembershipLevelsForUser( $user_id );
	if ( empty( $levels ) ) {
		return true;
	}

	$has_given_level = false;
	foreach ( $levels as $level ) {
		if ( ! pmproio_isInviteGivenLevel( $level->id ) ) {
			continue;
		}

		if ( ! pmproio_is_awaiting_approval( $user_id, $level->id ) ) {
			return true;
		}

		$has_given_level = true;
	}

	return ! $has_given_level;
}

/**
 * Check whether a member's invite codes can be used at checkout.
 *
 * The member must hold a membership level, be approved for a level that gives invite codes
 * (Approvals Add On), and hold at least one level that gives invite codes. The
 * pmproio_check_user filter can turn off these checks.
 *
 * @since 1.0
 *
 * @param int $user_id The user ID.
 * @return bool
 */
function pmproio_can_share_invite_codes( $user_id ) {
	if ( ! apply_filters( 'pmproio_check_user', true ) ) {
		return true;
	}

	if ( empty( $user_id ) || pmpro_hasMembershipLevel( 0, $user_id ) ) {
		return false;
	}

	if ( ! pmproio_is_approved_inviter( $user_id ) ) {
		return false;
	}

	$member_settings = pmproio_get_member_code_settings( $user_id );
	return ! empty( $member_settings['gives_codes'] );
}

//display used/unused invite codes
function pmproio_displayInviteCodes($user_id = null, $unused = true, $used = false)
{
    global $current_user;

    if(empty($user_id))
        $user_id = $current_user->ID;

    $codes = pmproio_getInviteCodes($user_id, true);

    if(empty($codes))
        return false;

    //start output buffering
    ob_start();

    if(!empty($unused))
    {
		if(empty($codes['unused']))
			echo '<p>' . esc_html__('All codes have been used.','pmpro-invite-only') . '</p>';
		else
		{
			?>
			<textarea class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_input pmpro_form_input-textarea pmproio_unused_codes', 'pmproio_unused_codes' ) ); ?>" rows="3" readonly><?php
				echo esc_html( implode( ', ', $codes['unused'] ) );
			?></textarea>
			<?php
		}
    }

    if(!empty($used))
    {
		//figure out if codes have been used
		if(!empty($codes['used']))
		{
			foreach($codes['used'] as $code => $user_ids)
				if(!empty($user_ids))
				{
					$codes_used = true;
					break;
				}
		}

		if(empty($codes_used))
		{
			if ( (int) $user_id === (int) $current_user->ID ) {
				echo '<p>' . esc_html__('None of your codes have been used.','pmpro-invite-only') . '</p>';
			} else {
				// Shown when an admin views another member's codes.
				echo '<p>' . esc_html__( 'None of this member\'s codes have been used.', 'pmpro-invite-only' ) . '</p>';
			}
		}
		else
		{
			?>
            <table class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_table used_codes' ) ); ?>">
                <thead>
					<tr>
						<th><?php esc_html_e('Member','pmpro-invite-only'); ?></th>
						<th><?php esc_html_e('Invite Code','pmpro-invite-only'); ?></th>
					</tr>
                </thead>
                <tbody>
                <?php
					foreach($codes['used'] as $code => $user_ids)
					{
						foreach($user_ids as $user_id)
						{
							$display_name = get_userdata($user_id)->display_name;
							if(empty($display_name))
							{
								$display_name = __( 'N/A (Deleted or abandoned.)', 'pmpro-invite-only' );
							}
							else
							{
								if(current_user_can('manage_options'))
									$userlink = "<a href=" . esc_url( add_query_arg( array( 'page' => 'pmpro-member', 'user_id' => $user_id, 'pmpro_member_edit_panel' => 'invite-codes' ), admin_url( 'admin.php' ) ) ) . ">" . esc_html( $display_name ) . "</a>";
							}
							?>
							<tr>
								<th scope="row">
									<?php
									if(!empty($userlink))
										echo $userlink; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built above with esc_url() and esc_html().
									else
										echo esc_html( $display_name );
									?>
								</th>
								<td><?php echo esc_html( $code ); ?></td>
							</tr><?php
						}
					}
				?>
                </tbody>
            </table><?php
		}
    }

    //save html
    $html = ob_get_contents();
    ob_end_clean();

    return $html;
}

/*
	Add an invite code field to checkout
*/
function pmproio_pmpro_checkout_boxes()
{
	global $pmpro_level, $current_user, $pmpro_review;
	if(pmproio_isInviteLevel($pmpro_level->id))
	{
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only prefill of the checkout field.
		if(!empty($_REQUEST['invite_code']))
			$invite_code = sanitize_text_field( wp_unslash( $_REQUEST['invite_code'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only prefill of the checkout field.
		elseif(!empty($_SESSION['invite_code']))
			$invite_code = sanitize_text_field( $_SESSION['invite_code'] );
		elseif(is_user_logged_in())
			$invite_code = $current_user->pmpro_invite_code_at_signup;
		else
			$invite_code = "";

		if( empty( $pmpro_review ) ) {
		?>
		<fieldset id="pmpro_invite_only_fields" class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_fieldset', 'pmpro_invite_only_fields' ) ); ?>">
			<div class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_card' ) ); ?>">
				<div class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_card_content' ) ); ?>">
					<legend class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_legend' ) ); ?>">
						<h2 class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_heading pmpro_font-large' ) ); ?>">
							<?php esc_html_e( 'Invite Code','pmpro-invite-only' ); ?>
						</h2>
					</legend>
					<div class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_fields' ) ); ?>">
						<div class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_field pmpro_form_field-text pmpro_form_field-required' ) ); ?>">
							<label for="invite_code" class=<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_label' ) ); ?>><?php esc_html_e( 'Invite Code', 'pmpro-invite-only' ); ?></label>
							<input id="invite_code" name="invite_code" type="text" class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_input pmpro_form_input-text pmpro_form_input-required' ) ); ?>" value="<?php echo esc_attr( $invite_code ); ?>" />
						</div> <!-- end pmpro_form_field -->
					</div> <!-- end pmpro_form_fields -->
				</div> <!-- end pmpro_card_content -->
			</div> <!-- end pmpro_card -->
		</fieldset> <!-- end pmpro_invite_only_fields -->
		<?php
		}
	}
}
add_action('pmpro_checkout_boxes', 'pmproio_pmpro_checkout_boxes');

/*
	Require the invite code
*/
function pmproio_pmpro_registration_checks($okay)
{
	global $pmpro_level;
	if(pmproio_isInviteLevel($pmpro_level->id))
	{
		global $pmpro_msg, $pmpro_msgt, $pmpro_error_fields, $wpdb;

		//get invite code
		$invite_code = isset( $_REQUEST['invite_code'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['invite_code'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checkout nonce is verified in PMPro's checkout preheader before pmpro_registration_checks.

        $real = pmproio_checkInviteCode($invite_code);

		if(empty($invite_code) || empty($real))
		{
			pmpro_setMessage( esc_html__( 'An invite code is required for this level. Please enter a valid invite code.', 'pmpro-invite-only' ), 'pmpro_error' );
			$pmpro_error_fields[] = "invite_code";
		}
	}

	return $okay;
}
add_filter("pmpro_registration_checks", "pmproio_pmpro_registration_checks");

/*
	Generate invite codes for new users.
*/
//on level change
function pmproio_pmpro_after_change_membership_level($level_id, $user_id)
{
	//does this level give out invite codes? wait for approval if needed
	if(pmproio_isInviteGivenLevel($level_id) && ! pmproio_is_awaiting_approval( $user_id, $level_id ))
        $new_codes = pmproio_createInviteCodes($user_id);

    if(!empty($new_codes))
        pmproio_saveInviteCodes($new_codes, $user_id);
}
add_action("pmpro_after_change_membership_level", "pmproio_pmpro_after_change_membership_level", 10, 2);

/**
 * Generate invite codes when a member is approved (Approvals Add On).
 *
 * @since 0.5.1
 *
 * @param int $user_id  The user ID.
 * @param int $level_id The level ID.
 */
function pmproio_pmpro_approvals_after_approve_member( $user_id, $level_id ) {
	pmproio_pmpro_after_change_membership_level( $level_id, $user_id );
}
add_action( 'pmpro_approvals_after_approve_member', 'pmproio_pmpro_approvals_after_approve_member', 10, 2 );

//at checkout
function pmproio_pmpro_after_checkout( $user_id )
{
	//get level
	$level = pmpro_getLevelAtCheckout();

	if ( ! empty( $level ) && pmproio_isInviteLevel( $level->id ) ) {
		//look for code
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Runs after PMPro checkout; nonce verified in PMPro's checkout preheader.
		if(!empty($_REQUEST['invite_code']))
			$invite_code = sanitize_text_field( $_REQUEST['invite_code'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Nonce verified in PMPro's checkout preheader. Saved with update_user_meta(), which unslashes.
		elseif(!empty($_SESSION['invite_code']))
			$invite_code = sanitize_text_field( $_SESSION['invite_code'] );
		else
			$invite_code = false;

		//update code used
		if(!empty($invite_code))
			update_user_meta($user_id, "pmpro_invite_code_at_signup", strtoupper( $invite_code ));
	}

	//delete any session var
	if(!empty($_SESSION['invite_code']))
		unset($_SESSION['invite_code']);
}
add_action("pmpro_after_checkout", "pmproio_pmpro_after_checkout", 10, 1);

/*
	Save invite code while at PayPal
*/
function pmproio_pmpro_paypalexpress_session_vars()
{
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Runs during PMPro checkout; nonce verified in PMPro's checkout preheader.
	if(!empty($_REQUEST['invite_code']))
		$_SESSION['invite_code'] = sanitize_text_field( $_REQUEST['invite_code'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Nonce verified in PMPro's checkout preheader. Later saved with update_user_meta(), which unslashes.
}
add_action("pmpro_paypalexpress_session_vars", "pmproio_pmpro_paypalexpress_session_vars");

/*
	Save invite code used when a user is created for PayPal and other offsite gateways.
	We are abusing the pmpro_wp_new_user_notification filter which runs after the user is created.
*/
function pmproio_pmpro_wp_new_user_notification($notify, $user_id)
{
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Runs during PMPro checkout; nonce verified in PMPro's checkout preheader.
    if(!empty($_REQUEST['invite_code']))
    {
        update_user_meta($user_id, "pmpro_invite_code_at_signup", strtoupper( sanitize_text_field( $_REQUEST['invite_code'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Nonce verified in PMPro's checkout preheader. update_user_meta() unslashes.
    }

	return $notify;
}
add_filter('pmpro_wp_new_user_notification', 'pmproio_pmpro_wp_new_user_notification', 10, 2);

/**
 *  Display invite codes on the confirmation page.
 *
 * @param string $message  The confirmation message.
 * @return string $message filtered with invite codes added.
 * @since 0.4
 */
function pmproio_pmpro_confirmation_message( $message ) {
	global $current_user;
	$codes = pmproio_getInviteCodes( $current_user->ID );
	$level = pmpro_getLevelAtCheckout();
	//Bail if no codes or level, or if the codes can't be used
	if( empty( $codes ) || empty( $level ) || ! pmproio_can_share_invite_codes( $current_user->ID ) ) {
		return $message;
	}
	$title = __( 'Your Invite Code', 'pmpro-invite-only' );
	$text = __( 'Give this code to your invited member to use at checkout', 'pmpro-invite-only' );
	if ( count( $codes ) > 1 ) {
		$title = __( 'Your Invite Codes', 'pmpro-invite-only' );
		$text = __( 'Give these codes to your invited members to use at checkout', 'pmpro-invite-only' );
	}
	//Add pmpro_card div
	$message .= '<div class="' . esc_attr( pmpro_get_element_class( 'pmpro_card' ) ) . '">';
	$message .= '<h2 class="' . esc_attr( pmpro_get_element_class( 'pmpro_card_title pmpro_font-large' ) ) . '">' . esc_html( $title ) . '</h2>';
	$message .= '<div class="' . esc_attr( pmpro_get_element_class( 'pmpro_card_content' ) ) . '">';
	$message .= '<div class="' . esc_attr( pmpro_get_element_class( 'pmpro_form_fields' ) ) . '">';
	$message .= '<p class="' . esc_attr( pmpro_get_element_class( 'pmpro_form_fields-description' ) ) . '">' . esc_html( $text ) . '</p>';
	$message .= pmproio_displayInviteCodes(  $current_user->ID);
	$message .= '</div>';
	$message .= '</div>';
	$message .= '</div>';
	return $message;
}


add_filter( "pmpro_confirmation_message", "pmproio_pmpro_confirmation_message", 10, 1 );

/**
 * Add an Invite Codes panel to the Edit Member screen.
 *
 * @param array $panels The existing member edit panels.
 * @return array The modified member edit panels.
 */
function pmproio_member_edit_panels( $panels ) {
	// Only admins can see or save this panel.
	if ( ! current_user_can( 'manage_options' ) ) {
		return $panels;
	}

	require_once( dirname( __FILE__ ) . '/classes/class-pmproio-member-edit-panel.php' );
	$panels[] = new PMProio_Member_Edit_Panel();

	return $panels;
}
add_filter( 'pmpro_member_edit_panels', 'pmproio_member_edit_panels' );

/**
 * Show invite codes on the 'the_content' filter for the account page.
 * 
 * @param string $content The content of the page.
 * @return string $content The content of the page with invite codes added.
 * @since 0.4
 */
function pmproio_the_content_account_page( $content ) {
    global $current_user, $pmpro_pages, $post;

	//bail if not on account page
	if( empty( $pmpro_pages['account'] ) || empty( $current_user->ID ) || empty( $post ) || $post->ID != $pmpro_pages['account'] ) {
		return $content;
	}

	//make sure they have codes
	$codes = pmproio_getInviteCodes( $current_user->ID );
	//bail if no codes or the codes can't be used
	if( empty( $codes ) || ! pmproio_can_share_invite_codes( $current_user->ID ) ) {
		return $content;
	}

	$title = __( 'Your Invite Code', 'pmpro-invite-only' );
	$text = __( 'Give this code to your invited member to use at checkout', 'pmpro-invite-only' );
	if ( count( $codes ) > 1 ) {
		$title = __( 'Your Invite Codes', 'pmpro-invite-only' );
		$text = __( 'Give these codes to your invited members to use at checkout', 'pmpro-invite-only' );
	}

	ob_start();
        ?>
		<div id="pmproio_codes" class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_card', 'pmproio_codes' ) ) ?>">
			<h2 class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_card_title pmpro_font-large' ) ) ?>"><?php echo esc_html( $title ); ?></h2>
			<div class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_card_content' ) ) ?>">
				<div class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_fields' ) ) ?>">
					<p class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_form_fields-description' ) ); ?>"><?php echo esc_html( $text ); ?></p>
					<?php echo pmproio_displayInviteCodes( $current_user->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Function returns escaped HTML. ?>
				</div> <!-- end pmpro_form_fields -->
				<div class="<?php echo esc_attr( pmpro_get_element_class( 'pmpro_spacer' ) ); ?>"></div>
				<p><strong><?php esc_html_e( 'Used Invite Codes', 'pmpro-invite-only' ); ?></strong></p>
				<?php echo pmproio_displayInviteCodes($current_user->ID, false, true); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Function returns escaped HTML. ?>
				</div> <!-- end pmpro_card_content -->
			</div> <!-- end pmpro_card -->
		<?php
	$temp_content = ob_get_contents();
	ob_end_clean();
	$content = str_replace('<!-- end pmpro_account-profile -->', '<!-- end pmpro_account-profile -->' . $temp_content, $content);
    return $content;
}
add_filter('the_content', 'pmproio_the_content_account_page', 20, 1);

/*
	Add invite code to confirmation emails.
*/
function pmproio_pmpro_email_body($body, $email)
{
	if(strpos($email->template, "checkout") !== false && strpos($email->template, "debug") === false)
	{
		$user = get_user_by("login", $email->data['user_login']);
		$codes = get_user_meta($user->ID, "pmpro_invite_code", true);
		if(!empty($codes) && pmproio_can_share_invite_codes( $user->ID ))
		{
			$list = "";
			foreach($codes as $code)
			{
				$list .= esc_html( $code ) . "<br>";
			}
			$body = str_replace("<p>Account:", "<p>Give these invite codes to others to use at checkout:<br><strong>{$list}</strong></p><p>Account:", $body);
		}
	}

	return $body;
}
add_filter("pmpro_email_body", "pmproio_pmpro_email_body", 10, 2);

/*
Function to add links to the plugin row meta
*/
function pmproio_plugin_row_meta($links, $file) {
	if(strpos($file, 'pmpro-invite-only.php') !== false)
	{
		$new_links = array(
			'<a href="' . esc_url('https://www.paidmembershipspro.com/add-ons/pmpro-invite-only-membership/') . '" title="' . esc_attr( __( 'View Documentation', 'pmpro-invite-only' ) ) . '">' . esc_html__( 'Docs', 'pmpro-invite-only' ) . '</a>',
			'<a href="' . esc_url('https://www.paidmembershipspro.com/support/') . '" title="' . esc_attr( __( 'Visit Customer Support Forum', 'pmpro-invite-only' ) ) . '">' . esc_html__( 'Support', 'pmpro-invite-only' ) . '</a>',
		);
		$links = array_merge($links, $new_links);
	}
	return $links;
}
add_filter('plugin_row_meta', 'pmproio_plugin_row_meta', 10, 2);

/**
 * Mark the invite codes user meta as protected.
 *
 * A user's invite codes are internal data that this Add On shows through
 * its own screens. WordPress, PMPro and other plugins check this before
 * showing or editing a user's meta.
 *
 * @since 1.0.1
 *
 * @param bool   $protected Whether the meta key is protected.
 * @param string $meta_key  The meta key.
 * @param string $meta_type The type of object the meta is for, such as post or user.
 * @return bool
 */
function pmproio_is_protected_meta( $protected, $meta_key, $meta_type ) {
	if ( 'user' === $meta_type && is_string( $meta_key ) && 'pmpro_invite_code' === strtolower( $meta_key ) ) {
		return true;
	}
	return $protected;
}
add_filter( 'is_protected_meta', 'pmproio_is_protected_meta', 10, 3 );
