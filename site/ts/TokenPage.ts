import { ConfirmSubmit } from './ConfirmSubmit.js';
import { SortableTable } from './SortableTable.js';

// An auth token's page (ViewTokenPage): asks before revoking it, and sorts its bundles by name.
new ConfirmSubmit(document);
SortableTable.setUpAll();
