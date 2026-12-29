<?php
/**
 * @group media
 * @covers ::wp_playlist_shortcode
 */
class Tests_Media_Wp_Playlist_Shortcode extends WP_UnitTestCase {
	public function tear_down() {
		$this->remove_added_uploads();
		parent::tear_down();
	}

	/**
	 * @ticket 63583
	 */
	public function test_should_load_scripts_exactly_once_when_first_playlist_is_invalid() {
		global $wp_scripts;

		$attachment_id = self::factory()->attachment->create_upload_object(
			DIR_TESTDATA . '/uploads/small-audio.mp3'
		);

		wp_playlist_shortcode( array( 'ids' => '999999' ) );
		wp_playlist_shortcode( array( 'ids' => (string) $attachment_id ) );
		wp_playlist_shortcode( array( 'ids' => (string) $attachment_id ) );

		$queue_count = array_count_values( $wp_scripts->queue );

		$this->assertArrayHasKey( 'wp-playlist', $queue_count, 'wp-playlist handle should be in the queue.' );
		$this->assertSame( 1, $queue_count['wp-playlist'], 'The wp-playlist script handle should appear exactly once in the queue.' );
	}

	/**
	 * Tests that a playlist of attached files is shown to logged-out visitors only when the parent post is publicly viewable.
	 *
	 * @ticket 67277
	 *
	 * @dataProvider data_should_respect_parent_post_visibility_for_logged_out_users
	 *
	 * @param string $post_status   Status of the parent post.
	 * @param string $post_password Password of the parent post.
	 * @param bool   $expected      Whether the playlist is expected to be rendered.
	 */
	public function test_should_respect_parent_post_visibility_for_logged_out_users( $post_status, $post_password, $expected ) {
		$post_id = self::factory()->post->create(
			array(
				'post_status'   => $post_status,
				'post_password' => $post_password,
			)
		);

		self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/uploads/small-audio.mp3', $post_id );

		wp_set_current_user( 0 );

		$output = wp_playlist_shortcode( array( 'id' => $post_id ) );

		if ( $expected ) {
			$this->assertStringContainsString( 'wp-playlist', $output, 'The playlist should be rendered.' );
		} else {
			$this->assertSame( '', $output, 'The playlist should not be rendered.' );
		}
	}

	/**
	 * Data provider.
	 *
	 * @return array[]
	 */
	public function data_should_respect_parent_post_visibility_for_logged_out_users() {
		return array(
			'published post'          => array( 'publish', '', true ),
			'private post'            => array( 'private', '', false ),
			'draft post'              => array( 'draft', '', false ),
			'password-protected post' => array( 'publish', 'secret', false ),
		);
	}
}
