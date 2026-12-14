/**
 * Sorts a table by a column when its heading is clicked: first ascending, then descending, and so on. Only the headings
 * with a data-sort attribute can be sorted by, which says how to compare their column's cells:
 *
 * - "text": alphabetically, ignoring case, with any numbers in the text compared as numbers (so "web2" comes before
 *   "web10").
 * - "number": as numbers, e.g. a count or a Unix timestamp.
 *
 * A cell is compared by its data-sort-value, if it has one (e.g. the timestamp behind "3 days ago"), or else by its
 * text. Empty values always go last, whichever way the column is sorted, as do rows with data-sort-fixed (e.g. a row
 * that isn't one of the items listed). Each sortable heading's contents are put in a button, so it can be used from
 * the keyboard, and the heading's aria-sort says which way it's sorted. Without JavaScript, the table is just as the
 * server ordered it.
 */
export class SortableTable
{
    private static readonly SORT_TYPES : ReadonlyArray<string> = ["text", "number"];

    private readonly m_body : HTMLTableSectionElement;
    private readonly m_headings : ReadonlyArray<HTMLTableCellElement>;
    private readonly m_collator : Intl.Collator;


    /**
     * @param table - a table whose headings have data-sort attributes.
     *
     * @throws Error - if it has no tbody or thead, a heading's data-sort isn't "text" or "number", or no heading has
     * one, which would make it a table that can't be sorted.
     */
    public constructor(table : HTMLTableElement)
    {
        let body = table.tBodies[0];
        let headingRow = table.tHead?.rows[0];

        if (body === undefined || headingRow === undefined)
        {
            throw new Error("A sortable table must have a thead and a tbody.");
        }

        let headings : HTMLTableCellElement[] = [];

        for (let heading of headingRow.cells)
        {
            let sortType = heading.dataset["sort"];

            if (sortType !== undefined)
            {
                if (!SortableTable.SORT_TYPES.includes(sortType))
                {
                    let message = "The \"" + heading.textContent?.trim() + "\" heading's data-sort must be \"text\" or "
                        + "\"number\", not \"" + sortType + "\".";

                    throw new Error(message);
                }

                headings.push(heading);
            }
        }

        if (headings.length === 0)
        {
            throw new Error("A sortable table needs at least one heading with a data-sort attribute.");
        }

        this.m_body = body;
        this.m_headings = headings;
        this.m_collator = new Intl.Collator("en-GB", { numeric: true, sensitivity: "base" });

        for (let heading of headings)
        {
            this.addSortButton(heading);
        }
    }


    /**
     * Make every table on the page with the data-sortable attribute sortable.
     */
    public static setUpAll() : void
    {
        for (let table of document.querySelectorAll<HTMLTableElement>("table[data-sortable]"))
        {
            new SortableTable(table);
        }
    }


    /**
     * Move the heading's contents into a button that sorts the table by its column.
     */
    private addSortButton(heading : HTMLTableCellElement) : void
    {
        let button = document.createElement("button");
        button.type = "button";
        button.className = "sort-button";
        button.append(...heading.childNodes);
        heading.append(button);

        let self = this;

        let sortByThisColumn = function () : void {
            let isAscending = (heading.getAttribute("aria-sort") !== "ascending");
            self.sort(heading, isAscending);
        };

        button.addEventListener("click", sortByThisColumn);
    }


    private sort(heading : HTMLTableCellElement, isAscending : boolean) : void
    {
        let columnIndex = SortableTable.findColumnIndex(heading);
        let isNumeric = (heading.dataset["sort"] === "number");
        let sortedRows : HTMLTableRowElement[] = [];
        let fixedRows : HTMLTableRowElement[] = [];

        for (let row of this.m_body.rows)
        {
            if (row.dataset["sortFixed"] === undefined)
            {
                sortedRows.push(row);
            }
            else
            {
                fixedRows.push(row);
            }
        }

        let self = this;

        let compareRows = function (a : HTMLTableRowElement, b : HTMLTableRowElement) : number {
            let aValue = SortableTable.readSortValue(a, columnIndex);
            let bValue = SortableTable.readSortValue(b, columnIndex);
            let result : number;

            // Empty values go last, whichever way it's sorted.
            if (aValue === "" || bValue === "")
            {
                result = (aValue === "" ? 1 : 0) - (bValue === "" ? 1 : 0);
            }
            else
            {
                let order = isNumeric
                    ? SortableTable.compareNumbers(aValue, bValue)
                    : self.m_collator.compare(aValue, bValue);

                result = isAscending ? order : -order;
            }

            return result;
        };

        // Array.prototype.sort is stable, so rows that compare the same keep the order they were in.
        sortedRows.sort(compareRows);
        this.m_body.append(...sortedRows, ...fixedRows);

        for (let other of this.m_headings)
        {
            other.removeAttribute("aria-sort");
            other.querySelector(".sort-button")?.classList.remove("is-ascending", "is-descending");
        }

        heading.setAttribute("aria-sort", isAscending ? "ascending" : "descending");
        heading.querySelector(".sort-button")?.classList.add(isAscending ? "is-ascending" : "is-descending");
    }


    /**
     * Which column a heading is over, counting the columns that cells before it span.
     */
    private static findColumnIndex(heading : HTMLTableCellElement) : number
    {
        let columnIndex = 0;
        let previous = heading.previousElementSibling;

        while (previous instanceof HTMLTableCellElement)
        {
            columnIndex += previous.colSpan;
            previous = previous.previousElementSibling;
        }

        return columnIndex;
    }


    /**
     * The value to compare a row by, for a column: the data-sort-value or text of the cell covering that column, which
     * may be one that spans several columns. A row with no cell there (e.g. a short row) has an empty value.
     */
    private static readSortValue(row : HTMLTableRowElement, columnIndex : number) : string
    {
        let value = "";
        let cellStart = 0;
        let isFound = false;

        for (let cell of row.cells)
        {
            if (!isFound && columnIndex < cellStart + cell.colSpan)
            {
                value = (cell.dataset["sortValue"] ?? cell.textContent ?? "").trim();
                isFound = true;
            }

            cellStart += cell.colSpan;
        }

        return value;
    }


    /**
     * Compare two values as numbers. One that isn't a number goes after one that is.
     */
    private static compareNumbers(a : string, b : string) : number
    {
        let aNumber = Number(a);
        let bNumber = Number(b);
        let result : number;

        if (Number.isNaN(aNumber) || Number.isNaN(bNumber))
        {
            result = (Number.isNaN(aNumber) ? 1 : 0) - (Number.isNaN(bNumber) ? 1 : 0);
        }
        else
        {
            result = aNumber - bNumber;
        }

        return result;
    }
}
