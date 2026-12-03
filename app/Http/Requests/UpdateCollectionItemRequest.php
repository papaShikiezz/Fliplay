<?php

namespace App\Http\Requests;

use App\Enums\WatchStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateCollectionItemRequest extends FormRequest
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
        return [
            'status' => ['sometimes', 'required', Rule::enum(WatchStatus::class)],
            'progress' => ['sometimes', 'required', 'integer', 'min:0', 'max:2000'],
            'rating' => ['sometimes', 'nullable', 'integer', 'between:1,10'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.enum' => 'Status tontonan tidak valid.',
            'progress.integer' => 'Progres harus berupa angka.',
            'progress.min' => 'Progres tidak boleh negatif.',
            'progress.max' => 'Progres maksimal 2000 episode.',
            'rating.between' => 'Rating harus berada di antara 1 dan 10.',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->hasAny(['status', 'progress', 'rating'])) {
                    $validator->errors()->add(
                        'status',
                        'Minimal satu field (status, progress, rating) harus diisi.'
                    );

                    return;
                }

                if ($validator->errors()->isNotEmpty() || ! $this->filled('progress')) {
                    return;
                }

                $media = $this->route('media');

                if ($media !== null && $this->integer('progress') > $media->episodes) {
                    $validator->errors()->add(
                        'progress',
                        'Progres tidak boleh melebihi jumlah episode media ('.$media->episodes.').'
                    );
                }
            },
        ];
    }
}
