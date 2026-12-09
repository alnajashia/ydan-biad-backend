<?php

namespace App\Features\Reports\Presentation\Http\Requests;

use App\Features\Reports\Domain\Enums\RevenueGroupBy;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Validator;

class RevenueReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $toRules = ['nullable', 'date'];

        if ($this->filled('from')) {
            $toRules[] = 'after_or_equal:from';
        }

        return [
            'group_by' => ['nullable', new Enum(RevenueGroupBy::class)],
            'from' => ['nullable', 'date'],
            'to' => $toRules,
        ];
    }

    /**
     * The series is zero-filled per period, so the span is capped to
     * keep a single response bounded (a year of days / a decade of
     * months at most).
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (! $this->filled('from') || ! $this->filled('to')) {
                return;
            }

            $from = CarbonImmutable::parse($this->input('from'));
            $to = CarbonImmutable::parse($this->input('to'));
            $groupBy = RevenueGroupBy::tryFrom((string) $this->input('group_by', RevenueGroupBy::Day->value));

            $tooWide = match ($groupBy) {
                RevenueGroupBy::Month => $from->diffInMonths($to) > 120,
                default => $from->diffInDays($to) > 366,
            };

            if ($tooWide) {
                $validator->errors()->add('to', 'The report range is too wide for the selected grouping.');
            }
        });
    }
}
