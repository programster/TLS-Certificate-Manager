import { ConfirmSubmit } from './ConfirmSubmit.js';
import { SortableTable } from './SortableTable.js';

// A certificate bundle's page (ViewCertificatePage): asks before deleting it, and sorts its tokens by their headings.
new ConfirmSubmit(document);
SortableTable.setUpAll();
