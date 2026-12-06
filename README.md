# Filament Email Previews

See every email your Laravel app can send, from inside your Filament panel. Pick a mailable, tweak its parameters, and the preview updates as you type.

- Finds your mailables on its own: no registration, no preview classes to write.
- Builds a form from each mailable's constructor and fills it with sample values, so every email renders on the first click.
- Safe on large databases: model pickers load 10 records and search the rest.

## Requirements

PHP 8.3+, Laravel 12 or 13, Filament 5.

## Installation

```bash
composer require timezhero/filament-email-previews
```

Register the plugin in your panel provider:

```php
use TimeZHero\FilamentEmailPreviews\FilamentEmailPreviewsPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        ->plugin(FilamentEmailPreviewsPlugin::make());
}
```

That is all. An **Email previews** item appears in the panel navigation, listing every mailable in `app/Mail`.

## Who can see it

Out of the box the page only works in the `local` environment. To open it elsewhere, say who may use it:

```php
FilamentEmailPreviewsPlugin::make()
    ->authorize('viewEmailPreviews');
```

| Value | Who gets in |
|---|---|
| an ability name | panel users who have it: a Gate, or a permission from spatie/laravel-permission or Filament Shield |
| a closure returning a bool | whoever it allows |
| nothing (`->authorize()`) | every panel user |
| `false` | nobody |

Model pickers ignore policies, so anyone allowed here can preview an email with any record. Choose the rule accordingly.

## Using it

Click an email in the list. Its parameters appear on the right with the rendered email below; change a value and the preview follows.

Each constructor parameter becomes a field, already filled in:

| Parameter type | Field | Starts as |
|---|---|---|
| Eloquent model | searchable select | the newest record |
| enum | select | the first case |
| `string` | text | its own name, e.g. `{{ user_name }}` |
| `int`, `float` | number | `1`, `1.5` |
| `bool` | toggle | off |
| date | date-time picker | now |
| `array`, `Collection` | JSON editor | sample data matching the `@param` docblock, or `[]` |
| any other class | none, resolved by the container | |

- Optional parameters are filled too. Clear one to see the email with its default value.
- Document your arrays (`@param list<array{title: string, url: string}> $links`) and the editor shows that shape and starts with matching sample data.
- If an email cannot be rendered with the current values you get a warning in place of the preview; the reason is in your application log.

## Options

All optional, all on the plugin:

```php
FilamentEmailPreviewsPlugin::make()
    // Look somewhere other than app/Mail. Call once per directory.
    ->discoverMailables(in: app_path('Domain/Billing/Mail'), for: 'App\\Domain\\Billing\\Mail')
    // Add single mailables, e.g. from another package.
    ->mailables([\Vendor\Package\Mail\InvoiceMail::class])
    // The column shown and searched in a model picker. Defaults to the first of
    // name, title, email, label, subject, slug that the table has. Pick an indexed one.
    ->modelLabelColumn(\App\Models\Customer::class, 'company_name');
```

Notifications that send mail through `toMail()` are not listed, only mailable classes.

## Testing

```bash
composer test
```

## License

MIT. See [LICENSE.md](LICENSE.md).
