<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Order;

use SilverStripe\Core\Convert;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\List\SS_List;
use SilverStripe\Model\ModelData;
use SilverStripe\ORM\FieldType\DBField;
use SilverStripe\ORM\FieldType\DBHTMLText;

/**
 * One row of an order's details, as data without markup, so the page shows it in its own look and the email as HTML and
 * as plain text:
 *
 *  - `Name`: to find it again (`$rows->find('Name', 'gift')`)
 *  - `Label`: "Gift"
 *  - `Lines`: lines of plain text, or a list of objects with a `Text`
 *  - `Link` and `LinkTitle`, when there is something to open
 *  - `Sort`: its place. Without one a row stays where it was put in the list
 *
 * `Value` is the same as HTML. A row that only has a `Value` works too: the email makes lines of it. Setting one of
 * `Lines` and `Value` replaces the other.
 */
class OrderRow extends ArrayData
{
    /**
     * @param array<int, string> $lines
     */
    public static function make(string $name, string $label, int $sort, array $lines): self
    {
        return self::create(['Name' => $name, 'Label' => $label, 'Sort' => $sort, 'Lines' => $lines]);
    }

    /**
     * The rows in their order, each as an OrderRow whatever an extension put in the list.
     *
     * @param SS_List<mixed> $rows
     * @return ArrayList<OrderRow>
     */
    public static function sorted(SS_List $rows): ArrayList
    {
        $sorted = [];
        $sort = 0;
        foreach ($rows as $row) {
            if (!$row instanceof self) {
                $row = self::create($row instanceof ArrayData ? $row->toMap() : (array) $row);
            }
            $sort = (int) ($row->getField('Sort') ?? $sort);
            $sorted[] = [$sort, $row];
        }
        // Keeps the order of rows with the same number.
        usort($sorted, static fn (array $a, array $b): int => $a[0] <=> $b[0]);

        return ArrayList::create(array_column($sorted, 1));
    }

    public function getField(string $fieldName): mixed
    {
        if ($fieldName === 'Value' && !isset($this->array['Value'])) {
            return $this->html();
        }

        return isset($this->array[$fieldName]) ? parent::getField($fieldName) : null;
    }

    public function setField(string $fieldName, mixed $value): static
    {
        if ($fieldName === 'Lines') {
            unset($this->array['Value']);
        } elseif ($fieldName === 'Value') {
            unset($this->array['Lines']);
        }

        return parent::setField($fieldName, $value);
    }

    public function hasField(string $fieldName): bool
    {
        return $fieldName === 'Value' || parent::hasField($fieldName);
    }

    /**
     * Plain text of what an extension gives: text, HTML, or an object with a Text.
     */
    public static function text(mixed $value): string
    {
        return match (true) {
            $value instanceof DBHTMLText => $value->Plain(),
            $value instanceof DBField => (string) $value->getValue(),
            $value instanceof ModelData => self::text($value->Text),
            default => (string) $value,
        };
    }

    /**
     * Whether there is anything to show beside the label.
     */
    public function isFilled(): bool
    {
        return $this->textLines() !== [] || (string) $this->getField('Link') !== '';
    }

    /**
     * Plain text. A customer's own text can have more than one line.
     *
     * @return list<string>
     */
    public function textLines(): array
    {
        $lines = [];
        foreach ($this->array['Lines'] ?? [$this->array['Value'] ?? ''] as $line) {
            $lines[] = self::text($line);
        }

        return array_values(array_filter($lines, static fn (string $line): bool => trim($line) !== ''));
    }

    /**
     * For the page.
     */
    private function html(): DBHTMLText
    {
        $html = OrderDetails::singleton()->html($this->textLines());
        $link = (string) $this->getField('Link');
        if ($link !== '') {
            $html->setValue(implode('<br>', array_filter([
                (string) $html->getValue(),
                sprintf(
                    '<a class="silvershop-ui-link" href="%s">%s</a>',
                    Convert::raw2att($link),
                    Convert::raw2xml((string) ($this->getField('LinkTitle') ?: $link))
                ),
            ])));
        }

        return $html;
    }
}
