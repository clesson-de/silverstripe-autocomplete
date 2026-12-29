<?php

declare(strict_types=1);

namespace Clesson\Silverstripe\Autocomplete\Tests;

use Clesson\Silverstripe\Autocomplete\Forms\AutocompleteField;
use Clesson\Silverstripe\Autocomplete\Tests\Fixtures\Place;
use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse_Exception;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;

/**
 * Tests the suggestions and the markup of the AutocompleteField.
 *
 * @package Clesson\Silverstripe\Autocomplete
 * @subpackage Tests
 */
class AutocompleteFieldTest extends SapphireTest
{
    protected $usesDatabase = true;

    protected static $extra_dataobjects = [
        Place::class,
    ];

    /**
     * Many records with the same value must not hide the other values.
     */
    public function testDuplicatesDoNotUseUpTheLimit(): void
    {
        $this->createPlaces([...array_fill(0, 15, 'Stuttgart'), 'Straubing', 'Stutensee']);

        $this->assertSame(['Straubing', 'Stutensee', 'Stuttgart'], $this->createField('City')->getSuggestions('St'));
    }

    /**
     * Values that start with the query come before values that only contain it.
     */
    public function testValuesStartingWithTheQueryComeFirst(): void
    {
        $this->createPlaces(['Altstadt', 'Neustadt', 'Stade']);

        $this->assertSame(['Stade', 'Altstadt'], $this->createField('City')->setLimit(2)->getSuggestions('sta'));
    }

    /**
     * Computed properties are searched in all records, umlauts regardless of their case.
     */
    public function testComputedPropertySearchesAllRecords(): void
    {
        $this->createPlaces([...array_fill(0, 205, 'Stuttgart'), 'Übach']);

        $this->assertSame(['Ort Übach'], $this->createField('Label')->getSuggestions('üb'));
    }

    /**
     * Callbacks can be any callable, also a closure.
     */
    public function testCallbackSource(): void
    {
        $field = AutocompleteField::create('City')
            ->setSourceCallback(static fn (string $query): array => [$query . '1', '', $query . '1', $query . '2']);

        $this->assertSame(['ab1', 'ab2'], $field->getSuggestions('ab'));
    }

    /**
     * A field without a valid source has no suggestions.
     */
    public function testInvalidSourceReturnsNothing(): void
    {
        $this->assertSame([], AutocompleteField::create('City')->getSuggestions('St'));
        $this->assertSame([], AutocompleteField::create('City')->setSourceModel('Missing', 'City')->getSuggestions('St'));
    }

    /**
     * The request cannot choose the source or the limit.
     */
    public function testSearchIgnoresSourceFromTheRequest(): void
    {
        $this->logInWithPermission('ADMIN');
        $this->createPlaces(['Stade']);
        $request = new HTTPRequest('GET', 'search', [
            'q' => 'a',
            'sourceType' => 'model',
            'sourceClass' => 'SilverStripe\Security\Member',
            'sourceProperty' => 'Email',
        ]);

        $response = $this->createField('City')->setMinChars(1)->search($request);

        $this->assertSame('{"results":["Stade"]}', $response->getBody());
    }

    /**
     * Visitors who are not logged in get no suggestions.
     */
    public function testSearchRequiresLogin(): void
    {
        $this->logOut();
        $this->expectException(HTTPResponse_Exception::class);

        $this->createField('City')->search(new HTTPRequest('GET', 'search', ['q' => 'St']));
    }

    /**
     * The input has the ID of the field, and attributes set on the field reach it.
     */
    public function testInputReceivesAttributes(): void
    {
        $field = $this->createField('City')->setAttribute('placeholder', 'Ort')->setDisabled(true);
        Controller::config()->set('url_segment', 'test');
        Form::create(Controller::curr(), 'TestForm', FieldList::create($field), FieldList::create());
        $html = (string) $field->Field();

        $this->assertMatchesRegularExpression('/<input[^>]*id="' . $field->ID() . '"/', $html);
        $this->assertStringContainsString('placeholder="Ort"', $html);
        $this->assertStringContainsString('disabled="disabled"', $html);
        $this->assertStringContainsString('field/City/search', $html);
    }

    /**
     * Creates a field that suggests values of the test model.
     *
     * @param string $property
     * @return AutocompleteField
     */
    private function createField(string $property): AutocompleteField
    {
        return AutocompleteField::create('City')->setSourceModel(Place::class, $property);
    }

    /**
     * Creates one record per city.
     *
     * @param array<int, string> $cities
     * @return void
     */
    private function createPlaces(array $cities): void
    {
        foreach ($cities as $city) {
            Place::create(['City' => $city])->write();
        }
    }
}
