/**
 * Asks before sending a form that can't be undone, such as deleting a certificate bundle or revoking a token. Each
 * such form has a data-confirm attribute holding the question to ask.
 */
export class ConfirmSubmit
{
    private readonly m_forms : Array<HTMLFormElement>;


    /**
     * @param root - the page's document.
     */
    public constructor(root : Document)
    {
        this.m_forms = Array.from(root.querySelectorAll<HTMLFormElement>("form[data-confirm]"));
        const self = this;

        for (const form of this.m_forms)
        {
            const confirmSubmit = function (event : SubmitEvent) : void {
                self.handleSubmit(form, event);
            };

            form.addEventListener("submit", confirmSubmit);
        }
    }


    private handleSubmit(form : HTMLFormElement, event : SubmitEvent) : void
    {
        const question = form.dataset.confirm ?? "Are you sure?";

        if (!window.confirm(question))
        {
            event.preventDefault();
        }
    }
}
