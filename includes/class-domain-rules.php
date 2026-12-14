<?php
/**
 * Domain rules for Contact Form 7 forms.
 *
 * @package BusinessEmailFieldForCF7
 */

namespace BusinessEmailFieldForCF7;

use BusinessEmailFieldForCF7\Core\Domain_Rule_Resolver;
use BusinessEmailFieldForCF7\Core\Email_Checker;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Connects the shared domain rules and email check to this plugin's hooks.
 *
 * Scopes are checked from most to least specific: field, form, global. Within
 * a scope, an allowed domain wins over a blocked domain. Lists are built once
 * per request.
 */
final class Domain_Rules {

	/**
	 * Checker built for this request.
	 *
	 * @var Email_Checker|null
	 */
	private static $checker = null;

	/**
	 * Returns the email checker, building it on first use.
	 *
	 * @return Email_Checker
	 */
	public static function checker() {
		if ( null === self::$checker ) {
			self::$checker = new Email_Checker(
				new Domain_Rule_Resolver( array( __CLASS__, 'get_domains' ) ),
				array(
					'is_email' => array( __CLASS__, 'is_email' ),
					'policy'   => array( __CLASS__, 'apply_policy' ),
				)
			);
		}

		return self::$checker;
	}

	/**
	 * Resolves the rule for a domain.
	 *
	 * @param string $domain     Normalized domain.
	 * @param int    $form_id    CF7 form ID.
	 * @param string $field_name CF7 field name.
	 * @return array{decision: string, scope: string, domain: string}
	 */
	public static function resolve( $domain, $form_id, $field_name ) {
		return self::checker()->resolver()->resolve( $domain, $form_id, $field_name );
	}

	/**
	 * Clears lists built during this request.
	 *
	 * Intended for tests and long-running processes.
	 *
	 * @return void
	 */
	public static function reset() {
		self::$checker = null;
	}

	/**
	 * Supplies a domain list through this plugin's filters.
	 *
	 * @param string[] $defaults   Predefined list for the global blocked list, empty otherwise.
	 * @param string   $type       `allowed` or `blocked`.
	 * @param string   $scope      `field`, `form` or `global`.
	 * @param int      $form_id    CF7 form ID.
	 * @param string   $field_name CF7 field name.
	 * @return mixed Filtered list. The resolver ignores non-array values.
	 */
	public static function get_domains( $defaults, $type, $scope, $form_id, $field_name ) {
		$blocked = ( Domain_Rule_Resolver::BLOCKED === $type );

		switch ( $scope ) {
			case 'field':
				if ( $blocked ) {
					/**
					 * Filters the blocked domains for one field of one form.
					 *
					 * Runs once per request, form and field, during validation.
					 *
					 * @since 1.0.0
					 *
					 * @param string[] $domains    Domains. Empty by default.
					 * @param int      $form_id    CF7 form ID.
					 * @param string   $field_name CF7 field name.
					 */
					return apply_filters( 'befcf7_field_blocked_domains', $defaults, $form_id, $field_name );
				}

				/**
				 * Filters the allowed domains for one field of one form.
				 *
				 * Runs once per request, form and field, during validation.
				 *
				 * @since 1.0.0
				 *
				 * @param string[] $domains    Domains. Empty by default.
				 * @param int      $form_id    CF7 form ID.
				 * @param string   $field_name CF7 field name.
				 */
				return apply_filters( 'befcf7_field_allowed_domains', $defaults, $form_id, $field_name );

			case 'form':
				if ( $blocked ) {
					/**
					 * Filters the blocked domains for one form.
					 *
					 * Runs once per request and form, during validation.
					 *
					 * @since 1.0.0
					 *
					 * @param string[] $domains Domains. Empty by default.
					 * @param int      $form_id CF7 form ID.
					 */
					return apply_filters( 'befcf7_form_blocked_domains', $defaults, $form_id );
				}

				/**
				 * Filters the allowed domains for one form.
				 *
				 * Runs once per request and form, during validation.
				 *
				 * @since 1.0.0
				 *
				 * @param string[] $domains Domains. Empty by default.
				 * @param int      $form_id CF7 form ID.
				 */
				return apply_filters( 'befcf7_form_allowed_domains', $defaults, $form_id );

			default:
				if ( $blocked ) {
					/**
					 * Filters the global blocked domains: the predefined list of
					 * free, personal and temporary email domains.
					 *
					 * Runs once per request, during validation.
					 *
					 * @since 1.0.0
					 *
					 * @param string[] $domains Domains.
					 */
					return apply_filters( 'befcf7_blocked_domains', $defaults );
				}

				/**
				 * Filters the global allowed domains.
				 *
				 * Runs once per request, during validation.
				 *
				 * @since 1.0.0
				 *
				 * @param string[] $domains Domains. Empty by default.
				 */
				return apply_filters( 'befcf7_allowed_domains', $defaults );
		}
	}

	/**
	 * Gives the `befcf7_validate_business_email` filter the final say on a
	 * syntactically valid email.
	 *
	 * @param bool   $is_valid   Result of the domain rules.
	 * @param string $email      Submitted email address.
	 * @param string $domain     Normalized domain.
	 * @param int    $form_id    CF7 form ID.
	 * @param string $field_name CF7 field name.
	 * @return bool
	 */
	public static function apply_policy( $is_valid, $email, $domain, $form_id, $field_name ) {
		/**
		 * Filters the domain-policy result for a syntactically valid email.
		 *
		 * Runs after the domain rules are resolved. It does not run for empty
		 * or malformed values, so it cannot make them valid.
		 *
		 * @since 1.0.0
		 *
		 * @param bool   $is_valid   Result of the domain rules.
		 * @param string $email      Submitted email address.
		 * @param string $domain     Normalized domain.
		 * @param int    $form_id    CF7 form ID.
		 * @param string $field_name CF7 field name.
		 */
		return (bool) apply_filters( 'befcf7_validate_business_email', $is_valid, $email, $domain, $form_id, $field_name );
	}

	/**
	 * Checks email syntax the same way the CF7 email field does.
	 *
	 * @param string $email Email address.
	 * @return bool
	 */
	public static function is_email( $email ) {
		if ( function_exists( 'wpcf7_is_email' ) ) {
			return (bool) wpcf7_is_email( $email );
		}

		return (bool) is_email( $email );
	}
}
