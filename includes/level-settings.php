<?php
/**
 * Invite Only settings on the Edit Membership Level screen.
 *
 * Loaded only when PMPro supports pmpro_build_settings_section(). See pmproio_level_settings_init().
 *
 * @since 1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Show the Invite Only settings section on the Edit Membership Level screen.
 *
 * @since 1.0
 *
 * @param object $level The membership level being edited.
 */
function pmproio_membership_level_settings( $level ) {
	// Core sets $level->id to NULL when copying a level, so read the copied level's settings.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only prefill of the level form.
	$level_id = empty( $level->id ) && isset( $_REQUEST['copy'] ) ? intval( $_REQUEST['copy'] ) : (int) $level->id;
	$settings = pmproio_get_level_settings( $level_id );

	// New level from the "Invite Only" template on the Add New Level popup.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only prefill of the level form.
	if ( empty( $level_id ) && isset( $_REQUEST['template'] ) && 'invite' === sanitize_text_field( wp_unslash( $_REQUEST['template'] ) ) ) {
		$settings['require_invite'] = true;
		$settings['give_codes']     = true;
	}

	$enabled = $settings['require_invite'] || $settings['give_codes'];

	$fields = array();

	if ( 'code' === $settings['source'] ) {
		$fields[] = array(
			'html' => '<div class="notice notice-alt notice-warning inline"><p>' . esc_html__( 'These settings come from custom code on your site. Saving this level for any reason stores them here, and the custom code no longer applies to this level. Once every invite level has been saved, you can remove the custom code.', 'pmpro-invite-only' ) . '</p></div>',
		);
	}

	$fields[] = array(
		'name'           => 'pmproio_require_invite',
		'label'          => __( 'Require Invite Code', 'pmpro-invite-only' ),
		'type'           => 'checkbox',
		'value'          => $settings['require_invite'],
		'checkbox_label' => __( 'Require a valid invite code to check out for this level.', 'pmpro-invite-only' ),
	);

	$fields[] = array(
		'name'           => 'pmproio_give_codes',
		'label'          => __( 'Give Invite Codes', 'pmpro-invite-only' ),
		'type'           => 'checkbox',
		'value'          => $settings['give_codes'],
		'checkbox_label' => __( 'Give members of this level invite codes to share.', 'pmpro-invite-only' ),
	);

	$fields[] = array(
		'name'        => 'pmproio_codes',
		'label'       => __( 'Codes per Member', 'pmpro-invite-only' ),
		'type'        => 'number',
		'value'       => $settings['codes'],
		'attrs'       => array( 'min' => 1, 'step' => 1 ),
		'depends'     => array( array( 'id' => 'pmproio_give_codes', 'checked' => true ) ),
		'description' => __( 'The number of invite codes each member gets.', 'pmpro-invite-only' ),
	);

	$fields[] = array(
		'name'        => 'pmproio_code_uses',
		'label'       => __( 'Uses per Code', 'pmpro-invite-only' ),
		'type'        => 'number',
		'value'       => empty( $settings['code_uses'] ) ? '' : $settings['code_uses'],
		'attrs'       => array( 'min' => 0, 'step' => 1 ),
		'depends'     => array( array( 'id' => 'pmproio_give_codes', 'checked' => true ) ),
		'description' => __( 'The number of times each code can be used. Leave blank or enter 0 for unlimited.', 'pmpro-invite-only' ),
	);

	pmpro_build_settings_section(
		array(
			'id'     => 'pmproio-level-settings',
			'title'  => __( 'Invite Only Settings', 'pmpro-invite-only' ),
			'open'   => $enabled,
			'fields' => $fields,
		)
	);
}
add_action( 'pmpro_membership_level_before_content_settings', 'pmproio_membership_level_settings' );

/**
 * Save the Invite Only settings for a membership level.
 *
 * @since 1.0
 *
 * @param int $level_id The ID of the membership level being saved.
 */
function pmproio_save_membership_level( $level_id ) {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Runs on pmpro_save_membership_level, fired from adminpages/levels/save-level.php after adminpages/membershiplevels.php verifies pmpro_membershiplevels_nonce.
	$settings = array(
		'require_invite' => ! empty( $_REQUEST['pmproio_require_invite'] ),
		'give_codes'     => ! empty( $_REQUEST['pmproio_give_codes'] ),
		'codes'          => isset( $_REQUEST['pmproio_codes'] ) ? max( 1, intval( $_REQUEST['pmproio_codes'] ) ) : 1,
		'code_uses'      => isset( $_REQUEST['pmproio_code_uses'] ) ? max( 0, intval( $_REQUEST['pmproio_code_uses'] ) ) : 0,
	);
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	// Don't store settings for a level that has never used Invite Only.
	$current = pmproio_get_level_settings( $level_id );
	if ( ! $settings['require_invite'] && ! $settings['give_codes'] && 'default' === $current['source'] ) {
		return;
	}

	update_pmpro_membership_level_meta( $level_id, 'pmproio_level_settings', $settings );
}
add_action( 'pmpro_save_membership_level', 'pmproio_save_membership_level' );

/**
 * Add an "Invite Only" template to the Add New Level popup if PMPro core doesn't include one.
 *
 * @since TBD
 *
 * @param array $level_templates The level templates.
 * @return array The level templates.
 */
function pmproio_membershiplevels_templates( $level_templates ) {
	if ( isset( $level_templates['invite'] ) ) {
		return $level_templates;
	}

	$level_templates['invite'] = array(
		'name'        => __( 'Invite Only', 'pmpro-invite-only' ),
		'description' => __( 'Require an invite code to join, and give members codes to share.', 'pmpro-invite-only' ),
	);

	return $level_templates;
}
add_filter( 'pmpro_membershiplevels_templates', 'pmproio_membershiplevels_templates' );
