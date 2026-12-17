<?php
/**
 * MCP service provider.
 *
 * @author Konstantinos Pappas <konpap@pressidium.com>
 * @copyright 2026 Pressidium
 */

namespace Pressidium\WP\CookieConsent\MCP;

use Pressidium\WP\CookieConsent\Dependencies\Psr\Container\ContainerExceptionInterface;
use Pressidium\WP\CookieConsent\Dependencies\Psr\Container\NotFoundExceptionInterface;

use Pressidium\WP\CookieConsent\Dependencies\League\Container\ServiceProvider\AbstractServiceProvider;

use Pressidium\WP\CookieConsent\MCP\Abilities\Add_Blocked_Script_Ability;
use Pressidium\WP\CookieConsent\MCP\Abilities\Add_Cookie_Ability;
use Pressidium\WP\CookieConsent\MCP\Abilities\Delete_Consent_Records_Ability;
use Pressidium\WP\CookieConsent\MCP\Abilities\Generate_Cookie_Description_Ability;
use Pressidium\WP\CookieConsent\MCP\Abilities\Get_Consent_Stats_Ability;
use Pressidium\WP\CookieConsent\MCP\Abilities\Get_Logs_Ability;
use Pressidium\WP\CookieConsent\MCP\Abilities\Get_Settings_Ability;
use Pressidium\WP\CookieConsent\MCP\Abilities\Get_Translation_Ability;
use Pressidium\WP\CookieConsent\MCP\Abilities\List_Blocked_Scripts_Ability;
use Pressidium\WP\CookieConsent\MCP\Abilities\List_Categories_Ability;
use Pressidium\WP\CookieConsent\MCP\Abilities\List_Consent_Records_Ability;
use Pressidium\WP\CookieConsent\MCP\Abilities\List_Cookies_Ability;
use Pressidium\WP\CookieConsent\MCP\Abilities\List_Languages_Ability;
use Pressidium\WP\CookieConsent\MCP\Abilities\Remove_Blocked_Script_Ability;
use Pressidium\WP\CookieConsent\MCP\Abilities\Remove_Cookie_Ability;
use Pressidium\WP\CookieConsent\MCP\Abilities\Set_Category_Enabled_Ability;
use Pressidium\WP\CookieConsent\MCP\Abilities\Update_Banner_Behavior_Ability;
use Pressidium\WP\CookieConsent\MCP\Abilities\Update_Blocked_Script_Ability;
use Pressidium\WP\CookieConsent\MCP\Abilities\Update_Colors_Ability;
use Pressidium\WP\CookieConsent\MCP\Abilities\Update_Cookie_Ability;
use Pressidium\WP\CookieConsent\MCP\Abilities\Update_Gcm_Ability;
use Pressidium\WP\CookieConsent\MCP\Abilities\Upsert_Translation_Ability;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Forbidden' );
}

/**
 * Service_Provider class.
 *
 * @since 2.0.0
 */
final class Service_Provider extends AbstractServiceProvider {

    /**
     * @var array<string>
     */
    protected $provides = array(
        'abilities_manager',
        'mcp_server',
    );

    /**
     * @throws NotFoundExceptionInterface  No entry was found in the container.
     * @throws ContainerExceptionInterface Something went wrong with the container.
     *
     * @return void
     */
    public function register(): void {
        $container = $this->getContainer();

        $settings      = $container->get( 'settings' );
        $logger        = $container->get( 'logger' );
        $consents      = $container->get( 'consents_table' );
        $logs          = $container->get( 'logs' );
        $ai_api        = $container->get( 'ai_api' );

        $manager = new Abilities_Manager( $logger );

        // Read abilities
        $manager->register( new Get_Settings_Ability( $settings, $logger ) );
        $manager->register( new List_Categories_Ability( $settings, $logger ) );
        $manager->register( new List_Cookies_Ability( $settings, $logger ) );
        $manager->register( new List_Languages_Ability( $settings, $logger ) );
        $manager->register( new Get_Translation_Ability( $settings, $logger ) );
        $manager->register( new List_Blocked_Scripts_Ability( $settings, $logger ) );
        $manager->register( new List_Consent_Records_Ability( $settings, $logger, $consents ) );
        $manager->register( new Get_Consent_Stats_Ability( $settings, $logger, $consents ) );
        $manager->register( new Get_Logs_Ability( $settings, $logger, $logs ) );

        // Write abilities
        $manager->register( new Update_Banner_Behavior_Ability( $settings, $logger ) );
        $manager->register( new Update_Colors_Ability( $settings, $logger ) );
        $manager->register( new Update_Gcm_Ability( $settings, $logger ) );
        $manager->register( new Set_Category_Enabled_Ability( $settings, $logger ) );
        $manager->register( new Add_Cookie_Ability( $settings, $logger ) );
        $manager->register( new Update_Cookie_Ability( $settings, $logger ) );
        $manager->register( new Remove_Cookie_Ability( $settings, $logger ) );
        $manager->register( new Add_Blocked_Script_Ability( $settings, $logger ) );
        $manager->register( new Update_Blocked_Script_Ability( $settings, $logger ) );
        $manager->register( new Remove_Blocked_Script_Ability( $settings, $logger ) );
        $manager->register( new Upsert_Translation_Ability( $settings, $logger ) );
        $manager->register( new Delete_Consent_Records_Ability( $settings, $logger, $consents ) );
        $manager->register( new Generate_Cookie_Description_Ability( $settings, $logger, $ai_api ) );

        $container->add( 'abilities_manager', $manager );

        $container->add( 'mcp_server', MCP_Server::class )
                  ->addArgument( $manager )
                  ->addArgument( $logger );
    }

}