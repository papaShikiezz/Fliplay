<?php

namespace App\Http\Requests;

use App\Enums\MediaType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMediaRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255', 'unique:media,title'],
            'type' => ['required', Rule::enum(MediaType::class)],
            'genres' => ['required', 'array', 'min:1'],
            'genres.*' => ['required', 'string', 'max:50', 'distinct'],
            'score' => ['required', 'numeric', 'between:0,10'],
            'release_year' => ['required', 'integer', 'between:1900,'.$this->maxReleaseYear()],
            'synopsis' => ['required', 'string', 'max:2000'],
            'episodes' => ['required_if:type,anime', 'integer', 'between:1,2000'],
            'episode_duration' => ['nullable', 'integer', 'between:1,300'],
            'duration_minutes' => ['required_if:type,movie', 'integer', 'between:1,600'],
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
            'type.required' => 'Tipe media wajib diisi.',
            'type.enum' => 'Tipe media harus movie atau anime.',
            'genres.required' => 'Minimal satu genre wajib diisi.',
            'genres.array' => 'Genre harus berupa daftar.',
            'genres.*.required' => 'Genre tidak boleh kosong.',
            'score.required' => 'Skor media wajib diisi.',
            'score.numeric' => 'Skor media harus berupa angka.',
            'score.between' => 'Skor media harus berada di antara 0 dan 10.',
            'release_year.required' => 'Tahun rilis wajib diisi.',
            'release_year.between' => 'Tahun rilis harus berada di antara 1900 dan '.$this->maxReleaseYear().'.',
            'synopsis.required' => 'Sinopsis wajib diisi.',
            'episodes.required_if' => 'Jumlah episode wajib diisi untuk anime.',
            'episode_duration.between' => 'Durasi episode harus berada di antara 1 dan 300 menit.',
            'duration_minutes.required_if' => 'Durasi film wajib diisi untuk movie.',
            'duration_minutes.between' => 'Durasi film harus berada di antara 1 dan 600 menit.',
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
