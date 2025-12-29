<?php

namespace App\Services\View\Forms;

class Builder
{
    protected $fieldValues = [];

    /** @var Section[] */
    protected array $sections;

    public function __construct()
    {
        $this->sections = [];
    }

    public static function field(string $name): Field
    {
        return new Field($name);
    }

    public static function section(string $identifier): Section
    {
        return new Section($identifier);
    }

    /**
     * @param array|object $fieldValues
     */
    public function setFieldValues($fieldValues)
    {
        $this->fieldValues = $fieldValues;
        return $this;
    }

    public function addSection(Section $section)
    {
        $this->sections[$section->getIdentifier()] = $section;
        return $this;
    }

    public function toArray(): array
    {
        return [
            'sections' => array_map(
                function (Section $section) {
                    $section = $section->toArray();

                    foreach ($section['fields'] as $name => &$field)
                        if (null !== ($value = $this->fieldValues[$name] ?? null))
                            $field['value'] = $value;

                    return $section;
                },
                $this->sections
            ),
        ];
    }
}
