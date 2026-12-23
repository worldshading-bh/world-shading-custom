<?php
namespace WorldShading\Updates;
defined( 'ABSPATH' ) || exit;

const PLUGIN = 'world-shading-custom/world-shading-custom.php';
const REPOSITORY = 'https://github.com/worldshading-bh/world-shading-custom';
const API = 'https://api.github.com/repos/worldshading-bh/world-shading-custom';

function token() {
	return defined( 'WSC_GITHUB_READ_TOKEN' ) ? WSC_GITHUB_READ_TOKEN : get_option( 'wsc_github_read_token', '' );
}

function headers( $accept ) {
	$headers = array(
		'Accept' => $accept,
		'X-GitHub-Api-Version' => '2022-11-28',
	);
	if ( token() ) {
		$headers['Authorization'] = 'Bearer ' . token();
	}
	return $headers;
}

function latest_release() {
	$response = wp_safe_remote_get( API . '/releases/latest', array(
		'headers' => headers( 'application/vnd.github+json' ), 'redirection' => 0, 'timeout' => 10,
	) );
	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return false;
	}
	$release = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $release ) || ! empty( $release['draft'] ) || ! empty( $release['prerelease'] )
		|| ! preg_match( '/^v(\d+\.\d+\.\d+)$/D', $release['tag_name'] ?? '', $version ) ) {
		return false;
	}
	foreach ( $release['assets'] ?? array() as $asset ) {
		if ( 'world-shading-custom.zip' === $asset['name'] && 'uploaded' === $asset['state'] && ! empty( $asset['id'] ) ) {
			return array( 'notes' => (string) ( $release['body'] ?? '' ), 'id' => REPOSITORY, 'slug' => 'world-shading-custom', 'version' => $version[1],
				'url' => REPOSITORY . '/releases/tag/' . $release['tag_name'],
				'package' => API . '/releases/assets/' . absint( $asset['id'] ), 'autoupdate' => false );
		}
	}
	return false;
}

add_filter( 'update_plugins_github.com', function ( $previous, $data, $file ) {
	if ( PLUGIN !== $file || REPOSITORY !== $data['UpdateURI'] ) {
		return $previous;
	}
	$release = latest_release();
	if ( $release ) {
		unset( $release['notes'] );
	}
	return $release;
}, 10, 3 );

add_filter( 'plugins_api', function ( $previous, $action, $args ) {
	if ( 'plugin_information' !== $action || 'world-shading-custom' !== ( $args->slug ?? '' ) ) {
		return $previous;
	}
	$release = latest_release();
	if ( ! $release ) {
		return new \WP_Error( 'wsc_release_info', 'GitHub release details are temporarily unavailable. Please try again.' );
	}
	$link = '<p><a href="' . esc_url( $release['url'] ) . '">View release on GitHub</a></p>';
	$notes = wpautop( esc_html( trim( $release['notes'] ) ) ) . $link;
	return (object) array(
		'name' => 'World Shading Custom',
		'slug' => $release['slug'],
		'version' => $release['version'],
		'author' => 'World Shading',
		'homepage' => REPOSITORY,
		'download_link' => $release['package'],
		'sections' => array(
			'description' => '<p>WooCommerce store features for World Shading.</p>' . $notes,
			'changelog' => $notes,
		),
	);
}, 10, 3 );

// Never authenticate other plugin downloads or forward credentials to a storage host.
add_filter( 'upgrader_pre_download', function ( $result, $package ) {
	if ( false !== $result || ! is_string( $package ) || ! preg_match( '~^' . preg_quote( API, '~' ) . '/releases/assets/[0-9]+$~D', $package ) ) {
		return $result;
	}
	$temp = wp_tempnam( 'world-shading-custom.zip' );
	if ( ! $temp ) {
		return new \WP_Error( 'wsc_update_temp', 'Could not create a temporary plugin package.' );
	}
	$args = array( 'headers' => headers( 'application/octet-stream' ), 'redirection' => 0, 'timeout' => 60, 'stream' => true, 'filename' => $temp );
	$response = wp_safe_remote_get( $package, $args );
	if ( in_array( wp_remote_retrieve_response_code( $response ), array( 301, 302, 303, 307, 308 ), true ) ) {
		$url = wp_remote_retrieve_header( $response, 'location' );
		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( 'https' === wp_parse_url( $url, PHP_URL_SCHEME ) && is_string( $host ) && preg_match( '/\.githubusercontent\.com$/D', $host ) ) {
			unset( $args['headers'] );
			$response = wp_safe_remote_get( $url, $args );
		}
	}
	if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) && filesize( $temp ) > 0 ) {
		return $temp;
	}
	wp_delete_file( $temp );
	return new \WP_Error( 'wsc_update_download', 'Could not download the release. Check the World Shading Updates connection.' );
}, 10, 2 );

add_filter( 'auto_update_plugin', function ( $enabled, $item ) {
	return PLUGIN === ( $item->plugin ?? '' ) ? false : $enabled;
}, PHP_INT_MAX, 2 );
add_filter( 'plugin_auto_update_setting_html', function ( $html, $file ) {
	return PLUGIN === $file ? esc_html__( 'Manual updates only', 'world-shading-custom' ) : $html;
}, 10, 2 );

add_action( 'admin_menu', function () {
	add_options_page( 'World Shading Updates', 'World Shading Updates', 'update_plugins', 'wsc-updates', __NAMESPACE__ . '\settings' );
} );
function settings() {
	if ( ! current_user_can( 'update_plugins' ) ) {
		return;
	}
	$notice = '';
	if ( isset( $_POST['wsc_connect'] ) ) {
		check_admin_referer( 'wsc_update_connection' );
		$new = trim( sanitize_text_field( wp_unslash( $_POST['wsc_token'] ?? '' ) ) );
		if ( ! defined( 'WSC_GITHUB_READ_TOKEN' ) && isset( $_POST['wsc_remove_token'] ) ) {
			delete_option( 'wsc_github_read_token' );
		} elseif ( ! defined( 'WSC_GITHUB_READ_TOKEN' ) && '' !== $new ) {
			update_option( 'wsc_github_read_token', $new, false );
		}
		$response = wp_safe_remote_get( API, array( 'headers' => headers( 'application/vnd.github+json' ), 'redirection' => 0 ) );
		$repo = $response ? json_decode( wp_remote_retrieve_body( $response ), true ) : null;
		$notice = 'worldshading-bh/world-shading-custom' === ( $repo['full_name'] ?? '' )
			? ( token() ? 'Repository connection verified with token.' : 'Public repository connection verified without a token.' ) : 'Could not verify repository access.';
		delete_site_transient( 'update_plugins' );
		wp_update_plugins();
	}
	?>
	<div class="wrap"><h1>World Shading Updates</h1>
	<?php if ( $notice ) : ?><p role="status"><?php echo esc_html( $notice ); ?></p><?php endif; ?>
	<p>WordPress checks stable releases from worldshading-bh/world-shading-custom. Install an available release from the Plugins screen.</p>
	<form method="post"><?php wp_nonce_field( 'wsc_update_connection' ); ?>
	<?php if ( ! defined( 'WSC_GITHUB_READ_TOKEN' ) ) : ?>
	<p><label>Repository read token <input type="password" name="wsc_token" autocomplete="new-password" class="regular-text"></label></p>
	<p>Public releases work without a token. Leave blank to keep an existing token.</p>
	<?php if ( token() ) : ?><p><label><input type="checkbox" name="wsc_remove_token" value="1"> Remove saved token and check without it</label></p><?php endif; ?>
	<?php endif; ?>
	<?php submit_button( 'Check connection and updates', 'primary', 'wsc_connect' ); ?>
	</form></div><?php
}
