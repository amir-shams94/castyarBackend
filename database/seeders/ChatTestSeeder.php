<?php

namespace Database\Seeders;

use App\Models\ChatMessage;
use App\Models\Conversation;
use App\Models\ConversationUser;
use App\Models\User;
use Illuminate\Database\Seeder;

class ChatTestSeeder extends Seeder
{
    /**
     * برای کاربر با user_id = 1 چند مکالمه و پیام تستی ایجاد می‌کند.
     */
    public function run(): void
    {
        $userId = 1;
        $user = User::find($userId);
        if (! $user) {
            $this->command->warn('کاربر با id=1 یافت نشد. از اولین کاربر استفاده می‌شود.');
            $user = User::orderBy('id')->first();
        }
        if (! $user) {
            $this->command->error('هیچ کاربری در دیتابیس نیست. ابتدا UserSeeder را اجرا کنید.');
            return;
        }

        $otherUsers = User::where('id', '!=', $user->id)->orderBy('id')->limit(4)->get();
        if ($otherUsers->isEmpty()) {
            $this->command->error('حداقل یک کاربر دیگر برای ایجاد مکالمه لازم است.');
            return;
        }

        $samples = [
            [
                ['سلام، پروژه جدید دارید؟', 'بله دارم، چه نقشی مدنظرته؟', 'نقش بازیگری. رزومه فرستادم.'],
                ['سلام', 'سلام، چطورید؟', 'خوبم ممنون.'],
            ],
            [
                ['وقت بخیر', 'وقت شما هم بخیر.', 'میخواستم درباره همکاری صحبت کنیم.'],
            ],
            [
                ['هی', 'درود', 'آخرین کارتون رو دیدم، عالی بود.', 'ممنون!'],
            ],
            [
                ['پیام تست برای مکالمه چهارم'],
            ],
        ];

        foreach ($otherUsers as $index => $other) {
            $p1 = min($user->id, $other->id);
            $p2 = max($user->id, $other->id);

            $conversation = Conversation::firstOrCreate(
                ['participant_1_id' => $p1, 'participant_2_id' => $p2],
                ['participant_1_id' => $p1, 'participant_2_id' => $p2]
            );

            ConversationUser::firstOrCreate(
                ['conversation_id' => $conversation->id, 'user_id' => $p1],
                ['conversation_id' => $conversation->id, 'user_id' => $p1]
            );
            ConversationUser::firstOrCreate(
                ['conversation_id' => $conversation->id, 'user_id' => $p2],
                ['conversation_id' => $conversation->id, 'user_id' => $p2]
            );

            $threads = $samples[$index % count($samples)];
            $createdAt = now()->subHours(rand(2, 48));
            foreach ($threads as $lines) {
                if (is_string($lines)) {
                    $lines = [$lines];
                }
                foreach ($lines as $j => $body) {
                    $isFromUser1 = ($j % 2 === 0);
                    $senderId = $isFromUser1 ? $user->id : $other->id;
                    $createdAt = $createdAt->addMinutes(rand(1, 15));
                    ChatMessage::create([
                        'conversation_id' => $conversation->id,
                        'user_id' => $senderId,
                        'type' => ChatMessage::TYPE_TEXT,
                        'body' => $body,
                        'created_at' => $createdAt,
                    ]);
                }
            }

            $this->command->info("مکالمه بین {$user->name} و {$other->name} (id={$conversation->id}) با پیام‌های تستی ایجاد شد.");
        }

        $this->command->info('تمام. برای دیدن چت، کاربر باید پروفایلی با نوعی که can_use_chat=true دارد داشته باشد.');
    }
}
