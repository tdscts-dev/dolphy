# Dolphy

Dolphy is a minimalist, text-only WordPress block theme for long-form writing. It is built for reading: a quiet page, generous line length, and a small set of controls that stay out of the way.

Inspired by Eric Dolphy's 1964 jazz album *Out to Lunch!*.

![Dolphy theme screenshot](screenshot.png)

**[Download Dolphy 1.3.3 (installable ZIP)](../../releases/download/v1.3.3/dolphy-1.3.3.zip)**

## Features

- **Long-form reading layout** with a comfortable reading width and restrained typography.
- **Four reading modes:** Night, Dark, Light, and Day. Visitors switch modes from the theme's control, and their choice is remembered in their browser.
- **Live Design Studio** under *Appearance*, a modular workbench for customizing the theme:
  - **Sidebar:** the navigation rail (desktop and tablet) or top bar (mobile), its buttons, and their animations.
  - **Style:** typography, reading colors for each mode, Home Page effects, and optional background images.
  - **Preview and save:** check the site at Desktop, Tablet, or Mobile width. Drafts stay in the Studio until you choose *Save & Refresh*; module toggles, media changes, and resets save immediately.
- **Settings import and export** as JSON files (see [Settings, privacy, and portability](#settings-privacy-and-portability)).
- **No plugin required** and **no build step**. The theme is plain PHP, CSS, and JavaScript.

## Requirements

- WordPress 6.6 or later
- PHP 8.2 or later

## Installation

1. Get a theme ZIP file whose top-level folder is named `dolphy/`. The ZIP should contain `dolphy/style.css`, `dolphy/functions.php`, and the other theme files directly inside that folder.
2. In WordPress, go to **Appearance → Themes → Add Theme → Upload Theme**, choose the ZIP, and select **Install Now**.
3. Select **Activate**.

### If your ZIP has a different folder name

Downloading the repository from GitHub (**Code → Download ZIP**) produces a ZIP whose top-level folder is named `dolphy-main/`. WordPress uses the folder name as the theme's directory name, so rename the folder to `dolphy` before zipping it again:

1. Extract the downloaded ZIP.
2. Rename the extracted `dolphy-main` folder to `dolphy`.
3. Compress the `dolphy` folder into `dolphy.zip`, with `dolphy` as the top-level folder.
4. Upload `dolphy.zip` as described above.

You can also copy the `dolphy` folder directly into `wp-content/themes/` on a server you control.

## Using Dolphy

- **Reading modes:** use the theme's mode control to move between Night, Dark, Light, and Day. The starting mode for new visitors is set in the Live Design Studio.
- **Customizing:** open **Appearance → Live Design Studio**, then choose **Open Live Design Studio**. Use the *Sidebar* and *Style* sections to adjust the theme, and check the result in the preview before saving.
- **Background images:** images are optional. A fresh install shows no background images. To add one, choose it from your Media Library in the *Style* section.
- **Google Fonts:** the default public view uses a system font and makes no Google Fonts requests. Choosing Google Sans or Alegreya Sans makes visitors’ browsers request the selected font from Google. The authenticated Live Design Studio preview loads both font options so administrators can try them.

## Settings, privacy, and portability

- **Where settings are stored:** Live Design Studio settings are saved in your WordPress database (the `dolphy_settings` option). Theme defaults come from the read-only `config.php` file.
- **Export:** *Export Settings* downloads a JSON file with your current Studio settings. Treat this file as private if you do not want to share your configuration.
- **Import:** *Import Settings* validates a complete Dolphy settings JSON file before replacing the Studio settings on that site. It does not upload the file to your Media Library.
- **Media IDs are site-specific.** An ID on another site may be missing or point to a different image. For a portable export, clear the background image selections before exporting and choose the intended images on the destination afterward.

## Development notes

- Theme defaults live in `config.php`. Runtime changes made in the Studio are stored separately, so `config.php` stays unchanged.
- Modules live under `components/`, `effects/`, and `tools/`. Each module can be turned on or off from the Studio.
- The theme uses standard WordPress block theme files: `templates/`, `parts/`, and `theme.json`.

## Support

Dolphy is provided as-is, with no support, bug reports, feature requests, or troubleshooting. You are welcome to fork it under the MIT License and adapt it to your needs.

## License

Dolphy is released under the [MIT License](LICENSE).

Copyright (c) 2026 tdscts-dev
