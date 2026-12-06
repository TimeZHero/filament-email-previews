# Filament Email Previews

This repository is a Laravel package. Keep the package focused, idiomatic, and easy for Laravel developers to install, test, and maintain.

## Package Conventions

- Use Laravel-native package APIs and the existing service provider shape before adding abstractions.
- Keep package names, namespaces, Composer metadata, publish tags, documentation, and examples aligned with `timezhero/filament-email-previews`.
- Add only the files and dependencies needed for the package behavior being implemented.
- Prefer explicit Laravel package code over helper abstractions unless the extension point is real.
- Keep tests focused on observable package behavior through public APIs, service provider wiring, commands, routes, published resources, and documentation promises.

## Quality Rules

`composer test` enforces the measurable ones; a change is not done until it passes.

- **Coverage:** 100% line coverage and 100% type coverage, both gates in `composer test`. Dependency upgrades are validated by the suite alone, with no manual testing: new code comes with tests, positive and negative; a branch that cannot be reached is removed, not ignored.
- **Static analysis and style:** PHPStan (Larastan) with no baseline; a single `@phpstan-ignore` needs its reason on the same line. Pint decides formatting. Every source file declares strict types.
- **Dependencies:** the only runtime requirements are PHP, `filament/filament` and `illuminate/support`. Anything else used in `src` must already ship with Filament or Laravel. Do not add a runtime package; dev tools stay within the Laravel, Pest and PHPStan ecosystems. Dependencies have a 1-day cooldown (`config.policy.cooldown`); never bypass it.
- **Filament only:** stock Filament components and documented APIs. No custom form fields, no custom CSS or JavaScript assets, no Tailwind utility classes in views (inline styles or `x-filament::*`), and nothing that reads Filament internals (protected properties, cached schemas, private views).
- **Configuration:** fluent methods on the plugin with a getter each, as Filament's plugin docs recommend. No config file.
- **Structure:** one responsibility per class, shared logic extracted once, no speculative extension points. Explicit names, never single letters or abbreviations.
- **Comments:** PHPDoc for types the signature cannot express (generics, array shapes). Otherwise a comment only for a constraint or a reason the code cannot show, in one line. Nothing that restates the code.
- **Host safety:** the host app is unknown. Every query on its models is bounded, nothing is preloaded "in full", and a failing mailable never breaks the page.
- **Security:** access is deny-by-default and tested for allowed and refused users; no exception detail, HTML or secret enters Livewire state or the browser; logs carry no form values. Keep `security/threat-model.json` current with every change that touches access, data or rendering.
- **Documentation:** a decision that a future change could undo gets one line under Decisions in the same change. The README describes only what a user installs, configures and sees.

## Releases

No pull requests, no changelog file: work is merged into `main`, and the GitHub releases page is the changelog.

1. `composer test` passes on `main`, and `main` is pushed.
2. Pick the version: major for a breaking change, minor for a feature, patch for a fix.
3. Write two or three lines for a user of the package: what changed, and what they must do when it is breaking. Take them from the commits since the last tag (`git log $(git describe --tags --abbrev=0)..HEAD --oneline`).
4. `gh release create v1.2.0 --title "v1.2.0" --notes "..."` creates the tag and the release; Packagist follows the tag. There is no version in `composer.json`.

Never tag, push or publish without the maintainer's explicit go-ahead.

CI is one workflow (`tests.yml`) with two jobs: the lowest supported versions (PHP 8.3, Laravel 12, `prefer-lowest`) and the newest (PHP 8.5, Laravel 13). Do not grow the matrix or add workflows without being asked. Dependabot runs weekly with a 1-day cooldown.

## Decisions

- `ModelLookup` is the only place that queries host models, and every query there stays bounded: key plus one label column, `RESULTS_LIMIT` rows, prefix `like` (never a leading wildcard). Selects open on the newest `PRELOADED_LIMIT` (10) records (`latest()`), by request; that query runs on every render of the form, so keep it ordered by primary key and never raise it to "all". The host database is unknown and may hold millions of rows.
- The label column is resolved lazily, inside a lookup. Do not inspect the schema while building the form: the form is rebuilt on every Livewire request.
- The rendered HTML never becomes a public Livewire property. The first render goes through view data, later ones through the `email-preview-rendered` browser event, and the frame is `wire:ignore`.
- The iframe keeps an empty `sandbox` attribute and `srcdoc`. Do not add `allow-scripts` or `allow-same-origin`.
- The list keeps its header row ("Email templates"): a layout column (`Stack`) would drop it, but Filament then routes row clicks through `mountAction()`, so `recordAction('selectMailable')` stops calling the Livewire method.
- One page, on purpose: the list on the left, the selected mailable's parameters and preview on the right. Nothing is rendered until a mailable is selected; do not render or preload the others.
- The `mailable` query parameter is a client-writable Livewire property (`#[Url]`, so it cannot be locked). It is only ever a key looked up in the discovered list, never a class name to instantiate.
- Every parameter, optional or not, gets a sample value from its type (`ParameterField::sample()`), by decision: no per-mailable defaults API, no config. A string is its own name as a Blade-looking placeholder (`{{ commenter_name }}`) so it reads as unfilled; an array is `lorem_ipsum` data (no spaces: it may land in a URL) shaped by `ArrayShapeSample` from the `@param` type (best effort; `[]` when the element type is undocumented or unknown, never a guess). Constructor defaults are deliberately not prefilled: they are mostly empty values, reached by clearing the field. Do not add one without being asked.
- Arrays and collections are edited as JSON in Filament's `CodeEditor`, by decision: tags or key/value inputs cannot express an array of objects. Their only hint is the constructor's `@param` type, shown as is; it feeds the sample value only, do not parse it into a form. Filament fixes the editor's minimum height (192px), so editors go last, two per row, never full width (`PARAMETER_GRID_COLUMNS`).
- Other fields carry no type hint and the parameters section is collapsible (state persisted): the preview is the point of the page, keep the form small.
- A mailable that throws never breaks the page: `buildPreview()` catches every `Throwable` and the frame shows a generic warning instead of the (stale) preview. The exception message, class and trace go to the log only, never to the browser. Keep it inline, not a notification, and keep the catch around the whole render.
- There is no render button: every parameter is `live` (debounced) and `updatedData()` renders again. Filament's `fillForm()` test helper does not fire that hook; tests end with a `set('data.…')`.
- Access is deny-by-default: without `authorize()` the page works in the local environment only. `authorize()` takes a bool, an ability name or a closure; there is no config file, by decision (Filament's plugin docs recommend fluent options on the plugin class).
- `MailableParameter` only describes a constructor parameter; `ParameterField` builds its field and sample, `ParameterCaster` turns form state into the argument. Keep them apart.
- The form's components are a closure (`->components(fn () => ...)`) so they follow the selected mailable; do not reach into Filament's `cachedSchemas`.
- Tests must not fake the `local` environment when they fill forms: Filament's form testing helpers do nothing outside `testing`. Use `allowPreviews()`.
- Run Composer and the test suite inside the companion app's container (`../laravel-page-builder-app`, mounted at `/var/www/filament-email-previews`).
- Threat model: `security/threat-model.json`.

## Quick Commands

- Full validation: `composer test`
- Formatting check: `composer lint:check`
- Static analysis: `composer analyse`
- Pest tests: `composer test:unit` (with the 100% coverage gate: `composer test:coverage`)
- Workbench build: `composer build`
- Workbench server: `composer serve`
