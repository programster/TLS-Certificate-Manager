import { SelectAllCheckbox } from './SelectAllCheckbox.js';
import { TokenLevelChoice } from './TokenLevelChoice.js';

// The form to create an auth token: its level, and the certificate bundles it can use, which can all be ticked at once.
SelectAllCheckbox.setUpAll();
new TokenLevelChoice(document);
