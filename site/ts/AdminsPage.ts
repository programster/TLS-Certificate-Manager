import { ConfirmSubmit } from './ConfirmSubmit.js';
import { SortableTable } from './SortableTable.js';

// The administrators page (ViewAdminsPage): asks before deleting one, and sorts the list by its headings.
new ConfirmSubmit(document);
SortableTable.setUpAll();
