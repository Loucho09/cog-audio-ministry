<?php

namespace App\Http\Requests;

use App\Models\Event;
use App\Services\RosterExport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Schedule preview and download: ids[] (1..60 events), look (classic | ministry), format (csv | pdf, download only). */
class RosterExportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('viewAny', Event::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:'.RosterExport::MAX_EVENTS],
            'ids.*' => ['required', 'integer', 'min:1'],
            'look' => ['nullable', 'string', Rule::in(RosterExport::LOOKS)],
            'format' => [$this->routeIs('roster.export.download') ? 'required' : 'nullable', 'string', Rule::in(RosterExport::FORMATS)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'ids.required' => __('roster.export.pick'),
            'ids.array' => __('roster.export.ids'),
            'ids.min' => __('roster.export.pick'),
            'ids.max' => __('roster.export.too_many', ['max' => RosterExport::MAX_EVENTS]),
            'ids.*.required' => __('roster.export.ids'),
            'ids.*.integer' => __('roster.export.ids'),
            'ids.*.min' => __('roster.export.ids'),
            'look.*' => __('roster.export.look'),
            'format.*' => __('roster.export.format'),
        ];
    }

    /** @return list<int> */
    public function eventIds(): array
    {
        return array_values(array_map('intval', (array) $this->input('ids', [])));
    }

    public function look(): string
    {
        return $this->string('look', 'classic')->toString() ?: 'classic';
    }

    public function fileFormat(): string
    {
        return $this->string('format', 'csv')->toString();
    }
}
