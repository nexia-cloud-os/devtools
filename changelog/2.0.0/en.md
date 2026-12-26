---
status: published
version: 2.0.0
date: 2026-12-26
title: Generate and check SDK 2.0 Apps
description: Select SDK 2 for new Apps and check source files and test doubles before switching.
---

For SDK 2.0, generate resources without `--with-filament`. Core does not register App Filament classes. The option remains available for 1.x Apps.

## Selecting a new App SDK

Install Devtools and Laravel SDK 2 together outside the App. CLI 2 and Devtools 2 generate Laravel and React requirements at `^2.0` by default. Pass `--sdk 1` to `nexia create app` to generate a 1.x App. Existing Apps keep their versions. The generator checks PHP, including `tests/` and `integration/`, and `resources/js` for retired symbols.

Generated controllers check collection actions once and restore the request’s Legal Entity after each row, even if a policy throws. Review existing controllers separately. Regeneration preserves your code.
[Create an App Package](https://developers.nexia.to/docs/building-apps-create-an-app) · [Generator](https://github.com/nexia-cloud-os/devtools/blob/main/src/Commands/MakePackageApp.php)

For SDK 2 Apps, `nexia check` flags conflicting Laravel and React generations and moved imports. Generated Apps run `npm run typecheck` in CI.

Generated signature providers now use shared `DocumentData` types. Existing providers need the same import changes before adopting Laravel SDK 2.0. Keep the signature source key, version, purpose and authorization checks. See the [signature guide](https://developers.nexia.to/docs/platform-extensions-electronic-signature).
