# Vua Lốp CRM WordPress plugin

Repository for the Vua Lốp CRM plugin. Latest committed source: **V1.4.4**.

## Project layout

- `plugin/` — installable plugin source, including assets, documentation, and bundled vendor dependencies.
- `plugin/vualop-crm.php` — plugin entry point and version.
- `plugin/readme.txt` — WordPress plugin readme.

## Local checks

The source package is tested with the project syntax checks and UI simulation suite before release. Build release ZIPs from the contents of `plugin/`, preserving the `vualop-crm/` directory at the archive root.

The repository currently contains plugin code only. Do not commit production exports, customer/order databases, API tokens, or WordPress credentials.
