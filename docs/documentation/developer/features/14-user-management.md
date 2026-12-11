# ১৪. ব্যবহারকারী ব্যবস্থাপনা - Developer Reference

ব্যবহারকারী নির্দেশিকা: [../../user-guide/features/14-user-management.md](../../user-guide/features/14-user-management.md)

নিয়মের উৎস: CLAUDE.md নিয়ম ১ ও "Roles & Permissions"। লগইন ও প্যানেলে ঢোকার নিয়ম: [আর্কিটেকচার](../00-architecture.md)।

## সূচিপত্র

- [১৪.১ কোড ও টেস্ট](#১৪১-কোড-ও-টেস্ট)
- [১৪.২ Database টেবিল](#১৪২-database-টেবিল)
- [১৪.৩ Admin-এর হাতে যা আছে](#১৪৩-admin-এর-হাতে-যা-আছে)

---

## ১৪.১ কোড ও টেস্ট

| কী | কোথায় |
|---|---|
| Teacher / Staff / School-এর তালিকা | `Filament\Resources\Teachers\TeacherResource`, `Staffs\StaffResource`, `Schools\SchoolResource`; অভিন্ন ফর্ম, কলাম, ফিল্টার ও approve/suspend/permanent suspend/reactivate বাটন `Support\StaffLikeUserResourceSchema` (`statusActions()`) |
| অবস্থা | `App\Enums\UserStatus` (`pending`/`active`/`suspended`/`permanent_suspend`); প্যানেলে ঢোকা `User::canAccessPanel()`, প্রশ্ন যোগ `QuestionPolicy::create()` |
| Approve-এর অপেক্ষা | `Support\Pages\PendingApprovalPage`, middleware `EnsureAccountIsApproved`, `User::isAwaitingApproval()` |
| Reactivation | `App\Models\ReactivationRequest`, `Filament\Resources\ReactivationRequests\ReactivationRequestResource`, user-এর পেজ `Support\Pages\RequestReactivationPage`, নোটিস `Support\Widgets\SuspensionNoticeWidget` |
| Users রিপোর্ট | `Filament\Pages\UserReport`, হিসাব `App\Services\UserSubscriptionReport`, কার্ড `Filament\Widgets\UserReportStatsWidget` |
| প্রথম Super Admin | `Database\Seeders\SuperAdminSeeder` |

টেস্ট: `StaffPendingApprovalTest`, `TeacherSuspensionTest`, `ReactivationRequestTest`, `SchoolAccountTest`, `UserReportTest`, `AdminPanelAccessTest`, `GoogleAuthTest`।

## ১৪.২ Database টেবিল

### User

#### `users`

| কলাম | টীকা |
|---|---|
| `name`, `email` (unique) | |
| `password` (nullable) | শুধু Admin/Super Admin-এর; Google-only role-এ `null` |
| `google_id` (unique, nullable), `avatar` | শুধু Teacher/Staff/Student-এ; `avatar` = Google-এর ছবির লিংক, প্রতি Google লগইনে হালনাগাদ - প্যানেলের মেনু ও প্রোফাইলে দেখায় (`User::getFilamentAvatarUrl()`), না থাকলে নামের অক্ষর |
| `role` | `UserRole`; ডিফল্ট `student` |
| `status` | `UserStatus`; ডিফল্ট `active` |
| `phone`, `phone_verified_at` | প্রোফাইলে দেওয়া ফোন নম্বর |
| `referral_code` (unique, nullable) | নিজের কোড; প্রথমবার চাওয়ার সময় তৈরি হয় |
| `referred_by_id` → `users` | Teacher-কে যে refer করেছে (স্থায়ী); student-এর referrer `student_referrals`-এ |
| `academic_class_id` → `academic_classes` (nullable) | Student-এর শ্রেণি; self-practice ও কেনার শুরু এখান থেকে |
| `print_settings` (JSON, nullable) | Teacher/School-এর প্রশ্নপত্র প্রিন্টের সেটিং (কলাম, পেপার সাইজ, ফন্ট…); ফাঁকা = ডিফল্ট - তালিকা `App\Support\PrintSettings` → [03-exams.md](03-exams.md#প্রিন্টের-সেটিংস) |

Role-এর নাম `spatie/laravel-permission`-এর টেবিলেও (`roles`, `model_has_roles` ইত্যাদি) থাকে; `RoleSeeder` সেগুলো তৈরি করে।

#### `reactivation_requests`

Suspended Teacher/Staff-এর একাউন্ট ফেরত চাওয়ার আবেদন: `user_id`, `message`, `status` (`pending`/`approved`/`declined`), `admin_note`, `reviewed_by`, `reviewed_at`।

## ১৪.৩ Admin-এর হাতে যা আছে

- **Staff:** `StaffResource`-এ approve, suspend, permanent suspend, reactivate।
- **Teacher:** `TeacherResource`।
- **Reactivation-এর আবেদন:** suspended Teacher/Staff নিজের প্যানেলের "Request reactivation" পেজ থেকে আবেদন করে (একবারে একটা); Admin `ReactivationRequestResource`-এ approve বা decline করে। Approve করলেই শুধু user-এর status বদলায়।
