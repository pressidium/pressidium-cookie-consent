import { useState, useMemo, useCallback } from '@wordpress/element';
import {
  Flex,
  FlexItem,
  Button,
  Notice,
  ExternalLink,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';

import CopyableBlock from './CopyableBlock';
import { toBase64 } from '../utils';

function MCPApplicationPassword(props) {
  const { appendNotice } = props;

  const {
    endpoint,
    username,
    app_passwords_available: isAvailable,
    app_passwords_url: appPasswordsUrl,
  } = pressidiumCCAdminDetails.mcp;

  const [password, setPassword] = useState(null);
  const [isCreating, setIsCreating] = useState(false);

  const createPassword = useCallback(async () => {
    setIsCreating(true);

    try {
      const response = await apiFetch({
        path: '/wp/v2/users/me/application-passwords',
        method: 'POST',
        data: {
          // Include the date and time, since names must be unique
          name: `Pressidium Cookie Consent MCP (${new Date().toLocaleString()})`,
        },
      });

      setPassword(response.password);
    } catch (fetchError) {
      // eslint-disable-next-line no-console
      console.error('Could not create an application password', fetchError);

      appendNotice({
        message: fetchError && fetchError.message
          ? fetchError.message
          : __('Could not create an application password.', 'pressidium-cookie-consent'),
        status: 'error',
        id: 'mcp-application-password-not-created-error',
      });
    }

    setIsCreating(false);
  }, [appendNotice]);

  const claudeCodeCommand = useMemo(() => {
    if (!password) {
      return '';
    }

    const credentials = toBase64(`${username}:${password}`);

    return [
      'claude mcp add --transport http pressidium-cookie-consent \\',
      `  ${endpoint} \\`,
      `  --header "Authorization: Basic ${credentials}"`,
    ].join('\n');
  }, [password, username, endpoint]);

  const claudeDesktopConfig = useMemo(() => {
    if (!password) {
      return '';
    }

    const config = {
      mcpServers: {
        'pressidium-cookie-consent': {
          command: 'npx',
          args: ['-y', '@automattic/mcp-wordpress-remote@latest'],
          env: {
            WP_API_URL: endpoint,
            WP_API_USERNAME: username,
            WP_API_PASSWORD: password,
          },
        },
      },
    };

    return JSON.stringify(config, null, 2);
  }, [password, username, endpoint]);

  if (!isAvailable) {
    return (
      <p>
        {__('Application passwords are not available on this site, so AI agents cannot authenticate with the MCP server. WordPress only offers them on sites served over HTTPS (or local development sites), and some plugins disable them.', 'pressidium-cookie-consent')}
      </p>
    );
  }

  if (!password) {
    return (
      <Flex direction="column" gap={2}>
        <FlexItem>
          <p style={{ margin: 0 }}>
            {__('AI agents authenticate with an application password of your user. Create one to get ready-to-use configurations for Claude Code and Claude Desktop.', 'pressidium-cookie-consent')}
          </p>
        </FlexItem>
        <FlexItem>
          <Button
            variant="secondary"
            onClick={createPassword}
            isBusy={isCreating}
            disabled={isCreating}
          >
            {__('Create application password', 'pressidium-cookie-consent')}
          </Button>
        </FlexItem>
      </Flex>
    );
  }

  return (
    <Flex direction="column" gap={4}>
      <FlexItem>
        <Notice status="warning" isDismissible={false}>
          {__('Copy the application password (or the configuration you need) now. You will not be able to see it again. It grants full access to your site as your user, not only to the MCP server, so keep it safe.', 'pressidium-cookie-consent')}
        </Notice>
      </FlexItem>
      <FlexItem>
        <CopyableBlock
          label={__('Application password', 'pressidium-cookie-consent')}
          text={password}
        />
      </FlexItem>
      <FlexItem>
        <CopyableBlock
          label={__('Claude Code', 'pressidium-cookie-consent')}
          text={claudeCodeCommand}
        />
      </FlexItem>
      <FlexItem>
        <CopyableBlock
          label={__('Claude Desktop (Settings → Developer → Edit Config)', 'pressidium-cookie-consent')}
          text={claudeDesktopConfig}
        />
      </FlexItem>
      <FlexItem>
        <ExternalLink href={appPasswordsUrl}>
          {__('Manage or revoke application passwords', 'pressidium-cookie-consent')}
        </ExternalLink>
      </FlexItem>
    </Flex>
  );
}

export default MCPApplicationPassword;
