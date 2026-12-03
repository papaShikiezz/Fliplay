<?php

namespace Database\Seeders;

use App\Enums\MediaType;
use App\Enums\WatchStatus;
use App\Models\CollectionItem;
use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $catalog = [
            [
                'title' => 'Sousou no Frieren',
                'type' => MediaType::Anime->value,
                'genres' => ['Drama', 'Fantasy'],
                'score' => 9.3,
                'release_year' => 2023,
                'synopsis' => 'Penyihir elf Frieren menjalani perjalanan baru setelah petualangan panjang bersama para pahlawan berakhir.',
                'episodes' => 28,
                'episode_duration' => 24,
                'duration_minutes' => null,
            ],
            [
                'title' => 'Steins;Gate',
                'type' => MediaType::Anime->value,
                'genres' => ['Sci-Fi', 'Drama'],
                'score' => 9.1,
                'release_year' => 2011,
                'synopsis' => 'Sekelompok sahabat menemukan cara mengirim pesan ke masa lalu dan harus menghadapi akibatnya.',
                'episodes' => 24,
                'episode_duration' => 24,
                'duration_minutes' => null,
            ],
            [
                'title' => 'Kimetsu no Yaiba',
                'type' => MediaType::Anime->value,
                'genres' => ['Action', 'Supernatural'],
                'score' => 8.5,
                'release_year' => 2019,
                'synopsis' => 'Tanjiro bergabung dengan Korps Pembasmi Iblis untuk menyelamatkan adiknya.',
                'episodes' => 26,
                'episode_duration' => 24,
                'duration_minutes' => null,
            ],
            [
                'title' => 'Jujutsu Kaisen',
                'type' => MediaType::Anime->value,
                'genres' => ['Action', 'Fantasy'],
                'score' => 8.6,
                'release_year' => 2020,
                'synopsis' => 'Yuji Itadori memasuki dunia penyihir setelah menelan benda terkutuk.',
                'episodes' => 24,
                'episode_duration' => 24,
                'duration_minutes' => null,
            ],
            [
                'title' => 'Vinland Saga',
                'type' => MediaType::Anime->value,
                'genres' => ['Action', 'Drama'],
                'score' => 8.8,
                'release_year' => 2019,
                'synopsis' => 'Thorfinn tumbuh di tengah konflik Viking dan mencari makna hidup yang lebih damai.',
                'episodes' => 24,
                'episode_duration' => 24,
                'duration_minutes' => null,
            ],
            [
                'title' => 'Mob Psycho 100',
                'type' => MediaType::Anime->value,
                'genres' => ['Action', 'Comedy'],
                'score' => 8.5,
                'release_year' => 2016,
                'synopsis' => 'Seorang siswa dengan kekuatan psikis luar biasa berusaha menjalani hidup normal.',
                'episodes' => 12,
                'episode_duration' => 24,
                'duration_minutes' => null,
            ],
            [
                'title' => 'Suzume no Tojimari',
                'type' => MediaType::Movie->value,
                'genres' => ['Adventure', 'Fantasy', 'Drama'],
                'score' => 8.3,
                'release_year' => 2022,
                'synopsis' => 'Suzume berusaha menutup pintu-pintu misterius yang menghubungkan dunia manusia dan dunia lain.',
                'episodes' => 1,
                'episode_duration' => null,
                'duration_minutes' => 122,
            ],
            [
                'title' => 'Koe no Katachi',
                'type' => MediaType::Movie->value,
                'genres' => ['Drama', 'Romance'],
                'score' => 8.9,
                'release_year' => 2016,
                'synopsis' => 'Seorang remaja berusaha menebus kesalahannya kepada teman sekelas yang pernah ia hina.',
                'episodes' => 1,
                'episode_duration' => null,
                'duration_minutes' => 130,
            ],
        ];

        $media = [];

        foreach ($catalog as $data) {
            $media[$data['title']] = Media::updateOrCreate(
                ['title' => $data['title']],
                $data
            );
        }

        $raka = User::updateOrCreate(
            ['email' => 'raka@flipplay.test'],
            ['name' => 'Raka Pratama']
        );

        $salsabila = User::updateOrCreate(
            ['email' => 'salsabila@flipplay.test'],
            ['name' => 'Salsabila Putri']
        );

        $bagas = User::updateOrCreate(
            ['email' => 'bagas@flipplay.test'],
            ['name' => 'Bagas Nugraha']
        );

        $collections = [
            $raka->id => [
                ['title' => 'Sousou no Frieren', 'status' => WatchStatus::Watching, 'progress' => 12, 'rating' => 9],
                ['title' => 'Steins;Gate', 'status' => WatchStatus::Completed, 'progress' => 24, 'rating' => 10],
                ['title' => 'Vinland Saga', 'status' => WatchStatus::Planned, 'progress' => 0, 'rating' => null],
                ['title' => 'Suzume no Tojimari', 'status' => WatchStatus::Completed, 'progress' => 1, 'rating' => 9],
            ],
            $salsabila->id => [
                ['title' => 'Sousou no Frieren', 'status' => WatchStatus::Completed, 'progress' => 28, 'rating' => 10],
                ['title' => 'Koe no Katachi', 'status' => WatchStatus::Planned, 'progress' => 0, 'rating' => null],
            ],
            $bagas->id => [
                ['title' => 'Jujutsu Kaisen', 'status' => WatchStatus::Watching, 'progress' => 5, 'rating' => 8],
                ['title' => 'Suzume no Tojimari', 'status' => WatchStatus::Dropped, 'progress' => 0, 'rating' => 6],
            ],
        ];

        foreach ($collections as $userId => $entries) {
            $user = User::findOrFail($userId);

            foreach ($entries as $entry) {
                $item = CollectionItem::firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'media_id' => $media[$entry['title']]->id,
                    ],
                    [
                        'status' => WatchStatus::Planned,
                        'progress' => 0,
                        'rating' => null,
                    ]
                );

                $item->setRelation('media', $media[$entry['title']]);
                $item->updateProgress($entry['progress']);
                $item->markStatus($entry['status']);
                $item->setRating($entry['rating']);
                $item->save();
            }
        }
    }
}
