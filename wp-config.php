<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the website, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'db_mdgift' );

/** Database username */
define( 'DB_USER', 'root' );

/** Database password */
define( 'DB_PASSWORD', '' );

/** Database hostname */
define( 'DB_HOST', 'localhost' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8mb4' );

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
define( 'AUTH_KEY',         '`:d>L_u5tQm NnlNOT,_*R<3&40i|E!Dj%.i74Q@yN- BA}gxUt1_h+#T%),&6cm' );
define( 'SECURE_AUTH_KEY',  '=dvc|v(^L*{|6KgwIrS[CNqkVQN>E`[,s!,!+/)cR*%2:Wp`vo{[iPH( 2}n9Wd]' );
define( 'LOGGED_IN_KEY',    'Vux/Lc6vE@{,5i8:u!a`Zn&%szSBv0aO*@h~W |m];3r!,5%3t4#g3~$<~P{]UqK' );
define( 'NONCE_KEY',        '.x<PN$msAh SiD4HnUPnXXjMdizrB?|QG0GF,lpC_;It_)8CcQb;4f=5cAGv+_UH' );
define( 'AUTH_SALT',        'Vn!k<VT`)|IS.+2=UYc@1M>4FU[Tt0F1MGhq#r5k:V`jp+jRWHF}@nY(M&y3ckcP' );
define( 'SECURE_AUTH_SALT', 'c$c s/g95i^j=$X~sQ:I7I^(]jz`:J6z,o5~UiBCeG:e|MBYpnoF5qeTZ_<1X_^(' );
define( 'LOGGED_IN_SALT',   'hHdRMCgV#PEhecLtLiswef20Pg@Z!y{C=(H)w<uxo09QoJzYp1_(zj0yp),)Q2ma' );
define( 'NONCE_SALT',       'Z&t|:EDv`_@?o<H>qH7_aIl<*`J/&!1j*&8bvYevcQgp|OxA[u~:8vDi{bl? 1y2' );

/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 *
 * At the installation time, database tables are created with the specified prefix.
 * Changing this value after WordPress is installed will make your site think
 * it has not been installed.
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#table-prefix
 */
$table_prefix = 'wp_';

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
 * @link https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/
 */
define( 'WP_DEBUG', false );

/* Add any custom values between this line and the "stop editing" line. */



/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
