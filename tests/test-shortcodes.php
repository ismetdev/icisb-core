<?php
/**
 * Shortcode and template loader tests. Run through tests/run.php.
 *
 * @package ICISB_Core
 */

// phpcs:disable WordPress -- command line test script.

t( 'API version is 2', defined( 'ICISB_CORE_API_VERSION' ) && 2 === ICISB_CORE_API_VERSION );

foreach ( array( 'icisb_programmes', 'icisb_news', 'icisb_calendar', 'icisb_form', 'icisb_site_detail', 'icisb_socials' ) as $tag ) {
	t( "shortcode $tag exists", shortcode_exists( $tag ) );
}

// Programmes.
$html  = do_shortcode( '[icisb_programmes featured="1" filters="1" view_all="1"]' );
$count = substr_count( $html, 'icisb-programme icisb-card' );
t( 'featured programmes match the API', $count === count( icisb_get_programmes( array( 'featured' => true, 'per_page' => 8 ) )['items'] ) && $count > 0 );
t( 'four filter lists', 4 === substr_count( $html, '<select' ) );
t( 'view all link, no pagination', false !== strpos( $html, 'View All Training Programmes' ) && false === strpos( $html, 'icisb-pagination' ) );
t( 'paged list', 2 === substr_count( do_shortcode( '[icisb_programmes filters="1" per_page="2"]' ), 'icisb-programme icisb-card' ) );
t( 'unknown category prints nothing', '' === do_shortcode( '[icisb_programmes category="no-such-category"]' ) );

$_GET['prog_mode'] = 'online';
t( 'address filter applied', substr_count( do_shortcode( '[icisb_programmes filters="1"]' ), 'icisb-programme icisb-card' ) === count( icisb_get_programmes( array( 'mode' => 'online' ) )['items'] ) );
t( 'address filter ignored when filters=0', substr_count( do_shortcode( '[icisb_programmes filters="0"]' ), 'icisb-programme icisb-card' ) === count( icisb_get_programmes( array( 'per_page' => 8 ) )['items'] ) );
$_GET['prog_mode'] = '<script>';
t( 'hostile address value is harmless', false === strpos( do_shortcode( '[icisb_programmes filters="1"]' ), '<script>' ) );
$_GET = array();

// News: latest posts.
$news = do_shortcode( '[icisb_news limit="3" view_all="1"]' );
t( 'news shows 3 latest posts', 3 === substr_count( $news, 'icisb-news icisb-card' ) && false !== strpos( $news, 'View All' ) );
t( 'news prints nothing for an unknown category', '' === do_shortcode( '[icisb_news category="no-such-category"]' ) );

// News: upcoming events by event date, soonest first.
$made = array();
$make = static function ( $title, $start, $end, $date ) use ( &$made ) {
	$id = wp_insert_post(
		array(
			'post_title'  => $title,
			'post_status' => 'publish',
			'post_date'   => $date,
		)
	);

	update_post_meta( $id, '_icisb_is_event', '1' );
	update_post_meta( $id, '_icisb_event_start', $start );
	update_post_meta( $id, '_icisb_event_end', $end );
	$made[] = $id;
};

try {
	$today = wp_date( 'Y-m-d' );
	// The latest post by publish date has the latest event date, so the two orders differ.
	$make( 'ZZ Past Event', gmdate( 'Y-m-d', strtotime( '-40 days' ) ), gmdate( 'Y-m-d', strtotime( '-39 days' ) ), gmdate( 'Y-m-d H:i:s', strtotime( '-1 day' ) ) );
	$make( 'ZZ Far Event', gmdate( 'Y-m-d', strtotime( '+300 days' ) ), gmdate( 'Y-m-d', strtotime( '+301 days' ) ), gmdate( 'Y-m-d H:i:s', strtotime( '-2 days' ) ) );
	$make( 'ZZ Ongoing Event', gmdate( 'Y-m-d', strtotime( '-1 day' ) ), gmdate( 'Y-m-d', strtotime( '+2 days' ) ), gmdate( 'Y-m-d H:i:s', strtotime( '-3 days' ) ) );
	$make( 'ZZ Soon Event', gmdate( 'Y-m-d', strtotime( '+5 days' ) ), gmdate( 'Y-m-d', strtotime( '+5 days' ) ), gmdate( 'Y-m-d H:i:s', strtotime( '-4 days' ) ) );

	$out = do_shortcode( '[icisb_news events_only="1" limit="24"]' );

	t( 'events_only leaves out a finished event', false === strpos( $out, 'ZZ Past Event' ) );
	t( 'events_only keeps an event that is still on', false !== strpos( $out, 'ZZ Ongoing Event' ) );

	$order = array();

	foreach ( array( 'ZZ Ongoing Event', 'ZZ Soon Event', 'ZZ Far Event' ) as $title ) {
		$order[ $title ] = strpos( $out, $title );
	}

	t( 'events_only is in event date order', $order['ZZ Ongoing Event'] < $order['ZZ Soon Event'] && $order['ZZ Soon Event'] < $order['ZZ Far Event'], wp_json_encode( $order ) );

	// Every event on the page is an upcoming event, in the same order as the API.
	$api = wp_list_pluck( icisb_get_events( array( 'from' => $today ) ), 'title' );
	preg_match_all( '#icisb-news__title">\s*<a [^>]*>([^<]*)</a>#', $out, $found );
	t( 'events_only matches the events API', array_map( 'html_entity_decode', $found[1] ) === $api, wp_json_encode( array( $found[1], $api ) ) );

	$one = do_shortcode( '[icisb_news events_only="1" limit="1"]' );
	t( 'events_only honours the limit', 1 === substr_count( $one, 'icisb-news icisb-card' ) );
	t( 'events_only shows the date badge', false !== strpos( $one, 'icisb-badge--date' ) );

	// Latest posts still go by publish date.
	$latest = do_shortcode( '[icisb_news limit="24"]' );
	t( 'plain news still goes by publish date', false !== strpos( $latest, 'ZZ Past Event' ) && strpos( $latest, 'ZZ Past Event' ) < strpos( $latest, 'ZZ Far Event' ) );
} finally {
	foreach ( $made as $id ) {
		wp_delete_post( $id, true );
	}
}

// Calendar.
$_GET['month'] = '2027-03';
t( 'calendar month from address', false !== strpos( do_shortcode( '[icisb_calendar]' ), 'March 2027' ) );
$_GET['month'] = 'junk';
t( 'calendar bad month falls back', false !== strpos( do_shortcode( '[icisb_calendar]' ), wp_date( 'F Y' ) ) );
$_GET = array();

// Forms.
foreach ( array( 'register', 'corporate', 'general' ) as $form ) {
	$out = do_shortcode( '[icisb_form form="' . $form . '"]' );
	t( "form $form has token, honeypot and consent", false !== strpos( $out, 'name="icisb_token"' ) && false !== strpos( $out, 'name="icisb_website"' ) && false !== strpos( $out, 'name="consent"' ) );
}

t( 'unknown form prints nothing', '' === do_shortcode( '[icisb_form form="evil"]' ) );

// Site details and socials.
$details = icisb_get_site_details();
t( 'site detail text', do_shortcode( '[icisb_site_detail key="company_name"]' ) === esc_html( $details['company_name'] ) );
t( 'site detail refuses lists, flags and unknown keys', '' === do_shortcode( '[icisb_site_detail key="socials"]' ) . do_shortcode( '[icisb_site_detail key="privacy_approved"]' ) . do_shortcode( '[icisb_site_detail key="nope"]' ) );
t( 'socials list or nothing', $details['socials'] ? false !== strpos( do_shortcode( '[icisb_socials]' ), 'icisb-socials' ) : '' === do_shortcode( '[icisb_socials]' ) );

// Template loader and theme override.
t( 'unknown template name is refused', '' === icisb_locate_template( 'programmes/../../wp-config.php' ) && '' === icisb_get_template( '../x.php' ) );
// Point both theme folders at an empty folder, so the result does not depend on the active theme.
$empty_theme = trailingslashit( get_temp_dir() ) . 'icisb-test-empty-' . wp_generate_password( 6, false );
wp_mkdir_p( $empty_theme );
$use_empty = static function () use ( $empty_theme ) {
	return $empty_theme;
};
add_filter( 'stylesheet_directory', $use_empty );
add_filter( 'template_directory', $use_empty );
t( 'default template path', ICISB_CORE_DIR . 'templates/programmes/card.php' === icisb_locate_template( 'programmes/card.php' ) );
remove_filter( 'stylesheet_directory', $use_empty );
remove_filter( 'template_directory', $use_empty );
rmdir( $empty_theme );

$theme = trailingslashit( get_temp_dir() ) . 'icisb-test-theme-' . wp_generate_password( 6, false );
wp_mkdir_p( $theme . '/icisb-core/programmes' );
file_put_contents( $theme . '/icisb-core/programmes/card.php', '<?php echo "<p class=\"override-card\">" . esc_html( $args["title"] ) . "</p>";' );

$use_theme = static function () use ( $theme ) {
	return $theme;
};

add_filter( 'stylesheet_directory', $use_theme );
t( 'theme override wins', false !== strpos( do_shortcode( '[icisb_programmes featured="1"]' ), 'override-card' ) );
t( 'other templates stay default', false !== strpos( do_shortcode( '[icisb_news]' ), 'icisb-news icisb-card' ) );

add_filter(
	'icisb_template_path',
	static function () {
		return 'other-folder/';
	}
);
t( 'path filter moves the lookup', false === strpos( do_shortcode( '[icisb_programmes featured="1"]' ), 'override-card' ) );

remove_filter( 'stylesheet_directory', $use_theme );
unlink( $theme . '/icisb-core/programmes/card.php' );
rmdir( $theme . '/icisb-core/programmes' );
rmdir( $theme . '/icisb-core' );
rmdir( $theme );
