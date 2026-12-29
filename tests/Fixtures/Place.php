<?php

declare(strict_types=1);

namespace Clesson\Silverstripe\Autocomplete\Tests\Fixtures;

use SilverStripe\Dev\TestOnly;
use SilverStripe\ORM\DataObject;

/**
 * Test model with a database field and a computed property.
 *
 * @property string $City
 *
 * @package Clesson\Silverstripe\Autocomplete
 * @subpackage Tests
 */
class Place extends DataObject implements TestOnly
{
    private static string $table_name = 'Autocomplete_Test_Place';

    private static array $db = [
        'City' => 'Varchar(100)',
    ];

    /**
     * Returns a computed value.
     *
     * @return string
     */
    public function getLabel(): string
    {
        return 'Ort ' . $this->City;
    }
}
