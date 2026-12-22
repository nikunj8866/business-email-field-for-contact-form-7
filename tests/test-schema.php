<?php
/**
 * Tests for Schema.
 *
 * @package BusinessEmailFieldForCF7
 */

use BusinessEmailFieldForCF7\Schema;
use PHPUnit\Framework\TestCase;

/**
 * Schema rules for business email fields.
 */
class Test_Schema extends TestCase {

	/**
	 * Resets hooks and the current form's Messages tab values.
	 */
	protected function setUp(): void {
		befcf7_test_reset_hooks();
		$GLOBALS['befcf7_test_form_messages'] = array();
	}

	/**
	 * Builds a schema for a form.
	 *
	 * @param WPCF7_ContactForm $form Contact form.
	 * @return array Rules added.
	 */
	private function rules_for( $form ) {
		$schema = new BEFCF7_Test_Schema();
		Schema::add_rules( $schema, $form );
		return $schema->rules;
	}

	/**
	 * Required fields get required and email rules; optional fields get only
	 * the email rule. Other field types are left to CF7.
	 */
	public function test_adds_rules_for_business_email_fields() {
		$form = new WPCF7_ContactForm(
			7,
			array(
				new WPCF7_FormTag( 'business_email*', 'work-email' ),
				new WPCF7_FormTag( 'business_email', 'other-email' ),
				new WPCF7_FormTag( 'email*', 'plain-email' ),
			)
		);

		$this->assertSame(
			array(
				array(
					'rule'  => 'required',
					'field' => 'work-email',
					'error' => 'Please enter your business email address.',
				),
				array(
					'rule'  => 'email',
					'field' => 'work-email',
					'error' => 'Please enter a valid email address.',
				),
				array(
					'rule'  => 'email',
					'field' => 'other-email',
					'error' => 'Please enter a valid email address.',
				),
			),
			$this->rules_for( $form )
		);
	}

	/**
	 * The rules use the given form's Messages tab, not the current form's,
	 * and the message filters get the form ID and field name.
	 */
	public function test_uses_the_forms_messages() {
		$GLOBALS['befcf7_test_form_messages']['befcf7_required'] = 'Wrong form';

		$form = new WPCF7_ContactForm(
			9,
			array( new WPCF7_FormTag( 'business_email*', 'work-email' ) ),
			array(
				'befcf7_required'      => 'Your work email, please.',
				'befcf7_invalid_email' => 'That is not an email address.',
			)
		);

		$rules = $this->rules_for( $form );

		$this->assertSame( 'Your work email, please.', $rules[0]['error'] );
		$this->assertSame( 'That is not an email address.', $rules[1]['error'] );
		$this->assertSame(
			array( array( 'Your work email, please.', '', '', 9, 'work-email' ) ),
			befcf7_test_calls( 'befcf7_required_message' )
		);
	}

	/**
	 * Unnamed fields and unexpected arguments are ignored.
	 */
	public function test_ignores_bad_input() {
		$this->assertSame( array(), $this->rules_for( new WPCF7_ContactForm( 1, array( new WPCF7_FormTag( 'business_email*', '' ) ) ) ) );

		Schema::add_rules( null, new WPCF7_ContactForm( 1 ) );
		Schema::add_rules( new BEFCF7_Test_Schema(), null );
		$this->addToAssertionCount( 1 );
	}
}
