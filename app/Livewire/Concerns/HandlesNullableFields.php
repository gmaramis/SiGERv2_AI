<?php

namespace App\Livewire\Concerns;

use ReflectionNamedType;
use ReflectionProperty;

/**
 * Menjembatani kolom database yang boleh NULL dengan properti Livewire
 * bertipe string (non-nullable).
 *
 * - fill(): nilai NULL dari database diubah menjadi '' agar tidak memicu
 *   TypeError "Cannot assign null to property ... of type string".
 * - validate(): isian kosong ('') pada field dengan aturan "nullable"
 *   dikembalikan menjadi NULL sebelum disimpan, sehingga kolom tanggal/angka
 *   tidak diisi string kosong.
 */
trait HandlesNullableFields
{
    public function fill($values)
    {
        if (is_array($values)) {
            foreach ($values as $key => $value) {
                if ($value === null && $this->isNonNullableStringProperty($key)) {
                    $values[$key] = '';
                }
            }
        }

        return parent::fill($values);
    }

    public function validate($rules = null, $messages = [], $attributes = [])
    {
        $data = parent::validate($rules, $messages, $attributes);
        $ruleSet = $rules ?? $this->getRules();

        foreach ($data as $key => $value) {
            if ($value === '' && $this->ruleIsNullable($ruleSet[$key] ?? [])) {
                $data[$key] = null;
            }
        }

        return $data;
    }

    private function isNonNullableStringProperty(string $name): bool
    {
        if (! property_exists($this, $name)) {
            return false;
        }

        $type = (new ReflectionProperty($this, $name))->getType();

        return $type instanceof ReflectionNamedType
            && $type->getName() === 'string'
            && ! $type->allowsNull();
    }

    private function ruleIsNullable(mixed $rule): bool
    {
        $rules = is_string($rule) ? explode('|', $rule) : (array) $rule;

        return in_array('nullable', $rules, true);
    }
}
