<?php

class PMProio_Member_Edit_Panel extends PMPro_Member_Edit_Panel {
	/**
	 * Set up the panel.
	 */
	public function __construct() {
		$this->slug        = 'invite-codes';
		$this->title       = __( 'Invite Codes', 'pmpro-invite-only' );
		$this->submit_text = __( 'Update Invite Codes', 'pmpro-invite-only' );
	}

	/**
	 * Only show this panel to admins, and only for members who can share codes, have codes, or signed up with a code.
	 */
	public function should_show() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}

		$user = self::get_user();
		if ( empty( $user->ID ) ) {
			return true;
		}

		return pmproio_can_share_invite_codes( $user->ID ) || ! empty( pmproio_getInviteCodes( $user->ID ) ) || ! empty( $user->pmpro_invite_code_at_signup );
	}

	/**
	 * Display the panel contents.
	 */
	protected function display_panel_contents() {
		$user = self::get_user();
		?>
		<p><strong><?php esc_html_e( 'Available Invite Codes', 'pmpro-invite-only' ); ?></strong></p>
		<?php echo pmproio_displayInviteCodes( $user->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Function returns escaped HTML. ?>
		<?php if ( pmproio_can_share_invite_codes( $user->ID ) ) { ?>
			<p><?php esc_html_e( 'Increase total available invites to', 'pmpro-invite-only' ); ?> <input type="text" class="input" size="4" name="pmpro_add_invites" id="pmpro_add_invites" value="" /></p>
		<?php } else { ?>
			<p class="description"><?php esc_html_e( 'This member\'s invite codes cannot be used at checkout because their membership level does not give invite codes or they have not been approved. You cannot add more codes.', 'pmpro-invite-only' ); ?></p>
		<?php } ?>
		<p><strong><?php esc_html_e( 'Used Invite Codes', 'pmpro-invite-only' ); ?></strong></p>
		<?php echo pmproio_displayInviteCodes( $user->ID, false, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Function returns escaped HTML. ?>
		<table class="form-table">
			<tr>
				<th><?php esc_html_e( 'Invite Code Used at Signup', 'pmpro-invite-only' ); ?></th>
				<td>
					<?php
						$invite_code_used = $user->pmpro_invite_code_at_signup;
						if ( empty( $invite_code_used ) ) {
							esc_html_e( 'N/A', 'pmpro-invite-only' );
						} else {
							$user_id   = pmproio_getUserFromInviteCode( $invite_code_used );
							$user_info = get_userdata( $user_id );

							if ( false !== $user_info ) {
								echo esc_html( sprintf( '%s (%s)', $invite_code_used, $user_info->display_name ) );
							} else {
								echo esc_html( $invite_code_used );
							}
						}
					?>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Save the panel.
	 */
	public function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$user_id        = self::get_user()->ID;
		$invites_to_add = isset( $_POST['pmpro_add_invites'] ) ? intval( $_POST['pmpro_add_invites'], 10 ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by PMPro core before save() is called.

		if ( ! empty( $user_id ) && $invites_to_add > 0 && pmproio_can_share_invite_codes( $user_id ) ) {
			$codes = pmproio_createInviteCodes( $user_id, true, $invites_to_add );
			pmproio_saveInviteCodes( $codes, $user_id );
		}
	}
}
