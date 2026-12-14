/**
 * Fills a certificate form's PEM text boxes from files, e.g. certbot's cert.pem, so they needn't be opened and pasted.
 * Each file input has a data-pem-file-for attribute holding the ID of the text box it fills. The file is only read in
 * the browser: it's sent with the form, as the text box's text.
 */
export class PemFileFields
{
    // PEM files are small, so anything much bigger is the wrong file.
    private static readonly MAX_BYTES = 256 * 1024;


    /**
     * @param root - the page's document.
     * @throws Error - if a file input names a text box that's missing, naming it.
     */
    public constructor(root : Document)
    {
        const self = this;

        for (const input of Array.from(root.querySelectorAll<HTMLInputElement>("input[data-pem-file-for]")))
        {
            const textBoxId = input.dataset.pemFileFor ?? "";
            const textBox = root.getElementById(textBoxId);

            if (!(textBox instanceof HTMLTextAreaElement))
            {
                throw new Error(`The PEM file input's text box #${textBoxId} is missing.`);
            }

            const loadFile = function () : void {
                self.load(input, textBox);
            };

            input.addEventListener("change", loadFile);
        }
    }


    private load(input : HTMLInputElement, textBox : HTMLTextAreaElement) : void
    {
        const file = input.files?.item(0) ?? null;

        if (file !== null && file.size > PemFileFields.MAX_BYTES)
        {
            window.alert(`${file.name} is too big to be a PEM file.`);
            input.value = "";
        }
        else if (file !== null)
        {
            const fillTextBox = function (text : string) : void {
                textBox.value = text;
            };

            const showFailed = function () : void {
                window.alert(`${file.name} couldn't be read.`);
            };

            file.text().then(fillTextBox, showFailed);
        }
    }
}
