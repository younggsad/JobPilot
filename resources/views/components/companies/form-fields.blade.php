@props(['company' => null])

@php
    $value = static function (string $field) use ($company) {
        $input = old($field, $company?->{$field});

        return is_scalar($input) ? $input : null;
    };
@endphp

<flux:input name="name" :value="$value('name')" label="Company name" placeholder="e.g. Acme Inc." required />
<flux:input name="website" :value="$value('website')" label="Website" placeholder="https://example.com" />
<flux:textarea
    name="description"
    label="Description"
    placeholder="Additional information about the company..."
    rows="4"
>{{ $value('description') }}</flux:textarea>
