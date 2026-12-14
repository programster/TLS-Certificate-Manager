/**
 * The buttons that switch between the light and dark themes (see ViewThemeTogglePartial). Pressing one switches to the
 * other theme from the one showing, whether it was chosen or follows the browser, by setting the <html> element's
 * data-theme, which the stylesheet's colours follow, and saves the choice in a cookie, so the server draws later pages
 * in it from the start (see ThemePreference). The button's icon follows the theme in the stylesheet.
 */
export class ThemeToggle
{
    // How long the choice is kept, in seconds: 400 days, the longest browsers allow.
    private static readonly COOKIE_LIFETIME_SECONDS : number = 34560000;

    private readonly m_cookieName : string;


    /**
     * @param button - a theme toggle button, whose data-cookie-name says what to save the choice in.
     * @throws Error - if it has no data-cookie-name.
     */
    public constructor(button : HTMLButtonElement)
    {
        let cookieName = button.dataset["cookieName"];

        if (cookieName === undefined || cookieName === "")
        {
            throw new Error("The theme toggle is missing its data-cookie-name.");
        }

        this.m_cookieName = cookieName;
        button.addEventListener("click", this.switchTheme.bind(this));
    }


    /**
     * Set up every theme toggle on the page.
     */
    public static setUpAll() : void
    {
        for (let button of document.querySelectorAll<HTMLButtonElement>("button.theme-toggle"))
        {
            new ThemeToggle(button);
        }
    }


    private switchTheme() : void
    {
        let root = document.documentElement;
        let isBrowserLight = window.matchMedia("(prefers-color-scheme: light)").matches;
        let current = root.dataset["theme"] ?? (isBrowserLight ? "light" : "dark");
        let chosen = (current === "light") ? "dark" : "light";
        root.dataset["theme"] = chosen;

        // Only sent over HTTPS when the site is reached over it, so it's still kept when it's reached over HTTP.
        let secure = (window.location.protocol === "https:") ? "; Secure" : "";
        let maxAge = ThemeToggle.COOKIE_LIFETIME_SECONDS;
        document.cookie = this.m_cookieName + "=" + chosen + "; Max-Age=" + maxAge + "; Path=/; SameSite=Lax" + secure;

        for (let meta of document.querySelectorAll<HTMLMetaElement>("meta[name=color-scheme]"))
        {
            meta.content = chosen;
        }
    }
}

ThemeToggle.setUpAll();
