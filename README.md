# Nexia App devtools

Keep the SDK versions pinned by existing Apps, including 0.x, until their
target hosts support the replacement. Check both
Laravel and React requirements before switching. See the
[SDK migration guide](https://developers.nexia.to/docs/app-sdk-overview).

Standalone PHP App/resource generators, extracted from Core's existing commands
and stubs. This development package is separate from the runtime SDK. It loads
its own public dependencies and reads App metadata without executing the App's
bootstrap, Composer scripts or providers.

The source for new App `AGENTS.md` is `stubs/package-app/agents.stub`.
Copy it unchanged to Core's `resources/developer-instructions/app.md` for the
Developers console. With sibling `app-sdk` and `core` checkouts, run
`node --test scripts/__tests__/developer-agent-instructions.test.mjs` from Core
to check both copies. Leave existing developer-owned files intact.

Use CLI 2.0 with Devtools 2 and Laravel SDK 2. If the installed generator is
pinned, inspect the selection with `nexia setup --devtools --dry-run` before
using `--upgrade-devtools`. Existing Apps keep their files and dependencies.

```sh
nexia setup --devtools
nexia create app leave-manager --name LeaveManager --vendor acme --family people
cd leave-manager
nexia make resource Request --label-ko='휴가 신청'
nexia make page LeaveCalendar --label-ko='휴가 달력'
```

The first `nexia create app` argument selects the directory, here `leave-manager`.
PHP namespace: `Nexia\Apps\Acme\LeaveManager`; Composer: `acme/leave-manager`;
frontend: `@acme/leave-manager`. A directory is a checkout location, not the
source of an already registered App's identity. Resource generation reads the
existing manifest and keeps its namespace and table prefix.

`--dry-run` writes nothing. App generation refuses an existing destination.
Resource generation preserves existing files unless `--force` is explicit.
Existing migration files are always preserved, including with `--force`; create a new migration for schema changes.
Resource generation checks planned files, manifest/route insertion points and translation catalogs before writing source. The App must have a readable frontend entry. These checks prevent deterministic registration/catalog failures from leaving partial output; they are not a filesystem transaction or a concurrent-editor lock.

Review generated domain behavior and migrations before applying them.

Business pages generate a Controller, one React surface, a shared query/response
file and a permission/navigation contributor. They register the API route, lazy
surface, App page route and locale labels without a Model, migration or
ResourceModule. Implement the business query before use: the generated Controller
returns 501 until then rather than reporting a fabricated empty result.
Use `--navigation-group`, `--sort` and `--dry-run`; existing targets are rejected.
Keep `// nexia:pages:end` in the manifest's `pageElementsExtras()` array and the
frontend registration's `overrides` object. New Apps include both insertion
points. All registration and locale checks precede source writes.

Maintainer source checks use a Composer path repository for `../laravel` in an
ignored `composer.local.json`, then `COMPOSER=composer.local.json composer test`.
The source package and public release state are tracked in the workspace plan.

`nexia check (from the App directory)` checks metadata, PHP syntax and flat
`resources/lang/*.json` catalogs without executing App code. It rejects duplicate
translation keys and non-string values. Cross-locale placeholders and rendered
labels still need separate checks. Generators reject symlinks in their source
target trees before writing; installed vendor/node_modules trees are not targets.

Generated Apps use Node.js 22.12+ and npm 11.6.2 (11.x), then build with `npm run build`.
For a local install without changing global tools, use
`npm exec --yes --package=npm@11.6.2 -- npm install`. Generated Docker images include npm 11.6.2.
`dist/frontend` contains ES modules, lazy chunks and a Vite manifest; SDK/React
peers are supplied by the host. The build is separate from source validation.
New Apps default to `^2.0` for Laravel and both React SDK entries.
CLI 2 installs Devtools 2 and Laravel SDK 2 together with `nexia setup --devtools`.
Preview a new App with `nexia create app workshop --vendor acme --family other --dry-run`.
For an explicit 1.x scaffold use `--sdk 1` with CLI 2 or `--sdk=1` with
`nexia-app make:app`. The Dockerfile pins CLI 2.0.0 independently of the App SDK.
Use matching package sources and a compatible host before installing.
`--repository-files-only` follows the existing PHP generation and rejects
`--sdk`. Provide a legacy App's own package.json before adding support files.
`nexia check` uses the generator's installed Laravel SDK to check PHP (including `tests/` and `integration/`) and
`resources/js` in 2.x Apps for retired symbols and moved imports. The React
SDK peer and development requirements must both select 2.x. Conflicting
runtime or optional dependency ranges fail validation. Run `npm run typecheck`
and `npm run build` separately. Generated CI runs both.
Devtools 2 runs with Laravel SDK 2. Each App selects its own SDK generation.

The shared `nexiaAppConfig(import.meta.url)` build uses the React SDK to
preload lazy surfaces and their dependencies in parallel. Keep its relative asset
URLs, external host peers and `nexia-host.json` contract when extending Vite.
Do not switch to library mode, which disables Vite's default dependency preloading.
Before switching an existing App to SDK 2.0, migrate its calls and confirm
that Core and the PHP runtime support SDK 2.0. Update the React peer and build
dependencies together with the Laravel requirement. Commit the resolved locks
and rebuild the App artifacts before publication.
Generated Docker Compose runs `nexia dev --container` and publishes the preview
only on host loopback. Set `NEXIA_PORT` to a different port for each App when
running several Apps concurrently (default 4310). Build frontend assets before
starting the preview; the CLI never runs App build scripts automatically.
To reproduce the generator-to-build check with an installed Vite 7 CLI:
`node tests/frontend.mjs /absolute/path/to/vite/bin/vite.js`. It generates and
removes its own App and checks lazy chunks, dependency preloading and host peers.
CI runs this check for both React SDK and generator changes. It does not verify a
browser host or published dependencies; measure business-data readiness separately.

New Laravel Apps declare identity, platform contracts and test paths in
`nexia.json` (schema_version "2", runtime "laravel"). Composer owns PHP
dependencies/autoload, while package.json owns frontend dependencies/build.
Resource generation and validation read the same declaration; do not duplicate
its fields under Composer extra.nexia. Keep App metadata in the canonical manifest.

Resource screens use ListSurface and a RecordSurface with explicit SDK modes.
Read content uses text/badges; editable content uses composed public form inputs,
without a generated information-schema file. Existing split Show/Form screens
must be migrated explicitly before regeneration, even with --force; custom
source is never silently deleted. Adopt the matching Core record-shape routing.

Generated list pages assign a stable `tableId` for saved column configurations. Use distinct stable IDs and column keys in custom tables, including dashboard and dialog tables.

Generated list pages configure ResourceTable directly; they do not add a
pass-through ListSection. RecordSurface owns its editing form in the same file,
with a shared resource Input type for submission. Detail/list requests and shared deletion/cache invalidation live
in the resource queries file. RecordSurface exports the read-only RecordDetails
and owns the read, create and edit routes. ListSurface links readable records
to the detail route. The App entry discovers resource contracts and surfaces.

When extending a field, update the migration/model, Controller validation and
ResourceModule request descriptor, shared Record/Input types, and RecordSurface
state/control/read content. Preserve newer input in Agent completion and completed
create route state. Layout changes belong in the shared RecordDetails component;
a draft-only action changes App-owned state and waits for the normal Save path.
No additional SDK state abstraction or screen-specific Agent field list is required.

Check generated tenant/organization resources against installed public SDK types
with `node tests/typescript.mjs /absolute/path/to/node_modules`. The toolchain
must provide TypeScript, Vite types, the SDK and React peers. This creates and
removes a temporary App; it does not validate browser behavior or published
package availability.

Business pages include related read/edit routes sharing one lazy RecordSurface by default. Use `--without-record` to omit them and `--without-navigation` to omit the menu entry. No model or Resource is inferred; implement the generated business controller methods before using them.

Generated PHP/React Apps own menu placement in `nexia.json.navigation`. Each item selects a declared `screen` ID and may set `group`, `subgroup`, `sort`, and `icon`; routes, labels and permissions remain screen-owned. Both generators preflight the menu update and preserve existing placement. `--without-navigation` leaves the screen routable without a menu item. Existing Apps without this field retain their PHP menu until explicitly adopting the JSON list.

Resource generation creates the PHP/React application screens by default. SDK 2 omits `tenantFilamentResources()` and rejects `--with-filament`. Only use that option for legacy Apps that need Filament administration screens. Omitting that option, including during `--force` regeneration, preserves existing administration files and their manifest registration.

## Public CLI input

Use `nexia create app`, `nexia make resource` and `nexia make page`. The Node CLI collects missing settings, validates supplied options and confirms the plan, then invokes this independently installed PHP generator with `--no-interaction`. PHP command signatures and standalone generator features remain available to their existing callers; they are not compatibility aliases in the public CLI. Translation, ownership and generated runtime contracts are unchanged.

Generated Apps include independent PHP manifest and frontend landing tests.
After dependency installation, `nexia test`/`composer test` and
`nexia test --frontend`/`npm test` run without Core or sandbox login.
Resource generation adds a public authorization contract test; App persistence
and host integration behavior still require explicit App-owned tests.

`nexia check` also scans the selected App's frontend surface standards: hub-only
destinations, empty overviews, shared collection destinations, create forms
inside lists, handwritten collection layouts and record identifiers used as
labels. Explicit empty-state overviews and declared management workspaces keep
their existing exceptions. Surface findings are warnings and do not turn an otherwise valid App into a
failed metadata check. Invalid source boundaries, such as symlinks, still fail.
This static check never loads Core or App PHP.

## Report references

Use the generated count report for a first check. Declare direct report fields in
`fieldSchema` and verify the installed Composition catalog as the intended reader.
`nexia check` checks literal `reference_resource_key` values and canonical, unique
`accepted_resource_keys` array entries in named inline
field schemas without running App PHP. Computed values, actual columns, matching
target types and effective permissions still need isolated runtime checks.
