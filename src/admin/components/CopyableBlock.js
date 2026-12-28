import {
  useState,
  useCallback,
  useEffect,
  useRef,
} from '@wordpress/element';
import { Flex, FlexItem, Button } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import styled from 'styled-components';

const StyledPre = styled.pre`
  margin: 0;
  padding: 8px 12px;
  background: #f6f7f7;
  border: 1px solid #dcdcde;
  border-radius: 2px;
  white-space: pre-wrap;
  word-break: break-all;
`;

/**
 * Block of text (e.g. a command), with a button to copy it to the clipboard.
 *
 * @param {object} props       Component props.
 * @param {string} props.label Label of the block.
 * @param {string} props.text  Text to display and copy.
 */
function CopyableBlock(props) {
  const { label, text } = props;

  const [isCopied, setIsCopied] = useState(false);

  const timeoutRef = useRef(null);

  useEffect(() => {
    // Cancel any pending reset of the "Copied!" label when unmounting
    const cleanup = () => {
      clearTimeout(timeoutRef.current);
    };

    return cleanup;
  }, []);

  const canCopy = typeof navigator !== 'undefined' && !!navigator.clipboard;

  const copy = useCallback(async () => {
    try {
      await navigator.clipboard.writeText(text);
      setIsCopied(true);
      clearTimeout(timeoutRef.current);
      timeoutRef.current = setTimeout(() => setIsCopied(false), 2000);
    } catch (error) {
      // eslint-disable-next-line no-console
      console.error('Could not copy to clipboard', error);
    }
  }, [text]);

  return (
    <Flex direction="column" gap={1}>
      <FlexItem>
        <Flex justify="space-between" align="center">
          <FlexItem>
            <strong>{label}</strong>
          </FlexItem>
          {canCopy ? (
            <FlexItem>
              <Button variant="tertiary" size="small" onClick={copy}>
                {isCopied
                  ? __('Copied!', 'pressidium-cookie-consent')
                  : __('Copy', 'pressidium-cookie-consent')}
              </Button>
            </FlexItem>
          ) : null}
        </Flex>
      </FlexItem>
      <FlexItem>
        <StyledPre>
          {text}
        </StyledPre>
      </FlexItem>
    </Flex>
  );
}

export default CopyableBlock;
