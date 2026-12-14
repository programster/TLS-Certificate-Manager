/**
 * Buttons that copy the text of another element, e.g. a new auth token's secret. Each button has a data-copy attribute
 * holding the ID of the element to copy, and says "Copied" for a moment afterwards.
 */
export class CopyButtons
{
    private static readonly COPIED_SECONDS = 2;


    /**
     * @param root - the page's document.
     * @throws Error - if a button names an element that's missing, naming it.
     */
    public constructor(root : Document)
    {
        const self = this;

        for (const button of Array.from(root.querySelectorAll<HTMLButtonElement>("button[data-copy]")))
        {
            const targetId = button.dataset.copy ?? "";
            const target = root.getElementById(targetId);

            if (target === null)
            {
                throw new Error(`The copy button's element #${targetId} is missing.`);
            }

            const copyText = function () : void {
                self.copy(button, target);
            };

            button.addEventListener("click", copyText);
        }
    }


    private copy(button : HTMLButtonElement, target : HTMLElement) : void
    {
        const label = button.textContent ?? "Copy";

        const showCopied = function () : void {
            button.textContent = "Copied";

            const restoreLabel = function () : void {
                button.textContent = label;
            };

            window.setTimeout(restoreLabel, CopyButtons.COPIED_SECONDS * 1000);
        };

        const showFailed = function () : void {
            button.textContent = "Select and copy it instead";
        };

        navigator.clipboard.writeText((target.textContent ?? "").trim()).then(showCopied, showFailed);
    }
}
