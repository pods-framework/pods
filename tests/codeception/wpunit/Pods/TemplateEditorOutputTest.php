<?php

namespace Pods_Unit_Tests\Pods;

use Pods_Unit_Tests\Pods_UnitTestCase;

/**
 * @group pods
 * @group pods-templates
 */
class TemplateEditorOutputTest extends Pods_UnitTestCase {

	public function test_view_template_editor_escapes_textarea_breakout_payload() {
		$content = '</textarea><script>alert(1)</script>';

		ob_start();
		include PODS_DIR . 'components/Templates/includes/element-view_template.php';
		$output = ob_get_clean();

		$this->assertStringContainsString( '<textarea id="content" name="content">', $output );
		$this->assertStringContainsString( esc_textarea( $content ), $output );
		$this->assertStringContainsString( '&lt;/textarea&gt;', $output );
		$this->assertStringContainsString( '&lt;script&gt;', $output );
		$this->assertStringNotContainsString( '</textarea><script>', $output );
		$this->assertMatchesRegularExpression(
			'#<textarea id="content" name="content">.*&lt;/textarea&gt;&lt;script&gt;.*</textarea>#s',
			$output
		);
	}

	public function test_view_template_editor_preserves_plain_template_text() {
		$content = '{@post_title} Hello & Welcome';

		ob_start();
		include PODS_DIR . 'components/Templates/includes/element-view_template.php';
		$output = ob_get_clean();

		$this->assertStringContainsString( esc_textarea( $content ), $output );
		$this->assertStringContainsString( '{@post_title} Hello &amp; Welcome', $output );
	}
}
