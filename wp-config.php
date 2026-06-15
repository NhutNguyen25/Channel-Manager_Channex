<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the web site, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * Localized language
 * * ABSPATH
 *
 * @link https://wordpress.org/support/article/editing-wp-config-php/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'local' );

/** Database username */
define( 'DB_USER', 'root' );

/** Database password */
define( 'DB_PASSWORD', 'root' );

/** Database hostname */
define( 'DB_HOST', 'localhost' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',          '3|Ybk=9gfq@jt+d_*^5D3k}0/`E)SGv`;{LK@@v+|P<D><Z($_1MPa3<o?;=!Krz' );
define( 'SECURE_AUTH_KEY',   '5uP[sR]//xP$)<fMB3z~QuB yIL0p*2B~ZrbpZ&#iKtU%}kn!}@V5U5wpVJ3&I8B' );
define( 'LOGGED_IN_KEY',     ')|{ZA{jUz[L^abq]3$3Rn4^fh#9X5X2Tnt{9Qa:cG@zm}mriU~vK*s,k`(}oqZ$,' );
define( 'NONCE_KEY',         '&_L>]LhWpF-%<$jXo0.C,ER8~]ML|02aG `}:8X$+pR.,_S{B/Oa[dnKW&tq[#uA' );
define( 'AUTH_SALT',         'e!%K|L$#!c$TTIV6PRpMuux6RN5KBz#:qz>BsL#scP)#dg:)OM2tfqXfIL-@WhzS' );
define( 'SECURE_AUTH_SALT',  'kMW]}Nx_cK%$B~d`~8RsELVe>+C)>V}:Ky*K?NLWOARpB64h>UM14l@w|5)?dlc%' );
define( 'LOGGED_IN_SALT',    '+l&j@nhTC^~gh+V0v&HnBb4$ppTO-|[!<;zqo+/eBX(X#{YX#LER41#+[vD`J)K[' );
define( 'NONCE_SALT',        ';XW*C[.qBd6(Rh80*x1#,=6=,t^XEGrBnJ[>x!hyQVb?m)F!&#`tl /;Yw@h:q*#' );
define( 'WP_CACHE_KEY_SALT', 'rkp*,{/OuwFu6PyRgV[23.g<pp])EB& ^x|<AIt&=-nS)vOSYtxG02P^PB8ubcOe' );


/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 */
$table_prefix = 'wp_';


/* Add any custom values between this line and the "stop editing" line. */



/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://wordpress.org/support/article/debugging-in-wordpress/
 */
if ( ! defined( 'WP_DEBUG' ) ) {
	define( 'WP_DEBUG', false );
}

define( 'WP_ENVIRONMENT_TYPE', 'local' );
/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
