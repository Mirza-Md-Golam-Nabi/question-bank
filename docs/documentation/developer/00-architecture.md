# ০. আর্কিটেকচার, Database, লগইন ও Deploy - Developer Reference

ব্যবহারকারী নির্দেশিকা: [../user-guide/00-getting-started.md](../user-guide/00-getting-started.md)

## সূচিপত্র

- [০.১ এক নজরে পুরো সিস্টেম](#০১-এক-নজরে-পুরো-সিস্টেম)
- [০.২ Architecture](#০২-architecture)
- [০.৩ Authentication ও প্যানেলে ঢোকা](#০৩-authentication-ও-প্যানেলে-ঢোকা)
- [০.৪ Database - সম্পর্কের ছবি ও টেবিলের তালিকা](#০৪-database---সম্পর্কের-ছবি-ও-টেবিলের-তালিকা)
- [০.৫ কোন টেবিল কোন ফাইলে](#০৫-কোন-টেবিল-কোন-ফাইলে)
- [০.৬ টেস্ট, ব্রাউজারে যাচাই ও Deploy](#০৬-টেস্ট-ব্রাউজারে-যাচাই-ও-deploy)

---

## ০.১ এক নজরে পুরো সিস্টেম

### প্ল্যাটফর্মটা কী

একটা প্রশ্ন ব্যাংক + অনলাইন পরীক্ষা + subscription প্ল্যাটফর্ম। মূল ধারণা তিনটা:

1. **প্রশ্নের একটা যাচাই-করা ভাণ্ডার।** Teacher ও Staff প্রশ্ন জমা দেয়, Admin approve করলে সেটা সবার ব্যবহারের ভাণ্ডারে (approved pool) যায়।
2. **সেই ভাণ্ডার থেকে পরীক্ষা।** Teacher প্রশ্ন বেছে পরীক্ষা বানায়, শেয়ার-লিংক দিয়ে student-দের দেয় বা প্রিন্ট করে। Student নিজেও অনুশীলনের পরীক্ষা বানাতে পারে।
3. **আয়।** Teacher ও Student মাসে নির্দিষ্ট সংখ্যক পরীক্ষা ফ্রি পায়; বেশি চাইলে subscription কেনে। Staff প্রতিটা approved প্রশ্নের জন্য টাকা পায়।

### পাঁচ প্যানেল

| প্যানেল | URL | কারা | লগইন |
|---|---|---|---|
| Admin | `/admin` | Super Admin, Admin | email + password |
| Teacher | `/teacher` | Teacher | শুধু Google |
| Staff | `/staff` | Staff | শুধু Google |
| Student | `/student` | Student | শুধু Google |
| School | `/school` | School (স্কুলের একাউন্ট) | শুধু Google |

একজন user-এর একটাই role, আর সে শুধু নিজের role-এর প্যানেলে ঢুকতে পারে। প্রতিটা প্যানেলের মেনু, dashboard ও widget: [panels.md](panels.md)। এর বাইরে আছে **Guest**: একাউন্ট ছাড়া, শুধু শেয়ার-লিংক দিয়ে পরীক্ষা দেয় (`/exam/{token}`)।

### কে কী পারে

| Role | পারে | পারে না |
|---|---|---|
| Super Admin / Admin | সব প্রশ্ন ও বোর্ড-পেপার দেখা, approve/reject; Staff approve/suspend; payout; plan ও পেমেন্ট ম্যানেজ; সব সেটিং | Google দিয়ে সাইনআপ, student হিসেবে পরীক্ষা |
| Teacher | নিজের প্রশ্ন যোগ/এডিট; approved pool ও নিজের pending প্রশ্ন দিয়ে পরীক্ষা; ফলাফল দেখা; subscription কেনা; refer করা | অন্যের pending প্রশ্ন দেখা; Staff earning দেখা |
| Staff | নিজের প্রশ্ন যোগ/এডিট; নিজের earning ও payout দেখা; refer করা | পরীক্ষা বানানো; approved pool দেখা; JSON ইমপোর্ট; Admin approve করার আগে কিছুই |
| Student | শেয়ার-লিংকের পরীক্ষা; self-practice (তিন মোড); নিজের ফলাফল; subscription কেনা; refer করা | পরীক্ষার বাইরে প্রশ্ন ব্রাউজ; অন্যের ফলাফল |
| School | Teacher-এর মতো পরীক্ষা ও OMR; নিজের প্রশ্ন (শুধু নিজের, review ছাড়া); স্কুলের software-এর সাথে সংযোগ ও রেজাল্টে MCQ নম্বর পাঠানো; subscription কেনা ([10-school-link.md](features/10-school-link.md)) | Admin approve করার আগে কিছুই; refer করা; wallet; প্রশ্নসেট |
| Guest | নির্দিষ্ট শেয়ার-লিংকের পরীক্ষা; নাম + ফোন/ইমেইল দিয়ে নিজের ফলাফল খোঁজা | বাকি সব |

বিস্তারিত নিয়ম: [00-architecture.md](#০৩-authentication-ও-প্যানেলে-ঢোকা)।

### পুরো ফ্লো

```
Admin  ─ class / subject / chapter / topic সাজায়
           │
Teacher/Staff ─ প্রশ্ন যোগ করে (হাতে বা JSON দিয়ে) ──► status = pending
           │
Admin  ─ approve ──► approved pool        (Staff হলে earning যোগ হয়)
       └ reject  ──► লেখক ঠিক করে আবার জমা দেয়
           │
Teacher ─ "প্রশ্ন বাছাই": approved pool + নিজের pending থেকে টিক ──► exam (draft)
           │                                  (plan-এর সীমা এখানে একবার গোনা হয়)
           ├─ publish ──► শেয়ার-লিংক ──► Student (লগইন) / Guest পরীক্ষা দেয়
           └─ প্রিন্ট / PDF
           │
খাতা জমা ─► auto-grade ─► স্কোর
           ├─ প্রশ্নের difficulty-র গণনা বাড়ে
           ├─ student-এর ভুলের তালিকা হালনাগাদ হয়
           └─ Teacher-এর "ছাত্ররা কোথায় ভুল করে" গণনা বাড়ে
           │
Teacher ─ উত্তর প্রকাশ ──► student প্রশ্ন, সঠিক উত্তর ও নিজের উত্তর দেখে
           │
Student ─ self-practice: Auto / Manual / নিজের ভুলগুলো
```

### মূল ধারণাগুলো

- **Approved pool:** `status = approved`, `is_latest = true` এবং ডুপ্লিকেট যাচাইয়ে `clear` এমন প্রশ্ন। অন্যের প্রশ্ন শুধু এই অবস্থাতেই দেখা ও ব্যবহার করা যায়। → [01-question-bank.md](features/01-question-bank.md)
- **Version:** approved প্রশ্ন এডিট করলে পুরনোটা অক্ষত থাকে, নতুন একটা pending সংস্করণ তৈরি হয়; তাই পুরনো পরীক্ষা কখনো বদলায় না।
- **Delivery mode:** পরীক্ষা `online` (শুধু MCQ), `offline` (প্রিন্ট, MCQ + CQ) বা `both`। CQ কখনো অনলাইনে নেওয়া হয় না। → [03-exams.md](features/03-exams.md)
- **উত্তর প্রকাশ:** Teacher-এর পরীক্ষায় জমা দেওয়ার পর student শুধু স্কোর দেখে; Teacher প্রকাশ করলে তবে উত্তর। উত্তর ফাঁস ঠেকানোর এই নিয়মটা ভুলের অনুশীলনেও মানা হয়। → [05-student-practice.md](features/05-student-practice.md)
- **হিসাব জমা থাকে, বারবার গোনা হয় না:** difficulty, ভুলের তালিকা আর Teacher-এর পরিসংখ্যান খাতা জমার সময়ই হালনাগাদ হয়, তাই পুরনো পরীক্ষার হিস্টোরি মুছলেও এগুলো থাকে।
- **সময়ের হিসাবে কোনো cron নেই:** দিনের ও মাসের সীমা, subscription-এর মেয়াদ, উত্তর প্রকাশের সময়, wallet credit-এর মেয়াদ, referral reward পাকা হওয়া - সবই দরকারের মুহূর্তে তারিখ মিলিয়ে দেখা হয়। Cron লাগে শুধু queue চালাতে (পেছনের ডুপ্লিকেট যাচাই)। → [00-architecture.md](#০৬-টেস্ট-ব্রাউজারে-যাচাই-ও-deploy)
- **ব্যবসায়িক সংখ্যা কোডে নেই:** শতাংশ, দিন, সীমা - সব Admin-এর settings-এ। → [13-admin-settings.md](features/13-admin-settings.md)

## ০.২ Architecture

### Tech stack (ইনস্টল করা সংস্করণ অনুযায়ী)

| স্তর | যা ব্যবহার হচ্ছে |
|---|---|
| ভাষা | PHP 8.3 |
| Framework | Laravel 13 (`laravel/framework ^13.17`) |
| প্যানেল | Filament 5 (Livewire-ভিত্তিক; ফর্ম ও লেআউট `Filament\Schemas`-এ) |
| Role | `spatie/laravel-permission` (role-এর নাম সংরক্ষণে; অনুমতির সিদ্ধান্ত Policy-তে) |
| Google login | `laravel/socialite` |
| Frontend | Vite 8, Tailwind CSS 4, Alpine (Filament-এর সাথে আসে) |
| প্রশ্নের এডিটর | CKEditor 5 + KaTeX (সূত্র রেন্ডার) + MathLive (সূত্র লেখার modal) |
| টেস্ট | Pest 4 |
| Database | লোকাল ও টেস্টে SQLite, লাইভে MySQL |

Payment gateway এখনো নেই; পেমেন্ট হাতে যাচাই হয় (bKash/Nagad/Rocket-এর transaction id দিয়ে)। → [07-subscription.md](features/07-subscription.md)

### ফোল্ডার কাঠামো

```
app/
  Enums/                    সব status/type-এর মান (নিচে তালিকা)
  Filament/
    Resources/              Admin প্যানেলের resource (Questions, Staffs, Payments, …)
    Pages/                  Admin প্যানেলের পেজ (BillingSettings, ReferralReport, UserReport)
    Teacher/                Teacher প্যানেল: Pages, Resources (Questions, Exams), Widgets
    Staff/                  Staff প্যানেল: Pages, Resources (Questions), Widgets
    Student/                Student প্যানেল: Pages, Widgets
    Support/                সব প্যানেলের শেয়ার করা অংশ (নিচে)
    Forms/Components/       CkEditorField
  Http/
    Controllers/            Google login, Guest পরীক্ষা, প্রিন্ট, referral লিংক, ভাষা বদল
    Middleware/             EnsureAccountIsApproved, AuthenticateSchoolInstallation, SetLocale
  Models/                   Eloquent model; Concerns/-এ শেয়ার করা trait
  Observers/                QuestionObserver, BoardQuestionPaperObserver
  Policies/                 QuestionPolicy, ExamPolicy, BoardQuestionPaperPolicy
  Providers/Filament/       চারটা PanelProvider
  Services/                 ব্যবসায়িক লজিক (নিচে)
database/migrations, seeders, factories
resources/
  css/                      app.css, question-display.css (qb-* ক্লাস), ckeditor-question-editor.css, filament/admin/theme.css
  js/                       question-editor-loader.js, ckeditor-question-editor.js, katex-embeds.js, katex-embed-renderer.js, exam-timer.js
  views/                    components/ (শেয়ার করা blade), filament/ (প্যানেলের পেজ), guest পেজ
routes/web.php              Google auth, Guest পরীক্ষা, referral লিংক, ভাষা
routes/dev.php              DEV-LOGIN-BYPASS (শুধু local) - দেখুন DEV-LOGIN-BYPASS.md
DEV-LOGIN-BYPASS.md         লোকাল login বাইপাসের সব অংশ ও মুছে ফেলার ধাপ
lang/bn.json                সব বাংলা অনুবাদ
tests/Feature/              প্রায় সব টেস্ট এখানে
docs/                       এই ডকুমেন্টেশন
```

Admin প্যানেলের resource `app/Filament/Resources/`-এ সরাসরি থাকে (`Admin/` নামে আলাদা ফোল্ডার নেই); বাকি তিন প্যানেলের নিজের নামে ফোল্ডার আছে।

### কোন নিয়ম কোথায় থাকে

মূলনীতি (CLAUDE.md, DRY ৫): একটা ব্যবসায়িক নিয়ম একটাই মেথডে। Controller, Livewire পেজ আর Blade শুধু সেটা ডাকে।

#### Service (`app/Services/`)

| Service | দায়িত্ব |
|---|---|
| `TeacherExamBuilder` | Teacher-এর বাছাই থেকে পরীক্ষা তৈরি ও এডিট; প্রতিটা প্রশ্ন সার্ভারে আবার যাচাই |
| `SelfPracticeExamService` | Student-এর self-practice পরীক্ষা (Auto, Manual, Mistakes) |
| `SubscriptionLimitService` | user-এর সব plan মিলিয়ে কী পারে: শ্রেণি/বিষয়, difficulty, সুবিধা, দিনের ও মাসের সীমা; পরীক্ষা কোন plan-এ গোনা হবে (`PlanConditions`, `PlanGrant` সহ) |
| `SubscriptionPurchaseService` | পেমেন্টের পুরো জীবন: request → approve / reject / refund; Super Admin-এর দেওয়া subscription (`grant()`) |
| `SubscriptionChangeService` | চালু subscription অন্য plan-এ (পার্থক্য দেওয়া / চার্জ কেটে ফেরত) ও শ্রেণি/বিষয় ঠিক করা; plan বদলের পেমেন্টের approve এখানে আসে |
| `ReferralService` | কে কাকে refer করতে পারে, discount, reward (Teacher-এর কমিশনের শর্তসহ) |
| `StudentReferralService` | একজন student কখন, কার, কত দিনের referral-এ - শুরু, বদল, লক |
| `SubscriptionMemberService` | group plan-এর সদস্য যোগ/সরানো (আসন, role, কত দিনে একবার) |
| `DeviceSessionService` | একসাথে কয়টা ডিভাইসে লগইন; প্রোফাইলের ডিভাইস-তালিকা |
| `WithdrawalService` | Teacher/Student-এর কমিশন নগদে তোলা: reserve, request, paid/reject |
| `WalletService` | wallet credit যোগ, খরচ ও balance |
| `OtpService` | wallet credit খরচে ফোনের OTP (Admin চালু করলে) |
| `ExamResultSheet` | Teacher-এর ফলাফল-তালিকা ও পজিশন |
| `QuestionJsonImporter`, `QuestionImportText` | JSON থেকে প্রশ্ন ইমপোর্ট; `$...$` সূত্র যাচাই ও রূপান্তর |
| `QuestionDifficultyTracker` | উত্তর থেকে MCQ-র difficulty হিসাব |
| `StudentMistakeTracker` | student-এর ভুলের তালিকা |
| `TeacherQuestionStats` | Teacher-এর নিজের ছাত্রদের প্রশ্নভিত্তিক ভুলের সংখ্যা |
| `ReferralReport` | Admin-এর referral রিপোর্ট |
| `UserSubscriptionReport` | Admin-এর "Users" পেজ: Google-এ লগইন করা user ও কে কতবার subscribe করেছে |

#### Model-এ থাকা নিয়ম

| কোথায় | কী |
|---|---|
| `Question::scopeApprovedPool()` | approved + latest: অন্যের প্রশ্ন দেখা/ব্যবহারের একমাত্র শর্ত |
| `Question::scopeUsableInExamBy()` | Teacher নিজের পরীক্ষায় কী নিতে পারে (pool + নিজের pending) |
| `Question::createRevisionWith()` | approved প্রশ্ন এডিটে নতুন সংস্করণ |
| `Question::approve()` / `reject()` | status বদল, log, আর Staff-এর earning |
| `Question::isOnAnExam()`, `isFrozenByAttempts()` | ডিলিট/এডিট আটকানোর শর্ত |
| `Exam::isAcceptingAttempts()`, `showsAnswersToStudents()`, `cancel()`, `publish()` | শেয়ার-লিংক, উত্তর প্রকাশ, বাতিল |
| `ExamAttempt::enter()`, `submitAndAutoGrade()`, `recordStatistics()` | পরীক্ষায় ঢোকা, খাতা জমা ও গ্রেডিং, পরিসংখ্যানে তোলা |
| `StaffPayout::createFor()` | Staff-এর payout batch |
| `Models\Concerns\SyncsMarksFromParts` | CQ-র নম্বর = অংশগুলোর যোগফল (সাধারণ ও বোর্ড দুই জায়গায়) |
| `Models\Concerns\HasApprovalStatus` | approve/reject-এর status বদল (প্রশ্ন ও বোর্ড-পেপার) |
| `BillingSetting::current()` | Admin-এর সব সেটিং, অনুরোধপ্রতি একবার পড়া |

#### Policy

- `QuestionPolicy` - কে প্রশ্ন দেখে, যোগ করে, ইমপোর্ট করে, এডিট/ডিলিট করে, approve করে।
- `ExamPolicy` - পরীক্ষার মালিকানা, আর publish/প্রিন্টে plan-এর অনলাইন/প্রিন্ট সুবিধা।
- `BoardQuestionPaperPolicy` - বোর্ড প্রশ্নপত্র।

#### Visibility-র হার্ডকোড ফিল্টার

প্রতিটা প্যানেলের `QuestionResource::getEloquentQuery()` নিজে ঠিক করে ওই প্যানেলের user কোন প্রশ্নে পৌঁছাতে পারে: Admin সব, Teacher ও Staff শুধু নিজের (`ownedBy()`)। এটা শুধু UI লুকানো না; URL হাতে বদলালেও অন্যের প্রশ্নে পৌঁছানো যায় না (CLAUDE.md নিয়ম ২)।

### প্যানেলগুলোর শেয়ার করা অংশ (`app/Filament/Support/`)

সব প্যানেলের একই ধরনের পেজ একটা abstract base থেকে আসে; প্যানেলের নিজের ক্লাসে থাকে শুধু তার resource।

| কী | কোথায় |
|---|---|
| প্যানেলের অভিন্ন কনফিগ | `PanelDefaults::apply()` |
| প্রশ্নের resource, ফর্ম, টেবিল, View | `Resources\QuestionResourceBase`, `QuestionFormSchema`, `QuestionsTable`, `QuestionInfolist` |
| Class → Subject → Chapter কার্ড ও প্রশ্নের তালিকা | `Pages\Questions\Browse*Page`, `ListQuestionsByChapterPage` |
| প্রশ্ন তৈরি/এডিট | `Pages\Questions\CreateQuestionPage`, `EditQuestionPage`, `Concerns\HandlesQuestionForm` |
| JSON ইমপোর্টের বাটন | `QuestionJsonImportAction` |
| Class/Subject/Chapter/Topic select | `ContentHierarchySchema` |
| Subject-এর সংক্ষিপ্ত নামের কলাম | `SubjectColumn` |
| Self-practice পেজের base | `Pages\SelfPracticeExamPage` |
| প্রোফাইল ও subscription পেজ | `Pages\MyProfilePage`, `Pages\MySubscriptionPage` |
| Dashboard widget | `Widgets\DashboardStat`, `RecentQuestionsWidget`, `SuspensionNoticeWidget` |

পুরো তালিকা CLAUDE.md-এর "শেয়ার করা অংশগুলো" টেবিলে; নতুন কিছু লেখার আগে সেটা দেখে নিন।

### Enum-এর মান

| Enum | মান |
|---|---|
| `UserRole` | `super_admin`, `admin`, `teacher`, `staff`, `student` |
| `UserStatus` | `pending`, `active`, `suspended`, `permanent_suspend` |
| `QuestionType` | `mcq`, `cq` |
| `QuestionStatus` | `pending`, `approved`, `rejected` |
| `Difficulty` | `easy`, `medium`, `hard` |
| `CqPartType` | `knowledge`, `comprehension`, `application`, `higher_application` |
| `EditorMode` | `richtext`, `ckeditor` |
| `ExamType` | `teacher_exam`, `self_practice` |
| `GenerationMode` | `manual`, `auto`, `mistakes` |
| `ExamDeliveryMode` | `online`, `offline`, `both` |
| `ExamStatus` | `draft`, `published`, `ongoing`, `completed` |
| `ExamAttemptStatus` | `in_progress`, `submitted`, `auto_submitted` |
| `PaymentStatus` | `pending`, `success`, `failed`, `rejected`, `refunded` |
| `PaymentGateway` | `manual`, `sslcommerz`, `bkash`, `nagad` |
| `SubscriptionStatus` | `active`, `expired`, `cancelled` |
| `BillingCycle` | `free`, `monthly`, `yearly` |
| `WalletTransactionType` | `purchase`, `purchase_return` |
| `StaffEarningStatus` | `pending_payout`, `paid` |
| `StaffPayoutStatus` | `processing`, `paid`, `failed` |
| `ReactivationRequestStatus` | `pending`, `approved`, `declined` |

`ReferralRewardStatus` (`maturing`, `available`, `paid`, `cancelled`) কোনো কলামে সংরক্ষিত হয় না; reward-এর তারিখগুলো থেকে পড়া হয়।

### Frontend-এর বান্ডেল

- `question-editor-loader.js` - Admin/Teacher/Staff/School প্যানেলের প্রতিটা পেজে: সূত্র রেন্ডার আর একটা ছোট `window.createQuestionCkEditor`, যেটা প্রথম এডিটর খোলার সময় dynamic `import()` দিয়ে `ckeditor-question-editor.js` (পুরো CKEditor, ~১.৫MB, সাথে তার CSS) নামায়। এডিটর ছাড়া পেজে CKEditor কখনো নামে না (`docs/documentation/developer/performance.md`)।
- `katex-embed-renderer.js` - Student প্যানেল, Guest পেজ ও প্রিন্টে: শুধু সূত্র রেন্ডার।
- দুটোই `katex-embeds.js` ব্যবহার করে, যেটা পেজে থাকা `<span class="qb-katex-embed">latex</span>`-কে আঁকে এবং পেজ বদলালে আবার আঁকে।
- `question-display.css`-এর `qb-*` ক্লাসগুলো `app.css` ও Filament theme দুই জায়গাতেই যায়, তাই Guest পেজ আর প্যানেলে প্রশ্ন একই রকম দেখায়।

CSS বা JS বদলালে লাইভের জন্য build আলাদাভাবে আপলোড করতে হয়। → [00-architecture.md](#০৬-টেস্ট-ব্রাউজারে-যাচাই-ও-deploy)

### ভাষা

বাংলা ও ইংরেজি। **ডিফল্ট বাংলা, শুধু Admin প্যানেলের ডিফল্ট ইংরেজি।** যে দর্শক এখনো ভাষা বাছেনি, সে Teacher/Staff/Student প্যানেল, হোম পেজ ও Guest-এর পরীক্ষা বাংলায় দেখে, আর Admin প্যানেল (লগইন পেজসহ) ইংরেজিতে। ভাষা বদলানোর বাটনে কিছু বাছলে সেটা ওই session-এ সব জায়গায় খাটে, Admin প্যানেলেও - **শুধু শেয়ার-লিংকের পরীক্ষার পাতা (`/exam/...`) বাদে**: সেগুলোর পছন্দ আলাদা (session-এ `exam_locale`, স্কোপ `SetLocale::SCOPES`), তাই একই ব্রাউজারে প্যানেলে English বাছলেও পরীক্ষার লিংক সাইটের নিজের ভাষায় (বাংলা) খোলে; পরীক্ষার পাতায় English বাছলে সেটা শুধু পরীক্ষার পাতায় খাটে (route-এ `SetLocale::class.':,exam'`, বাটন `<x-language-switcher for="exam">` → `/locale/{locale}?for=exam`)।

- প্যানেলভিত্তিক ডিফল্ট: `PanelDefaults::apply()`-এর `defaultLocale` (Admin-এ `AdminPanelProvider` দেয় `Locale::En`), যেটা `SetLocale` middleware-এ `SetLocale::class.':en'` হিসেবে যায়। অন্য কোনো প্যানেলের ডিফল্ট বদলাতে হলে ওই প্যানেলের provider-এ একই প্যারামিটার দিন।

- ডিফল্ট আসে `config/app.php`-এর `locale` থেকে, যেটা `.env`-এর `APP_LOCALE` পড়ে (না থাকলে `bn`)। লাইভের `.env`-এ `APP_LOCALE=bn` থাকতে হবে; `en` থাকলে ডিফল্ট ইংরেজি হয়ে যাবে।
- `fallback_locale` ইংরেজি: কোনো বাক্যের বাংলা না থাকলে ইংরেজিটাই দেখায়।
- কোডে সব লেখা ইংরেজিতে `__('...')` দিয়ে, অনুবাদ `lang/bn.json`-এ। `SetLocale` middleware session-এ রাখা পছন্দ প্রয়োগ করে; বদলানো হয় `/locale/{locale}` দিয়ে।
- **টেবিলের তারিখ:** Carbon বাংলায় শুধু মাসের নাম অনুবাদ করে, অঙ্ক না ("অক্টো 20, 2026")। তাই প্রতিটা তারিখ কলাম `->localDate()` / `->localDateTime()` (`AppServiceProvider`-এর macro) ব্যবহার করে - Filament-এর `date()`/`dateTime()`-এর পর অঙ্কও দর্শকের ভাষায় (`Locale::current()->writeDigits()`): "অক্টো ২০, ২০২৬ ২৩:২১:০৭"; ইংরেজিতে অপরিবর্তিত।
- প্যানেলের মেনুর গ্রুপের নাম (`NavigationGroup`) প্রতিটা পেজে দর্শকের ভাষায় নতুন করে পড়া হয় (`PanelDefaults`); Filament-কে enum সরাসরি দিলে নামগুলো প্যানেল চালু হওয়ার মুহূর্তের ভাষায় আটকে যেত।
- টেস্ট চলে ইংরেজিতে (`phpunit.xml`-এ `APP_LOCALE=en`), তাই টেস্টের বাক্যগুলো ইংরেজি। `LocaleSwitchTest` নিশ্চিত করে যে কোডে ব্যবহৃত প্রতিটা বাক্যের বাংলা আছে।

## ০.৩ Authentication ও প্যানেলে ঢোকা

নিয়মের উৎস: CLAUDE.md নিয়ম ১।

### দুই রকম লগইন

| কারা | কীভাবে | কোথায় |
|---|---|---|
| Super Admin, Admin | Filament-এর নিজস্ব email + password ফর্ম; password reset আছে; **public registration নেই** | `/admin/login` |
| Teacher, Staff, Student | শুধু "Continue with Google"; কোনো password, registration বা forget-password ফর্ম নেই | `/teacher/login`, `/staff/login`, `/student/login` |

Admin প্যানেলে registration বন্ধ রাখা হয়েছে `->registration()` না ডেকে (`AdminPanelProvider`)। প্রথম Super Admin তৈরি হয় `SuperAdminSeeder` দিয়ে, যার email/নাম/password আসে `config/question-bank.php` থেকে (অর্থাৎ `.env`)।

> **এখনকার অবস্থা:** Admin প্যানেলে নতুন Admin বানানোর কোনো পেজ নেই। আরেকজন Admin লাগলে seeder বা ডেটাবেজ দিয়ে বানাতে হবে।

### Google login-এর ধাপ

কোড: `App\Http\Controllers\Auth\GoogleAuthController`।

1. লগইন পেজের বাটন `/auth/google/redirect/{role}`-এ পাঠায়। role session-এ রাখা হয়; `admin`/`super_admin` দিলে 404।
2. Google থেকে `/auth/google/callback`-এ ফেরে।
3. `google_id` অথবা email মিলিয়ে user খোঁজা হয়।
   - **পাওয়া গেল, কিন্তু role আলাদা:** ঢুকতে দেওয়া হয় না; "This email is already linked to a different role" দেখিয়ে লগইন পেজে ফেরত। একটা email একটাই role-এ থাকে।
   - **পাওয়া গেল, role মিলেছে:** `google_id` ও ছবি হালনাগাদ করে লগইন।
   - **পাওয়া যায়নি:** নতুন user তৈরি।
4. Student যদি পরীক্ষার শেয়ার-লিংক থেকে এসে থাকে, সরাসরি সেই পরীক্ষায় যায়; নইলে নিজের প্যানেলের ড্যাশবোর্ডে।

#### নতুন user

- Teacher ও Student: `status = active`।
- Staff: `status = pending` - Admin approve না করা পর্যন্ত কিছু করতে পারে না।
- `email_verified_at` সাথে সাথে বসে (Google যাচাই করেছে)।
- referral লিংক (`/r/{code}`) দিয়ে এসে থাকলে কোডটা session থেকে নিয়ে এই মুহূর্তে যুক্ত হয়। → [07-subscription.md](features/07-subscription.md)

### লগইন কতক্ষণ থাকে

সব প্যানেলে একই নিয়ম (Admin-সহ): user নিজে লগআউট না করা পর্যন্ত লগইন থাকে। Admin → Billing Settings → "লগইন থাকার সময়" (`login_stay_days`): দিনের সংখ্যা, অথবা ০ = লাইফটাইম (ডিফল্ট)।

- **গোনা হয় ডিভাইসটা শেষ যেদিন ব্যবহার হয়েছে সেদিন থেকে।** নিয়মিত ব্যবহার হলে কখনো লগআউট হয় না; সংখ্যা কমালে এর চেয়ে বেশি দিন অব্যবহৃত ডিভাইস পরের বার লগইন পেজে যায়।
- **কীভাবে:** global middleware `ApplyLoginDuration` প্রতিটা অনুরোধে `session.lifetime`-এ `BillingSetting::loginDurationInMinutes()` বসায়। Remember-cookie ব্যবহার করা হয় না, কারণ তাতে ডিভাইস সীমায় বা প্রোফাইল থেকে মোছা session নিজে থেকেই আবার লগইন হয়ে যেত।
- **লাইফটাইমের সীমা:** ব্রাউজার (Chrome) cookie রাখে সর্বোচ্চ ৪০০ দিন, প্রতিবার ব্যবহারে নতুন করে গোনা - তাই একটানা ৪০০ দিনের বেশি অব্যবহৃত ব্রাউজারে আবার লগইন লাগতে পারে। ব্রাউজারের ডেটা মুছলেও তাই।
- **`SESSION_LIFETIME` এখন শুধু guest-দের জন্য** (`session.guest_lifetime`): কখনো লগইন না করা ভিজিটরের `sessions` row এর পরে মুছে যায় (`GuestPruningSessionHandler`), শুধু `SESSION_DRIVER=database`-এ।
- Suspend ও role-এর যাচাই প্রতিটা অনুরোধে হয়, তাই লম্বা লগইনে সেগুলো পাশ কাটানো যায় না।

### User-এর চার অবস্থা

| `status` | প্যানেলে ঢোকা | প্রশ্ন যোগ | টীকা |
|---|---|---|---|
| `pending` | শুধু "অনুমোদনের অপেক্ষায়" পেজ | না | শুধু নতুন Staff-এর |
| `active` | হ্যাঁ | হ্যাঁ | |
| `suspended` | হ্যাঁ (ড্যাশবোর্ড, earning ইত্যাদি দেখা যায়) | না | reactivation-এর আবেদন করতে পারে |
| `permanent_suspend` | না | না | |

কোথায় বলবৎ হয়:

- **প্যানেলে ঢোকা:** `User::canAccessPanel()` - role-এর প্যানেল মিলতে হবে এবং `permanent_suspend` হওয়া চলবে না।
- **Pending Staff ও School:** `EnsureAccountIsApproved` middleware (Staff ও School প্যানেলে) প্রতিটা অনুরোধ প্যানেলের `pending-approval` পেজে ফেরত পাঠায় (logout ছাড়া) - `User::isAwaitingApproval()`। School সেই পেজে স্কুলের তথ্য দেয় - [10-school-link.md](features/10-school-link.md)।
- **প্রশ্ন যোগ:** `QuestionPolicy::create()` শুধু `active` user-কে অনুমতি দেয়।

### DEV-LOGIN-BYPASS (শুধু লোকাল মেশিন)

`/dev-login/{user}` Google ছাড়া যেকোনো user হিসেবে লগইন করায়, যাতে পরিবর্তন ব্রাউজারে যাচাই করা যায়। এটা নিয়ম ১-এর একমাত্র ব্যতিক্রম, এবং অস্থায়ী।

- শুধু `APP_ENV=local` হলে রুটটা তৈরি হয়; অন্য পরিবেশে এর অস্তিত্ব নেই।
- **লাইভের `.env`-এ `APP_ENV` কখনো `local` রাখা যাবে না।**
- এর সব অংশ ও মুছে ফেলার ধাপ এক ফাইলে: [DEV-LOGIN-BYPASS.md](../../../DEV-LOGIN-BYPASS.md)।

বিস্তারিত: [00-architecture.md](#০৬-টেস্ট-ব্রাউজারে-যাচাই-ও-deploy)।

### কোড ও টেস্ট

| কী | কোথায় |
|---|---|
| Google login | `app/Http/Controllers/Auth/GoogleAuthController.php` |
| প্যানেলের সেটআপ | `app/Providers/Filament/*PanelProvider.php`, `App\Filament\Support\PanelDefaults` |
| প্যানেলে ঢোকার নিয়ম | `App\Models\User::canAccessPanel()` |
| Pending Staff/School | `App\Http\Middleware\EnsureAccountIsApproved`, পেজের base `Support\Pages\PendingApprovalPage` |
| Reactivation | `App\Models\ReactivationRequest` |

টেস্ট: `GoogleAuthTest`, `AdminPanelAccessTest`, `StaffPendingApprovalTest`, `SchoolAccountTest`, `TeacherSuspensionTest`, `ReactivationRequestTest`, `LogoutRedirectTest`, `DevLoginBypassTest`।

## ০.৪ Database - সম্পর্কের ছবি ও টেবিলের তালিকা

এই তালিকা migration চালানো ডেটাবেজ থেকে নেওয়া (২০২৬-১০-১০)। প্রতিটা টেবিলে `id`, `created_at`, `updated_at` আছে ধরে নিন, যদি না অন্য কিছু বলা থাকে। Laravel-এর নিজস্ব টেবিল (`cache`, `jobs`, `sessions`, `migrations`, `password_reset_tokens` ইত্যাদি) এখানে লেখা হয়নি।

লোকাল ও টেস্টে SQLite, লাইভে MySQL। ডেটাবেজ-নির্ভর SQL লিখলে মনে রাখুন লাইভের আগে সেটা MySQL-এ পরীক্ষিত না। → [00-architecture.md](#০৬-টেস্ট-ব্রাউজারে-যাচাই-ও-deploy)

### সম্পর্কের ছবি

```
academic_classes ─┐
                  ├─ class_subjects ── chapters ─┬─ topics
subjects ─────────┘                              └─ questions ── question_cq_parts
                                                       │
users ─┬─ questions (created_by)                       ├─ exam_questions ── exams ── exam_attempts ── attempt_answers
       ├─ exams (created_by)                           ├─ student_question_mistakes
       ├─ subscriptions ── subscription_plans          └─ teacher_question_stats
       ├─ payments ── referral_rewards
       ├─ wallet_transactions
       └─ staff_profiles / staff_earnings / staff_payouts

boards ── board_question_papers ─┬─ board_mcq_questions
                                 └─ board_cq_questions ── board_cq_question_parts
```

## ০.৫ কোন টেবিল কোন ফাইলে

প্রতিটা টেবিলের কলাম ও টীকা তার ফিচারের ফাইলে, "Database টেবিল" অংশে।

| ফাইল | ফিচার | টেবিল |
|---|---|---|
| [01-question-bank.md](features/01-question-bank.md) | প্রশ্নভাণ্ডার | `academic_classes`, `subjects`, `class_subjects`, `chapters`, `topics`, `questions`, `question_cq_parts`, `question_approval_logs`, `question_duplicate_matches`, `approved_duplicate_sets`, `approved_duplicate_set_members`, `question_sync_runs` |
| [02-past-papers.md](features/02-past-papers.md) | বিগত সালের প্রশ্নপত্র | `boards`, `board_question_papers`, `board_mcq_questions`, `board_mcq_stimuli`, `board_cq_questions`, `board_cq_question_parts`, `question_stimuli` |
| [03-exams.md](features/03-exams.md) | পরীক্ষা | `exams`, `exam_questions`, `exam_attempts`, `attempt_answers`, `question_sets`, `question_set_items` |
| [05-student-practice.md](features/05-student-practice.md) | শিক্ষার্থীর অনুশীলন | `student_question_mistakes`, `exam_board_mcq_questions` |
| [06-performance-analytics.md](features/06-performance-analytics.md) | পারফরম্যান্স বিশ্লেষণ | `teacher_question_stats` |
| [07-subscription.md](features/07-subscription.md) | Subscription ও পেমেন্ট | `subscription_plans`, `subscriptions`, `subscription_members`, `payments`, `wallet_transactions`, `referral_rewards`, `student_referrals`, `withdrawals`, `institution_names` |
| [09-staff-earnings.md](features/09-staff-earnings.md) | Staff-এর আয় | `staff_profiles`, `question_rates`, `staff_earnings`, `staff_payouts` |
| [10-school-link.md](features/10-school-link.md) | School সংযোগ | `school_profiles`, `school_result_pushes` |
| [11-app-and-offers.md](features/11-app-and-offers.md) | App ও অফার | `notifications`, `push_subscriptions`, `offers`, `offer_dismissals` |
| [12-guides.md](features/12-guides.md) | গাইড | `guides` |
| [13-admin-settings.md](features/13-admin-settings.md) | Admin সেটিংস | `billing_settings` |
| [14-user-management.md](features/14-user-management.md) | ব্যবহারকারী | `users`, `reactivation_requests` |

Laravel ও প্যাকেজের নিজস্ব টেবিল (আলাদা বিবরণ নেই): `sessions` (ডিভাইস সীমার জন্য `SESSION_DRIVER=database` লাগে - [07-subscription.md](features/07-subscription.md#৭৪-ডিভাইস-সীমা)), `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`, আর `spatie/laravel-permission`-এর `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`।

## ০.৬ টেস্ট, ব্রাউজারে যাচাই ও Deploy

সেটআপের ধাপ (লোকাল ও cPanel): [../README.md](../../../README.md)। এখানে আছে কাজ শেষ করার আগে কী যাচাই করতে হয়, আর যে ফাঁদগুলোতে ইতিমধ্যে পড়া হয়েছে।

### একটা পরিবর্তন শেষ করার আগে

1. `vendor/bin/pint --dirty --format agent` - PHP-র ফরম্যাট।
2. সংশ্লিষ্ট টেস্ট: `php artisan test --compact tests/Feature/<File>.php`।
3. পর্দায় দেখা যায় এমন পরিবর্তন হলে **ব্রাউজারে চালিয়ে দেখা** (নিচে)।
4. পুরো স্যুট: `php artisan test --compact`।
5. সংশ্লিষ্ট `docs/` ফাইল ও [CHANGELOG.md](CHANGELOG.md)।

### টেস্ট

- Pest, প্রায় সবই `tests/Feature/`-এ। ডেটাবেজ: SQLite, মেমরিতে (`phpunit.xml`)।
- নতুন টেস্ট: `php artisan make:test --pest <Name>`; model বানাতে factory ব্যবহার করুন।
- Filament-এর পেজ `livewire()` দিয়ে পরীক্ষা হয়। Admin ছাড়া অন্য প্যানেলের custom পেজে আগে `Filament::setCurrentPanel(Filament::getPanel('teacher'))` লাগে।

#### কোন টেস্ট কী পাহারা দেয়

| বিষয় | টেস্ট |
|---|---|
| লগইন, প্যানেলে ঢোকা, user-এর অবস্থা | `GoogleAuthTest`, `AdminPanelAccessTest`, `StaffPendingApprovalTest`, `TeacherSuspensionTest`, `ReactivationRequestTest`, `LogoutRedirectTest` |
| প্রশ্নের visibility ও নিয়ম | `TeacherStaffQuestionVisibilityTest`, `QuestionModelTest`, `QuestionSoftDeleteTest`, `CqMarksSyncTest`, `AdminQuestionResourceTest` |
| প্রশ্নের কার্ড পেজ | `QuestionBankCardBrowserTest`, `TeacherQuestionBankCardBrowserTest`, `StaffQuestionBankCardBrowserTest`, `TopicTest`, `TopicResourceTest`, `ChapterResourceTest`, `AcademicHierarchyResourcesTest` |
| JSON ইমপোর্ট | `QuestionJsonImportTest` |
| Dynamic difficulty | `QuestionDynamicDifficultyTest` |
| পরীক্ষা তৈরি ও নিজের pending প্রশ্ন | `TeacherSelectQuestionsTest`, `TeacherExamResourceTest`, `TeacherOwnPendingQuestionsOnExamTest` |
| পরীক্ষা দেওয়া, গ্রেডিং, উত্তর প্রকাশ | `GuestExamFlowTest`, `StudentExamFlowTest`, `ExamAttemptGradingTest`, `ExamAnswerReleaseTest`, `ExamModelTest` |
| ফলাফল ও প্রিন্ট | `TeacherExamResultsTest`, `TeacherExamPrintTest` |
| ভুলের অনুশীলন, Teacher-এর পরিসংখ্যান | `StudentMistakePracticeTest`, `TeacherQuestionStatsTest` |
| Subscription, পেমেন্ট, referral, wallet | `SubscriptionLimitServiceTest`, `SubscriptionPurchaseServiceTest`, `SubscriptionPurchaseFlowTest`, `SubscriptionResourcesTest`, `ReferralTest`, `StaffReferralTest`, `ReferralReportTest`, `UserReportTest`, `WalletServiceTest`, `OtpServiceTest` |
| Staff-এর আয় | `StaffPayrollTest`, `StaffPayoutTest`, `StaffPayrollResourcesTest` |
| বোর্ড প্রশ্নপত্র | `BoardQuestionPaperModelTest`, `BoardQuestionPaperResourceTest` |
| ড্যাশবোর্ড | `TeacherDashboardWidgetsTest`, `StaffDashboardWidgetsTest` |
| N+1 ও query-সংখ্যা | `QueryCountTest`, `AggregateQueriesTest` (আর ফিচারের নিজের টেস্টে) |
| অনুবাদ | `LocaleSwitchTest` |
| লোকাল login বাইপাস | `DevLoginBypassTest` |

#### Query-সংখ্যার নিয়ম

তালিকা বা খাতা জমার মতো কাজে query-সংখ্যা সারির সংখ্যার সাথে বাড়া চলবে না। প্রতি-সারির মান তালিকার query-তেই হিসাব করুন (`withCount`, `withSum`, `withExists`, subselect)। পাহারার ধরন: অল্প সারি ও বেশি সারিতে একই কাজ চালিয়ে query-সংখ্যা সমান কি না দেখা (`QueryCountTest`)। প্রথম অনুরোধের এককালীন query (যেমন সেটিংস একবার পড়া) তুলনার আগে চালিয়ে নিন।

#### অনুবাদের নিয়ম

`LocaleSwitchTest` `app/` ও `resources/views`-এর প্রতিটা `__('...')` ও `trans_choice('...')` বাক্য কোডে **যেমন লেখা আছে তেমন** `lang/bn.json`-এ খোঁজে। তাই:

- প্রতিটা নতুন বাক্যের বাংলা একই পরিবর্তনে যোগ করুন।
- বাক্যের ভেতরে escape রাখবেন না (`\\\\`, `\'`); দরকার হলে placeholder ব্যবহার করুন: `__('… (:twice, not \frac)', ['twice' => '\\\\frac'])`।

### ব্রাউজারে যাচাই

টেস্ট পাস করা মানে পেজ ঠিক দেখাচ্ছে তা না। প্রথমবার ব্রাউজারে চালিয়েই দুটো ত্রুটি পাওয়া গেছে যা কোনো টেস্ট ধরেনি: dark mode-এ অদৃশ্য একটা বাটন, আর তালিকা নতুন করে আঁকার পর না-আঁকা সূত্র।

ব্যবস্থাটা দুই অংশে। এর প্রতিটা অংশ (রিপোজিটরির ভেতরে ও বাইরে) আর মুছে ফেলার ধাপ এক ফাইলে: [DEV-LOGIN-BYPASS.md](../../../DEV-LOGIN-BYPASS.md)। মুছতে চাইলে Claude-কে লিখুন "বাইপাস মুছে দাও"।

**১. DEV-LOGIN-BYPASS (রিপোজিটরির ভেতরে)** - `/dev-login/{user}` Google ছাড়া লগইন করায়। শুধু `APP_ENV=local` হলে রুটটা তৈরি হয়।

**২. `D:\project\qb-browser-check\` (রিপোজিটরির বাইরে)** - headless Chrome চালানোর স্ক্রিপ্ট (`browser.mjs`), প্রতিটা ফ্লোর চেক (`checks/`), নিজস্ব SQLite ডেটাবেজ, স্ক্রিনশট। কীভাবে চালাতে হয় তার পুরো বিবরণ ওই ফোল্ডারের `NOTES.md`-এ।

সংক্ষেপে: আলাদা ডেটাবেজ নিয়ে পোর্ট ৮০০১-এ একটা সার্ভার চালানো হয়, চেকের স্ক্রিপ্ট `http://127.0.0.1:8001/dev-login/<id>` দিয়ে ঢুকে পেজে ক্লিক করে ও স্ক্রিনশট নেয়। Developer-এর নিজের ডেটাবেজে হাত পড়ে না।

**যা এভাবে যাচাই হয় না:** লাইভ সার্ভার (সেখানে বাইপাস নেই), আর আসল Google login-এর ধাপ।

### Deploy

`deploy.sh` একটাই ফাইল, যেখানে চলে সেই অনুযায়ী কাজ করে (cPanel-এর PHP 8.3 `/opt/cpanel/ea-php83/...` থাকলে সার্ভার, নইলে নিজের কম্পিউটার):

- **নিজের কম্পিউটারে** (Git Bash-এ ডাবল-ক্লিক, বা `bash deploy.sh live|test|both`; কিছু না দিলে জিজ্ঞেস করে): `dev` branch-এ, সব commit ও push করা, আর GitHub-এর চেয়ে পিছিয়ে নেই কিনা যাচাই → `npm run build` → `public/build` zip → SSH-এ (`nextfusi@nextfusion.top`, port 41) আপলোড করে `~/<domain>/public/build`-এ বসানো (`manifest.json` না থাকলে পুরনোটা অক্ষত) → সেখানে `deploy.sh` চালানো। সাইট: লাইভ `qbank.nextfusion.top`, টেস্ট `qbank-test.nextfusion.top`; "দুটোই" দিলে আগে টেস্ট, টেস্ট ব্যর্থ হলে লাইভে যায় না। Next Fusion-এর `nextfusion.top.sh`-এর একই ধাঁচ।
- **সার্ভারে:** `git pull` → `composer install` → maintenance mode → `migrate --force` → cache পরিষ্কার ও পুনর্গঠন → queue restart → maintenance mode বন্ধ।

#### Cron (queue চালানোর জন্য, একবার বসাতে হয়)

পেছনের ডুপ্লিকেট যাচাই queue-তে চলে (`QUEUE_CONNECTION=database`)। Worker চালায় cPanel → Cron Jobs-এর একটা লাইন, সাইটপ্রতি একটা (লাইভ ও টেস্ট আলাদা lock ফাইলে) - প্রতি মিনিটে চেষ্টা করে, কিন্তু `flock` একটা চলার সময় আরেকটা শুরু হতে দেয় না; worker ~৫৫ মিনিট পর নিজে থামে, পরের মিনিটে নতুনটা শুরু হয়:

```
* * * * * /usr/bin/flock -n /tmp/nextfusi_queue_qbank.lock /usr/local/bin/ea-php83 /home/nextfusi/qbank.nextfusion.top/artisan queue:work --max-time=3330 --tries=3 --sleep=1 --timeout=600 >> /home/nextfusi/qbank.nextfusion.top/storage/logs/queue-worker.log 2>&1
* * * * * /usr/bin/flock -n /tmp/nextfusi_queue_qbank_test.lock /usr/local/bin/ea-php83 /home/nextfusi/qbank-test.nextfusion.top/artisan queue:work --max-time=3330 --tries=3 --sleep=1 --timeout=600 >> /home/nextfusi/qbank-test.nextfusion.top/storage/logs/queue-worker.log 2>&1
```

`--timeout=600` লাগে, কারণ আগে থেকে থাকা প্রশ্নে খোঁজার job (অধ্যায়প্রতি) বড় অধ্যায়ে ৬০ সেকেন্ডের বেশি নিতে পারে। কোনো scheduled কাজ নেই, তাই `schedule:run` লাগে না। Cron না বসালে নতুন প্রশ্ন "ডুপ্লিকেট যাচাই চলছে"-তে আটকে থাকবে - pool-এ বা পরীক্ষায় যাবে না। আটকে আছে কি না Admin-এর "সম্ভাব্য ডুপ্লিকেট" পেজের "যাচাই চলছে" ফিল্টারে দেখা যায়; ব্যর্থ job `failed_jobs`-এ।

প্রথমবার deploy-এর পরে একবার আগে থেকে থাকা প্রশ্নে খোঁজা: পেজের "আগে থেকে থাকা প্রশ্নে ডুপ্লিকেট খুঁজুন", অথবা SSH থাকলে `php artisan questions:screen-duplicates` (approved-নয় এমন প্রশ্ন)। Approved প্রশ্নের জন্য "Approved প্রশ্নে ডুপ্লিকেট" পেজের "ডুপ্লিকেট খুঁজুন" - একই worker-এ batch হিসেবে চলে (`job_batches` টেবিল আগে থেকেই আছে)।

লাইভ থেকে টেস্টে প্রশ্ন আনাও (টেস্ট সার্ভারে) এই worker-এ চলে; এর job নিজের সময়সীমা ৩০ মিনিট রাখে (`FetchFromLiveServer::$timeout`, worker-এর `--timeout`-এর চেয়ে আগে খাটে)। দুই সার্ভারের `.env`-এ `QUESTION_SYNC_*` বসাতে হয় - [01-question-bank.md](features/01-question-bank.md#১১৫-লাইভ-সার্ভার-থেকে-টেস্ট-সার্ভারে-প্রশ্ন-আনা); `config:cache` থাকলে `.env` বদলের পর আবার cache করতে হয়।

#### শুরুর দামের তালিকা (subscription plan)

লোকালের `SubscriptionPlanSeeder`-এর plan-গুলো লাইভে আলাদা কিছু না করেই আসে: migration `seed_starting_subscription_plans` deploy-এর `migrate --force`-এ একবার seeder চালায়। তখন ডেটাবেজে কোনো শ্রেণি না থাকলে কিছু করে না, আর কোনো plan-এর শ্রেণির নাম না মিললে শুধু সেই plan বাদ যায় (`storage/logs/laravel.log`-এ সতর্কতা)। সেই ক্ষেত্রে শ্রেণি ঠিক করার পর SSH থেকে আবার চালানো যায় - আগের plan বদলায় বা দুবার হয় না:

```bash
php artisan db:seed --class=SubscriptionPlanSeeder --force
```

#### যা `deploy.sh` করে না

**সার্ভারে হাতে চালালে frontend build।** `public/build` Git-এ যায় না। নিজের কম্পিউটার থেকে `deploy.sh` চালালে build নিজে থেকেই যায়; কিন্তু সার্ভারে SSH-এ সরাসরি `bash deploy.sh` চালালে শুধু কোড বদলায়, পুরনো CSS/JS থেকে যায়। এটা একবার ঘটেছে: JSON ইমপোর্টের modal লোকালে ঠিক ছিল (কারণ `npm run dev` চলছিল), লাইভে ভাঙা। তাই `resources/css` বা `resources/js` বদলালে সবসময় নিজের কম্পিউটার থেকে deploy করুন।

#### Deploy-এর আগে দেখে নিন

- **লাইভের `.env`-এ `APP_ENV=production`।** `local` থাকলে `/dev-login` রুট লাইভেও খুলে যাবে।
- **ডেটাবেজের ব্যাকআপ**, বিশেষ করে migration ডেটা বদলালে। দুটো migration পুরনো খাতা হিসাবে তোলে (`add_dynamic_difficulty_tracking`, `add_mistake_practice_and_teacher_question_stats`); খাতা অনেক হলে এগুলো সময় নেয়, আর ততক্ষণ সাইট maintenance mode-এ থাকে।
- **Google OAuth-এর redirect URI** লাইভের ডোমেইনে ঠিক আছে কি না (README দেখুন)।
- **Push-এর VAPID key** লাইভের `.env`-এ (`VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, `VAPID_SUBJECT`): প্রথমবার `php artisan webpush:vapid`, তারপর কখনো বদলাবেন না। আর `public/images/pwa/`-এর icon তিনটা সার্ভারে আপলোড হয়েছে কিনা (আসল লোগো এলে একই নামে বদলে)। Push ও app-এর install শুধু HTTPS-এ চলে। → [11-app-and-offers.md](features/11-app-and-offers.md)

### জানা ফাঁদ

| ফাঁদ | কী মনে রাখতে হবে |
|---|---|
| SQLite বনাম MySQL | লোকাল ও টেস্ট SQLite, লাইভ MySQL। তারিখ দিয়ে grouping, `LIKE`-এর escape, raw SQL, একই টেবিল থেকে subquery নিয়ে `UPDATE` - এগুলো লাইভে প্রথমবার চলে। যতটা সম্ভব query builder ব্যবহার করুন। |
| `php artisan serve` ও পরিবেশ-চলক | এটা `.env` আবার পড়ে; শেলে দেওয়া `DB_DATABASE` উপেক্ষা হতে পারে। ব্রাউজার-চেকের সার্ভার তাই `php -S` দিয়ে চালানো হয়। |
| Livewire-এর পুনরায় আঁকা | Livewire একটা তালিকা নতুন করে আঁকলে উপাদানগুলো রেখে ভেতরের লেখা বদলায়। ব্রাউজারে যোগ করা "হয়ে গেছে" ধরনের class-এ ভরসা করা যায় না; `katex-embeds.js` তাই সূত্র আঁকা হয়েছে কি না তার ভেতরের উপাদান দেখে ঠিক করে। |
| Filament-এ enum-এর select | `options(Enum::class)` দেওয়া ঘর `$get()`-এ enum নিজেই ফেরত দেয়, তার `->value` না; দুটোই সামলাতে হয়। |
| Filament-এর disabled ঘর | Disabled ঘরের মান ফর্ম থেকে আসে না। (difficulty ঘর disabled হলে নতুন সংস্করণ তাই আগেরটার difficulty নেয়।) |
| Dark mode | প্যানেল dark mode-এ চলে; নিজের `qb-*` ক্লাসে হালকা background দিলে তার ওপর প্যানেলের বাটনের লেখা অদৃশ্য হতে পারে। |
| Windows-এ OpenSSL | `webpush:vapid` ও push পাঠানো (প্রতিটা বার্তা নতুন key বানায়) Windows-এর PHP-তে "Unable to create the key" দিতে পারে: `OPENSSL_CONF` চলকে PHP-র `openssl.cnf`-এর পথ দিন (Laragon-এ `D:/laragon/bin/php/php-8.3/extras/ssl/openssl.cnf`)। Linux সার্ভারে লাগে না। |
| `Collection::each()` | Callback `false` ফেরত দিলে লুপ থেমে যায়; `&&` দিয়ে এক লাইনে লিখলে এটা অজান্তে ঘটে। |

### CLAUDE.md-এর সাথে কোডের অমিল

ডকুমেন্টেশন লেখার সময় (২০২৬-১০-১০) কোড মিলিয়ে এগুলো পাওয়া গেছে। এই ফোল্ডারের ফাইলগুলো কোডের বর্তমান অবস্থা লিখেছে; CLAUDE.md এখনো বদলানো হয়নি।

| CLAUDE.md যা বলে | কোডে যা আছে |
|---|---|
| Laravel 11 | Laravel 13 |
| Filament Shield, `maatwebsite/laravel-excel`, `spatie/laravel-pdf`/DomPDF ব্যবহার হচ্ছে | কোনোটাই ইনস্টল করা নেই |
| `users.password_hash` | কলামের নাম `password` |
| পরীক্ষায় প্রশ্ন attach-এ model-level Observer যাচাই (নিয়ম ২.৪) | এমন Observer নেই |
| Versioning-এর লজিক `QuestionObserver`-এ (নিয়ম ৪) | `Question::createRevisionWith()`-এ |
| CQ-র নম্বর `QuestionObserver` ও `BoardCqQuestionObserver`-এ sync হয় | `SyncsMarksFromParts` trait-এ; `BoardCqQuestionObserver` নেই |
| Super Admin `AdminResource` থেকে নতুন Admin বানায় | `AdminResource` নেই |
| Admin-এর resource `app/Filament/Admin/Resources/`-এ; Admin-এর `ExamResource` আছে | `app/Filament/Resources/`-এ; Admin-এর `ExamResource` নেই |
| "প্রস্তাবিত" ফোল্ডার কাঠামো | আসল কাঠামো [00-architecture.md](#০২-architecture)-এ |

আরেকটা আচরণগত ফাঁক: rejected প্রশ্ন এডিট করলে তার status `pending`-এ ফেরে না ([01-question-bank.md](features/01-question-bank.md))।
