<?php
/**
 * Settings admin page.
 *
 * @author Konstantinos Pappas <konpap@pressidium.com>
 * @copyright 2023 Pressidium
 */

namespace Pressidium\WP\CookieConsent\Admin\Settings;

use Pressidium\WP\CookieConsent\AI\AI_Factory;
use Pressidium\WP\CookieConsent\Hooks\Actions;
use Pressidium\WP\CookieConsent\Hooks\Filters;
use Pressidium\WP\CookieConsent\Admin\Page;
use Pressidium\WP\CookieConsent\MCP\MCP_Server;
use Pressidium\WP\CookieConsent\Utils\String_Utils;
use Pressidium\WP\CookieConsent\Utils\WP_Utils;

use const Pressidium\WP\CookieConsent\PLUGIN_DIR;
use const Pressidium\WP\CookieConsent\PLUGIN_URL;
use const Pressidium\WP\CookieConsent\PLUGIN_FILE;
use const Pressidium\WP\CookieConsent\VERSION;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Forbidden' );
}

/**
 * Settings_Page class.
 *
 * @since 1.0.0
 */
class Settings_Page extends Page implements Actions, Filters {

    /**
     * Return the menu slug.
     *
     * @return string
     */
    protected function get_menu_slug(): string {
        return 'pressidium-cookie-consent';
    }

    /**
     * Return the option group.
     *
     * @return string
     */
    protected function get_option_group(): string {
        return 'pressidium_cookie_consent';
    }

    /**
     * Return the option name.
     *
     * @return string
     */
    protected function get_option_name(): string {
        return 'pressidium_cookie_consent_settings';
    }

    /**
     * Return the page title.
     *
     * @return string
     */
    protected function get_page_title(): string {
        return __( 'Pressidium Cookie Consent', 'pressidium-cookie-consent' );
    }

    /**
     * Return the menu title.
     *
     * @return string
     */
    protected function get_menu_title(): string {
        return __( 'Cookie Consent', 'pressidium-cookie-consent' );
    }

    /**
     * Return the capability required for this menu to be displayed to the user.
     *
     * Override this method if you want to change the required capability.
     *
     * @return string
     */
    protected function get_capability(): string {
        return 'manage_options';
    }

    /**
     * Return the description of this options page.
     *
     * @return string
     */
    protected function get_description(): string {
        return __( 'Adjust your cookie consent preferences.', 'pressidium-cookie-consent' );
    }

    /**
     * Return the URL to the icon to be used for this menu.
     *
     * @return string
     */
    protected function get_icon(): string {
        // phpcs:ignore Generic.Files.LineLength
        return 'data:image/svg+xml;base64,PD94bWwgdmVyc2lvbj0iMS4wIiBlbmNvZGluZz0idXRmLTgiPz48c3ZnIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyIgdmlld0JveD0iMCAwIDI1NiAyNTYiPjxnIGZpbGw9Im5vbmUiPjxwYXRoIGQ9Ik0xNTguNywxNDAuNzJjLTIuNzIsMi4yNC03LjI1LDYuNC05LjE2LDExLjJhMzIuNjIsMzIuNjIsMCwwLDAtMS44NiwxMS4yNCwyMS42MSwyMS42MSwwLDAsMCwuMTYsMi44NGMyLjg0LDUsMTIuMDcsNS40NywxNy4xLDUuMDgsNS43LS40NSwxNC4yNC0yLjMzLDE3LjkyLTcuMTRhMjIuNjMsMjIuNjMsMCwwLDAsMy41OS04LjEsMTguODMsMTguODMsMCwwLDAsMC0xMC43MUMxODMuNTIsMTM2LjE3LDE3MC4xNCwxMzMuODYsMTU4LjcsMTQwLjcyWiIvPjxwYXRoIGQ9Ik05Ny40MiwxNDAuNzJjLTExLjQzLTYuODYtMjQuODItNC41NS0yNy43Niw0LjQxYTE4Ljc1LDE4Ljc1LDAsMCwwLDAsMTAuNzEsMjIuNTQsMjIuNTQsMCwwLDAsMy42LDguMWMzLjY3LDQuODEsMTIuMjEsNi42OSwxNy45MSw3LjE0LDUsLjM5LDE0LjI2LS4xLDE3LjExLTUuMDhhMjMsMjMsMCwwLDAsLjE1LTIuODQsMzIuMzgsMzIuMzgsMCwwLDAtMS44Ni0xMS4yNEMxMDQuNjcsMTQ3LjEyLDEwMC4xNCwxNDMsOTcuNDIsMTQwLjcyWiIvPjxwYXRoIGQ9Ik0xNDkuMjUsMTUzLjdoMGMtLjA4LjIzLS4xNi40Ni0uMjMuNjlDMTQ5LjA5LDE1NC4xNywxNDkuMTcsMTUzLjk0LDE0OS4yNSwxNTMuN1oiLz48Y2lyY2xlIGN4PSIxOTQuMzIiIGN5PSI1Ni4yMSIgcj0iOC4yNyIvPjxjaXJjbGUgY3g9IjE4OC45OSIgY3k9Ijg3LjIyIiByPSI3Ljc0Ii8+PGNpcmNsZSBjeD0iMjI1LjI4IiBjeT0iOTguMDQiIHI9IjUuMjkiLz48cGF0aCBkPSJNMjIwLjY3LDEzMC42OGEyMywyMywwLDAsMS00LjY1LjQ3LDIzLjI5LDIzLjI5LDAsMCwxLTE3LjktOC4zNmwtMS4wOC40N2EzNC4zMSwzNC4zMSwwLDAsMSw1LjE5LDkuMThjNC4xMiwxMC44OCw2LDI3LjcyLjUsMzguNzgtMTMsLjMyLTQyLjgxLDUuNjMtNjEuNjgsMTAuMi0xLjE2LjI4LS41NC4xMiwwLDBoLTIuMjRjLS40NS0xLjMyLTEuNDctNS43Ny0xLjI5LTE5LjA4LjI0LTE4LjA2LDkuNTgtMzcuNDQsMjUuMzgtNDZhMzEsMzEsMCwwLDEtNS4zOC0zNS42OCwyMy4zLDIzLjMsMCwwLDEtMTQuMTMtMjRjLTEuODYtLjE5LTMuNzYtLjM1LTUuNzItLjQ3TDE0MSw1MS40NWwtMzAuNjksNS40YTk5LjYzLDk5LjYzLDAsMCwwLTI1LjUzLDYuMzRjLTYuOTEtNy44NS0yMy4xLTIwLjgtNTUuNDEtMjIuMywwLDAtNywzOC41NSwxMC45MSw3My4zMy01LjExLDE1LTcuNTYsMjkuODMtMTEuNDIsNDAuMTQtLjA3LjE4LS4xMy4zNS0uMi41Mi0uMTMuMzUtLjI3LjctLjQxLDFzLS4xOS40Ni0uMjguNjhsLS4zLjY4Yy0uMTMuMy0uMjcuNi0uNDEuODlzLS4xNS4zMi0uMjMuNDdjLS4xNi4zNC0uMzMuNjctLjUxLDFsLS4yMS4zOGMtLjE4LjM0LS4zNy42Ni0uNTYsMWwtLjE4LjI5LS42LjkyLS4xNS4yYy0uMi4zLS40Mi41OC0uNjQuODVhMS4zMywxLjMzLDAsMCwxLS4xNC4xOWMtLjI0LjI5LS40OC41Ni0uNzMuODNsLS4xNy4xOGMtLjI1LjI2LS41LjUxLS43Ny43NWwtLjE3LjE1Yy0uMjcuMjMtLjU1LjQ2LS44My42N2EuNzEuNzEsMCwwLDAtLjE0LjFjLS4zMS4yMS0uNjEuNDItLjkzLjYxaDBjLS4zMy4xOS0uNjUuMzUtMSwuNTFsLS4wOCwwYy0uMzguMTYtLjcyLjI5LTEuMDYuNGwtLjE5LjA2Yy0uMzQuMTEtLjcuMi0xLjA2LjI4bC0uMTksMGMtLjM3LjA3LS43NS4xMy0xLjE0LjE3aC0uMTVjLS40MiwwLS44NC4wNi0xLjI4LjA2aDBjLjA5LjIxLjE5LjQxLjI4LjYydjBDMjkuNjUsMjAyLjM5LDgwLjE5LDIyNywxMjgsMjI3aDBjNDcuOCwwLDk4LjI4LTI0LjU2LDExMy41OC01Ny45MWwuMTYtLjA5LjA1LDBoMGwwLDAsLjA4LDBjMC0uMTksMC0uMzgsMC0uNThDMjI5LDE2OC4zMiwyMjYsMTUxLjQsMjIwLjY3LDEzMC42OFpNNTMuOSwxMzIuNDRjNi0xNS44NiwyMi4wNS0yNC44MSwzOC4xMS0xNi44LDE2LjU1LDguMjUsMjYuMzksMjguMTcsMjYuNjMsNDYuNy4xOCwxMy4zMS0uODQsMTcuNzYtMS4yOSwxOS4wOGgtMi4yNGMuNS4xMiwxLjEyLjI4LDAsMC0xOC44Ny00LjU3LTQ4LjcyLTkuODgtNjEuNjgtMTAuMkM0Ny45LDE2MC4xNiw0OS43NywxNDMuMzIsNTMuOSwxMzIuNDRaTTE0MiwxOTEuNzNsLTQuMjgsMi4xOWExNSwxNSwwLDAsMS0xOS4zLDBsLTQuMjgtMi4xOWMtMi40Mi0yLTEtNC41OSwyLjE3LTQuNTloMjMuNTJDMTQzLDE4Ny4xNCwxNDQuNDIsMTg5LjcsMTQyLDE5MS43M1oiLz48L2c+PC9zdmc+';
    }

    /**
     * Return whether the current page is the settings page.
     *
     * @return bool
     */
    private function is_settings_page(): bool {
        if ( ! is_admin() ) {
            return false;
        }

        $screen = get_current_screen();

        if ( empty( $screen ) ) {
            return false;
        }

        return String_Utils::ends_with( $screen->id, $this->get_menu_slug() );
    }

    /**
     * Return the status of the MCP Adapter plugin.
     *
     * @param string $plugin_file Path to the MCP Adapter plugin file, relative to the plugins directory.
     *
     * @return string One of `unsupported`, `active`, `inactive` or `not_installed`.
     */
    private function get_mcp_adapter_status( string $plugin_file ): string {
        if ( ! function_exists( 'wp_register_ability' ) ) {
            // Abilities API is not available, we are probably running on a version prior to 6.9
            return 'unsupported';
        }

        if ( MCP_Server::is_adapter_available() ) {
            return 'active';
        }

        if ( file_exists( WP_PLUGIN_DIR . '/' . $plugin_file ) ) {
            return 'inactive';
        }

        return 'not_installed';
    }

    /**
     * Return details about the MCP server and the MCP Adapter plugin it depends on.
     *
     * @return array<string, mixed>
     */
    private function get_mcp_details(): array {
        $plugin_file = 'mcp-adapter/mcp-adapter.php';
        $status      = $this->get_mcp_adapter_status( $plugin_file );

        $install_url = null;

        if ( $status === 'not_installed' && current_user_can( 'install_plugins' ) ) {
            $install_url = add_query_arg(
                array(
                    'tab'    => 'plugin-information',
                    'plugin' => 'mcp-adapter',
                ),
                self_admin_url( 'plugin-install.php' )
            );
        }

        $activate_url = null;

        if ( $status === 'inactive' && current_user_can( 'activate_plugins' ) ) {
            /*
             * We don't use `wp_nonce_url()`, since it escapes `&` as `&amp;`, and
             * since this URL is passed to JavaScript, where `&amp;` remains as is,
             * the nonce would not reach `plugins.php`
             */
            $activate_url = add_query_arg(
                array(
                    'action'   => 'activate',
                    'plugin'   => rawurlencode( $plugin_file ),
                    '_wpnonce' => wp_create_nonce( 'activate-plugin_' . $plugin_file ),
                ),
                self_admin_url( 'plugins.php' )
            );
        }

        $current_user = wp_get_current_user();

        return array(
            'status'                  => $status,
            'install_url'             => $install_url,
            'activate_url'            => $activate_url,
            'endpoint'                => rest_url( MCP_Server::REST_NAMESPACE . '/' . MCP_Server::REST_ROUTE ),
            'username'                => $current_user->user_login,
            // Application passwords require HTTPS (or a local environment), and may be disabled by other plugins
            'app_passwords_available' => wp_is_application_passwords_available_for_user( $current_user ),
            'app_passwords_url'       => self_admin_url( 'profile.php#application-passwords-section' ),
        );
    }

    /**
     * Enqueue scripts for the settings page.
     *
     * @return void
     */
    private function enqueue_scripts() {
        if ( ! $this->is_settings_page() ) {
            // Not the settings page, bail early
            return;
        }

        $assets_file = PLUGIN_DIR . 'public/' . 'bundle.admin.asset.php';

        if ( ! file_exists( $assets_file ) ) {
            // File doesn't exist, bail early
            return;
        }

        $assets = require $assets_file;

        $dependencies = $assets['dependencies'] ?? array();
        $version      = $assets['version'] ?? filemtime( $assets_file );

        wp_enqueue_style(
            'cookie-consent-admin-style',
            PLUGIN_URL . 'public/bundle.admin.css',
            array( 'wp-components' ),
            $version
        );

        wp_enqueue_script(
            'cookie-consent-admin-script',
            PLUGIN_URL . 'public/bundle.admin.js',
            $dependencies,
            $version,
            true
        );

        wp_localize_script(
            'cookie-consent-admin-script',
            'pressidiumCCAdminDetails',
            array(
                'domain' => WP_Utils::get_domain(),
                'assets' => array(
                    'gtm_template_url'   => esc_url( PLUGIN_URL . 'assets/templates/template.tpl' ),
                    'screenshots'        => array(
                        'gallery' => esc_url( PLUGIN_URL . 'assets/images/gtm-gallery.png' ),
                        'import'  => esc_url( PLUGIN_URL . 'assets/images/gtm-import.png' ),
                        'tag'     => esc_url( PLUGIN_URL . 'assets/images/gtm-tag.png' ),
                        'config'  => esc_url( PLUGIN_URL . 'assets/images/gtm-config.png' ),
                    ),
                    'promo'              => array(
                        'png'     => esc_url( PLUGIN_URL . 'assets/images/promo.png' ),
                        'png_2x'  => esc_url( PLUGIN_URL . 'assets/images/promo@2x.png' ),
                        'webp'    => esc_url( PLUGIN_URL . 'assets/images/promo.webp' ),
                        'webp_2x' => esc_url( PLUGIN_URL . 'assets/images/promo@2x.webp' ),
                    ),
                    'performance_banner' => esc_url( PLUGIN_URL . 'assets/images/performance-banner.png' ),
                ),
                'urls'   => array(
                    'performance_plugin_search' => add_query_arg(
                        array(
                            's'    => rawurlencode( 'Pressidium Performance' ),
                            'tab'  => 'search',
                            'type' => 'term',
                        ),
                        admin_url( 'plugin-install.php' )
                    ),
                ),
                'mcp'    => $this->get_mcp_details(),
                'api'    => array(
                    'route'                    => 'pressidium-cookie-consent/v1/settings',
                    'logs_route'               => 'pressidium-cookie-consent/v1/logs',
                    'consents_route'           => 'pressidium-cookie-consent/v1/consents',
                    'export_route'             => 'pressidium-cookie-consent/v1/export',
                    'credentials_route'        => 'pressidium-cookie-consent/v1/ai/credentials',
                    'provider_route'           => 'pressidium-cookie-consent/v1/ai/provider',
                    'models_route'             => 'pressidium-cookie-consent/v1/ai/models',
                    'model_route'              => 'pressidium-cookie-consent/v1/ai/model',
                    'translate_route'          => 'pressidium-cookie-consent/v1/ai/translate',
                    'translate_all_route'      => 'pressidium-cookie-consent/v1/ai/translate-all',
                    'cookie_description_route' => 'pressidium-cookie-consent/v1/ai/cookie-description',
                    'nonce'                    => wp_create_nonce( 'pressidium_cookie_consent_rest' ),
                ),
                'ai_features' => array(
                    'wp_native_available' => AI_Factory::is_wp_native_available(),
                    'wp_connectors_url'   => admin_url( 'options-connectors.php' ),
                ),
            )
        );

        wp_set_script_translations(
            'cookie-consent-admin-script',
            'pressidium-cookie-consent'
        );
    }

    /**
     * Enqueue styles for the installed plugin pages.
     *
     * @param string $hook The current admin page.
     *
     * @return void
     */
    private function enqueue_styles( string $hook ): void {
        if ( $hook !== 'plugins.php' ) {
            // Not on the plugins page, bail early
            return;
        }

        wp_enqueue_style(
            'pressidium-cookie-consent-installed-plugins',
            PLUGIN_URL . 'assets/css/admin-styles.css',
            array(), // no dependencies
            VERSION
        );
    }

    /**
     * Enqueue any scripts and styled needed for the admin pages.
     *
     * @param string $hook The current admin page.
     *
     * @return void
     */
    public function admin_enqueue_scripts_and_styles( string $hook ): void {
        $this->enqueue_scripts();
        $this->enqueue_styles( $hook );
    }

    /**
     * Add information about this plugin to the left side of the admin footer.
     *
     * @param string|null $content The existing content.
     *
     * @return string|null The modified content including the plugin information.
     */
    public function admin_footer_info( ?string $content ): ?string {
        if ( ! $this->is_settings_page() ) {
            // Not the settings page, bail early
            return $content;
        }

        return sprintf(
            '<span id="pressidium-cc-footer">%s</span>',
            sprintf(
                /* translators: 1: Developer name, 2: Link to the docs. */
                __( 'Developed by %1$s | Curious to learn more? Head over to the %2$s.', 'pressidium-cookie-consent' ),
                sprintf(
                    '<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
                    // phpcs:ignore Generic.Files.LineLength
                    esc_url( 'https://pressidium.com/?utm_source=cookieconsent&utm_medium=txtlink&utm_campaign=plugins&utm_content=footer' ),
                    esc_html( 'Pressidium®' )
                ),
                sprintf(
                    '<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
                    esc_url( 'https://github.com/pressidium/pressidium-cookie-consent/wiki' ),
                    __( 'docs', 'pressidium-cookie-consent' )
                )
            )
        );
    }

    /**
     * Add the plugin version to the right side of the admin footer.
     *
     * @param string|null $content The existing content.
     *
     * @return string|null The modified content including the plugin version.
     */
    public function admin_footer_version( ?string $content ): ?string {
        if ( ! $this->is_settings_page() ) {
            // Not the settings page, bail early
            return $content;
        }

        return sprintf(
            /* translators: Plugin version. */
            __( 'Version %s', 'pressidium-cookie-consent' ),
            esc_html( VERSION )
        );
    }

    /**
     * Filter the action links displayed for this plugin to add links to its settings page and documentation.
     *
     * @link https://developer.wordpress.org/reference/hooks/plugin_action_links/
     *
     * @param string[] $actions     An array of plugin action links.
     * @param string   $plugin_file Path to the plugin file relative to the `plugins` directory.
     *
     * @return string[] Plugin action links including the settings and documentation links.
     */
    public function add_plugin_links( array $actions, string $plugin_file ): array {
        if ( plugin_basename( PLUGIN_FILE ) !== $plugin_file ) {
            return $actions;
        }

        $settings_page_url = add_query_arg(
            array( 'page' => $this->get_menu_slug() ),
            admin_url( 'admin.php' )
        );

        $documentation_url = 'https://github.com/pressidium/pressidium-cookie-consent/wiki';

        $actions['settings'] = sprintf(
            '<a href="%1$s" rel="noopener noreferrer" class="pressidium-action-link">%2$s</a>',
            esc_url( $settings_page_url ),
            esc_html__( 'Settings', 'pressidium-cookie-consent' ),
        );

        $actions['documentation'] = sprintf(
            '<a href="%1$s" target="_blank" rel="noopener noreferrer" class="pressidium-action-link">%2$s<span class="screen-reader-text">%3$s</span><span aria-hidden="true" class="dashicons dashicons-external"></span></a>',
            esc_url( $documentation_url ),
            esc_html__( 'Docs', 'pressidium-cookie-consent' ),
            /* translators: Accessibility text. */
            esc_html__( '(opens in a new tab)', 'pressidium-cookie-consent' )
        );

        return $actions;
    }

    /**
     * Return the actions to register.
     *
     * @return array<string, array{0: string, 1?: int, 2?: int}>
     */
    public function get_actions(): array {
        $actions = parent::get_actions();

        $actions['admin_enqueue_scripts'] = array( 'admin_enqueue_scripts_and_styles' );

        return $actions;
    }

    /**
     * Return the filters to register.
     *
     * @return array<string, array{0: string, 1?: int, 2?: int}>
     */
    public function get_filters(): array {
        return array(
            'admin_footer_text'   => array( 'admin_footer_info' ),
            'update_footer'       => array( 'admin_footer_version', 11 ),
            'plugin_action_links' => array( 'add_plugin_links', 10, 2 ),
        );
    }

}
