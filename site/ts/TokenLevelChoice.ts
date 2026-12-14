/**
 * The new auth token form's choice of level: the certificate bundles to tick are only offered for the levels that are
 * limited to the bundles they're given, and are unticked for the others, which can use every bundle.
 */
export class TokenLevelChoice
{
    private readonly m_levels : Array<HTMLInputElement>;
    private readonly m_assignments : HTMLFieldSetElement;
    private readonly m_unlimitedNote : HTMLElement;


    /**
     * @param root - the page's document.
     * @throws Error - if any of the elements it needs is missing, naming it.
     */
    public constructor(root : Document)
    {
        this.m_levels = Array.from(root.querySelectorAll<HTMLInputElement>("input[name='level']"));
        const assignments = root.querySelector("fieldset[data-assignments]");
        const unlimitedNote = root.querySelector("[data-unlimited-note]");

        if (this.m_levels.length === 0)
        {
            throw new Error("The token level choices are missing.");
        }

        if (!(assignments instanceof HTMLFieldSetElement))
        {
            throw new Error("The token's certificate bundle choices (fieldset[data-assignments]) are missing.");
        }

        if (!(unlimitedNote instanceof HTMLElement))
        {
            throw new Error("The note for levels that can use every bundle ([data-unlimited-note]) is missing.");
        }

        this.m_assignments = assignments;
        this.m_unlimitedNote = unlimitedNote;
        const self = this;

        const update = function () : void {
            self.update();
        };

        for (const level of this.m_levels)
        {
            level.addEventListener("change", update);
        }

        this.update();
    }


    private update() : void
    {
        const isChecked = function (level : HTMLInputElement) : boolean {
            return level.checked;
        };

        const chosen = this.m_levels.find(isChecked);
        const isLimited = (chosen === undefined || chosen.dataset.limitedToAssignments === "true");
        const checkboxes = this.m_assignments.querySelectorAll<HTMLInputElement>("input[type='checkbox']");
        this.m_unlimitedNote.hidden = isLimited;

        for (const checkbox of Array.from(checkboxes))
        {
            checkbox.disabled = !isLimited;

            if (!isLimited)
            {
                checkbox.checked = false;
            }
        }
    }
}
