/**
 * A checkbox that ticks or unticks every checkbox in a list at once, e.g. every certificate bundle a new token can use.
 * It shows as part-ticked when only some of them are, and follows them as they're ticked one by one. It has no name,
 * so it's never sent with the form.
 */
export class SelectAllCheckbox
{
    private readonly m_selectAll : HTMLInputElement;
    private readonly m_checkboxes : ReadonlyArray<HTMLInputElement>;


    /**
     * @param selectAll - the checkbox that ticks the others, whose data-select-all names the list they're in, by its
     * data-select-all-list.
     *
     * @throws Error - if its list is missing, or has no checkboxes.
     */
    public constructor(selectAll : HTMLInputElement)
    {
        let listName = selectAll.dataset["selectAll"] ?? "";
        let list = document.querySelector("[data-select-all-list='" + CSS.escape(listName) + "']");

        if (list === null)
        {
            throw new Error("The list for the \"" + listName + "\" select-all checkbox is missing.");
        }

        let checkboxes = Array.from(list.querySelectorAll<HTMLInputElement>("input[type='checkbox']"));

        if (checkboxes.length === 0)
        {
            throw new Error("The list for the \"" + listName + "\" select-all checkbox has no checkboxes.");
        }

        this.m_selectAll = selectAll;
        this.m_checkboxes = checkboxes;
        let self = this;

        let tickAll = function () : void {
            self.tickAll();
        };

        let showState = function () : void {
            self.showState();
        };

        selectAll.addEventListener("change", tickAll);

        for (let checkbox of checkboxes)
        {
            checkbox.addEventListener("change", showState);
        }

        this.showState();
    }


    /**
     * Set up every select-all checkbox on the page.
     */
    public static setUpAll() : void
    {
        for (let selectAll of document.querySelectorAll<HTMLInputElement>("input[data-select-all]"))
        {
            new SelectAllCheckbox(selectAll);
        }
    }


    /**
     * Show whether all, some or none of the checkboxes are ticked. Call it after changing them from elsewhere, e.g.
     * after unticking them all.
     */
    public showState() : void
    {
        let numTicked = 0;

        for (let checkbox of this.m_checkboxes)
        {
            numTicked += checkbox.checked ? 1 : 0;
        }

        this.m_selectAll.checked = (numTicked === this.m_checkboxes.length);
        this.m_selectAll.indeterminate = (numTicked > 0 && numTicked < this.m_checkboxes.length);
    }


    private tickAll() : void
    {
        for (let checkbox of this.m_checkboxes)
        {
            if (!checkbox.disabled)
            {
                checkbox.checked = this.m_selectAll.checked;
            }
        }

        this.showState();
    }
}
