<?php

declare(strict_types=1);

namespace Clesson\Silverstripe\Autocomplete\Forms;

use Clesson\Silverstripe\Autocomplete\Helpers\SuggestionHelper;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Forms\Form;
use SilverStripe\Forms\TextField;
use SilverStripe\Security\Security;
use SilverStripe\View\Requirements;

/**
 * Text field with async autocomplete suggestions.
 *
 * Suggestions can be provided by either:
 * - a DataObject class + property, or
 * - a callable that receives the user query string.
 *
 * The browser only sends the query. The source stays on the server, because the
 * search is an action of this field and runs through the form it belongs to.
 *
 * @package Clesson\Silverstripe\Autocomplete
 * @subpackage Forms
 */
class AutocompleteField extends TextField
{
    /**
     * @config
     */
    private static array $allowed_actions = [
        'search',
    ];

    /** @var string|null DataObject class name used as source. */
    private ?string $sourceClass = null;

    /** @var string|null Property name used for suggestion values. */
    private ?string $sourceProperty = null;

    /** @var mixed Callable used as source. */
    private mixed $sourceCallback = null;

    /** @var int Maximum number of suggestions to return. */
    private int $limit = 10;

    /** @var int Minimum number of characters before request. */
    private int $minChars = 2;

    /**
     * Configures model-based suggestions.
     *
     * @param string $class DataObject class name
     * @param string $property Property that yields suggestion strings
     * @return static
     */
    public function setSourceModel(string $class, string $property): static
    {
        $this->sourceClass = $class;
        $this->sourceProperty = $property;
        $this->sourceCallback = null;

        return $this;
    }

    /**
     * Configures callback-based suggestions.
     *
     * @param callable|string|array<int|string, mixed> $callback Receives the query and returns an array of strings
     * @return static
     */
    public function setSourceCallback(mixed $callback): static
    {
        $this->sourceCallback = $callback;
        $this->sourceClass = null;
        $this->sourceProperty = null;

        return $this;
    }

    /**
     * Sets suggestion result limit.
     *
     * @param int $limit
     * @return static
     */
    public function setLimit(int $limit): static
    {
        $this->limit = max(1, $limit);

        return $this;
    }

    /**
     * Sets minimum input length before search requests.
     *
     * @param int $minChars
     * @return static
     */
    public function setMinChars(int $minChars): static
    {
        $this->minChars = max(1, $minChars);

        return $this;
    }

    /**
     * Returns this field type identifier.
     *
     * @return string
     */
    public function Type(): string
    {
        return 'autocomplete';
    }

    /**
     * Returns the attributes of the text input.
     *
     * @return array<string, mixed>
     */
    public function getAttributes(): array
    {
        $attributes = parent::getAttributes();
        $attributes['class'] = trim('text ss-autocomplete-field__input ' . ($attributes['class'] ?? ''));
        $attributes['autocomplete'] = 'off';
        $attributes['placeholder'] ??= _t(__CLASS__ . '.PLACEHOLDER', 'Start typing...');

        return $attributes;
    }

    /**
     * Loads required frontend assets for this field.
     *
     * @param array $properties
     * @return mixed
     */
    public function Field($properties = []): mixed
    {
        Requirements::javascript('clesson-de/silverstripe-autocomplete:client/dist/autocomplete.js');
        Requirements::css('clesson-de/silverstripe-autocomplete:client/dist/autocomplete.css');

        return parent::Field($properties);
    }

    /**
     * Returns matching suggestions as JSON.
     *
     * @param HTTPRequest $request
     * @return HTTPResponse
     */
    public function search(HTTPRequest $request): HTTPResponse
    {
        if (!Security::getCurrentUser()) {
            $this->httpError(403, _t(__CLASS__ . '.NOT_LOGGED_IN', 'You must be logged in.'));
        }

        $query = trim((string) $request->getVar('q'));
        $results = mb_strlen($query) < $this->minChars ? [] : $this->getSuggestions($query);

        return HTTPResponse::create((string) json_encode(['results' => $results], JSON_UNESCAPED_UNICODE))
            ->addHeader('Content-Type', 'application/json')
            ->addHeader('Cache-Control', 'no-store');
    }

    /**
     * Returns the suggestions for a query from the configured source.
     *
     * @param string $query
     * @return array<int, string>
     */
    public function getSuggestions(string $query): array
    {
        if (is_callable($this->sourceCallback)) {
            $result = call_user_func($this->sourceCallback, $query);

            return SuggestionHelper::normalize(is_array($result) ? $result : [], $this->limit);
        }

        return SuggestionHelper::search_model(
            (string) $this->sourceClass,
            (string) $this->sourceProperty,
            $query,
            $this->limit
        );
    }

    /**
     * Returns the search endpoint URL, or an empty string if the field is not part of a form.
     *
     * @return string
     */
    public function getEndpointURL(): string
    {
        return $this->form instanceof Form ? (string) $this->Link('search') : '';
    }

    /**
     * Returns configured suggestion limit.
     *
     * @return int
     */
    public function getLimit(): int
    {
        return $this->limit;
    }

    /**
     * Returns configured minimum character count.
     *
     * @return int
     */
    public function getMinChars(): int
    {
        return $this->minChars;
    }
}
