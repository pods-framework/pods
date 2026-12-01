<?php

namespace Pods_Unit_Tests\Pods;

use Pods_Unit_Tests\Pods_UnitTestCase;
use PodsForm;

/**
 * @group pods
 * @group pods-form
 */
class PodsFormAttributesTest extends Pods_UnitTestCase {

	public function test_attributes_strips_on_event_handlers() {
		ob_start();

		PodsForm::attributes(
			[
				'id'      => 'pods-test',
				'class'   => 'pods-form-ui-field',
				'onclick' => 'alert(1)',
				'onfocus' => 'evil()',
				'data-x'  => 'ok',
			],
			'test',
			'text'
		);

		$output = ob_get_clean();

		$this->assertStringContainsString( 'id="pods-test"', $output );
		$this->assertStringContainsString( 'data-x="ok"', $output );
		$this->assertStringNotContainsString( 'onclick', $output );
		$this->assertStringNotContainsString( 'onfocus', $output );
		$this->assertStringNotContainsString( 'alert(1)', $output );
	}
}
