<?php

/**
 * Tests for the Ipsum page template patterns.
 *
 * @group themes
 */
class Theme_IpsumPageTemplatePatterns_Test extends WP_UnitTestCase {

	/**
	 * Page template patterns should include the comments pattern, like the single templates.
	 *
	 * @ticket 67285
	 *
	 * @dataProvider data_page_template_patterns
	 *
	 * @param string $pattern_file The pattern file name, relative to the theme's patterns directory.
	 */
	public function test_page_template_pattern_includes_comments( $pattern_file ) {
		$path = WP_CONTENT_DIR . '/themes/ipsum/patterns/' . $pattern_file;

		if ( ! file_exists( $path ) ) {
			$this->markTestSkipped( 'The Ipsum theme is not available.' );
		}

		$content = file_get_contents( $path );

		$this->assertStringContainsString(
			'<!-- wp:pattern {"slug":"ipsum/hidden-comments"} /-->',
			$content,
			"{$pattern_file} should include the ipsum/hidden-comments pattern."
		);
		$this->assertGreaterThan(
			strpos( $content, '<!-- wp:post-content' ),
			strpos( $content, 'ipsum/hidden-comments' ),
			"{$pattern_file} should include the comments after the post content."
		);
	}

	/**
	 * Data provider.
	 *
	 * @return array[]
	 */
	public function data_page_template_patterns() {
		return array(
			'Pages'          => array( 'hidden-page.php' ),
			'Pages Sidebar'  => array( 'hidden-page-sidebar.php' ),
			'Pages No Title' => array( 'hidden-page-no-title.php' ),
		);
	}
}
