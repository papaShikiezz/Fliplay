<?php

namespace App\Http\Requests;

use App\Enums\WatchStatus;
use App\Models\Media;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCollectionItemRequest extends FormRequest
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
            'media_id' => [
                'required',
                'integer',
                'exists:media,id',
                Rule::unique('collection_items', 'media_id')->where(
                    fn ($query) => $query->where('user_id', $this->route('user')->id)
                ),
            ],
            'status' => ['sometimes', 'required', Rule::enum(WatchStatus::class)],
            'progress' => ['sometimes', 'integer', 'min:0', 'max:2000'],
            'rating' => ['sometimes', 'nullable', 'integer', 'between:1,10'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'media_id.required' => 'Media wajib dipilih.',
            'media_id.exists' => 'Media tidak ditemukan.',
            'media_id.unique' => 'Media ini sudah ada di koleksi pengguna.',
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
                if ($validator->errors()->isNotEmpty() || ! $this->filled('progress')) {
                    return;
                }

                $media = Media::find($this->integer('media_id'));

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
