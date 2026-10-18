<?php
declare(strict_types=1);

namespace BootstrapUI\Test\TestCase\View\Helper;

use BootstrapUI\View\Helper\FormHelper;
use Cake\TestSuite\TestCase;
use Cake\View\View;
use DOMDocument;
use DOMXPath;
use PHPUnit\Framework\Attributes\DataProvider;

class FormErrorClassTest extends TestCase
{
    /**
     * @return array
     */
    public static function invalidControls(): array
    {
        return [
            'text' => [['type' => 'text'], null],
            'select' => [['type' => 'select', 'options' => ['one' => 'One']], null],
            'input group' => [['type' => 'text', 'prepend' => '@'], null],
            'custom text class' => [['type' => 'text'], 'validation-error'],
            'custom group class' => [['type' => 'text', 'prepend' => '@'], 'validation-error'],
            'custom file class' => [['type' => 'file', 'custom' => true], 'validation-error'],
        ];
    }

    /**
     * @param array $options Control options.
     * @param string|null $errorClass Template error class override.
     * @return void
     */
    #[DataProvider('invalidControls')]
    public function testInvalidControlsUseTemplateErrorClass(array $options, ?string $errorClass): void
    {
        $config = $errorClass === null ? [] : ['templates' => ['errorClass' => $errorClass]];
        $form = new FormHelper(new View(), $config);
        $form->create([
            'schema' => ['value' => ['type' => 'string']],
            'errors' => ['value' => ['Invalid value.']],
        ]);
        $html = $form->control('value', $options);
        $this->assertNull($form->getConfig('errorClass'));
        $document = new DOMDocument();
        $document->loadHTML($html);
        $xpath = new DOMXPath($document);
        $class = $errorClass ?? 'is-invalid';
        $controls = $xpath->query(
            '//*[self::input or self::select][contains(concat(" ", normalize-space(@class), " "), " '
            . $class . ' ")]',
        );
        $this->assertSame(1, $controls->length);
        $this->assertStringContainsString('Invalid value.', $html);
        if (!empty($options['prepend'])) {
            $this->assertStringContainsString('class="input-group ' . $class . '"', $html);
        }
    }
}
