<?php
/**
 * CF7 validation adapter.
 *
 * @package BusinessEmailFieldForCF7
 */

namespace BusinessEmailFieldForCF7;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validates business email fields through CF7's
 * `wpcf7_validate_business_email` and `wpcf7_validate_business_email*` filters.
 */
final class Validation {

	const RESULT_VALID    = 'valid';
	const RESULT_REQUIRED = 'required';
	const RESULT_INVALID  = 'invalid';
	const RESULT_BLOCKED  = 'blocked';
	const RESULT_REJECTED = 'rejected';

	/**
	 * Validates one business email field.
	 *
	 * @param \WPCF7_Validation $result CF7 validation result.
	 * @param \WPCF7_FormTag    $tag    The form-tag being validated.
	 * @return \WPCF7_Validation
	 */
	public static function validate( $result, $tag ) {
		$field_name = (string) $tag->name;

		if ( '' === $field_name ) {
			return $result;
		}

		$submission = \WPCF7_Submission::get_instance();

		if ( ! $submission ) {
			return $result;
		}

		$contact_form = $submission->get_contact_form();
		$form_id      = $contact_form ? (int) $contact_form->id() : 0;
		$value        = $submission->get_posted_data( $field_name );

		$check = self::check( $value, $tag->is_required(), $form_id, $field_name );

		if ( null === $check ) {
			return $result;
		}

		if ( '' !== $check['message'] ) {
			$result->invalidate( $tag, $check['message'] );
		}

		/**
		 * Fires once after a business email field is validated.
		 *
		 * Does not fire for an empty optional field. Use it for logging or
		 * integrations; it cannot change the result. The submitted email
		 * address is never passed.
		 *
		 * @since 1.0.0
		 *
		 * @param string $domain     Normalized domain, or an empty string for
		 *                           `required` and `invalid` results.
		 * @param string $status     `valid`, `required`, `invalid`, `blocked` or `rejected`.
		 * @param int    $form_id    CF7 form ID.
		 * @param string $field_name CF7 field name.
		 */
		do_action( 'befcf7_after_validate_business_email', $check['domain'], $check['result'], $form_id, $field_name );

		return $result;
	}

	/**
	 * Runs the validation sequence for a submitted value.
	 *
	 * Independent of CF7 objects so it can be tested on its own.
	 *
	 * @param mixed  $value       Submitted value.
	 * @param bool   $is_required Whether the field is required.
	 * @param int    $form_id     CF7 form ID.
	 * @param string $field_name  CF7 field name.
	 * @return array{result: string, domain: string, message: string}|null
	 *         Null for an empty optional field. `message` is empty when valid.
	 */
	public static function check( $value, $is_required, $form_id, $field_name ) {
		$check = Domain_Rules::checker()->check( $value, $is_required, $form_id, $field_name );

		if ( null === $check ) {
			return null;
		}

		switch ( $check['result'] ) {
			case self::RESULT_VALID:
				return self::outcome( self::RESULT_VALID, $check['domain'], '' );

			case self::RESULT_REQUIRED:
				$type = Message_Manager::REQUIRED;
				break;

			case self::RESULT_INVALID:
				$type = Message_Manager::INVALID;
				break;

			case self::RESULT_BLOCKED:
				$type = Message_Manager::BLOCKED;
				break;

			default:
				$type = Message_Manager::VALIDATION;
		}

		return self::outcome(
			$check['result'],
			$check['domain'],
			Message_Manager::get( $type, $check['email'], $check['domain'], $form_id, $field_name )
		);
	}

	/**
	 * Builds a check outcome.
	 *
	 * @param string $result  Result code.
	 * @param string $domain  Normalized domain or empty string.
	 * @param string $message Error message or empty string.
	 * @return array{result: string, domain: string, message: string}
	 */
	private static function outcome( $result, $domain, $message ) {
		return array(
			'result'  => $result,
			'domain'  => $domain,
			'message' => $message,
		);
	}
}
