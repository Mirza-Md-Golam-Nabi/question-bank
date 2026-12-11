# ৭. Subscription ও পেমেন্ট - Developer Reference

ব্যবহারকারী নির্দেশিকা: [../../user-guide/features/07-subscription.md](../../user-guide/features/07-subscription.md)

নিয়মের উৎস: CLAUDE.md নিয়ম ৬ ও ৭। এখানকার প্রতিটা সংখ্যা (শতাংশ, দিন, বোনাস) Admin-এর সেটিং - [13-admin-settings.md](13-admin-settings.md)।

টাকার লজিক কখনো পেজ বা controller-এ থাকে না; সবই নিচের service ও model-এ।

## সূচিপত্র

- [৭.১ কোড ও টেস্ট](#৭১-কোড-ও-টেস্ট)
- [৭.২ Database টেবিল](#৭২-database-টেবিল)
- [৭.৩ Plan ও তার শর্ত](#৭৩-plan-ও-তার-শর্ত)
- [৭.৪ ডিভাইস সীমা](#৭৪-ডিভাইস-সীমা)
- [৭.৫ Subscription কেনা](#৭৫-subscription-কেনা)

---

## ৭.১ কোড ও টেস্ট

| কী | কোথায় |
|---|---|
| Plan, শর্ত, লিমিট | `app/Services/SubscriptionLimitService.php`, `PlanConditions.php`, `PlanGrant.php`, `app/Filament/Resources/SubscriptionPlans/SubscriptionPlanResource.php`, `<x-plan-usage>` |
| কেনা | `app/Services/SubscriptionPurchaseService.php`, `ManualPaymentDetails.php`, `app/Models/Payment.php`, `Subscription.php`, `SubscriptionPlan.php` |
| চালু subscription বদলানো | `app/Services/SubscriptionChangeService.php`, `app/Filament/Support/SubscriptionChangeActions.php`, `resources/views/filament/pages/partials/plan-change-summary.blade.php` |
| Referral | `app/Services/ReferralService.php`, `StudentReferralService.php`, `app/Models/ReferralReward.php`, `StudentReferral.php`, `app/Http/Controllers/ReferralLinkController.php` |
| কমিশন তোলা | `app/Services/WithdrawalService.php`, `app/Models/Withdrawal.php`, `app/Filament/Support/Pages/ReferralsAndCommissionPage.php`, `app/Filament/Resources/Withdrawals/` |
| Wallet | `app/Services/WalletService.php`, `app/Models/WalletTransaction.php` |
| OTP | `app/Services/OtpService.php`, `app/Services/Sms/` |
| Staff | `app/Models/StaffEarning.php`, `StaffPayout.php`, `StaffProfile.php`, `QuestionRate.php` |
| পেজ | `app/Filament/Support/Pages/MySubscriptionPage.php`, `MyProfilePage.php`, `ReferralsAndCommissionPage.php` |

টেস্ট: `SubscriptionLimitServiceTest`, `SubscriptionPlanConditionsTest`, `SubscriptionPurchaseServiceTest`, `SubscriptionPurchaseFlowTest`, `SubscriptionResourcesTest`, `SubscriptionChangeTest`, `ReferralTest`, `StudentReferralTest`, `TeacherCommissionTest`, `StaffReferralTest`, `ReferralReportTest`, `UserReportTest`, `WalletServiceTest`, `OtpServiceTest`, `StaffPayrollTest`, `StaffPayoutTest`, `StaffPayrollResourcesTest`।

## ৭.২ Database টেবিল

### Subscription ও পেমেন্ট

| টেবিল | কলাম |
|---|---|
| `subscription_plans` | `name`, `target_role` (`teacher`/`student`), `price`, `duration_unit` (`days`/`months`/`years`/`until_date`/`unlimited`), `duration_length`, `ends_on`, `conditions` (JSON, শর্তের তালিকা - [07-subscription.md](#৭-subscription-ও-পেমেন্ট---developer-reference)), `is_default_free`, `is_trial`, `is_active` |
| `subscriptions` | `user_id`, `plan_id`, `conditions` (কেনার সময়ের শর্তের কপি), `selections` (ক্রেতার বাছাই করা `class_ids`/`subject_ids`), `plan_price` (plan বদলের সময় বর্তমান plan কত ধরা হবে - কেনার মুহূর্তের তালিকার দাম, উপহারে ০), `is_gift` (Super Admin বিনামূল্যে দিয়েছেন - পেইড গণ্য না), `status`, `starts_at` (মেয়াদ শুরু - একই plan আগে চালু থাকলে তার শেষ), `ends_at`, `auto_renew` |
| `payments` | নিচে |
| `wallet_transactions` | `user_id`, `type`, `amount`, `payment_id`, `withdrawal_id`, `expires_at` - শুধু যোগ হয়, কখনো বদলায় না |
| `referral_rewards` | `referrer_id`, `payment_id` (unique), `amount`, `percent` (দেওয়ার মুহূর্তের শতাংশ), `matures_at`, `expires_at` (আর বসানো হয় না), `cancelled_at`, `payout_id` |
| `student_referrals` | `student_id`, `referrer_id`, `source` (`code`/`link`/`exam`), `exam_id`, `starts_at`, `changeable_until` (নিজে লেখা কোড এই পর্যন্ত বদলানো যায়), `ends_at` - একজন student একবারে একটা চালু; শেষ হলে মোছা হয় না |
| `subscription_members` | `subscription_id`, `email` (সদস্যের Google email; একাউন্ট খোলার আগেও যোগ করা যায়), `removed_at` - group plan-এর অন্য সদস্যরা; মোছা হয় না, শুধু চিহ্নিত |
| `institution_names` | `user_id` (Teacher বা School), `name`, `logo_path` (ঐচ্ছিক লোগো, public disk - নামের সাথেই প্রিন্ট হয়), `is_free` (প্রথম নাম - সবসময় ব্যবহারযোগ্য), `paid_until` (অতিরিক্ত নাম এই পর্যন্ত প্রিন্ট করা যায়), `renamed_at` (নাম বা লোগো শেষ কবে বদলানো - এর পর Admin-এর দিন না গেলে আবার বদলানো যায় না) → [03-exams.md](03-exams.md#প্রতিষ্ঠানের-নাম-institutionnameservice) |
| `withdrawals` | `user_id` (Teacher বা Student), `amount`, `provider`, `account_number` (`encrypted`), `number_used_by_referred_buyer` (জালিয়াতির সংকেত), `status` (`requested`/`paid`/`rejected`), `processed_by`, `processed_at`, `transaction_id`, `note` |

#### `payments`

| কলাম | টীকা |
|---|---|
| `user_id`, `plan_id`, `subscription_id` | |
| `type` | `purchase` (কেনা/দেওয়া), `plan_change` (চালু subscription অন্য plan-এ - `subscription_id` সেই subscription) বা `institution_name` (প্রশ্নপত্রে অতিরিক্ত প্রতিষ্ঠানের নাম) |
| `previous_plan_id` | plan বদলে আগের plan |
| `institution_name_id`, `period_days` | `institution_name` পেমেন্টে: কোন নাম, আর approve হলে কত দিন যোগ হবে (চাওয়ার মুহূর্তের Admin-এর সংখ্যা) |
| `refund_amount`, `refund_method` | কম দামের plan-এ বদলে কত ফেরত (চার্জ কেটে), আর Admin কীভাবে দিলেন (`wallet` / `mobile_banking`) |
| `referrer_id`, `student_referral_id` | কেনার মুহূর্তে ক্রেতার referrer (ও student হলে কোন referral-এর অধীনে) - reward ও রিপোর্ট এখান থেকে |
| `selections` | কেনার সময় ক্রেতা যে শ্রেণি/বিষয় বেছেছে; approve হলে subscription-এ যায় |
| `list_price`, `discount_amount`, `wallet_amount`, `amount` | তালিকার দাম থেকে discount ও wallet বাদ দিয়ে `amount` = নগদে দেওয়া টাকা |
| `gateway`, `gateway_transaction_id` (unique) | কেনায় `manual`, Super Admin দিলে `admin` (`amount` ০ = উপহার); transaction id দুইবার ব্যবহার করা যায় না |
| `payer_provider`, `payer_number` | কোন মাধ্যম ও নম্বর থেকে পাঠানো |
| `status`, `paid_at` | |
| `reviewed_by`, `reviewed_at`, `review_note` | কোন Admin যাচাই করেছে |
| `refundable_until`, `refunded_at` | refund-এর সময়সীমা |

## ৭.৩ Plan ও তার শর্ত

দামের তালিকা পুরোপুরি Admin-এর হাতে (`SubscriptionPlanResource`)। কোডে কোনো plan বা দাম লেখা নেই।

**একটা plan** = নাম, কার জন্য (`teacher`/`student`), দাম, মেয়াদ, আর Admin-এর যোগ করা **শর্ত**।

- **মেয়াদ** (`duration_unit` + `duration_length`/`ends_on`): X দিন, X মাস, X বছর, একটা নির্দিষ্ট তারিখ পর্যন্ত ("পরীক্ষা পর্যন্ত" plan - সবার subscription ওই তারিখেই শেষ, আর তারিখ পার হলে plan আর বিক্রি হয় না), বা মেয়াদহীন (ফ্রি plan)।
- **শর্ত** (`conditions`): ফর্মে "শর্ত যোগ করুন" বাটন দিয়ে যোগ ও মুছে ফেলা যায়, প্রতিটা ধরন একবার। **যে বিষয়ে শর্ত নেই সেখানে কোনো সীমা নেই।**

| শর্ত | মানে |
|---|---|
| শ্রেণি | কোন শ্রেণিগুলো (ফাঁকা = সব); "ক্রেতা কয়টা বাছবে" দিলে ক্রেতা কেনার সময় তালিকা থেকে ততগুলো বাছে |
| বিষয় | কোন বিষয়গুলো (ফাঁকা = সব); একইভাবে ক্রেতা বাছতে পারে। বাছাই করা বিষয় plan-এর (বা ক্রেতার বাছাই করা) **সব** শ্রেণিতে পড়ানো হতে হবে - তাই "Class 6–10, ১টা বিষয়"-এ শুধু কমন বিষয় আসে, ৯–১০-এর বিভাগের বিষয় না। কমন কি না সিস্টেম `class_subjects` থেকে নিজেই বোঝে; তালিকা ও সার্ভারের যাচাই দুটোই `PlanConditions::pickableSubjectIds()` থেকে। শ্রেণি বাছতে হলে আগে শ্রেণি, তারপর বিষয়ের তালিকা |
| কঠিনতা | কোন difficulty-র প্রশ্ন ব্যবহার করা যাবে (যেমন ফ্রি = শুধু সহজ) |
| সুবিধা | অনলাইন পরীক্ষা (শেয়ার-লিংক), প্রিন্ট/PDF, বিগত সালের প্রশ্ন (পুরো প্রশ্নপত্রে পরীক্ষা), পারফরম্যান্স বিশ্লেষণ - টিক না থাকলে নেই। বিশ্লেষণ ফ্রি plan কখনো দেয় না, শুধু subscription দেয় ([06-performance-analytics.md](06-performance-analytics.md)) |
| দিনে পরীক্ষা / মাসে পরীক্ষা | কতগুলো পরীক্ষা বানানো যাবে (group plan-এ প্রত্যেকের আলাদা) |
| প্রতি অনলাইন পরীক্ষায় অংশগ্রহণকারী | Teacher-এর একটা পরীক্ষা সর্বোচ্চ কতজন শুরু করতে পারে; সেভের সময় পরীক্ষায় কপি হয় (`exams.max_participants`) |
| আসন (plan ভাগ করা মানুষ) | ক্রেতাসহ কতজন - নিচে "Group plan" |
| বিগত সালের প্রশ্ন | কোন ধরনের প্রশ্নপত্র (বোর্ড/মেডিকেল/বিশ্ববিদ্যালয়…; ফাঁকা = সব), শুধু কোন উৎস (ফাঁকা = সব), কত বছরের পুরনো হতে হবে (যেমন ৫ = গত ৫ বছরের পেপার এই plan-এ নেই; ফাঁকা = সব সাল), আর **"প্রতি N দিনে X টা"** - Admin দিন ঠিক করেন (৭ = সপ্তাহ, ১৫ = পাক্ষিক, ৩০ = মাস)। গণনা **চলমান**: শেষ N দিনে কয়টা হয়েছে; সীমা শেষ হলে বলে দেয় পরেরটা কখন থেকে। এই সীমা self-practice ও পরীক্ষার দিনের/মাসের সীমা থেকে **আলাদা** - দুটো একে অন্যকে খায় না। Teacher ও Student দুজনের জন্যই একই নিয়ম; Student-এর প্রতিবার বসা, Teacher-এর প্রতিটা বানানো পরীক্ষা একটা করে গোনা। বোর্ডের পেপারে শ্রেণি/বিষয়ের শর্তও খাটে; ভর্তি পরীক্ষার পেপারে খাটে না। নিয়মের অর্থ শুধু `App\Services\PastPaperAccess`-এ, যাচাই ও গণনা `SubscriptionLimitService::authorizePastPaper()`-এ |

- **ফ্রি plan** (`is_default_free`): role-এর সবার জন্য, কেনা লাগে না।
- **ট্রায়াল** (`is_trial`): দাম শূন্য, একাউন্টপ্রতি একবারই; নিলে সাথে সাথে চালু (Teacher-এর ৭ দিনের ট্রায়াল)।
- **বিক্রি চলছে** (`is_active`): বন্ধ করলে আর কেনা যায় না, কেনা subscription চলতে থাকে।
- Admin-এর plan তালিকায় All / Student / Teacher ট্যাব। সব plan এক পাতায় থাকে (pagination নেই), ট্যাব শুধু ব্রাউজারে সারি লুকায় - সার্ভারে অনুরোধ বা নতুন query হয় না; ট্যাব বদলালে টিক দেওয়া সারি খালি হয়, যাতে লুকানো plan bulk delete-এ না পড়ে।

শর্তের ডেটা কীভাবে পড়া হয় তা শুধু `App\Services\PlanConditions`-এ।

### Group plan (কয়েকজন student, coaching-এর Teacher-রা)

`App\Services\SubscriptionMemberService` - একমাত্র জায়গা।

- "আসন" শর্তওয়ালা plan যে কেনে, সে "My Subscription" পেজে বাকিদের **Google email** দিয়ে যোগ করে, আসন পর্যন্ত (নিজেরটা ধরে)। প্রত্যেকে নিজের একাউন্টে ঢোকে - বিল ভাগ, একাউন্ট ভাগ না। একাউন্ট খোলার আগেও email যোগ করা যায়; ওই email-এ সঠিক role-এর একাউন্ট ঢুকলেই plan পায়।
- শুধু plan যে role-এর জন্য সেই role (Student-এর plan-এ Teacher না)।
- সদস্যের কাছে plan "শেয়ার করা" হিসেবে দেখায়, ক্রেতার নামসহ। শর্ত ও ক্রেতার বাছাই (শ্রেণি/বিষয়) সবার জন্য এক; দৈনিক/মাসিক গণনা প্রত্যেকের আলাদা, ফলাফল-পরিসংখ্যানও আলাদা।
- ক্রেতার subscription শেষ হলে সবার access শেষ (`User::activeSubscriptions()` শুধু চালু subscription খোঁজে)।
- কাউকে সরানো যায় Admin-এর দিনে একবার (`group_member_change_days`, ডিফল্ট ৩০), যাতে কয়েকটা আসন পুরো ক্লাসে পালা না হয়। খালি আসন যেকোনো সময় ভরা যায়।
- যোগ/সরানো log হয়।

### কে কী পারে (`SubscriptionLimitService`)

একজন user-এর অধিকার = তার **সব সক্রিয় subscription + role-এর ফ্রি plan** মিলিয়ে (প্রতিটা একটা `PlanGrant`)। কিছুই না থাকলে plan লাগে এমন কিছুই করা যায় না।

- **কেনা জিনিস বদলায় না:** subscription কেনার মুহূর্তে plan-এর শর্তের একটা কপি (`subscriptions.conditions`) আর ক্রেতার বাছাই (`subscriptions.selections`) রেখে দেয়। পরে Admin plan বদলালে আগের ক্রেতাদের কিছু বদলায় না।
- **যাচাই** (`authorize()`): এই শ্রেণি+বিষয়, এই সুবিধা, এই difficulty-গুলো - কোনো grant-এ আছে কি না, আর তার সীমা বাকি আছে কি না। না থাকলে কোনটা নেই সেটা বলে আটকায়।
- **প্রতিটা পরীক্ষা যে grant দিয়ে হলো তার ঘরেই গোনা হয়** (`exams.subscription_id`; ফাঁকা = ফ্রি plan)। তাই পেইড plan-এর পরীক্ষা ফ্রি plan-এর দিনের সীমা খায় না। আগে সীমাহীন grant, তারপর পেইড, শেষে ফ্রি - এই ক্রমে বাছা হয়।
- **গণনা:** আলাদা counter নেই; সরাসরি query (আজ ক'টা, এই মাসে ক'টা)। দিন বা মাস বদলালে নিজে থেকেই শূন্য।
- **ফোন বোনাস:** ফোন নম্বর দিলে মাসিক সীমাওয়ালা grant-এ Admin-এর বোনাস যোগ হয়; সীমাহীন সীমাহীনই থাকে।

**কোথায় দেখা হয়:**

| কাজ | কী লাগে |
|---|---|
| Teacher পরীক্ষা সেভ (`TeacherExamBuilder::build()`) | শ্রেণি+বিষয়, পরীক্ষার ধরন অনুযায়ী সুবিধা (অনলাইন/প্রিন্ট), প্রতিটা প্রশ্নের difficulty, আর সীমা - এখানেই একবার গোনা হয় |
| পরীক্ষা এডিট (`update()`) | একই, কিন্তু আবার গোনা হয় না |
| Publish / প্রিন্ট (`ExamPolicy`) | শুধু শ্রেণি+বিষয় আর অনলাইন/প্রিন্ট সুবিধা - আবার গোনা হয় না |
| "প্রশ্ন বাছাই" পেজ | শ্রেণি/বিষয়ের তালিকায় শুধু plan-এর ভেতরেরগুলো, প্রশ্নের তালিকায় শুধু অনুমোদিত difficulty; plan না থাকলে "plan লাগবে" বার্তা |
| Student self-practice (তিন মোড, `SelfPracticeExamService`) | নিজের শ্রেণির বিষয়, difficulty, সীমা - তিন মোড একই সীমায় |

- Guest বা Student যখন Teacher-এর শেয়ার-লিংকে পরীক্ষা দেয়, তার নিজের কোনো plan লাগে না - যেকোনো difficulty চলে।
- **Student-এর শ্রেণি** (`users.academic_class_id`) প্রোফাইলে থাকে। Self-practice সবসময় নিজের শ্রেণি থেকে; শ্রেণি না দিলে পেজ প্রোফাইলে পাঠায়। শ্রেণি বাছতে হয় এমন plan কিনলে শ্রেণির ঘরে প্রোফাইলের শ্রেণি আগে থেকে বসানো থাকে, বদলালে প্রোফাইলও বদলায়।

শুরুর দামের তালিকা: `SubscriptionPlanSeeder` - লোকালে `db:seed`-এ, লাইভে deploy-এর migration (`seed_starting_subscription_plans`) একবার চালায়। একই নাম + role-এর plan থাকলে বদলায় না (Admin-এর বদলানো plan অক্ষত), role-এর ফ্রি plan বা ট্রায়াল আগে থেকে থাকলে আরেকটা বানায় না, আর যে plan-এর নির্দিষ্ট শ্রেণি ("Class 6", "Class 9 / Class 10" …) সাইটে নামে নামে না মেলে সেটা বাদ দেয় - খালি শ্রেণি মানে সব শ্রেণি, তাই ভুল করে বেশি খুলে না যায়; বাদ পড়লে `storage/logs`-এ সতর্কতা। Group plan (coaching, কয়েকজন student) Admin "আসন" শর্ত দিয়ে বানান।

## ৭.৪ ডিভাইস সীমা

`App\Services\DeviceSessionService` - একাউন্ট শেয়ার ঠেকাতে। Teacher ও Student একসাথে Admin-এর ঠিক করা কয়টা ডিভাইসে লগইন থাকতে পারে (`teacher_device_limit` ডিফল্ট ৩, `student_device_limit` ডিফল্ট ২; ০ = সীমা নেই)। Google দিয়ে লগইনের সময় এর বেশি হলে সবচেয়ে আগে ব্যবহৃত ডিভাইস থেকে লগআউট হয় (`sessions` টেবিল, তাই শুধু `SESSION_DRIVER=database`-এ)। প্রোফাইল পেজে নিজের ডিভাইসের তালিকা ("এই ডিভাইস" চিহ্নসহ) আর অন্যটা থেকে লগআউটের বাটন।

পরীক্ষা চলাকালীন এক ডিভাইসে আটকানো হয়নি - চলমান পরীক্ষায় অন্য ডিভাইস থেকে ফেরা এখনকার নিয়ম ([03-exams.md](03-exams.md))।

## ৭.৫ Subscription কেনা

"My Subscription" পেজ (Teacher ও Student)। এখন কোনো payment gateway নেই: ক্রেতা bKash/Nagad/Rocket-এ টাকা পাঠিয়ে transaction id জমা দেয়, Admin মিলিয়ে approve করে।

পুরো প্রক্রিয়া `App\Services\SubscriptionPurchaseService`-এ; পেমেন্টের status শুধু এখান থেকেই বদলায়।

### দাম (`quote()`)

```
তালিকার দাম
 − referral discount   (শুধু প্রথম কেনায়, refer হয়ে এসে থাকলে)
 − wallet credit       (ব্যবহার করতে চাইলে; বাকি দামের বেশি না)
 = নগদে দিতে হবে
```

### চার ধাপ

| ধাপ | কে | কী হয় |
|---|---|---|
| `request` | ক্রেতা | পেমেন্ট `pending`। Wallet credit **সাথে সাথে কাটা হয়**, যাতে যাচাই চলাকালীন দুইবার খরচ না হয়। একসাথে একটাই pending পেমেন্ট থাকতে পারে। Credit-এ পুরো দাম মিটে গেলে যাচাইয়ের কিছু থাকে না, subscription সাথে সাথে শুরু। |
| `approve` | Admin | পেমেন্ট `success`; subscription শুরু; refund-এর সময়সীমা বসে; referrer-এর reward রেকর্ড হয়। |
| `reject` | Admin | টাকা আসেনি: পেমেন্ট `rejected`; কাটা wallet credit ফেরত। |
| `refund` | Admin | টাকা ফেরত দেওয়া হয়েছে (সিস্টেমের বাইরে): subscription এখনই শেষ; wallet credit ফেরত; referrer-এর reward বাতিল। **শুধু refund-এর সময়সীমার ভেতরে, আর subscription একেবারে ব্যবহার না হলে** (নিচে)। |
| `grant` | Super Admin | Admin প্যানেল থেকে plan দেওয়া - নিচে। |

### Super Admin-এর দেওয়া subscription (`grant()`)

Subscription তালিকার **"সাবস্ক্রিপশন দিন"** (যেকোনো Teacher/Student/School, নাম বা email দিয়ে খুঁজে) বা Teacher/School তালিকার সারির উপহার-বোতাম। পপআপ শুধু ফর্ম (`Support\GrantSubscriptionAction`); সব নিয়ম `SubscriptionPurchaseService::grant()`-এ।

- **কে:** আপাতত শুধু Super Admin (`canGrant()`; অন্য Admin বোতামই দেখেন না, service-ও আটকায়)। Role management এলে এখানেই বদলাবে।
- **কোন plan:** ওই user-এর role-এর যেকোনো plan (`grantablePlansFor()`) - বিক্রি বন্ধ থাকলেও, ট্রায়াল আবারও; role-এর ফ্রি plan না।
- **কেনার মতোই:** plan-এর শর্তের কপি, plan চাইলে শ্রেণি/বিষয় বাছাই (একই ফিল্ড `Support\PlanPickFields`, একই যাচাই; Student-এর প্রোফাইলের শ্রেণি বদলায়), একই plan চালু থাকলে মেয়াদ তার শেষ থেকে। **মেয়াদ (দিন)** লিখলে plan-এর মেয়াদের বদলে সেটা।
- **দুই রূপ** (পেমেন্ট সবসময় `success`, `gateway='admin'`, `reviewed_by` = Super Admin, কারণ `review_note`-এ - বাধ্যতামূলক):

| | টাকা নেওয়া | উপহার |
|---|---|---|
| `amount` | Admin-এর লেখা (> ০); referral ছাড় ও wallet নেই | ০ |
| মাধ্যম / transaction ID | ঐচ্ছিক (ID দিলে unique) | - |
| referrer-এর কমিশন | সেই টাকার ওপর, কেনার মতো নিয়মে | নেই |
| refund | আগের মতো, সময়সীমার ভেতরে | নেই (`refundable_until` ফাঁকা) - শুধু Subscription তালিকা থেকে বাতিল |
| user কি "পেইড" (নিজে কমিশন পান) | হ্যাঁ | না (`subscriptions.is_gift`, `Subscription::isPaid()`) |
| "প্রথম কেনা" গোনা হয় | হ্যাঁ | না (`Payment::scopeNotGift()`) |

- User বেলে জানেন "আপনাকে … plan দেওয়া হয়েছে" (ট্রায়ালেও); Admin-দের কাছে কিছু যায় না। Log হয়।
- **Subscription তালিকা:** উপরে "সব / Teacher / Student / School" ট্যাব (কার subscription), ফিল্টার টেবিলের উপরে ভাঁজ করা, আর user-এর নাম, email বা ফোন দিয়ে খোঁজা (`User::scopeMatching()` - ফোন যেকোনো রূপে লিখলেও; "সাবস্ক্রিপশন দিন"-এর user খোঁজাও একই)। এখানে নতুন subscription বানানোর কাঁচা ফর্ম নেই - আগে সেটা শর্তের কপি ছাড়া subscription বানাত, যা সব খুলে দিত। Edit-এ শুধু status ও শেষের সময় (বাতিল/মেয়াদ বদল; প্রতিটা বদল log হয়); plan ও শ্রেণি/বিষয় বদলানো নিচের "চালু subscription বদলানো"-তে।
- টেস্ট: `SubscriptionGrantTest`।

- **Idempotency:** প্রতিটা ধাপ একটা database transaction, যেটা আগে পেমেন্ট lock করে তার status আবার দেখে। দুইবার ক্লিক বা (ভবিষ্যতে) gateway-র callback দুইবার এলে দ্বিতীয়বার কিছু হয় না। একই transaction id দুইবার জমা দেওয়াও যায় না (unique)।
- **মেয়াদ জোড়া লাগে:** একই plan-এর সক্রিয় subscription থাকলে নতুনটার মেয়াদ আগেরটার শেষ থেকে গোনা হয়।
- **OTP:** Admin চালু করলে wallet credit খরচের সময় ফোনে কোড চাওয়া হয় (`OtpService`)। SMS provider যুক্ত না হওয়া পর্যন্ত এটা বন্ধ রাখার কথা।
- **Gateway এলে** শুধু `approve` ডাকার পথটা বদলাবে (Admin-এর জায়গায় callback)।
- প্রতিটা ধাপ log হয়।

### চালু subscription বদলানো (`SubscriptionChangeService`)

কেনার পর ভুল শুধরানো বা অন্য plan-এ যাওয়ার একমাত্র পথ। পপআপ শুধু ফর্ম (`Support\SubscriptionChangeActions`) - owner-এর "আমার subscription" পেজে ("আমার subscription বদলান" অংশ) আর Super Admin-এর Subscription তালিকার সারিতে; সব নিয়ম service-এ।

**অন্য plan-এ বদল**

- **দাম:** বর্তমান plan ধরা হয় `subscriptions.plan_price` - কেনার মুহূর্তের তালিকার দাম (referral ছাড় পেয়ে কিনলেও পুরো দাম), উপহারে ০। নতুন plan-এর এখনকার দাম থেকে বাদ দিয়ে:
  - বেশি হলে **পার্থক্যটুকু দিতে হয়** - উদাহরণ: ৩ মাস ৳৭৯, ১ বছর ৳২৯০ → ৳২১১। Referral ছাড় নেই, wallet নেই, ওই টাকায় কারো কমিশন নেই (payment-এ `referrer_id` ফাঁকা)। প্রথম কেনার কমিশন আগের মতোই থাকে।
  - কম হলে **পার্থক্য থেকে Admin-এর % কেটে বাকিটা ফেরত** (`BillingSetting.plan_downgrade_fee_percent`, ডিফল্ট ১০) - ১ বছর → ৩ মাস: (২৯০ − ৭৯) × ৯০% = ৳১৮৯.৯০।
  - সমান হলে টাকার লেনদেন নেই, সাথে সাথে বদলে যায়।
- **মেয়াদ:** আনুপাতিক হিসাব নেই - নতুন plan-এর মেয়াদ গোনা হয় subscription শুরুর দিন থেকে (`starts_at`; একই plan আগে থেকে চালু থাকলে নতুনটার `starts_at` আগেরটার শেষ)। ১ মাস চালানোর পর ১ বছরে গেলে বাকি ১১ মাস। নতুন মেয়াদ আজকের আগে শেষ হয়ে যেত এমন plan-এ বদল হয় না (যেমন ৪ মাস চালিয়ে ৩ মাসের plan)।
- **একই subscription থাকে:** row বদলায়, নতুন হয় না - তাই আজ/এই মাসে যা গোনা হয়েছে তা গোনাই থাকে, group-এর সদস্যরা সাথে যান। নতুন plan-এ সবার জায়গা না থাকলে আগে কাউকে সরাতে হয়। নতুন plan-এর শর্তের কপি বসে, plan চাইলে শ্রেণি/বিষয় আবার বাছাই (Student-এর প্রোফাইলের শ্রেণিও বদলায়)। টাকা দিয়ে বদলালে উপহার আর উপহার থাকে না (`is_gift` → false)। `plan_price` হয় যত টাকা দেওয়া হয়েছে, নতুন plan-এর দামের বেশি না।
- **কে:** owner (group-এর সদস্য না), চালু subscription-এ, ট্রায়াল বা ফ্রি plan না। Owner বাছেন বিক্রি চালু plan থেকে; Super Admin যেকোনো plan থেকে (`grantablePlansFor()`, ট্রায়াল বাদে)।
- **Owner-এর বদল = একটা pending payment** (`payments.type='plan_change'`, `previous_plan_id` → `plan_id`), তাই একসাথে একটাই অপেক্ষমাণ পেমেন্ট:
  - বেশি দামে: কেনার মতোই bKash/Nagad-এ পাঠিয়ে মাধ্যম, নম্বর, transaction ID (`ManualPaymentDetails` - কেনা ও বদল একই যাচাই)। Admin Payments পেজে approve করলে বদলে যায়।
  - কম দামে: কোন মাধ্যমের কোন নম্বরে টাকা চান (`payer_provider`, `payer_number`), ফেরতের টাকা `refund_amount`। Admin approve-এর সময় বাছেন **wallet-এ জমা** (Teacher/Student; `WalletTransactionType::PlanChangeRefund`) নাকি **bKash/Nagad-এ পাঠিয়েছেন** (`refund_method`); School-এর শুধু bKash/Nagad।
  - Approve-এর মুহূর্তে আবার যাচাই হয় - এর মধ্যে subscription বদলে বা শেষ হয়ে গেলে, বা সদস্যদের জায়গা না থাকলে লাল বার্তা; তখন reject।
- **Super Admin-এর বদল সাথে সাথে** (`changeAsSuperAdmin()`, `gateway='admin'`): হিসাব একই দেখায়, কিন্তু তিনি লেখেন আসলে কত নিয়েছেন (০ = মাফ) বা কত ফেরত দিয়েছেন ও কীভাবে; কারণ বাধ্যতামূলক, user বেলে দেখেন।
- **Refund:** বদলানো subscription-এর কোনো পেমেন্ট আর refund হয় না (`Subscription::hasChangedPlan()`), বদলের পেমেন্টও না - ভুল হলে আবার বদলানো যায়।

**শ্রেণি/বিষয় ঠিক করা** (`changeSelections()`) - যে plan-এ বাছাই আছে তার চালু subscription-এ, কেনার সময়ের শর্তের কপি দিয়েই যাচাই:

| কে | কখন |
|---|---|
| Owner নিজে | যতক্ষণ কিছু ব্যবহার হয়নি (`hasBeenUsed()`) |
| Super Admin | সবসময়, কারণ লিখে; user বেলে জানেন। আগে বানানো পরীক্ষা যেমন ছিল তেমনই থাকে |

অন্য Admin-রা আগের মতো শুধু status ও শেষের সময় বদলাতে পারেন। প্রতিটা বদল log হয়। টেস্ট: `SubscriptionChangeTest`।

### Refund-এর নীতি: ব্যবহার না করলে পুরো টাকা, ব্যবহার করলে কিছু না

- Refund হয় শুধু দুই শর্ত একসাথে মিললে (`Payment::isRefundable()`): Admin-এর সময়সীমার ভেতরে (`refund_window_days`), আর ওই subscription-এ **কিছুই গোনা হয়নি**। আংশিক refund নেই। Plan বদলানো subscription-এ refund নেই (ওপরে)।
- "ব্যবহার" = ওই subscription-এ গোনা যেকোনো exam (`exams.subscription_id`) - Teacher-এর তৈরি পরীক্ষা, self-practice (তিন মোডই), বা বিগত সালের প্রশ্নপত্র (নিজে বসা বা পরীক্ষা হিসেবে নেওয়া)। Group plan-এ সদস্যদের ব্যবহারও ধরা হয়। তিন ভাগের সংজ্ঞা `Subscription::usageCounts()`-এ; একটার হিসাব `usage()`, পুরো তালিকার `withCount(Subscription::usageCounts('subscriptionExams'))` (এক query-তে), `hasBeenUsed()`।
- Payments টেবিলের **"ব্যবহার"** কলামে প্রতিটা পেমেন্টের subscription-এর এই তিন সংখ্যা সবসময় দেখায় - refund-এর সময় পার হলেও।
- Refund-এর শেষ সময় approve-এর মুহূর্তে তখনকার সেটিং দিয়ে বসে; পরে সেটিং বদলালে পুরনো পেমেন্টে বদলায় না।
- সময়সীমার ভেতরে Admin-এর Refund বোতাম সবসময় থাকে; জানালায় দেখায় "এই subscription-এ এখন পর্যন্ত: তৈরি করা পরীক্ষা / Self-practice / বিগত সালের প্রশ্ন"-এর সংখ্যা। কিছু ব্যবহার হয়ে থাকলে লাল লেখায় কারণ দেখায় আর নিশ্চিত করার বোতাম থাকে না; service-ও (`refund()`) আবার যাচাই করে আটকায়।

### বেলের নোটিফিকেশন

প্রতিটা ধাপ সত্যিই ঘটলে (ফেরত `true`, transaction শেষ) বেলে জানানো হয় - তাই দুইবার ক্লিক বা দুইবার callback-এ একবারই। ফ্রি ট্রায়ালে কিছু না।

| কখন | কাকে | কী |
|---|---|---|
| `request` (pending) | Admin-রা | "অমুক (Teacher) অমুক plan কিনতে চান" - টাকা, মাধ্যম, নম্বর, transaction ID; বোতামে Payments পেজ (pending ফিল্টার + ক্রেতার নাম) |
| `request` (pending) | ক্রেতা | "আপনার পেমেন্ট পৌঁছেছে, যাচাই চলছে" |
| `request` (পুরোটা wallet credit-এ) | Admin-রা | "অমুক অমুক plan কিনেছেন - wallet credit-এ, চালু" |
| `approve` | ক্রেতা | "আপনার plan চালু, … পর্যন্ত" |
| `reject` | ক্রেতা | কারণ (Admin-এর note, না থাকলে সাধারণ কথা) + wallet credit ফেরতের কথা |
| `refund` | ক্রেতা | plan শেষ, টাকা ফেরত + wallet credit ফেরতের কথা |
| plan বদলের অনুরোধ | Admin-রা | "অমুক … থেকে … plan-এ বদলাতে চান" - টাকা ও transaction ID, অথবা কোন নম্বরে কত ফেরত |
| plan বদলের অনুরোধ | owner | "অনুরোধ পৌঁছেছে, … হলেই বদলাবে" |
| plan বদল হলো (approve / Super Admin / টাকা ছাড়া) | owner | "… থেকে …-এ বদলানো হয়েছে", কত দিন পর্যন্ত, ফেরতের টাকা কোথায় গেল, Super Admin হলে তাঁর কারণ |
| Super Admin শ্রেণি/বিষয় বদলালেন | owner | কোন plan-এর, ও কারণ |
| অতিরিক্ত প্রতিষ্ঠানের নামের পেমেন্ট / approve / reject | Admin-রা / ক্রেতা | একই ধরনের লেখা, plan-এর বদলে নামসহ; ক্রেতার বোতামে "প্রতিষ্ঠানের নাম" পেজ ([03-exams.md](03-exams.md#প্রতিষ্ঠানের-নাম-institutionnameservice)) |

- **কোন Admin-রা:** Admin সেটিংসের "Admin-দের নোটিফিকেশন" অংশে প্রতিটা ধরনের জন্য বাছা যায় (`admin_notification_recipients`); কাউকে না বাছলে সব সক্রিয় Admin ও Super Admin।
- **ভাষা:** প্রতিটা নোটিফিকেশন প্রাপকের প্যানেলের ভাষায় লেখা হয় (Admin ইংরেজি, Teacher/Student বাংলা - `UserRole::defaultLocale()`), কারণ লেখাটা সেভ হয়ে থাকে। লিংক path হিসেবে সেভ, তাই ডোমেইন বদলালেও চলে।
- **সাথে সাথে পাঠানো** (`notifyNow`) - queue worker ছাড়াই পৌঁছায়।
- বেল পাঁচ প্যানেলেই (`PanelDefaults`), প্রতি ২ মিনিটে (১২০ সেকেন্ড) নতুনটা খোঁজে - হাজার হাজার খোলা পেজের প্রতিটা খোঁজাই একটা পুরো রিকোয়েস্ট, তাই এর বেশি ঘন ঘন না (`docs/documentation/developer/performance.md`)।
- কোড: পাঠানোর একমাত্র পথ `App\Services\BellNotifier` (`toUser()`, `toAdmins()`); কেনার লেখাগুলো `App\Services\PurchaseNotifications`; Admin-এর ধরনের তালিকা `App\Enums\AdminNotificationTopic` (নতুন ধরন = একটা case)। টেস্ট: `PurchaseNotificationsTest`।

পেমেন্ট নেওয়ার অভিন্ন ধাপ (একসাথে একটাই অপেক্ষমাণ পেমেন্ট, wallet credit সাথে সাথে কাটা, bKash/Nagad-এর ঘর যাচাই, OTP) শুধু `SubscriptionPurchaseService::placeManual()`-এ - subscription কেনা ও প্রশ্নপত্রের অতিরিক্ত প্রতিষ্ঠানের নাম (`InstitutionNameService`) দুটোই এটা দিয়ে; ফর্মের ঘরগুলো `Support\ManualPaymentFields`। নামের পেমেন্ট (`payments.type = institution_name`) subscription-এর "পেইড গ্রাহক"/"প্রথম কেনা"-য় গোনা হয় না (`Payment::scopeForSubscriptions()`), refund-ও নেই।

Admin-এর পেজ: `PaymentResource` (approve - plan বদলে ফেরতের পথসহ, reject, refund; "ধরন" ও "ফেরত দিতে হবে" কলাম; নামের পেমেন্টে "Plan" কলামে নামটা), `SubscriptionResource` ("সাবস্ক্রিপশন দিন", Super Admin-এর "Plan বদলান"/"শ্রেণি/বিষয় বদলান", বাতিল/মেয়াদ বদল), `SubscriptionPlanResource`।
