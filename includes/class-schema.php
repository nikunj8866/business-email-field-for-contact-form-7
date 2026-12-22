<?php
/**
 * CF7 form schema rules.
 *
 * @package BusinessEmailFieldForCF7
 */

namespace BusinessEmailFieldForCF7;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds `required` and `email` rules for business email fields to the CF7 form
 * schema, like CF7 does for its own email field.
 *
 * CF7 reads the schema to decide whether a mail-tag always holds an email
 * address. Without these rules, a business email mail-tag in Reply-To, Cc or
 * Bcc shows an "Invalid mailbox syntax" configuration error. CF7 also uses the
 * rules for its browser-side checks.
 *
 * CF7 checks schema rules before the `wpcf7_validate_*` filters, and the first
 * error for a field wins, so the rules use this plugin's messages. The domain
 * check still runs in Validation.
 */
final class Schema {

	/**
	 * Adds the rules for each business email field in the form.
	 *
	 * Runs on the `wpcf7_swv_create_schema` action.
	 *
	 * @param object $schema       CF7 form schema.
	 * @param object $contact_form CF7 contact form.
	 * @return void
	 */
	public static function add_rules( $schema, $contact_form ) {
		if (
			! function_exists( 'wpcf7_swv_create_rule' ) ||
			! is_object( $schema ) || ! method_exists( $schema, 'addRule' ) ||
			! is_object( $contact_form ) || ! method_exists( $contact_form, 'scan_form_tags' )
		) {
			return;
		}

		$tags    = $contact_form->scan_form_tags( array( 'basetype' => Form_Tag::TYPE ) );
		$form_id = method_exists( $contact_form, 'id' ) ? (int) $contact_form->id() : 0;

		foreach ( (array) $tags as $tag ) {
			$field_name = isset( $tag->name ) ? (string) $tag->name : '';

			if ( '' === $field_name ) {
				continue;
			}

			if ( $tag->is_required() ) {
				$schema->addRule(
					wpcf7_swv_create_rule(
						'required',
						array(
							'field' => $field_name,
							'error' => Message_Manager::get( Message_Manager::REQUIRED, '', '', $form_id, $field_name, $contact_form ),
						)
					)
				);
			}

			$schema->addRule(
				wpcf7_swv_create_rule(
					'email',
					array(
						'field' => $field_name,
						'error' => Message_Manager::get( Message_Manager::INVALID, '', '', $form_id, $field_name, $contact_form ),
					)
				)
			);
		}
	}
}
