import { ConfirmSubmit } from './ConfirmSubmit.js';
import { SortableTable } from './SortableTable.js';

// The auth tokens page (ViewTokensPage): asks before revoking a token, and sorts the list by its headings.
new ConfirmSubmit(document);
SortableTable.setUpAll();
