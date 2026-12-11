# ১৫. পাঁচ প্যানেলের কাঠামো - Developer Reference

ব্যবহারকারী নির্দেশিকা: [Admin](../user-guide/panels/admin-panel.md) · [Teacher](../user-guide/panels/teacher-panel.md) · [Staff](../user-guide/panels/staff-panel.md) · [Student](../user-guide/panels/student-panel.md) · [School](../user-guide/panels/school-panel.md)

Auth, লগইন ও middleware: [00-architecture.md](00-architecture.md#০৩-authentication-ও-প্যানেলে-ঢোকা)। প্যানেলগুলোর শেয়ার করা অংশ: [00-architecture.md](00-architecture.md#প্যানেলগুলোর-শেয়ার-করা-অংশ-appfilamentsupport)।

## সূচিপত্র

- [১৫.১ এক নজরে](#১৫১-এক-নজরে)
- [১৫.২ সব প্যানেলের অভিন্ন অংশ (`PanelDefaults`)](#১৫২-সব-প্যানেলের-অভিন্ন-অংশ-paneldefaults)
- [১৫.৩ Admin panel](#১৫৩-admin-panel)
- [১৫.৪ Teacher panel](#১৫৪-teacher-panel)
- [১৫.৫ Staff panel](#১৫৫-staff-panel)
- [১৫.৬ Student panel](#১৫৬-student-panel)
- [১৫.৭ School panel](#১৫৭-school-panel)
- [১৫.৮ জানা সমস্যা ও সতর্কতা](#১৫৮-জানা-সমস্যা-ও-সতর্কতা)

---

## ১৫.১ এক নজরে

| প্যানেল | Provider | Path | লগইন | ডিফল্ট ভাষা | রঙ | Approve লাগে |
|---|---|---|---|---|---|---|
| Admin | `AdminPanelProvider` (`->default()`) | `/admin` | email + password, password reset | English (`UserRole::Admin->defaultLocale()`) | Amber | - |
| Teacher | `TeacherPanelProvider` | `/teacher` | শুধু Google | বাংলা | Blue | না |
| Staff | `StaffPanelProvider` | `/staff` | শুধু Google | বাংলা | Amber | হ্যাঁ (`EnsureAccountIsApproved`) |
| Student | `StudentPanelProvider` | `/student` | শুধু Google | বাংলা | Indigo | না |
| School | `SchoolPanelProvider` | `/school` | শুধু Google | বাংলা | Teal | হ্যাঁ (`EnsureAccountIsApproved`) |

- Provider: `app/Providers/Filament/`। প্রতিটা `PanelDefaults::apply($panel, $id, …)` দিয়ে শুরু, তারপর নিজের discover/resources/pages।
- প্রশ্নের editor-এর JS/CSS: `QuestionEditorAssets::registerOn()` (Admin, Teacher, Staff, School); Student শুধু সূত্র দেখায় - `registerKatexRendererOn()`।
- Navigation group: `App\Filament\Support\NavigationGroup` (QuestionBank, People, Payroll, Billing, Exams, Practice, Account) - লেবেল closure-এ, তাই দর্শকের ভাষায়।
- Role ও প্যানেলের মিল `User::canAccessPanel()` / `UserRole::panelId()`।

## ১৫.২ সব প্যানেলের অভিন্ন অংশ (`PanelDefaults`)

`App\Filament\Support\PanelDefaults::apply()`:

| কী | বিস্তারিত |
|---|---|
| `id` ও `path` | একই মান। `id` সবার আগে - Filament component cache id দিয়ে খোঁজে; পরে বসালে টেস্ট পাস করে কিন্তু আসল request-এ সাইট ভাঙে |
| Theme | `resources/css/filament/admin/theme.css` (সব প্যানেলে একটা) |
| বেল | `databaseNotifications()`, polling `120s` - [performance.md](performance.md) |
| Dashboard | Teacher ও Student নিজের `Dashboard` (ফিল্টারসহ, `Support\Pages\FilteredDashboard`), বাকিরা Filament-এর |
| সাহায্য | `HelpCenter` - Admin ছাড়া সব প্যানেলে ([12-guides.md](features/12-guides.md)) |
| Widget | `QuestionBankGrowthWidget` ("ডেটাবেজ আপডেট!", sort 50) সব ড্যাশবোর্ডে |
| `HEAD_END` hook | `<x-pwa-head>` - [11-app-and-offers.md](features/11-app-and-offers.md) |
| `PAGE_START` hook (শুধু dashboard) | অফার ব্যানার + "শুরু করুন" তালিকা + push prompt - Admin ছাড়া |
| `PAGE_HEADER_ACTIONS_BEFORE` hook | "কীভাবে করবেন?" বাটন (`GuidePage::forScopes()`) - Admin ছাড়া |
| Middleware | `SetLocale` (Admin-এ `:en` ডিফল্ট), session, CSRF ইত্যাদি; `authMiddleware` `Authenticate` - Staff ও School তার পরে `EnsureAccountIsApproved` যোগ করে |

## ১৫.৩ Admin panel

- Resource: `app/Filament/Resources/` (discover), Page: `app/Filament/Pages/`, Widget: `app/Filament/Widgets/`।
- Dashboard: Filament-এর ডিফল্ট + `QuestionBankGrowthWidget`। `UserReportStatsWidget` শুধু `Pages\UserReport`-এ।

**Navigation:**

| Group | আইটেম | Class |
|---|---|---|
| Question Bank | Questions | `Resources\Questions\QuestionResource` |
| | Subjects | `Resources\Subjects\SubjectResource` |
| | Paper Sources | `Resources\Boards\BoardResource` |
| | Past papers | `Resources\BoardQuestionPapers\BoardQuestionPaperResource` |
| | Possible duplicates | `Pages\DuplicateQuestions` |
| | Duplicates among approved questions | `Pages\ApprovedDuplicates` |
| | Share with the test server / Fetch from the live server | `Pages\QuestionSharing` / `Pages\FetchQuestionsFromLive` - শুধু Super Admin, `.env` অনুযায়ী একটা ([01-question-bank.md](features/01-question-bank.md)) |
| People | Teachers / Staffs / Schools | `TeacherResource`, `StaffResource`, `SchoolResource` |
| | Users | `Pages\UserReport` |
| | Reactivation Requests | `ReactivationRequestResource` |
| Payroll | Question Rates / Staff Payouts / Withdrawals | `QuestionRateResource`, `StaffPayoutResource`, `WithdrawalResource` |
| Billing | Subscription Plans / Subscriptions / Payments / Wallet Transactions / Offers | `SubscriptionPlanResource`, `SubscriptionResource`, `PaymentResource`, `WalletTransactionResource`, `OfferResource` |
| | Billing Settings | `Pages\BillingSettings` ([13-admin-settings.md](features/13-admin-settings.md)) |
| | Referral Report | `Pages\ReferralReport` |
| Account | Guides | `GuideResource` |

## ১৫.৪ Teacher panel

Resource/Page/Widget: `app/Filament/Teacher/` (discover)। প্রিন্ট, ফলাফল, CSV, প্রিন্ট সেটিং আর OMR-এর সাধারণ route `TeacherPanelProvider::examPaperRoutes()` (`authenticatedRoutes`) - School-ও এটাই ব্যবহার করে।

**Navigation:**

| Group | আইটেম | Class |
|---|---|---|
| প্রশ্ন ব্যাংক | প্রশ্ন তৈরি করুন | `Pages\SelectQuestions` (picker `Support\Pages\QuestionPickerPage`) |
| | আমার প্রশ্ন | `Resources\Questions\QuestionResource` |
| | প্রশ্নসেট | `Resources\QuestionSets\QuestionSetResource` |
| পরীক্ষা | পরীক্ষা | `Resources\Exams\ExamResource` (তালিকা `ExamsTable`, `ExamResults`, `ExamQuestionAnalysis`) |
| | বিগত সালের প্রশ্ন | `Pages\PastPapers` |
| | OMR চেক / OMR শীট তৈরি | `OmrCheckResource`, `OmrSheetResource` |
| একাউন্ট | আমার প্রোফাইল / আমার সাবস্ক্রিপশন / প্রতিষ্ঠানের নাম / রেফারেল ও কমিশন | `MyProfile`, `MySubscription`, `InstitutionNames`, `ReferralsAndCommission` (সবগুলো `Support\Pages\*Page`-এর subclass) |
| - | পুনরায় চালুর অনুরোধ | `RequestReactivation` - শুধু suspended হলে |
| - | সাহায্য | `HelpCenter` |

মেনুতে নেই: `StudentPerformanceReport` (`/teacher/students/{student}/performance`)।

**Dashboard** (`Teacher\Pages\Dashboard`, ফিল্টার "ক্লাসের বিশ্লেষণ"):

| Sort | Widget | দেখায় |
|---|---|---|
| -10 | `TeacherSuspensionNoticeWidget` | suspended হলে নোটিস ও অনুরোধের বাটন |
| 1 | `TeacherSubscriptionWidget` | আমার plan ও ব্যবহার |
| 2 | `TeacherStatsOverviewWidget` | মোট পরীক্ষা, এই মাসের পরীক্ষা ব্যবহার, মোট অংশগ্রহণ |
| 3 | `TeacherQuickActionsWidget` | পরীক্ষা তৈরি, প্রশ্ন লেখা ইত্যাদি |
| 4 | `TeacherRecentExamsWidget` | সাম্প্রতিক পরীক্ষা (প্রশ্নগুলো দেখুন, এডিট) |
| 5 | `TeacherRecentQuestionsWidget` | সাম্প্রতিক প্রশ্ন |
| 6 | `TeacherAnalyticsLockedWidget` / `TeacherClassTrendChartWidget` | plan না থাকলে লক, থাকলে ক্লাসের ট্রেন্ড |
| 7–9 | `TeacherClassWeakChaptersWidget`, `TeacherStudentsNeedingAttentionWidget`, `TeacherStudentsPerformanceWidget` | [06-performance-analytics.md](features/06-performance-analytics.md) |

## ১৫.৫ Staff panel

Resource/Page/Widget: `app/Filament/Staff/` (discover); `authMiddleware` + `EnsureAccountIsApproved` (approve না হলে `PendingApprovalNotice`)।

**Navigation:** প্রশ্ন ব্যাংক → প্রশ্ন, বিগত সালের প্রশ্ন; আমার আয় (`MyEarnings`); আমার প্রোফাইল; পুনরায় চালুর অনুরোধ (suspended হলে); সাহায্য।

মেনুতে নেই: `ApprovedQuestionsBreakdown`, `PendingQuestionsBreakdown`, `MonthlyEarnings`, `PayoutHistory`, `PendingApprovalNotice`।

**Dashboard:**

| Sort | Widget | দেখায় |
|---|---|---|
| -10 | `StaffSuspensionNoticeWidget` | suspended নোটিস |
| 2 | `StaffStatsOverviewWidget` | এই মাসের আয়, সর্বমোট আয়, বকেয়া |
| 3 | `StaffQuickActionsWidget` | "প্রশ্ন যোগ করুন" |
| 4 | `StaffEarningsTrendChartWidget` | গত ৬ মাসের আয় |
| 5 | `StaffRecentQuestionsWidget` | সাম্প্রতিক প্রশ্ন |
| 6 | `StaffQuestionRatesWidget` | বর্তমান রেট |

## ১৫.৬ Student panel

Resource/Page/Widget: `app/Filament/Student/` (discover) + Performance widget-গুলো `->widgets()` দিয়ে।

**Navigation:**

| Group | আইটেম | Class |
|---|---|---|
| পরীক্ষা | পরীক্ষায় যোগ দিন / আমার ফলাফল | `JoinExam`, `MyResults` |
| অনুশীলন | অটো-জেনারেট প্র্যাকটিস পরীক্ষা / নিজের প্র্যাকটিস পরীক্ষা বানান / আমার ভুলগুলো অনুশীলন / বিগত সালের প্রশ্ন | `GeneratePracticeExam`, `BuildPracticeExam`, `PractiseMistakes`, `PastPapers` |
| একাউন্ট | আমার প্রোফাইল / আমার সাবস্ক্রিপশন / রেফারেল ও কমিশন | `MyProfile`, `MySubscription`, `ReferralsAndCommission` |
| - | সাহায্য | `HelpCenter` |

মেনুতে নেই: `TakeExamPage`, `ExamResultPage`।

**Dashboard** (`Student\Pages\Dashboard`, ফিল্টার "বিশ্লেষণ কোন পরীক্ষা থেকে"): `StudentAnalyticsLockedWidget` (1, plan না থাকলে) অথবা `PerformanceStatsWidget` (1), `ScoreTrendChartWidget` (2), `DifficultyChartWidget` (3), `SubjectPerformanceWidget` (4); তারপর `StudentWeakChaptersWidget` (5, ফ্রি)।

## ১৫.৭ School panel

Discover শুধু `app/Filament/School/Pages`; বাকি Teacher-এর class সরাসরি নিবন্ধিত - নতুন কপি নেই, link `Support\CurrentPanel` দিয়ে যে প্যানেলে খোলা সেখানকার:

- Resources: `ExamResource`, `OmrCheckResource`, `OmrSheetResource`, `QuestionResource` (Teacher-এর)
- Pages: `Teacher\Pages\SelectQuestions` + নিজের `SchoolConnection`, `SendToSchoolResults` (মেনুতে নেই), `MySubscription`, `InstitutionNames`, `PendingApproval`
- `authMiddleware` + `EnsureAccountIsApproved`; route `TeacherPanelProvider::examPaperRoutes()`

**Navigation:** প্রশ্ন ব্যাংক → প্রশ্ন তৈরি করুন, আমার প্রশ্ন; পরীক্ষা → পরীক্ষা, OMR চেক, OMR শীট তৈরি; একাউন্ট → স্কুল সফটওয়্যারের সংযোগ, আমার সাবস্ক্রিপশন, প্রতিষ্ঠানের নাম; সাহায্য।

প্রশ্নসেট, রেফারেল ও wallet School-এ নেই (`UserRole::keepsQuestionSets()`, `holdsWallet()`)। বিস্তারিত: [10-school-link.md](features/10-school-link.md)।

## ১৫.৮ জানা সমস্যা ও সতর্কতা

- `AdminPanelProvider`-এর comment বলে নতুন Admin প্যানেলের ভেতর থেকে (`AdminResource`) বানানো হয়, কিন্তু এমন resource নেই। প্রথম Super Admin আসে `SuperAdminSeeder` থেকে; বাকি Admin এখন শুধু seeder/tinker দিয়ে।
- নতুন Teacher page বা resource School-এ লাগলে `SchoolPanelProvider`-এ হাতে যোগ করতে হয় - School discover করে শুধু নিজের Pages।
- `PanelDefaults::apply()`-এ `->id()` সরানো বা নিচে নামানো যাবে না (ওপরে কারণ)।
