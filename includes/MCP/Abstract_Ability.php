<?php
/**
 * Abstract ability base class.
 *
 * @author Konstantinos Pappas <konpap@pressidium.com>
 * @copyright 2026 Pressidium
 */

namespace Pressidium\WP\CookieConsent\MCP;

use Pressidium\WP\CookieConsent\Logging\Logger;
use Pressidium\WP\CookieConsent\Settings;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Forbidden' );
}

/**
 * Base implementation shared by all concrete abilities.
 *
 * @since 2.0.0
 */
abstract class Abstract_Ability implements Ability {

    /**
     * @var string Ability namespace, prepended to every ability id.
     */
    const NAMESPACE_PREFIX = 'pressidium-cookie-consent';

    /**
     * @var string Default category for cookie-consent abilities.
     */
    const CATEGORY = 'pressidium-cookie-consent';

    /**
     * @var Settings `Settings` facade over the plugin's options.
     */
    protected Settings $settings;

    /**
     * @var Logger `Logger` instance.
     */
    protected Logger $logger;

    /**
     * Abstract_Ability constructor.
     *
     * @param Settings $settings
     * @param Logger   $logger
     */
    public function __construct( Settings $settings, Logger $logger ) {
        $this->settings = $settings;
        $this->logger   = $logger;
    }

    /**
     * Whether the current user is allowed to execute this ability.
     *
     * By default, only users with the `manage_options` capability (i.e. administrators) may execute abilities.
     * Subclasses may override this to relax (e.g. for read-only abilities) or tighten the check.
     *
     * @param array<string, mixed> $input Input arguments (unused by default).
     *
     * @return bool
     */
    public function has_permission( array $input ): bool {
        return current_user_can( 'manage_options' );
    }

    /**
     * Whether the ability should be exposed through the REST API.
     *
     * By default, all abilities are exposed. Subclasses may override this to hide an ability.
     *
     * @return bool
     */
    public function should_show_in_rest(): bool {
        return true;
    }

    /**
     * Return the MCP metadata of the ability.
     *
     * Public abilities (`public` set to `true`) are also exposed
     * through the default server of the MCP adapter.
     *
     * By default, all abilities are public. Subclasses may override this to change it.
     *
     * @return array<string, mixed>
     */
    public function get_mcp_meta(): array {
        return array( 'public' => true );
    }

    /**
     * Return the full settings blob.
     *
     * @return array<string, mixed>
     */
    protected function get_settings(): array {
        return $this->settings->get();
    }

    /**
     * Persist the given settings blob.
     *
     * Goes through `Settings::update()`, like the settings page does, so editing
     * the cookie tables bumps the revision and visitors are asked to consent again.
     *
     * @param array<string, mixed> $blob
     *
     * @return bool
     */
    protected function save_settings( array $blob ): bool {
        return ! is_null( $this->settings->update( $blob ) );
    }

}
