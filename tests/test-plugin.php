<?php
/**
 * Tests for Plugin.
 *
 * @package BusinessEmailFieldForCF7
 */

use BusinessEmailFieldForCF7\Plugin;
use PHPUnit\Framework\TestCase;

/**
 * The Plugins screen link.
 */
class Test_Plugin extends TestCase {

	/**
	 * The "Go Pro" link is added after the existing links and opens the Pro page.
	 */
	public function test_go_pro_link() {
		$links = Plugin::action_links( array( 'deactivate' => '<a href="#">Deactivate</a>' ) );

		$this->assertCount( 2, $links );
		$this->assertSame( '<a href="#">Deactivate</a>', $links['deactivate'] );
		$this->assertSame(
			'<a href="' . Plugin::PRO_URL . '" target="_blank" rel="noopener noreferrer">Go Pro<span class="screen-reader-text"> (opens in a new tab)</span></a>',
			$links[0]
		);
		$this->assertSame( 'oops', Plugin::action_links( 'oops' ) );
	}

	/**
	 * Sites that already have Pro get no link.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_no_link_with_pro() {
		define( 'BEPRO_VERSION', '1.1.0' );

		$this->assertSame( array( 'a' ), Plugin::action_links( array( 'a' ) ) );
	}
}
