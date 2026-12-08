<?php
/**
 * Reads the restaurant's public menu from bitevio (menu API v1) on the server, caches it, and
 * keeps copies of its photos in this site's uploads folder, so visitors' browsers never contact
 * bitevio just by viewing a page (only when they open ordering).
 *
 * @package WebFymt_Online_Ordering
 */

defined( 'ABSPATH' ) || exit;

/**
 * Menu API client with caching and a "last good copy" fallback.
 */
class WebFymt_Api {

	const CACHE      = 'webfymt_menu';
	const BACKUP     = 'webfymt_menu_backup';
	const CACHE_TIME = 300; // 5 minutes.
	const UPLOAD_DIR = 'webfymt';
	const STATS      = 'webfymt_stats';

	/**
	 * Fetches the menu for a restaurant from bitevio (no cache). Returns the decoded menu or a WP_Error.
	 *
	 * @param string $origin bitevio address.
	 * @param string $slug   Restaurant address name.
	 * @param string $lang   Language of the texts (en, de, es ...); the restaurant's default if it does not offer it.
	 * @return array|WP_Error
	 */
	public static function fetch( $origin, $slug, $lang = '' ) {
		$url = $origin . '/api/v1/restaurants/' . rawurlencode( $slug ) . '/menu';
		if ( WebFymt_Settings::is_language( $lang ) ) {
			$url = add_query_arg( 'lang', $lang, $url );
		}
		$response = wp_remote_get(
			$url,
			array(
				'timeout'     => 8,
				'redirection' => 2,
				'headers'     => array( 'Accept' => 'application/json' ),
				'user-agent'  => 'bitevio-WordPress/' . WEBFYMT_VERSION,
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( 404 === $code ) {
			return new WP_Error( 'webfymt_not_available', __( 'No restaurant was found at this link, or it is not available right now.', 'bitevio-online-ordering' ) );
		}
		if ( 200 !== $code || ! is_array( $body ) || 1 !== ( $body['apiVersion'] ?? null ) || empty( $body['restaurant']['slug'] ) ) {
			/* translators: %d: HTTP status code */
			return new WP_Error( 'webfymt_bad_answer', sprintf( __( 'bitevio did not answer as expected (code %d). Please try again in a minute.', 'bitevio-online-ordering' ), $code ) );
		}
		return $body;
	}

	/**
	 * Trades a 6-character connection code (made in bitevio under "Add to your website") for the
	 * restaurant's address and a private site key. Sent from this server to bitevio only.
	 *
	 * @param string $code The code as typed.
	 * @return array|WP_Error array( origin, slug, name, key )
	 */
	public static function redeem_code( $code ) {
		$code = strtoupper( preg_replace( '/[\s-]/', '', (string) $code ) );
		if ( ! preg_match( '/^[A-HJ-NP-Z2-9]{6}$/', $code ) ) {
			return new WP_Error( 'webfymt_bad_code', __( 'A connection code has 6 letters and numbers, for example 4K7MQ2.', 'bitevio-online-ordering' ) );
		}
		$response = wp_remote_post(
			WEBFYMT_DEFAULT_ORIGIN . '/api/v1/connect',
			array(
				'timeout'     => 8,
				'redirection' => 0,
				'headers'     => array(
					'Content-Type' => 'application/json',
					'Accept'       => 'application/json',
				),
				'body'        => wp_json_encode(
					array(
						'code' => $code,
						'site' => home_url( '/' ),
					)
				),
				'user-agent'  => 'bitevio-WordPress/' . WEBFYMT_VERSION,
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$status = (int) wp_remote_retrieve_response_code( $response );
		$body   = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( 404 === $status ) {
			return new WP_Error( 'webfymt_code_wrong', __( 'This code is wrong, already used or older than 10 minutes. Make a new one in bitevio under "Add to your website".', 'bitevio-online-ordering' ) );
		}
		if ( 429 === $status ) {
			return new WP_Error( 'webfymt_code_wait', __( 'Too many tries. Please wait a minute and try again.', 'bitevio-online-ordering' ) );
		}
		if ( 200 !== $status || ! is_array( $body ) || empty( $body['slug'] ) || empty( $body['siteKey'] ) || ! preg_match( '/^[a-z0-9-]{1,80}$/', (string) $body['slug'] ) || ! preg_match( '/^wfk_[a-f0-9]{64}$/', (string) $body['siteKey'] ) ) {
			/* translators: %d: HTTP status code */
			return new WP_Error( 'webfymt_bad_answer', sprintf( __( 'bitevio did not answer as expected (code %d). Please try again in a minute.', 'bitevio-online-ordering' ), $status ) );
		}
		return array(
			'origin' => WEBFYMT_DEFAULT_ORIGIN,
			'slug'   => (string) $body['slug'],
			'name'   => (string) ( $body['name'] ?? '' ),
			'key'    => (string) $body['siteKey'],
		);
	}

	/**
	 * The restaurant's numbers (orders and money of the last 7 days, best sellers), only when the
	 * site was connected with a code. Cached for 10 minutes. Null when not available.
	 *
	 * @param bool $force Skip the cache ("Update menu now").
	 * @return array|null
	 */
	public static function stats( $force = false ) {
		$s = WebFymt_Settings::get();
		if ( ! WebFymt_Settings::connected() || '' === $s['site_key'] ) {
			return null;
		}
		if ( ! $force ) {
			$cached = get_transient( self::STATS );
			if ( is_array( $cached ) ) {
				return empty( $cached['ok'] ) ? null : $cached;
			}
		}
		$response = wp_remote_get(
			$s['origin'] . '/api/v1/restaurants/' . rawurlencode( $s['slug'] ) . '/stats',
			array(
				'timeout'     => 8,
				'redirection' => 0,
				'headers'     => array(
					'Accept'        => 'application/json',
					'Authorization' => 'Bearer ' . $s['site_key'],
				),
				'user-agent'  => 'bitevio-WordPress/' . WEBFYMT_VERSION,
			)
		);
		$body = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );
		$ok   = ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) && is_array( $body ) && 1 === ( $body['apiVersion'] ?? null ) && isset( $body['days'], $body['orders'], $body['revenue'] );
		$data = $ok ? array_merge( $body, array( 'ok' => true ) ) : array( 'ok' => false );
		set_transient( self::STATS, $data, $ok ? 10 * MINUTE_IN_SECONDS : 2 * MINUTE_IN_SECONDS );
		return $ok ? $data : null;
	}

	/**
	 * The menu to show: from the cache, else freshly fetched, else the last good copy.
	 * Returns null only when the site is not connected or nothing was ever fetched.
	 *
	 * @param bool $force Skip the cache (the "Refresh now" button).
	 * @return array|null
	 */
	public static function menu( $force = false ) {
		if ( ! WebFymt_Settings::connected() ) {
			return null;
		}
		$s    = WebFymt_Settings::get();
		$lang = WebFymt_Settings::language();
		if ( ! $force ) {
			$cached = get_transient( self::CACHE );
			if ( is_array( $cached ) && ( $cached['restaurant']['slug'] ?? '' ) === $s['slug'] && self::same_language( $cached, $lang ) ) {
				return $cached;
			}
		}
		$fresh = self::fetch( $s['origin'], $s['slug'], $lang );
		if ( is_wp_error( $fresh ) ) {
			$backup = get_option( self::BACKUP );
			if ( is_array( $backup ) && ( $backup['restaurant']['slug'] ?? '' ) === $s['slug'] ) {
				// bitevio is unreachable: keep showing the last good menu, and try again in a minute.
				set_transient( self::CACHE, $backup, MINUTE_IN_SECONDS );
				return $backup;
			}
			return null;
		}
		$fresh = self::localize_images( $fresh );
		set_transient( self::CACHE, $fresh, self::CACHE_TIME );
		update_option( self::BACKUP, $fresh, false );
		return $fresh;
	}

	/**
	 * Is this cached menu in the wanted language (or the restaurant does not offer that language)?
	 *
	 * @param array  $menu Cached menu.
	 * @param string $lang Wanted language.
	 * @return bool
	 */
	private static function same_language( $menu, $lang ) {
		$offered = isset( $menu['languages'] ) && is_array( $menu['languages'] ) ? $menu['languages'] : array( 'en' );
		$got     = isset( $menu['language'] ) ? $menu['language'] : 'en';
		return $got === $lang || ! in_array( $lang, $offered, true );
	}

	/**
	 * When the menu was last fetched successfully (for the settings page), or null.
	 *
	 * @return string|null ISO time.
	 */
	public static function last_fetched() {
		$backup = get_option( self::BACKUP );
		return is_array( $backup ) && ! empty( $backup['generatedAt'] ) ? $backup['generatedAt'] : null;
	}

	/**
	 * Clears the cache, the last good copy and the saved photos.
	 */
	public static function clear() {
		delete_transient( self::CACHE );
		delete_option( self::BACKUP );
		self::delete_images( array() );
	}

	/**
	 * The saved photo copies (file names), for Tools > Diagnostics.
	 *
	 * @return string[]
	 */
	public static function photo_files() {
		$dir = self::upload_dir();
		if ( ! $dir || ! is_dir( $dir[0] ) ) {
			return array();
		}
		return array_map( 'basename', (array) glob( $dir[0] . '/*.webp' ) );
	}

	/**
	 * The uploads folder for photo copies and whether WordPress may write to it.
	 *
	 * @return array|null array( path, writable )
	 */
	public static function photo_folder() {
		$dir = self::upload_dir();
		if ( ! $dir ) {
			return null;
		}
		$check = is_dir( $dir[0] ) ? $dir[0] : dirname( $dir[0] );
		return array( $dir[0], wp_is_writable( $check ) );
	}

	/**
	 * Tools > Clear photos: deletes every saved photo copy and the short cache (the next menu
	 * load downloads them again). Returns how many files were deleted.
	 *
	 * @return int
	 */
	public static function clear_photos() {
		$count = count( self::photo_files() );
		delete_transient( self::CACHE );
		self::delete_images( array() );
		return $count;
	}


	/* ---------- Photos copied into this site ---------- */

	/**
	 * The uploads folder for copies of menu photos.
	 *
	 * @return array|null array( path, url )
	 */
	private static function upload_dir() {
		$uploads = wp_upload_dir( null, false );
		if ( ! empty( $uploads['error'] ) ) {
			return null;
		}
		return array( trailingslashit( $uploads['basedir'] ) . self::UPLOAD_DIR, trailingslashit( $uploads['baseurl'] ) . self::UPLOAD_DIR );
	}

	/**
	 * Replaces every bitevio image address in the menu with a copy saved in this site's uploads.
	 * bitevio image addresses contain a version, so a file is downloaded only once. Images that
	 * cannot be copied are left out (shown as no photo), never loaded from bitevio by visitors.
	 *
	 * @param array $menu Menu from the API.
	 * @return array
	 */
	private static function localize_images( array $menu ) {
		$dir = self::upload_dir();
		if ( ! $dir || ! wp_mkdir_p( $dir[0] ) ) {
			return self::strip_images( $menu );
		}
		$origin = untrailingslashit( WebFymt_Settings::get()['origin'] );
		$keep   = array();
		$copy   = function ( $image ) use ( $dir, $origin, &$keep ) {
			if ( ! is_array( $image ) ) {
				return null;
			}
			$out = array();
			foreach ( array( 'small', 'large' ) as $size ) {
				$src = isset( $image[ $size ] ) ? (string) $image[ $size ] : '';
				if ( 0 !== strpos( $src, $origin . '/media/' ) || ! preg_match( '#/([a-f0-9]{16}-[a-z0-9]{1,8})\.webp$#', $src, $m ) ) {
					return null;
				}
				$name = substr( md5( $src ), 0, 10 ) . '-' . $m[1] . '.webp';
				$path = $dir[0] . '/' . $name;
				if ( ! file_exists( $path ) && ! self::download( $src, $path ) ) {
					return null;
				}
				$keep[]       = $name;
				$out[ $size ] = $dir[1] . '/' . $name;
			}
			return $out;
		};

		$menu['restaurant']['logo']   = $copy( $menu['restaurant']['logo'] ?? null );
		$menu['restaurant']['banner'] = $copy( $menu['restaurant']['banner'] ?? null );
		foreach ( $menu['categories'] as $ci => $cat ) {
			$menu['categories'][ $ci ]['photo'] = $copy( $cat['photo'] ?? null );
			foreach ( $cat['dishes'] as $di => $dish ) {
				$menu['categories'][ $ci ]['dishes'][ $di ]['photo'] = $copy( $dish['photo'] ?? null );
			}
		}
		self::delete_images( $keep );
		return $menu;
	}

	/**
	 * Removes every image address (used when the uploads folder cannot be written).
	 *
	 * @param array $menu Menu.
	 * @return array
	 */
	private static function strip_images( array $menu ) {
		$menu['restaurant']['logo']   = null;
		$menu['restaurant']['banner'] = null;
		foreach ( $menu['categories'] as $ci => $cat ) {
			$menu['categories'][ $ci ]['photo'] = null;
			foreach ( $cat['dishes'] as $di => $dish ) {
				$menu['categories'][ $ci ]['dishes'][ $di ]['photo'] = null;
			}
		}
		return $menu;
	}

	/**
	 * Downloads one WebP image (max 2 MB) to a file.
	 *
	 * @param string $url  Image address.
	 * @param string $path File to write.
	 * @return bool
	 */
	private static function download( $url, $path ) {
		$response = wp_remote_get(
			$url,
			array(
				'timeout'             => 10,
				'stream'              => true,
				'filename'            => $path,
				'limit_response_size' => 2 * MB_IN_BYTES,
				'user-agent'          => 'bitevio-WordPress/' . WEBFYMT_VERSION,
			)
		);
		$type = is_wp_error( $response ) ? '' : (string) wp_remote_retrieve_header( $response, 'content-type' );
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) || 0 !== strpos( $type, 'image/webp' ) ) {
			if ( file_exists( $path ) ) {
				wp_delete_file( $path );
			}
			return false;
		}
		return true;
	}

	/**
	 * Deletes saved photos that the menu no longer uses.
	 *
	 * @param string[] $keep File names to keep.
	 */
	private static function delete_images( array $keep ) {
		$dir = self::upload_dir();
		if ( ! $dir || ! is_dir( $dir[0] ) ) {
			return;
		}
		foreach ( (array) glob( $dir[0] . '/*.webp' ) as $file ) {
			if ( ! in_array( basename( $file ), $keep, true ) ) {
				wp_delete_file( $file );
			}
		}
	}
}
