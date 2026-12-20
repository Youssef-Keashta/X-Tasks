<?php

namespace App\Http\Requests\Calendar;

use Illuminate\Foundation\Http\FormRequest;

/** Validate the inclusive My Week range from SRS and API > 5 My week. */
class CalendarRequest extends FormRequest
{
    /** Allow authenticated calendar requests. */
    public function authorize(): bool
    {
        return true;
    }

    /** Require ISO dates and prevent reversed ranges. */
    public function rules(): array
    {
        return [
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }
}
