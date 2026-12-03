<?php

namespace App\Http\Requests;

use App\Enums\MediaType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateMediaRequest extends FormRequest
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
            'title' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('media', 'title')->ignore($this->route('media')),
            ],
            'type' => ['sometimes', 'required', Rule::enum(MediaType::class)],
            'genres' => ['sometimes', 'required', 'array', 'min:1'],
            'genres.*' => ['required', 'string', 'max:50', 'distinct'],
            'score' => ['sometimes', 'required', 'numeric', 'between:0,10'],
            'release_year' => ['sometimes', 'required', 'integer', 'between:1900,'.$this->maxReleaseYear()],
            'synopsis' => ['sometimes', 'required', 'string', 'max:2000'],
            'episodes' => ['sometimes', 'required', 'integer', 'between:1,2000'],
            'episode_duration' => ['sometimes', 'nullable', 'integer', 'between:1,300'],
            'duration_minutes' => ['sometimes', 'nullable', 'integer', 'between:1,600'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul media wajib diisi.',
            'title.unique' => 'Judul media sudah digunakan.',
            'title.max' => 'Judul media maksimal 255 karakter.',
            'type.enum' => 'Tipe media harus movie atau anime.',
            'genres.required' => 'Minimal satu genre wajib diisi.',
            'genres.array' => 'Genre harus berupa daftar.',
            'genres.*.required' => 'Genre tidak boleh kosong.',
            'score.numeric' => 'Skor media harus berupa angka.',
            'score.between' => 'Skor media harus berada di antara 0 dan 10.',
            'release_year.between' => 'Tahun rilis harus berada di antara 1900 dan '.$this->maxReleaseYear().'.',
            'episodes.required' => 'Jumlah episode wajib diisi.',
            'episode_duration.between' => 'Durasi episode harus berada di antara 1 dan 300 menit.',
            'duration_minutes.between' => 'Durasi film harus berada di antara 1 dan 600 menit.',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $media = $this->route('media');
                $type = $this->input('type', $media?->type?->value);

                if ($type === MediaType::Movie->value
                    && ! $this->filled('duration_minutes')
                    && $media?->duration_minutes === null) {
                    $validator->errors()->add('duration_minutes', 'Durasi film wajib diisi untuk movie.');
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('title') && is_string($this->input('title'))) {
            $this->merge(['title' => trim($this->input('title'))]);
        }

        if ($this->has('genres') && is_array($this->input('genres'))) {
            $genres = array_map(
                fn ($genre) => is_string($genre) ? trim($genre) : $genre,
                $this->input('genres')
            );

            $this->merge([
                'genres' => array_values(array_filter($genres, fn ($genre) => $genre !== '')),
            ]);
        }
    }

    protected function maxReleaseYear(): int
    {
        return (int) date('Y') + 5;
    }
}
