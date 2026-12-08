<?php
/**
 * REST routes: fresh token and JSON submit. Never cached.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'rest_api_init', 'icisb_register_form_routes' );
add_filter( 'rest_post_dispatch', 'icisb_rest_nocache', 10, 3 );

/**
 * Register the routes. They are public, like the forms.
 */
function icisb_register_form_routes() {
	register_rest_route(
		'icisb/v1',
		'/forms/token',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => static function () {
				return array( 'token' => icisb_sign_time( 'token', time() ) );
			},
		)
	);

	register_rest_route(
		'icisb/v1',
		'/forms/(?P<form>register|corporate|general)',
		array(
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
			'callback'            => static function ( WP_REST_Request $request ) {
				return icisb_process_form( $request->get_url_params()['form'], $request->get_params() );
			},
		)
	);
}

/**
 * Stop caching of our routes.
 *
 * @param WP_REST_Response $response Response.
 * @param WP_REST_Server   $server   Server.
 * @param WP_REST_Request  $request  Request.
 * @return WP_REST_Response
 */
function icisb_rest_nocache( $response, $server, $request ) {
	if ( str_starts_with( $request->get_route(), '/icisb/v1/' ) ) {
		icisb_set_nocache();
		$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
	}

	return $response;
}
