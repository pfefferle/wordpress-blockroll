<?php
/**
 * OPML tests.
 *
 * @package Blockroll
 */

/**
 * Test OPML generation and the discovery link.
 */
class Test_Opml extends WP_UnitTestCase {
	const BLOCK = '<!-- wp:blockroll/blogroll {"links":[{"url":"https://a.example/","name":"A","feedUrl":"https://a.example/feed/","description":"desc"}]} /-->';

	public function test_page_links() {
		$post  = self::factory()->post->create_and_get( array( 'post_content' => self::BLOCK ) );
		$links = \Blockroll\Opml::page_links( $post );
		$this->assertCount( 1, $links );
		$this->assertSame( 'https://a.example/', $links[0]['url'] );
	}

	public function test_page_links_from_link_blocks() {
		$post  = self::factory()->post->create_and_get(
			array( 'post_content' => '<!-- wp:blockroll/blogroll --><!-- wp:blockroll/link {"url":"https://a.example/","name":"A"} /--><!-- wp:blockroll/link {"url":"https://b.example/","name":"B","xfn":["friend"]} /--><!-- /wp:blockroll/blogroll -->' )
		);
		$links = Blockroll\Opml::page_links( $post );

		$this->assertCount( 2, $links );
		$this->assertSame( 'https://a.example/', $links[0]['url'] );
		$this->assertSame( array( 'friend' ), $links[1]['xfn'] );
	}

	public function test_page_links_uses_registered_source_links() {
		add_filter(
			'blockroll_sources',
			function ( $sources ) {
				$sources['test-source'] = 'Test Source';
				return $sources;
			}
		);
		add_filter(
			'blockroll_source_links',
			function ( $links, $source ) {
				if ( 'test-source' !== $source ) {
					return $links;
				}

				return array(
					array(
						'url'     => 'https://source.example/',
						'name'    => 'Source Link',
						'feedUrl' => 'https://source.example/feed/',
					),
				);
			},
			10,
			2
		);

		$post  = self::factory()->post->create_and_get( array( 'post_content' => '<!-- wp:blockroll/blogroll {"source":"test-source"} /-->' ) );
		$links = \Blockroll\Opml::page_links( $post );

		$this->assertCount( 1, $links );
		$this->assertSame( 'https://source.example/', $links[0]['url'] );
	}

	const TWO_NAMED_BLOCKS = '<!-- wp:blockroll/blogroll {"metadata":{"name":"Blogs"},"links":[{"url":"https://a.example/","name":"A","feedUrl":"https://a.example/feed/"}]} /--><!-- wp:blockroll/blogroll {"metadata":{"name":"Podcasts"},"links":[{"url":"https://b.example/","name":"B","feedUrl":"https://b.example/feed/"}]} /-->';

	public function test_one_blogroll_stays_flat() {
		$post = self::factory()->post->create_and_get( array( 'post_content' => self::BLOCK ) );
		ob_start();
		\Blockroll\Opml::for_post( $post );
		$doc = new SimpleXMLElement( ob_get_clean() );
		$this->assertCount( 1, $doc->body->outline );
		$this->assertSame( 'A', (string) $doc->body->outline[0]['text'] );
		$this->assertCount( 0, $doc->body->outline[0]->outline );
	}

	public function test_two_blogrolls_become_groups() {
		$post = self::factory()->post->create_and_get( array( 'post_content' => self::TWO_NAMED_BLOCKS ) );
		ob_start();
		\Blockroll\Opml::for_post( $post );
		$doc = new SimpleXMLElement( ob_get_clean() );
		$this->assertCount( 2, $doc->body->outline );
		$this->assertSame( 'Blogs', (string) $doc->body->outline[0]['text'] );
		$this->assertSame( 'Podcasts', (string) $doc->body->outline[1]['text'] );
		$this->assertSame( 'A', (string) $doc->body->outline[0]->outline[0]['text'] );
		$this->assertSame( 'https://a.example/feed/', (string) $doc->body->outline[0]->outline[0]['xmlUrl'] );
		$this->assertSame( 'B', (string) $doc->body->outline[1]->outline[0]['text'] );
	}

	public function test_unnamed_blogroll_falls_back_to_the_block_name() {
		$content = '<!-- wp:blockroll/blogroll {"metadata":{"name":"Blogs"},"links":[{"url":"https://a.example/","name":"A"}]} /--><!-- wp:blockroll/blogroll {"links":[{"url":"https://c.example/","name":"C"}]} /-->';
		$post    = self::factory()->post->create_and_get( array( 'post_content' => $content ) );
		ob_start();
		\Blockroll\Opml::for_post( $post );
		$doc = new SimpleXMLElement( ob_get_clean() );
		$this->assertCount( 2, $doc->body->outline );
		$this->assertSame( 'Blogs', (string) $doc->body->outline[0]['text'] );
		$this->assertSame( 'Blogroll', (string) $doc->body->outline[1]['text'] );
		$this->assertSame( 'C', (string) $doc->body->outline[1]->outline[0]['text'] );
		$this->assertSame( 'https://c.example/', (string) $doc->body->outline[1]->outline[0]['htmlUrl'] );
	}

	public function test_page_links_still_returns_every_link_flat() {
		$post  = self::factory()->post->create_and_get( array( 'post_content' => self::TWO_NAMED_BLOCKS ) );
		$links = \Blockroll\Opml::page_links( $post );
		$this->assertCount( 2, $links );
		$this->assertSame( 'https://a.example/', $links[0]['url'] );
		$this->assertSame( 'https://b.example/', $links[1]['url'] );
	}

	public function test_page_opml_contains_outline() {
		$post = self::factory()->post->create_and_get( array( 'post_content' => self::BLOCK ) );
		ob_start();
		\Blockroll\Opml::for_post( $post );
		$xml     = ob_get_clean();
		$doc     = new SimpleXMLElement( $xml );
		$outline = $doc->body->outline[0];
		$this->assertSame( 'A', (string) $outline['text'] );
		$this->assertSame( 'https://a.example/feed/', (string) $outline['xmlUrl'] );
		$this->assertSame( 'https://a.example/', (string) $outline['htmlUrl'] );
		$this->assertSame( 'rss', (string) $outline['type'] );
	}

	/**
	 * A description fetched from a site can contain HTML named entities
	 * like &rsquo;, which XML does not know. See issue #20.
	 */
	public function test_html_entities_in_link_attributes_become_valid_xml() {
		$post = self::factory()->post->create_and_get(
			array( 'post_content' => '<!-- wp:blockroll/blogroll {"links":[{"url":"https://a.example/","name":"Tom&hellip;","description":"Hi, I&rsquo;m Tom"}]} /-->' )
		);
		ob_start();
		\Blockroll\Opml::for_post( $post );
		$xml = ob_get_clean();
		$this->assertStringNotContainsString( '&rsquo;', $xml );
		$outline = ( new SimpleXMLElement( $xml ) )->body->outline[0];
		$this->assertSame( 'Tom…', (string) $outline['text'] );
		$this->assertSame( 'Hi, I’m Tom', (string) $outline['description'] );
	}

	public function test_html_entities_in_group_names_become_valid_xml() {
		$post = self::factory()->post->create_and_get(
			array( 'post_content' => '<!-- wp:blockroll/blogroll {"metadata":{"name":"Tom&rsquo;s blogs"},"links":[{"url":"https://a.example/","name":"A"}]} /--><!-- wp:blockroll/blogroll {"metadata":{"name":"Podcasts"},"links":[{"url":"https://b.example/","name":"B"}]} /-->' )
		);
		ob_start();
		\Blockroll\Opml::for_post( $post );
		$doc = new SimpleXMLElement( ob_get_clean() );
		$this->assertSame( 'Tom’s blogs', (string) $doc->body->outline[0]['text'] );
	}

	public function test_html_entities_in_directory_titles_become_valid_xml() {
		self::factory()->post->create(
			array(
				'post_content' => self::BLOCK,
				'post_title'   => 'Tom&rsquo;s blogroll',
				'post_author'  => 0,
			)
		);
		ob_start();
		\Blockroll\Directory::render();
		$doc = new SimpleXMLElement( ob_get_clean() );
		$this->assertSame( 'Tom’s blogroll', (string) $doc->body->outline[0]['text'] );
	}

	public function test_directory_lists_pages_not_links() {
		$id = self::factory()->post->create( array( 'post_content' => self::BLOCK ) );
		ob_start();
		\Blockroll\Directory::render();
		$xml     = ob_get_clean();
		$doc     = new SimpleXMLElement( $xml );
		$outline = $doc->body->outline[0];
		$this->assertSame( 'include', (string) $outline['type'] );
		$this->assertSame( \Blockroll\Opml::opml_url( get_post( $id ) ), (string) $outline['url'] );
		$this->assertStringNotContainsString( 'a.example', $xml ); // No inlined links.
	}

	public function test_opml_without_author_has_no_empty_owner() {
		$id = self::factory()->post->create(
			array(
				'post_content' => self::BLOCK,
				'post_author'  => 0,
			)
		);
		ob_start();
		\Blockroll\Opml::for_post( get_post( $id ) );
		$xml = ob_get_clean();
		$this->assertStringNotContainsString( '<ownerName>', $xml );
		$this->assertInstanceOf( SimpleXMLElement::class, new SimpleXMLElement( $xml ) );
	}

	public function test_recommendations_url_asks_for_the_recommendations() {
		$this->set_permalink_structure( '/%postname%/' );
		$this->go_to( home_url( '/' . \Blockroll\Recommendations::PATH ) );
		$this->assertSame( \Blockroll\Recommendations::QUERY_VALUE, get_query_var( 'opml' ) );
		$this->assertFalse( is_404() );
		$this->set_permalink_structure( '' );
	}

	public function test_following_url_asks_for_the_following_list() {
		$this->set_permalink_structure( '/%postname%/' );
		$this->go_to( home_url( '/' . \Blockroll\Following::PATH ) );
		$this->assertSame( \Blockroll\Following::QUERY_VALUE, get_query_var( 'opml' ) );
		$this->assertFalse( is_404() );
		$this->set_permalink_structure( '' );
	}

	public function test_following_lists_the_feeds_of_listed_blogrolls_once() {
		self::factory()->post->create( array( 'post_content' => self::TWO_NAMED_BLOCKS ) );
		self::factory()->post->create(
			array(
				// The same feed again, a link without a feed and an unlisted list.
				'post_content' => self::BLOCK
					. '<!-- wp:blockroll/blogroll {"links":[{"url":"https://c.example/","name":"C"}]} /-->'
					. '<!-- wp:blockroll/blogroll {"listed":false,"links":[{"url":"https://d.example/","name":"D","feedUrl":"https://d.example/feed/"}]} /-->',
			)
		);
		ob_start();
		\Blockroll\Following::render();
		$xml = ob_get_clean();
		$doc = new SimpleXMLElement( $xml );

		$feeds = array();
		foreach ( $doc->body->outline as $outline ) {
			$this->assertCount( 0, $outline->outline, 'The list is flat.' );
			$feeds[] = (string) $outline['xmlUrl'];
		}
		sort( $feeds );
		$this->assertSame( array( 'https://a.example/feed/', 'https://b.example/feed/' ), $feeds );
		$this->assertSame( get_bloginfo( 'name' ), (string) $doc->head->ownerName );
	}

	public function test_missing_well_known_rules_are_flushed() {
		$following = '^' . preg_quote( \Blockroll\Following::PATH, '#' ) . '$';
		$this->set_permalink_structure( '/%postname%/' );
		// Rules stored by a version without the following list.
		$rules = get_option( 'rewrite_rules' );
		unset( $rules[ $following ] );
		update_option( 'rewrite_rules', $rules );

		\Blockroll\Opml::flush_stale_rewrite_rules();

		$rules = get_option( 'rewrite_rules' );
		$this->assertSame( 'index.php?opml=following', $rules[ $following ] );
		$this->assertSame( 'index.php?opml=recommendations', $rules[ '^' . preg_quote( \Blockroll\Recommendations::PATH, '#' ) . '$' ] );
		$this->set_permalink_structure( '' );
	}

	public function test_following_date_modified_ignores_pages_without_feeds() {
		$with_feed = self::factory()->post->create(
			array(
				'post_content' => self::BLOCK,
				'post_date'    => '2026-01-01 00:00:00',
			)
		);
		self::factory()->post->create(
			array(
				'post_content' => '<!-- wp:blockroll/blogroll {"links":[{"url":"https://c.example/","name":"C"}]} /-->',
				'post_date'    => '2026-06-01 00:00:00',
			)
		);
		ob_start();
		\Blockroll\Following::render();
		$doc = new SimpleXMLElement( ob_get_clean() );
		$this->assertSame( get_post_modified_time( 'r', true, $with_feed ), (string) $doc->head->dateModified );
	}

	public function test_etag_matches_weak_and_listed_tags() {
		$etag = '"abc"';
		$this->assertTrue( \Blockroll\Following::etag_matches( $etag, '"abc"' ) );
		$this->assertTrue( \Blockroll\Following::etag_matches( $etag, 'W/"abc"' ) );
		$this->assertTrue( \Blockroll\Following::etag_matches( $etag, '"x", "abc"' ) );
		$this->assertTrue( \Blockroll\Following::etag_matches( $etag, '*' ) );
		$this->assertFalse( \Blockroll\Following::etag_matches( $etag, '"x"' ) );
		$this->assertFalse( \Blockroll\Following::etag_matches( $etag, '' ) );
	}

	public function test_every_site_file_answers_to_its_own_value() {
		foreach ( \Blockroll\Opml::FILES as $value => $file ) {
			$this->assertSame( $value, $file::QUERY_VALUE );
			$this->assertTrue( is_callable( array( $file, 'serve' ) ), $file );
		}
		$this->assertSame(
			array( 'directory', 'recommendations', 'following' ),
			array_keys( \Blockroll\Opml::FILES )
		);
	}

	public function test_well_known_lists_without_blogrolls_are_empty_opml() {
		foreach ( array( \Blockroll\Directory::class, \Blockroll\Recommendations::class, \Blockroll\Following::class ) as $file ) {
			ob_start();
			$file::render( array() );
			$doc = new SimpleXMLElement( ob_get_clean() );
			$this->assertCount( 0, $doc->body->outline, $file );
		}
	}

	public function test_socialspec_following_adds_the_blogroll_feeds_once() {
		self::factory()->post->create( array( 'post_content' => self::TWO_NAMED_BLOCKS ) );
		$bookmark = array(
			'type'   => 'rss',
			'text'   => 'Bookmark',
			'xmlUrl' => 'https://a.example/feed/',
		);
		$outlines = \Blockroll\Following::add_to_socialspec( array( $bookmark ) );

		$this->assertCount( 2, $outlines );
		$this->assertSame( $bookmark, $outlines[0], 'A feed SocialSpec lists stays as it is.' );
		$this->assertSame(
			array(
				'type'    => 'rss',
				'text'    => 'B',
				'htmlUrl' => 'https://b.example/',
				'xmlUrl'  => 'https://b.example/feed/',
			),
			$outlines[1]
		);
	}

	public function test_opml_suffix_leaves_well_known_files_of_others_alone() {
		global $wp_rewrite;
		$regex = '^\.well-known/(other\.opml)$';
		add_filter(
			'query_vars',
			function ( $vars ) {
				$vars[] = 'well-known';
				return $vars;
			}
		);
		// Not /%postname%/: that one makes WordPress check that a page
		// exists before it takes a page rule, which hides the problem.
		$this->set_permalink_structure( '/%year%/%monthnum%/%postname%/' );
		// Added after this plugin's rules, the way SocialSpec adds its own.
		add_rewrite_rule( $regex, 'index.php?well-known=$matches[1]', 'top' );
		flush_rewrite_rules( false );

		$this->go_to( home_url( '/.well-known/other.opml' ) );
		$this->assertSame( 'other.opml', get_query_var( 'well-known' ) );

		unset( $wp_rewrite->extra_rules_top[ $regex ] );
		$this->set_permalink_structure( '' );
	}

	public function test_opml_suffix_is_an_alias_for_the_query_var() {
		$id = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_name'    => 'blogroll',
				'post_content' => self::BLOCK,
			)
		);
		$this->set_permalink_structure( '/%postname%/' );
		$this->go_to( home_url( '/blogroll.opml' ) );
		$this->assertFalse( is_404() );
		$this->assertSame( $id, get_queried_object_id() );
		$this->assertSame( '', get_query_var( 'opml', null ) );
		$this->set_permalink_structure( '' );
	}

	public function test_directory_has_date_modified() {
		$id = self::factory()->post->create( array( 'post_content' => self::BLOCK ) );
		ob_start();
		\Blockroll\Directory::render();
		$xml = ob_get_clean();
		$doc = new SimpleXMLElement( $xml );
		$this->assertSame(
			get_post_modified_time( 'r', true, get_post( $id ) ),
			(string) $doc->head->dateModified
		);
		$this->assertSame( get_bloginfo( 'name' ), (string) $doc->head->ownerName );
		$this->assertSame( home_url( '/' ), (string) $doc->head->ownerId );
	}

	public function test_discovery_link_on_singular_with_block() {
		$id = self::factory()->post->create( array( 'post_content' => self::BLOCK ) );
		$this->go_to( get_permalink( $id ) );
		ob_start();
		\Blockroll\Opml::discovery_link();
		$head = ob_get_clean();
		$this->assertStringContainsString( 'rel="blogroll"', $head );
		$this->assertStringContainsString( esc_url( \Blockroll\Opml::opml_url( get_post( $id ) ) ), $head );
	}

	public function test_discovery_link_has_html_alternative() {
		$id = self::factory()->post->create( array( 'post_content' => self::BLOCK ) );
		$this->go_to( get_permalink( $id ) );
		ob_start();
		\Blockroll\Opml::discovery_link();
		$head = ob_get_clean();
		$this->assertStringContainsString(
			'<link rel="blogroll" type="text/html" href="' . esc_url( get_permalink( $id ) ) . '"',
			$head
		);
		$this->assertSame( 1, substr_count( $head, 'type="text/xml"' ) );
		$this->assertSame( 1, substr_count( $head, 'type="text/html"' ) );
	}

	public function test_front_page_advertises_blogroll_pages() {
		$id = self::factory()->post->create( array( 'post_content' => self::BLOCK ) );
		$this->go_to( home_url( '/' ) );
		ob_start();
		\Blockroll\Opml::discovery_link();
		$head = ob_get_clean();
		// The front page points at the blogroll page's own OPML, not the directory.
		$this->assertStringContainsString( 'rel="blogroll"', $head );
		$this->assertStringContainsString( esc_url( \Blockroll\Opml::opml_url( get_post( $id ) ) ), $head );
	}

	/**
	 * A static front page advertises the blogroll pages too.
	 *
	 * It is `is_singular()` as well, so it used to fall into the branch for
	 * single posts and, without a blogroll of its own, print nothing.
	 */
	public function test_static_front_page_advertises_blogroll_pages() {
		$id    = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_content' => self::BLOCK,
			)
		);
		$front = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_content' => 'plain',
			)
		);
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $front );

		$this->go_to( get_permalink( $front ) );
		ob_start();
		\Blockroll\Opml::discovery_link();
		$head = ob_get_clean();

		$this->assertTrue( is_front_page() );
		$this->assertStringContainsString( esc_url( \Blockroll\Opml::opml_url( get_post( $id ) ) ), $head );
	}

	/**
	 * A blogroll page that is the front page is advertised once, not twice.
	 */
	public function test_front_page_with_own_blogroll_is_not_duplicated() {
		$front = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_content' => self::BLOCK,
			)
		);
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $front );

		$this->go_to( get_permalink( $front ) );
		ob_start();
		\Blockroll\Opml::discovery_link();

		$head = ob_get_clean();
		$this->assertSame( 1, substr_count( $head, 'type="text/xml"' ) );
		$this->assertSame( 1, substr_count( $head, 'type="text/html"' ) );
	}

	public function test_feed_head_advertises_blogroll() {
		$id = self::factory()->post->create( array( 'post_content' => self::BLOCK ) );
		ob_start();
		\Blockroll\Opml::feed_blogroll();
		$head = ob_get_clean();
		$this->assertStringContainsString( '<source:blogroll>', $head );
		$this->assertStringContainsString( esc_url( \Blockroll\Opml::opml_url( get_post( $id ) ) ), $head );
	}

	public function test_feed_namespaces() {
		foreach ( array( 'rss2', 'rss2-comments', 'atom', 'atom-comments' ) as $type ) {
			$this->assertSame(
				array( 'source' => 'http://source.scripting.com/' ),
				\Blockroll\Opml::feed_namespaces( array(), $type ),
				$type
			);
		}

		$this->assertSame( array(), \Blockroll\Opml::feed_namespaces( array(), 'rdf' ) );
	}

	public function test_feed_namespaces_keeps_existing() {
		$namespaces = array( 'source' => 'https://source.scripting.com/' );

		$this->assertSame( $namespaces, \Blockroll\Opml::feed_namespaces( $namespaces, 'rss2' ) );
	}

	/**
	 * The namespace is declared once by the filter of WordPress 7.2.
	 */
	public function test_feed_namespaces_filter() {
		if ( ! function_exists( 'wp_get_feed_namespaces' ) ) {
			$this->markTestSkipped( 'Needs the wp_feed_namespaces filter of WordPress 7.2.' );
		}

		$namespaces = wp_get_feed_namespaces( 'rss2' );
		$this->assertSame( 'http://source.scripting.com/', $namespaces['source'] );

		ob_start();
		do_action( 'rss2_ns' );
		$this->assertSame( 0, substr_count( ob_get_clean(), 'xmlns:source' ) );
	}

	/**
	 * Without the filter of WordPress 7.2, the feeds are left alone.
	 *
	 * The blogroll element would use a namespace nobody declared.
	 */
	public function test_feed_hooks_need_filter() {
		$expected = function_exists( 'wp_get_feed_namespaces' );

		$this->assertSame( $expected, is_int( has_filter( 'wp_feed_namespaces', array( \Blockroll\Opml::class, 'feed_namespaces' ) ) ) );
		foreach ( array( 'rss2', 'atom' ) as $feed ) {
			$this->assertSame( $expected, is_int( has_action( $feed . '_head', array( \Blockroll\Opml::class, 'feed_blogroll' ) ) ), $feed );
		}
	}


	public function test_render_falls_through_without_blogroll() {
		$id = self::factory()->post->create( array( 'post_content' => 'plain' ) );
		$this->go_to( add_query_arg( 'opml', '', get_permalink( $id ) ) );
		ob_start();
		$template = \Blockroll\Opml::render( 'single.php' );
		// No OPML, no exit: the normal page loads.
		$this->assertSame( '', ob_get_clean() );
		$this->assertSame( 'single.php', $template );
		$this->assertFalse( is_404() );
	}

	/**
	 * A gate that printed its own page hands on an empty template.
	 *
	 * Without the check, the file would be printed after that page.
	 */
	public function test_render_leaves_a_handled_request_alone() {
		$id = self::factory()->post->create( array( 'post_content' => self::BLOCK ) );
		$this->go_to( add_query_arg( 'opml', '', get_permalink( $id ) ) );
		ob_start();
		$template = \Blockroll\Opml::render( '' );
		$this->assertSame( '', ob_get_clean() );
		$this->assertSame( '', $template );
	}

	public function test_render_runs_after_every_gate() {
		$this->assertSame( PHP_INT_MAX, has_filter( 'template_include', array( \Blockroll\Opml::class, 'render' ) ) );
		$this->assertFalse( has_action( 'template_redirect', array( \Blockroll\Opml::class, 'render' ) ) );
	}

	public function test_opml_requests_skip_the_canonical_redirect() {
		self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_name'    => 'blogroll',
				'post_content' => self::BLOCK,
			)
		);
		$this->set_permalink_structure( '/%postname%/' );

		foreach ( array( '/' . \Blockroll\Following::PATH, '/blogroll.opml' ) as $path ) {
			$this->go_to( home_url( $path ) );
			$this->assertNull( redirect_canonical( home_url( $path ), false ), $path );
		}

		// Other requests keep it.
		$this->go_to( home_url( '/blogroll' ) );
		$this->assertSame( home_url( '/blogroll/' ), redirect_canonical( home_url( '/blogroll' ), false ) );

		$this->set_permalink_structure( '' );
	}

	/**
	 * Core exits on HEAD before `template_include`, so the file would
	 * never get to send its headers.
	 */
	public function test_opml_requests_answer_head() {
		$id = self::factory()->post->create( array( 'post_content' => self::BLOCK ) );

		$this->go_to( add_query_arg( 'opml', '', get_permalink( $id ) ) );
		$this->assertFalse( apply_filters( 'exit_on_http_head', true ) );

		// Other requests keep the early exit.
		$this->go_to( get_permalink( $id ) );
		$this->assertTrue( apply_filters( 'exit_on_http_head', true ) );
	}

	public function test_singular_without_block_has_no_discovery_link() {
		$id = self::factory()->post->create( array( 'post_content' => 'plain' ) );
		$this->go_to( get_permalink( $id ) );
		ob_start();
		\Blockroll\Opml::discovery_link();
		$this->assertSame( '', ob_get_clean() );
	}

	public function test_password_protected_page_has_no_discovery_link() {
		$id = self::factory()->post->create(
			array(
				'post_content'  => self::BLOCK,
				'post_password' => 'secret',
			)
		);
		$this->go_to( get_permalink( $id ) );
		ob_start();
		\Blockroll\Opml::discovery_link();
		$this->assertSame( '', ob_get_clean() );
	}

	const TWO_ANCHORED_BLOCKS = '<!-- wp:blockroll/blogroll {"anchor":"blogs","metadata":{"name":"Blogs"},"links":[{"url":"https://a.example/","name":"A","feedUrl":"https://a.example/feed/"}]} /--><!-- wp:blockroll/blogroll {"anchor":"podcasts","metadata":{"name":"Podcasts"},"links":[{"url":"https://b.example/","name":"B","feedUrl":"https://b.example/feed/"}]} /-->';

	public function test_directory_lists_individual_blogrolls_instead_of_the_page_file() {
		$post = self::factory()->post->create_and_get( array( 'post_content' => self::TWO_ANCHORED_BLOCKS ) );
		ob_start();
		\Blockroll\Directory::render();
		$doc = new SimpleXMLElement( ob_get_clean() );

		$this->assertCount( 2, $doc->body->outline );
		foreach ( array(
			'blogs'    => 'Blogs',
			'podcasts' => 'Podcasts',
		) as $anchor => $name ) {
			$outline = $doc->body->outline[ 'blogs' === $anchor ? 0 : 1 ];
			$this->assertSame( 'include', (string) $outline['type'] );
			$this->assertSame( \Blockroll\Opml::opml_url( $post, $anchor ), (string) $outline['url'] );
			$this->assertStringStartsWith( $name . ' (', (string) $outline['text'] );
			$this->assertStringContainsString( \Blockroll\Opml::title( $post ), (string) $outline['text'] );
		}
	}

	public function test_directory_derives_missing_anchors_and_excludes_unlisted_blogrolls() {
		$content = self::TWO_NAMED_BLOCKS . self::OWN_ONLY;
		$post    = self::factory()->post->create_and_get( array( 'post_content' => $content ) );
		ob_start();
		\Blockroll\Directory::render();
		$doc = new SimpleXMLElement( ob_get_clean() );

		$this->assertCount( 2, $doc->body->outline );
		$this->assertSame( \Blockroll\Opml::opml_url( $post, 'blogs' ), (string) $doc->body->outline[0]['url'] );
		$this->assertSame( \Blockroll\Opml::opml_url( $post, 'podcasts' ), (string) $doc->body->outline[1]['url'] );
	}

	public function test_all_groups_keeps_the_anchor_and_derives_a_missing_one() {
		$post   = self::factory()->post->create_and_get( array( 'post_content' => self::TWO_ANCHORED_BLOCKS ) );
		$groups = \Blockroll\Opml::all_groups( $post );
		$this->assertSame( 'blogs', $groups[0]['anchor'] );
		$this->assertSame( 'podcasts', $groups[1]['anchor'] );

		// A page saved before anchors existed reads as if it had them.
		$post   = self::factory()->post->create_and_get( array( 'post_content' => self::TWO_NAMED_BLOCKS ) );
		$groups = \Blockroll\Opml::all_groups( $post );
		$this->assertSame( 'blogs', $groups[0]['anchor'] );
		$this->assertSame( 'podcasts', $groups[1]['anchor'] );
		$this->assertStringNotContainsString( 'anchor', $post->post_content, 'Reading does not write.' );
	}

	public function test_group_opml_url_uses_its_own_query_var() {
		$post = self::factory()->post->create_and_get( array( 'post_content' => self::TWO_ANCHORED_BLOCKS ) );
		$url  = \Blockroll\Opml::opml_url( $post, 'podcasts' );
		$this->assertStringStartsWith( \Blockroll\Opml::opml_url( $post ), $url );
		$this->assertStringContainsString( \Blockroll\Opml::GROUP . '=podcasts', $url );
	}

	public function test_one_group_is_served_flat_with_its_own_title() {
		$post = self::factory()->post->create_and_get( array( 'post_content' => self::TWO_ANCHORED_BLOCKS ) );
		ob_start();
		\Blockroll\Opml::for_post( $post, 'podcasts' );
		$doc = new SimpleXMLElement( ob_get_clean() );
		$this->assertCount( 1, $doc->body->outline );
		$this->assertSame( 'B', (string) $doc->body->outline[0]['text'] );
		$this->assertCount( 0, $doc->body->outline[0]->outline );
		$this->assertStringContainsString( 'Podcasts', (string) $doc->head->title );
		$this->assertStringContainsString( get_the_title( $post ), (string) $doc->head->title );
	}

	public function test_unknown_group_falls_back_to_the_whole_page() {
		$post = self::factory()->post->create_and_get( array( 'post_content' => self::TWO_ANCHORED_BLOCKS ) );
		ob_start();
		\Blockroll\Opml::for_post( $post, 'nope' );
		$doc = new SimpleXMLElement( ob_get_clean() );
		$this->assertCount( 2, $doc->body->outline );
		$this->assertSame( \Blockroll\Opml::title( $post ), (string) $doc->head->title );
	}

	public function test_ambiguous_group_falls_back_to_the_whole_page() {
		// Two blocks with the same anchor, as a code editor or the REST API can leave them.
		$content = '<!-- wp:blockroll/blogroll {"anchor":"podcasts","metadata":{"name":"Blogs"},"links":[{"url":"https://a.example/","name":"A"}]} /--><!-- wp:blockroll/blogroll {"anchor":"podcasts","metadata":{"name":"Podcasts"},"links":[{"url":"https://b.example/","name":"B"}]} /-->';
		$post    = self::factory()->post->create_and_get( array( 'post_content' => $content ) );
		ob_start();
		\Blockroll\Opml::for_post( $post, 'podcasts' );
		$doc = new SimpleXMLElement( ob_get_clean() );
		$this->assertCount( 2, $doc->body->outline );
		$this->assertSame( \Blockroll\Opml::title( $post ), (string) $doc->head->title );
	}

	public function test_group_query_var_works_with_the_opml_suffix() {
		$id = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_name'    => 'links',
				'post_content' => self::TWO_ANCHORED_BLOCKS,
			)
		);
		$this->set_permalink_structure( '/%postname%/' );
		$this->go_to( home_url( '/links.opml?' . \Blockroll\Opml::GROUP . '=podcasts' ) );
		$this->assertFalse( is_404() );
		$this->assertSame( $id, get_queried_object_id() );
		$this->assertSame( '', get_query_var( \Blockroll\Opml::QUERY_VAR, null ) );
		$this->assertSame( 'podcasts', get_query_var( \Blockroll\Opml::GROUP ) );
		$this->set_permalink_structure( '' );
	}

	public function test_anchored_groups_get_their_own_discovery_links() {
		$id = self::factory()->post->create( array( 'post_content' => self::TWO_ANCHORED_BLOCKS ) );
		$this->go_to( get_permalink( $id ) );
		ob_start();
		\Blockroll\Opml::discovery_link();
		$head = ob_get_clean();
		$post = get_post( $id );
		$this->assertSame( 3, substr_count( $head, 'type="text/xml"' ) );
		$this->assertSame( 3, substr_count( $head, 'type="text/html"' ) );
		$this->assertStringContainsString( 'href="' . esc_url( \Blockroll\Opml::opml_url( $post, 'podcasts' ) ) . '"', $head );
		$this->assertStringContainsString( 'href="' . esc_url( get_permalink( $post ) . '#podcasts' ) . '"', $head );
		$this->assertStringContainsString( 'title="Podcasts', $head );
	}

	public function test_unwritten_anchors_still_get_discovery_links() {
		$id = self::factory()->post->create( array( 'post_content' => self::TWO_NAMED_BLOCKS ) );
		$this->go_to( get_permalink( $id ) );
		ob_start();
		\Blockroll\Opml::discovery_link();
		$head = ob_get_clean();
		$this->assertSame( 3, substr_count( $head, 'type="text/xml"' ) );
		$this->assertStringContainsString( '#podcasts"', $head );
	}

	const OWN_ONLY = '<!-- wp:blockroll/blogroll {"metadata":{"name":"Tools"},"anchor":"tools","listed":false} --><!-- wp:blockroll/link {"url":"https://tool.example/","name":"Tool"} /--><!-- /wp:blockroll/blogroll -->';

	const SHARED_AND_OWN = '<!-- wp:blockroll/blogroll {"metadata":{"name":"Blogs"},"anchor":"blogs"} --><!-- wp:blockroll/link {"url":"https://a.example/","name":"A"} /--><!-- /wp:blockroll/blogroll -->' . self::OWN_ONLY;


	public function test_a_list_of_its_own_is_not_in_the_page_file() {
		$post = self::factory()->post->create_and_get( array( 'post_content' => self::SHARED_AND_OWN ) );

		$this->assertSame(
			array( 'https://a.example/' ),
			wp_list_pluck( \Blockroll\Opml::page_links( $post ), 'url' )
		);
	}

	public function test_a_list_of_its_own_keeps_its_file() {
		$post = self::factory()->post->create_and_get( array( 'post_content' => self::SHARED_AND_OWN ) );

		ob_start();
		\Blockroll\Opml::for_post( $post, 'tools' );
		$xml = ob_get_clean();

		$this->assertStringContainsString( 'tool.example', $xml );
		$this->assertStringNotContainsString( 'a.example', $xml );
	}

	public function test_the_page_file_leaves_it_out() {
		$post = self::factory()->post->create_and_get( array( 'post_content' => self::SHARED_AND_OWN ) );

		ob_start();
		\Blockroll\Opml::for_post( $post );
		$xml = ob_get_clean();

		$this->assertStringContainsString( 'a.example', $xml );
		$this->assertStringNotContainsString( 'tool.example', $xml );
	}

	/**
	 * Its own page still points at it, so people who are on it can
	 * subscribe. What it stays out of is the file of the page, which here
	 * is the other list: the only listed one is the file of the page and
	 * shares its address, so it gets no second one.
	 */
	public function test_its_own_page_advertises_it() {
		$post = self::factory()->post->create_and_get( array( 'post_content' => self::SHARED_AND_OWN ) );

		$this->go_to( get_permalink( $post ) );
		ob_start();
		\Blockroll\Opml::discovery_link();
		$head = ob_get_clean();

		$this->assertStringContainsString( 'group=tools', $head );
		$this->assertStringNotContainsString( 'group=blogs', $head );
		$this->assertStringContainsString( 'href="' . esc_url( \Blockroll\Opml::opml_url( $post ) ) . '"', $head );
	}

	public function test_a_page_of_own_lists_only_advertises_the_list_not_the_page() {
		$post = self::factory()->post->create_and_get( array( 'post_content' => self::OWN_ONLY ) );

		$this->go_to( get_permalink( $post ) );
		ob_start();
		\Blockroll\Opml::discovery_link();
		$head = ob_get_clean();

		$this->assertStringContainsString( 'group=tools', $head );
		$this->assertStringNotContainsString( 'href="' . esc_url( \Blockroll\Opml::opml_url( $post ) ) . '"', $head );
	}

	/**
	 * The directory and the front page collect the files of the pages, so
	 * a page whose lists are all their own has nothing to contribute.
	 */
	public function test_a_page_of_own_lists_is_not_in_the_directory() {
		$post = self::factory()->post->create_and_get(
			array(
				'post_content' => self::OWN_ONLY,
				'post_status'  => 'publish',
			)
		);

		$this->assertNotContains( $post->ID, wp_list_pluck( \Blockroll\Index::get_posts(), 'ID' ) );
	}
}
