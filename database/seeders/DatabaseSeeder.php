<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Chapter;
use App\Models\Genre;
use App\Models\Story;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Tạo tài khoản mẫu
        $admin = User::updateOrCreate(
            ['email' => 'admin@webdoctruyen.com'],
            [
                'name' => 'Quản Trị Viên',
                'role' => 'admin',
                'password' => bcrypt('admin123456'),
            ]
        );

        $user = User::updateOrCreate(
            ['email' => 'docgia@webdoctruyen.com'],
            [
                'name' => 'Độc Giả Mẫu',
                'role' => 'user',
                'password' => bcrypt('12345678'),
            ]
        );

        // 2. Tạo Danh mục (Categories)
        $categoriesData = [
            ['name' => 'Tiên Hiệp', 'slug' => 'tien-hiep', 'description' => 'Tu chân luyện đạo, phi thăng tiên giới, nghịch thiên cải mệnh.'],
            ['name' => 'Kiếm Hiệp', 'slug' => 'kiem-hiep', 'description' => 'Ân oán giang hồ, kiếm pháp vô song, hành hiệp trượng nghĩa.'],
            ['name' => 'Huyền Huyễn', 'slug' => 'huyen-huyen', 'description' => 'Thế giới huyền diệu, ma pháp, đấu khí, dị giới phong vân.'],
            ['name' => 'Đô Thị', 'slug' => 'do-thi', 'description' => 'Thương trường, hào môn, dị năng, cuộc sống hiện đại.'],
            ['name' => 'Ngôn Tình', 'slug' => 'ngon-tinh', 'description' => 'Tình yêu đôi lứa, ngọt ngào, lãng mạn, sủng sắc.'],
        ];

        $categories = [];
        foreach ($categoriesData as $c) {
            $categories[$c['slug']] = Category::firstOrCreate(['slug' => $c['slug']], $c);
        }

        // 3. Tạo Thể loại (Genres)
        $genresData = [
            ['name' => 'Trọng Sinh', 'slug' => 'trong-sinh'],
            ['name' => 'Xuyên Không', 'slug' => 'xuyen-khong'],
            ['name' => 'Hệ Thống', 'slug' => 'he-thong'],
            ['name' => 'Tu Chân', 'slug' => 'tu-chan'],
            ['name' => 'Hài Hước', 'slug' => 'hai-huoc'],
            ['name' => 'Cổ Đại', 'slug' => 'co-dai'],
        ];

        $genres = [];
        foreach ($genresData as $g) {
            $genres[$g['slug']] = Genre::firstOrCreate(['slug' => $g['slug']], $g);
        }

        // 4. Tạo Truyện mẫu (Stories)
        $sampleStories = [
            [
                'title' => 'Phàm Nhân Tu Tiên',
                'slug' => 'pham-nhan-tu-tien',
                'author' => 'Vong Ngữ',
                'narrator' => 'MC Tiến Thành',
                'description' => 'Một thiếu niên bình thường xuất thân từ nông thôn, vô tình bước vào một giang hồ môn phái nhỏ, trở thành một đệ tử ký danh. Thân phận bình thường, tư chất lại cực kỳ bình thường, hắn làm sao từng bước đạp lên con đường tu tiên nguy hiểm trùng trùng, nghịch thiên đoạt mệnh?',
                'cover_image' => 'https://images.unsplash.com/photo-1518709268805-4e9042af9f23?w=600&auto=format&fit=crop&q=80',
                'format' => 'both',
                'status' => 'completed',
                'view_count' => 1258000,
                'rating_avg' => 4.95,
                'rating_count' => 1420,
                'is_featured' => true,
                'category_id' => $categories['tien-hiep']->id,
                'genre_slugs' => ['tu-chan', 'trong-sinh'],
            ],
            [
                'title' => 'Đấu Phá Thương Khung',
                'slug' => 'dau-pha-thuong-khung',
                'author' => 'Thiên Tàm Thổ Đậu',
                'narrator' => 'MC Đình Triều',
                'description' => 'Nơi đây là thế giới thuộc về Đấu Khí, không có ma pháp hoa lệ diễm lệ, chỉ có Đấu Khí đã phồn thịnh tới đỉnh cao! Tiêu Viêm từng là thiên tài chói sáng, đột nhiên trở thành phế vật bị toàn bộ tộc nhân khinh miệt...',
                'cover_image' => 'https://images.unsplash.com/photo-1534447677768-be436bb09401?w=600&auto=format&fit=crop&q=80',
                'format' => 'both',
                'status' => 'completed',
                'view_count' => 984000,
                'rating_avg' => 4.88,
                'rating_count' => 980,
                'is_featured' => true,
                'category_id' => $categories['huyen-huyen']->id,
                'genre_slugs' => ['xuyen-khong', 'tu-chan'],
            ],
            [
                'title' => 'Đại Phụng Đả Canh Nhân',
                'slug' => 'dai-phung-da-canh-nhan',
                'author' => 'Mại Báo Tiểu Lang Quân',
                'narrator' => 'MC Hà Thu',
                'description' => 'Hứa Thất An sau khi tỉnh dậy phát hiện mình đang ở trong một nhà lao thời cổ đại! Thế giới này có Nho, có Đạo, có Phật, có Yêu, có Thuật Sĩ... Hắn từ một bổ khoái tép riu, từng bước giải phá những đại án kinh thiên động địa.',
                'cover_image' => 'https://images.unsplash.com/photo-1509198397868-475647b2a1e5?w=600&auto=format&fit=crop&q=80',
                'format' => 'both',
                'status' => 'ongoing',
                'view_count' => 742000,
                'rating_avg' => 4.92,
                'rating_count' => 840,
                'is_featured' => true,
                'category_id' => $categories['kiem-hiep']->id,
                'genre_slugs' => ['xuyen-khong', 'hai-huoc', 'co-dai'],
            ],
            [
                'title' => 'Vạn Cổ Đệ Nhất Thần',
                'slug' => 'van-co-de-nhat-than',
                'author' => 'Phong Thanh Dương',
                'narrator' => 'MC Hải Yến',
                'description' => 'Lý Thiên Mệnh điều khiển mười đại Thái Cổ Hỗn Độn Cự Thú, hóa thân thành vạn cổ đệ nhất thần! Thống ngự chư thiên vạn giới, chân đạp vô biên luân hồi.',
                'cover_image' => 'https://images.unsplash.com/photo-1579783900882-c0d3dad7b119?w=600&auto=format&fit=crop&q=80',
                'format' => 'audio',
                'status' => 'ongoing',
                'view_count' => 432000,
                'rating_avg' => 4.75,
                'rating_count' => 310,
                'is_featured' => false,
                'category_id' => $categories['huyen-huyen']->id,
                'genre_slugs' => ['tu-chan', 'he-thong'],
            ],
            [
                'title' => 'Thần Y Trở Lại Đô Thị',
                'slug' => 'than-y-tro-lai-do-thi',
                'author' => 'Cửu Thiên Thần Hoàng',
                'narrator' => null,
                'description' => 'Tiên y đại năng trọng sinh trở lại thời điểm thời niên thiếu ở địa cầu. Nợ máu năm xưa, cừu nhân gia tộc, giai nhân khuê các... Hắn từng bước quét sạch mọi trở ngại!',
                'cover_image' => 'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?w=600&auto=format&fit=crop&q=80',
                'format' => 'text',
                'status' => 'ongoing',
                'view_count' => 521000,
                'rating_avg' => 4.65,
                'rating_count' => 290,
                'is_featured' => false,
                'category_id' => $categories['do-thi']->id,
                'genre_slugs' => ['trong-sinh', 'do-thi'],
            ],
        ];

        // Sample audio files (High quality, publicly accessible audio streams for testing)
        $sampleAudios = [
            'https://commondatastorage.googleapis.com/codeskulptor-demos/DDR_assets/Sevish_-__nbsp_.mp3',
            'https://commondatastorage.googleapis.com/codeskulptor-demos/DDR_assets/Kangaroo_MusiQue_-_The_Never-ending_Story.mp3',
            'https://commondatastorage.googleapis.com/codeskulptor-assets/Epoq-Lepidoptera.ogg',
        ];

        foreach ($sampleStories as $item) {
            $genreSlugs = $item['genre_slugs'];
            unset($item['genre_slugs']);

            $story = Story::firstOrCreate(['slug' => $item['slug']], $item);

            // Gắn thể loại
            $genreIds = [];
            foreach ($genreSlugs as $slug) {
                if (isset($genres[$slug])) {
                    $genreIds[] = $genres[$slug]->id;
                }
            }
            $story->genres()->sync($genreIds);

            // Tạo các chương mẫu (Chapters)
            for ($i = 1; $i <= 5; $i++) {
                $audioUrl = in_array($story->format, ['audio', 'both']) ? $sampleAudios[($i - 1) % count($sampleAudios)] : null;
                $duration = $audioUrl ? (180 + $i * 60) : 0;

                Chapter::firstOrCreate(
                    [
                        'story_id' => $story->id,
                        'chapter_number' => $i,
                    ],
                    [
                        'title' => "Chương $i: " . ($i === 1 ? 'Khởi đầu phong vân' : ($i === 2 ? 'Kỳ ngộ thần bí' : ($i === 3 ? 'Đột phá bình cảnh' : ($i === 4 ? 'Thử thách sinh tử' : 'Quyết chiến đỉnh cao')))),
                        'slug' => "chuong-$i",
                        'type' => $story->format === 'both' ? 'both' : ($story->format === 'audio' ? 'audio' : 'text'),
                        'text_content' => "<p>Trời đất mênh mông, vạn vật đều có linh tính. Trên vùng đất Thanh Châu hoang vu, gió đêm rít gào qua những ngọn núi điệp trùng.</p>
<p>Một bóng hình thiếu niên gầy guộc đang khoanh chân ngồi dưới gốc tùng cổ thụ ngàn năm. Mồ hôi thấm đẫm vạt áo thanh y rách rưới, nhưng đôi mắt hắn lại sáng rực như tinh tú giữa màn đêm tĩnh mịch.</p>
<p>\"Tu tiên... rốt cuộc là cầu trường sinh bất tử, hay là tìm kiếm bản tâm chân chính của chính mình?\"</p>
<p>Hắn khẽ siết chặt một chiếc bình ngọc nhỏ màu xanh lục trong lòng bàn tay. Chiếc bình thoạt nhìn bình dị không có gì nổi bật, nhưng khi ánh trăng rọi qua, bề mặt bình lại xuất hiện những đường vân phát sáng kỳ dị.</p>
<p>Đột nhiên, từ phía xa trong rừng sâu truyền đến một tiếng gầm gừ trầm thấp của yêu thú bậc ba. Lá cây xào xạc, sát khí vô hình bắt đầu lan tỏa khắp bốn phía...</p>
<p>Hắn hít sâu một hơi, vận chuyển một luồng chân khí yếu ớt nhưng kiên định trong đan điền, đứng dậy đón nhận số phận.</p>",
                        'audio_url' => $audioUrl,
                        'audio_duration' => $duration,
                        'view_count' => rand(1500, 30000),
                    ]
                );
            }
        }

        // 5. Nạp từ điển Hán - Việt mẫu (Glossary terms)
        $glossaryData = [
            ['term' => 'tu tiên', 'han_viet' => '修仙 (Xiūxiān)', 'meaning' => 'Tu dưỡng thân tâm, luyện khí trừ tà, phi thăng tiên giới, nghịch thiên đoạt mệnh.'],
            ['term' => 'đan điền', 'han_viet' => '丹田 (Dāntián)', 'meaning' => 'Vùng huyệt vị dưới rốn, nơi tụ khí, ngưng kết nội lực hoặc kết đan của người tu chân.'],
            ['term' => 'trúc cơ', 'han_viet' => '筑基 (Zhùjī)', 'meaning' => 'Cảnh giới đắp móng xây nền trong tu chân, bước chuyển giao từ phàm nhân thành tu sĩ.'],
            ['term' => 'kim đan', 'han_viet' => '金丹 (Jīndān)', 'meaning' => 'Cảnh giới ngưng kết viên đan hoàng kim bất hoại, thọ mệnh tăng vọt lên hàng trăm năm.'],
            ['term' => 'nghịch thiên', 'han_viet' => '逆天 (Nìtiān)', 'meaning' => 'Làm trái với ý trời, không chịu khuất phục số mệnh đã an bài.'],
        ];

        foreach ($glossaryData as $gt) {
            \Illuminate\Support\Facades\DB::table('glossary_terms')->updateOrInsert(
                ['term' => $gt['term']],
                array_merge($gt, ['created_at' => now(), 'updated_at' => now()])
            );
        }

        // 6. Nạp huy hiệu Gamification mẫu
        $badgesData = [
            ['name' => 'Tân Thủ Nhập Môn', 'slug' => 'tan-thu', 'icon' => 'sparkles', 'description' => 'Hoàn thành chương truyện đầu tiên', 'criteria_type' => 'reading_hours', 'criteria_value' => 1],
            ['name' => 'Chiến Thần Đọc Đêm', 'slug' => 'doc-dem', 'icon' => 'moon', 'description' => 'Duy trì chuỗi đọc 7 ngày liên tiếp', 'criteria_type' => 'streak', 'criteria_value' => 7],
            ['name' => 'Thính Giả Vàng', 'slug' => 'thinh-gia-vang', 'icon' => 'headphones', 'description' => 'Nghe truyện audio trên 10 giờ', 'criteria_type' => 'listening_hours', 'criteria_value' => 10],
        ];

        foreach ($badgesData as $b) {
            \Illuminate\Support\Facades\DB::table('badges')->updateOrInsert(
                ['slug' => $b['slug']],
                array_merge($b, ['created_at' => now(), 'updated_at' => now()])
            );
        }
    }
}
