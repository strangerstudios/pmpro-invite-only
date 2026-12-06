=== Paid Memberships Pro - Invite Only Membership Add On ===
Contributors: strangerstudios
Tags: pmpro, paid memberships pro, membership, invite
Requires at least: 5.4
Tested up to: 7.1
Requires PHP: 5.6
Stable tag: 0.5.1
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Specify membership level(s) as "invite only" and provide members with invite codes to share after checkout.

== Description ==

The Invite Only Add On allows you to restrict membership signups for specific membership levels and require an invite code.

After completing their membership checkout, your member will receive a unique invite code that they can share with others. You can specify the number of uses on the invite code, make it unlimited, or give the member multiple single-use codes.

A list of used/unused invite code(s) is displayed on the Membership Account page, allowing a member to see who has used their code to register and manage the unused codes tied to their account.

The admin can increase the number of invites available for a user in the "Invite Codes" panel on the Edit Member screen.

Note: this plugin requires Paid Memberships Pro. 

== Installation ==

1. Upload the `pmpro-invite-only` directory to the `/wp-content/plugins/` directory of your site.
1. Activate the plugin through the 'Plugins' menu in WordPress.
1. Set the $pmproio_invite_required_levels array to specify the levels which should require invite codes and generate them and (optionally) set the $pmproio_invite_given_levels if only specific levels should be given invite codes to share.
2. Other optional settings: PMPROIO_CODES and PMPROIO_CODES_USES constants can be set to define the number of codes to generate and number of uses code allowed per code.

== Frequently Asked Questions ==

= I found a bug in the plugin. =

Please post it in the issues section of GitHub and we'll fix it as soon as we can. Thanks for helping. https://github.com/strangerstudios/pmpro-invite-only/issues

== Changelog ==

= 0.5.1 - 2026-12-06 =
* BUG FIX: Fixed invite codes not working for members with a user ID of 65,536 or higher. Codes these members already shared now work too. #43
* BUG FIX: Invite codes are now accepted no matter what case they're typed in. #43
* BUG FIX: Members waiting for approval (Approvals Add On) no longer get or share invite codes until they're approved. Once approved, they can find their codes on the Membership Account page. #43
* BUG FIX: Fixed a fatal error on PHP 8 at checkout for some mistyped invite codes. #36 (@dparker1005)
* BUG FIX: Fixed the "All codes have been used." message not showing when all of a member's codes are used. #37 (@dparker1005)
* BUG FIX: Fixed invite code generation taking about a second per code, which slowed checkout. #38 (@dparker1005)
* BUG FIX: Fixed a deprecated notice from using `$current_user->id`. #39 (@dparker1005)
* ENHANCEMENT: Invite code box titles and descriptions are now translatable. Also fixed a missing parenthesis in the "N/A (Deleted or abandoned.)" text. #40 (@dparker1005)

= 0.5 - 2026-11-19 =
* ENHANCEMENT: Moved the admin Invite Codes section from the Edit User screen to an "Invite Codes" panel on the PMPro Edit Member screen. #35 (@dparker1005)

= 0.4.1 - 2026-09-28 =
* SECURITY: Members can no longer add or change their own invite codes. Only admins can add invite codes to a member. #34 (@dparker1005)
* SECURITY: Escaped invite codes in checkout emails. #34 (@dparker1005)
* SECURITY: Escaped invite codes and member names in the used invite codes table. #33 (@dparker1005)
* SECURITY: Sanitized the invite code submitted at checkout. #33 (@dparker1005)
* BUG FIX: Fixed undefined index notices when the invite code or "add invites" field is not submitted. #33 (@dparker1005)

= 0.4 - 2024-09-27 =
* ENHANCEMENT: Updated the frontend UI for compatibility with PMPro v3.1. #29 (@MaximilianoRicoTabo, @kimcoleman)

= 0.3.5 - 2023-08-21 =
* ENHANCEMENT: Updating `<h3>` tags to `<h2>` tags for better accessibility. #27 (@michaelbeil)
* BUG FIX/ENHANCEMENT: Improved compatibility with PMPro Multiple Memberships Per User Add On. #22 (@dparker1005)
* BUG FIX/ENHANCEMENT: Updated localization and escaping of strings. #28 (@dparker1005)
* BUG FIX: Fixes PHP error that gets thrown on archive pages. #24 (@JarrydLong)
* REFACTOR: No longer pulling level from `$_REQUEST` variable. #26 (@dparker1005)

= .3.4 =
* BUG FIX: Fixed display of invite codes in emails.
* BUG FIX: When a user was assigned multiple invite codes, they were not displayed in the email body (array output as string). (Thanks, Matt Sims)
* ENHANCEMENT: Added the display name of the original recipient of a used invite code on the user profile screen. (Thanks, Matt Sims)

= .3.3 =
* BUG: Fixed bug where used codes were counted incorrectly.

= .3.2 =
* BUG: Fixed bug where "codes used" section would show up even if no codes were used.
* ENHANCEMENT: Updates to the display of used and unused codes in the membership confirmation page and user profile.

= .3.1 =
* BUG: Fixed issues where old ->pmpro_invite_codes method was used to check for a user's invite codes.
* BUG: Fixed grammar when showing one invite code in a list.

= .3 =
* Admins can now create additional invites for users.

= .2 =
* Added invite code to account page and confirmation emails.
* Handling the PayPal Express review page better now.
* Forced invite codes to be upper case.
* Now showing used codes and their users along with unused codes on the Account/Profile pages.
* Confirmation, Account, and Profile pages updated to use new code system.
* Added a bunch of new functions for getting, saving, checking, parsing, and displaying invite codes.
* Invite codes now store their parent's user ID in the code, to make checking valid codes faster.
* Added support for multiple codes generated at checkout. Admins can define this with the PMPROIO_INVITE_CODES constant.

= .1 =
* This is the initial version of the plugin.
