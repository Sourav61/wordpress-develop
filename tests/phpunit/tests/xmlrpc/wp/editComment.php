<?php

/**
 * @group xmlrpc
 */
class Tests_XMLRPC_wp_editComment extends WP_XMLRPC_UnitTestCase {

	public function test_author_can_edit_own_comment() {
		$author_id = $this->make_user_by_role( 'author' );
		$post_id   = self::factory()->post->create(
			array(
				'post_title'  => 'Post test by author',
				'post_author' => $author_id,
			)
		);

		$comment_id = wp_insert_comment(
			array(
				'comment_post_ID'    => $post_id,
				'comment_author'     => 'Commenter 1',
				'comment_author_url' => 'http://example.com/1/',
				'comment_approved'   => 1,
			)
		);

		$result = $this->myxmlrpcserver->wp_editComment(
			array(
				1,
				'author',
				'author',
				$comment_id,
				array(
					'status' => 'hold',
				),
			)
		);
		$this->assertNotIXRError( $result );
		$this->assertTrue( $result );
	}

	public function test_author_cannot_edit_others_comment() {
		$this->make_user_by_role( 'author' );
		$editor_id = $this->make_user_by_role( 'editor' );
		$post_id   = self::factory()->post->create(
			array(
				'post_title'  => 'Post test by editor',
				'post_author' => $editor_id,
			)
		);

		$comment_id = wp_insert_comment(
			array(
				'comment_post_ID'    => $post_id,
				'comment_author'     => 'Commenter 2',
				'comment_author_url' => 'http://example.com/2/',
				'comment_approved'   => 0,
			)
		);

		$result = $this->myxmlrpcserver->wp_editComment( array( 1, 'author', 'author', $comment_id, array( 'status' => 'hold' ) ) );
		$this->assertIXRError( $result );
		$this->assertSame( 403, $result->code );
		$this->assertSame( __( 'Sorry, you are not allowed to moderate or edit this comment.' ), $result->message );
	}

	public function test_trash_comment() {
		$this->make_user_by_role( 'administrator' );
		$post_id = self::factory()->post->create();

		$comment_data = array(
			'comment_post_ID'      => $post_id,
			'comment_author'       => 'Test commenter',
			'comment_author_url'   => 'http://example.com/',
			'comment_author_email' => 'example@example.com',
			'comment_content'      => 'Comment content',
			'comment_approved'     => '1',
		);
		$comment_id   = wp_insert_comment( $comment_data );

		$this->assertSame( '1', get_comment( $comment_id )->comment_approved );

		$this->myxmlrpcserver->wp_editComment(
			array(
				1,
				'administrator',
				'administrator',
				$comment_id,
				array(
					'status' => 'trash',
				),
			)
		);

		$this->assertSame( 'trash', get_comment( $comment_id )->comment_approved );
	}

	/**
	 * @ticket 67275
	 *
	 * @dataProvider data_invalid_dates
	 *
	 * @param string $date Invalid ISO 8601 date.
	 */
	public function test_edit_comment_with_invalid_date_returns_error( $date ) {
		$this->make_user_by_role( 'administrator' );
		$post_id    = self::factory()->post->create();
		$comment_id = self::factory()->comment->create(
			array(
				'comment_post_ID'  => $post_id,
				'comment_content'  => 'Original content',
				'comment_date'     => '2020-01-02 03:04:05',
				'comment_date_gmt' => '2020-01-02 03:04:05',
			)
		);

		$result = $this->myxmlrpcserver->wp_editComment(
			array(
				1,
				'administrator',
				'administrator',
				$comment_id,
				array(
					'content'          => 'Updated content',
					'date_created_gmt' => new IXR_Date( $date ),
				),
			)
		);

		$this->assertIXRError( $result );
		$this->assertSame( 400, $result->code );
		$this->assertSame( __( 'Invalid date.' ), $result->message );

		$comment = get_comment( $comment_id );
		$this->assertSame( 'Original content', $comment->comment_content, 'The comment should not be updated.' );
		$this->assertSame( '2020-01-02 03:04:05', $comment->comment_date, 'The comment date should not change.' );
		$this->assertSame( '2020-01-02 03:04:05', $comment->comment_date_gmt, 'The comment GMT date should not change.' );
	}

	/**
	 * Data provider.
	 *
	 * @return array[]
	 */
	public function data_invalid_dates() {
		return array(
			'unparsable date' => array( '20261345T99:99:99' ),
			'zero date'       => array( '00000000T00:00:00Z' ),
		);
	}

	/**
	 * @ticket 67275
	 */
	public function test_edit_comment_with_valid_date() {
		$this->make_user_by_role( 'administrator' );
		$post_id    = self::factory()->post->create();
		$comment_id = self::factory()->comment->create(
			array(
				'comment_post_ID'  => $post_id,
				'comment_date'     => '2020-01-02 03:04:05',
				'comment_date_gmt' => '2020-01-02 03:04:05',
			)
		);

		$result = $this->myxmlrpcserver->wp_editComment(
			array(
				1,
				'administrator',
				'administrator',
				$comment_id,
				array(
					'date_created_gmt' => new IXR_Date( '20210304T05:06:07Z' ),
				),
			)
		);

		$this->assertNotIXRError( $result );

		$comment = get_comment( $comment_id );
		$this->assertSame( '2021-03-04 05:06:07', $comment->comment_date );
		$this->assertSame( '2021-03-04 05:06:07', $comment->comment_date_gmt );
	}
}
