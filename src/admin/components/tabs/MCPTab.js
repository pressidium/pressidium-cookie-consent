import { useMemo } from '@wordpress/element';
import {
  Panel,
  PanelBody,
  PanelRow,
  Flex,
  FlexItem,
  ExternalLink,
  Button,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import Badge from '../Badge';
import MCPApplicationPassword from '../MCPApplicationPassword';

function MCPTab(props) {
  const { appendNotice } = props;

  const { mcp } = pressidiumCCAdminDetails;

  /**
   * Badge to display for each status of the MCP server.
   *
   * @type {{value: string, help: string, status: string}}
   */
  const badge = useMemo(() => {
    switch (mcp.status) {
      case 'active':
        return {
          value: __('Active', 'pressidium-cookie-consent'),
          help: __('The MCP server is active. AI agents can connect to it.', 'pressidium-cookie-consent'),
          status: 'success',
        };
      case 'inactive':
        return {
          value: __('Inactive', 'pressidium-cookie-consent'),
          help: __('The MCP Adapter plugin is installed, but not active. Activate it to enable the MCP server.', 'pressidium-cookie-consent'),
          status: 'warning',
        };
      case 'unsupported':
        return {
          value: __('Unsupported', 'pressidium-cookie-consent'),
          help: __('The MCP server requires WordPress 6.9 or later.', 'pressidium-cookie-consent'),
          status: 'error',
        };
      default:
        return {
          value: __('Inactive', 'pressidium-cookie-consent'),
          help: __('The MCP server requires the MCP Adapter plugin. Install and activate it to enable the MCP server.', 'pressidium-cookie-consent'),
          status: 'warning',
        };
    }
  }, [mcp.status]);

  return (
    <Panel>
      <PanelBody initialOpen>
        <PanelRow>
          <p>
            {__('Let AI agents manage your cookie consent settings through the plugin’s built-in MCP server.', 'pressidium-cookie-consent')}
          </p>
        </PanelRow>
        <PanelRow>
          <Badge
            label={__('Status', 'pressidium-cookie-consent')}
            value={badge.value}
            help={badge.help}
            status={badge.status}
          />
        </PanelRow>
        {mcp.install_url || mcp.activate_url ? (
          <PanelRow>
            <Flex justify="flex-start">
              {mcp.install_url ? (
                <FlexItem>
                  <Button variant="secondary" href={mcp.install_url}>
                    {__('Install MCP Adapter', 'pressidium-cookie-consent')}
                  </Button>
                </FlexItem>
              ) : null}
              {mcp.activate_url ? (
                <FlexItem>
                  <Button variant="secondary" href={mcp.activate_url}>
                    {__('Activate MCP Adapter', 'pressidium-cookie-consent')}
                  </Button>
                </FlexItem>
              ) : null}
            </Flex>
          </PanelRow>
        ) : null}
        {mcp.status === 'active' ? (
          <PanelRow>
            <Flex direction="column" gap={2}>
              <FlexItem>
                <strong>
                  {__('MCP server endpoint', 'pressidium-cookie-consent')}
                </strong>
              </FlexItem>
              <FlexItem>
                <code>{mcp.endpoint}</code>
              </FlexItem>
            </Flex>
          </PanelRow>
        ) : null}
        {mcp.status === 'active' ? (
          <PanelRow>
            <MCPApplicationPassword appendNotice={appendNotice} />
          </PanelRow>
        ) : null}
        <PanelRow>
          <Flex direction="column" gap={0}>
            {mcp.status !== 'active' ? (
              <FlexItem>
                <ExternalLink href="https://wordpress.org/plugins/mcp-adapter/">
                  {__('Learn more about the MCP Adapter plugin', 'pressidium-cookie-consent')}
                </ExternalLink>
              </FlexItem>
            ) : null}
            <FlexItem>
              <ExternalLink href="https://github.com/pressidium/pressidium-cookie-consent/wiki/MCP-Server">
                {__('How to connect your AI agent', 'pressidium-cookie-consent')}
              </ExternalLink>
            </FlexItem>
            {mcp.status === 'active' ? (
              <FlexItem>
                <ExternalLink href="https://developer.wordpress.org/advanced-administration/security/application-passwords/">
                  {__('Learn more about Application Passwords in WordPress', 'pressidium-cookie-consent')}
                </ExternalLink>
              </FlexItem>
            ) : null}
          </Flex>
        </PanelRow>
      </PanelBody>
    </Panel>
  );
}

export default MCPTab;
