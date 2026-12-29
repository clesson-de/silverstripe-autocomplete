# silverstripe-autocomplete

A Silverstripe module providing `AutocompleteField`, a form field with async autocomplete suggestions.

## Features

- Suggestion source via **DataObject class + property**
- Suggestion source via **callback callable**
- Each value is suggested only once; for database fields, values that start with the query come first
- Lightweight vanilla JS dropdown UI

## Requirements

- PHP requirement: `^8.1`
- SilverStripe 6: `silverstripe/framework ^6` and `silverstripe/admin ^3`

These are the constraints declared by this module; dependencies may impose
additional requirements, e.g. the installed Silverstripe version may need a newer
PHP version.

## Installation

```bash
composer require clesson-de/silverstripe-autocomplete
composer vendor-expose
```

Flush the cache afterwards, also after an update, e.g. with `vendor/bin/sake flush`
or by opening the site with `?flush=1`.

### Upgrading from 1.1 or older

Forms that use `setSourceModel()`, `setSourceCallback()`, `setLimit()` and
`setMinChars()` need no changes. Check custom code for the following:

- The endpoint `/autocomplete-api/search` and `AutocompleteController` were
  removed. They let every logged-in user read any field of any model, so please
  update soon.
- `getSourceType()`, `getSourceClass()`, `getSourceProperty()` and
  `getCallbackKey()` were removed from `AutocompleteField`. Custom versions of the
  template `AutocompleteField.ss` have to be adapted.
- The field ID and extra CSS classes are now on the `<input>` instead of the
  surrounding `<div>`.

## Usage

```php
use Clesson\Silverstripe\Autocomplete\Forms\AutocompleteField;

// 1) Model + property source
$cityField = AutocompleteField::create('City', 'City')
    ->setSourceModel(\App\Models\Place::class, 'City')
    ->setLimit(8)
    ->setMinChars(2);

// 2) Callback source
$streetField = AutocompleteField::create('Street', 'Street')
    ->setSourceCallback([\App\Services\AddressService::class, 'searchStreetNames'])
    ->setLimit(10);

$fields->addFieldsToTab('Root.Main', [$cityField, $streetField]);
```

### Configuration

Configure each field with `setSourceModel()` for a DataObject class and property
or `setSourceCallback()` for a callback. Selecting either source replaces the
other. `setLimit()` sets the maximum number of suggestions (default: 10), and
`setMinChars()` sets the minimum input length before a request (default: 2).
Both values have a minimum of 1.

`AutocompleteField` extends `TextField`, so `setAttribute()`, `setMaxLength()`,
`setDisabled()` and similar methods work as usual.

A database field is searched with a single query. A computed property (a getter)
works as well, but all records have to be read one by one. Use a callback for
large tables.

### Callback contract

Your callback receives the entered query string and must return an array of strings.
Every PHP callable is supported, including closures.

```php
public static function searchStreetNames(string $query): array
{
    if ($query === '') {
        return [];
    }

    return [
        'Main Street',
        'Market Street',
    ];
}
```

## How the search works

The search is an action of the field (`.../field/<Name>/search?q=...`) and runs
through the form that contains it. The browser only sends the query; the source
is configured on the server and cannot be changed by a request. Users have to be
logged in.

- The field must belong to a form with a controller, otherwise it behaves like a
  plain text field.
- In React based forms, such as inline editable Elemental blocks, the field is
  shown as a plain text field without suggestions.

## License

BSD-3-Clause
