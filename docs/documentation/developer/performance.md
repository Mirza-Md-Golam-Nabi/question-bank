# Performance ও Query: রিভিউ, যা ঠিক হয়েছে, যা বাকি

প্রথম রিভিউ: ২০২৬-১১-২৬। এই ফাইলে তিনটা অংশ:

1. **রিভিউর ফলাফল:** কী ভালো আছে আর কী সমস্যা পাওয়া গেছে।
2. **ঠিক করা কাজ:** কোনটা কবে, কীভাবে ঠিক হয়েছে।
3. **পরে করার তালিকা:** যা এখনো বাকি, কেন বাকি, আর কীভাবে করতে হবে।

নতুন কিছু ঠিক হলে তালিকা ৩ থেকে তুলে ২-এ নিন। নতুন সমস্যা পেলে ৩-এ যোগ করুন।

---

## ১. রিভিউর ফলাফল (২০২৬-১১-২৬)

### কীভাবে যাচাই করা হয়েছে

- গুরুত্বপূর্ণ পথগুলোর কোড পড়া হয়েছে: পরীক্ষা দেওয়া ও জমা, "প্রশ্ন বাছাই" picker, Filament টেবিল, middleware, migration-এর index, Vite-এর asset আর deploy script।
- পুরো টেস্ট স্যুট (১৩১৪টা টেস্ট) একবার অস্থায়ী lazy-load লগার চালু রেখে চালানো হয়েছে। লগারটা `Model::preventLazyLoading()` আর `handleLazyLoadingViolationUsing()` দিয়ে বানানো, আর প্রতিটা lazy-load কোন ফাইলের কোন লাইনে হলো তা লিখে রাখে। পুরো স্যুটে মাত্র ৪টা জায়গা ধরা পড়েছে (নিচে ২.২ ও ২.৫)।
- **যা যাচাই হয়নি:**
  - প্রতিটা ফাইলের প্রতিটা লাইন পড়া হয়নি। টেস্টে যে পথ চলে না, সেখানের N+1 লগারে ধরা পড়েনি।
  - MySQL-এ `EXPLAIN` চালানো হয়নি, কারণ লোকাল আর টেস্ট SQLite-এ চলে।
  - লাইভ সার্ভারে আসলে কোন header যায়, দেখা হয়নি।

### যা ভালোভাবে করা আছে

- **`QueryCountTest`** কয়েকটা পেজে নিশ্চিত করে যে সারি বাড়লেও query-র সংখ্যা বাড়ে না। নতুন তালিকা-পেজ বানালে এখানে একটা টেস্ট যোগ করুন।
- **`BillingSetting::current()`** প্রতি রিকোয়েস্টে একবারই পড়া হয় (container-এ রাখা)। ব্যয়বহুল হিসাবে `once()` ব্যবহার হয়েছে, আর `QuestionBankGrowth` cache থেকে আসে।
- **Filament টেবিলগুলোতে** `with()`, `counts()` ও `withExamUsage()` আছে। Blade-এ কোনো সরাসরি query নেই।
- **লেখার কাজ bulk-এ হয়:** difficulty (`QuestionDifficultyTracker`), ভুলের তালিকা (`StudentMistakeTracker` - `upsert`) আর গ্রেডিং - কোনোটাই লুপে একটা একটা করে না।
- **Auto-Generate** আগে শুধু ID তুলে PHP-তে random বাছে, পুরো row-তে `ORDER BY RAND()` চালায় না।
- **"প্রশ্ন বাছাই":** বাছাই ব্রাউজারের `localStorage`-এ থাকে, তালিকা paginated।
- **পরীক্ষার উত্তর** deferred `wire:model` দিয়ে যায়, অর্থাৎ শুধু জমা দেওয়ার সময় সার্ভারে।
- **মূল টেবিলে composite index আছে:** `questions` (`chapter_id, status, is_latest`; duplicate lookup; `created_by, is_private, is_latest`), `exam_attempts`, `attempt_answers`, `subscriptions`, `payments`।
- **Deploy** (`deploy.sh`) চালায় `optimize`, `filament:optimize` আর `composer install --optimize-autoloader`।

### পাওয়া সমস্যা (গুরুত্ব অনুযায়ী)

| # | সমস্যা | কোথায় | প্রভাব |
|---|---|---|---|
| P1 | CKEditor-এর পুরো build (~১.৫MB JS + ~২২৪KB CSS) Admin/Teacher/Staff/School প্যানেলের **প্রতিটা পেজে** লোড হয় | `App\Filament\Support\QuestionEditorAssets::registerOn()` (প্যানেলের `HEAD_END` hook) | সবচেয়ে বড় ব্রাউজার-লোড: প্রথম লোড, মোবাইলে JS parse |
| P2 | Student-এর manual picker-এর ফাইনাল ভিউতে N+1: প্রতিটা প্রশ্নে `chapter` ও `topic` আলাদা query | `SelfPracticeExamService::selectableQuestions()` (`with()` নেই) + `question-picker/question-card.blade.php` | ৫০টা প্রশ্ন বাছলে ~১০০টা বাড়তি query |
| P3 | প্রশ্ন সেভের ডুপ্লিকেট যাচাই অধ্যায়ের **সব** চলতি প্রশ্ন পুরো row-সহ PHP-তে তোলে | `DuplicateQuestionCheck::chapterQuestions()`, `QuestionJsonImporter` → `Question::scopeDuplicateCandidatesIn()` | বড় অধ্যায়ে প্রতিটা সেভ ও import-এ memory আর CPU |
| P4 | `coalesce(parent_id, id) = …` দিয়ে join - index ব্যবহার হয় না | `StudentMistakeTracker` (২টা জায়গা), `TeacherQuestionStats`, `Question::scopeReleasedToSchoolStudents()` | এখন ঠিক আছে; লাখের ঘরে প্রশ্নে MySQL-এ full scan |
| P5 | প্রশ্ন approve-এ Staff earning: প্রতিটা প্রশ্নে `chapter` → `classSubject` lazy-load | `Question` (approve-এর earning অংশ) | Bulk approve-এ প্রশ্নপ্রতি ২-৩টা query (শুধু Admin) |
| P6 | একটা model-এ ছোট lazy-load | `Exam::onlineItems()` → `onlineQuestions` | নগণ্য; শুধু `preventLazyLoading` চালুর পথে বাধা |
| P7 | সব প্যানেলে ৬০ সেকেন্ড পরপর notification polling, আর session/cache/queue তিনটাই `database` | `PanelDefaults` (`databaseNotificationsPolling`), `.env` | ৫০০০ জন অনলাইন থাকলে প্রতি সেকেন্ডে ~৮০টা রিকোয়েস্ট, প্রতিটায় `sessions`-এ লেখা |
| P8 | `public/.htaccess`-এ compression (gzip) বা `Cache-Control` নেই | `public/.htaccess` | `theme.css` ~৬৯৩KB, CKEditor ~১.৫MB - compression পেলে ৭০-৮০% ছোট হয় |
| P9 | `Model::preventLazyLoading()` চালু নেই | `AppServiceProvider` | নতুন N+1 শুধু `QueryCountTest`-এর পেজে ধরা পড়ে |

---

## ২. ঠিক করা কাজ

### ২০২৬-১১-২৬

| # | কী করা হয়েছে | কোথায় | কে পাহারা দেয় |
|---|---|---|---|
| P1 | প্যানেলে এখন শুধু একটা ছোট loader (~১.৭KB) + গণিতের renderer লোড হয়। CKEditor (~১.৫MB JS + ~২২৪KB CSS) নামে **শুধু যখন কোনো পেজে প্রথম এডিটর খোলে** - loader-এর dynamic `import()` দিয়ে; Vite তার CSS নিজে যোগ করে। Dashboard, পরীক্ষার তালিকা, "প্রশ্ন বাছাই" আর আগে CKEditor নামায় না। | `resources/js/question-editor-loader.js` (নতুন), `ckeditor-question-editor.js` (এখন `export`), `QuestionEditorAssets`, `vite.config.js` | ব্রাউজারে যাচাই: `qb-browser-check/checks/editor-lazy-load.mjs` |
| P2 | Student-এর বাছাই করা প্রশ্নের অধ্যায়, টপিক ও উদ্দীপক একবারে load হয় | `SelfPracticeExamService::selectableQuestions()` | `QueryCountTest` - "picked questions for review" (fix ছাড়া ২টা প্রশ্নে ১৫টা আর ৬টায় ২৩টা query; এখন সমান) |
| P5 (আংশিক) | Staff earning-এর বিষয় এখন এক query-তে (আগে অধ্যায়, তারপর শ্রেণি-বিষয় - দুটো) | `Question` (approve-এর earning অংশ) | Staff earning-এর আগের টেস্টগুলো |
| P6 | একটা exam-এর নিজের relation ইচ্ছা করে আর একবারই পড়া হয় (`ownRelation()`) - `onlineQuestions` exam-এর delivery mode-এর ওপর নির্ভর করে বলে eager load করা যায় না | `Exam::onlineItems()` | `StudentMistakePracticeTest` (rebuild) |
| P7 (আংশিক) | বেলের polling ৬০ থেকে ১২০ সেকেন্ড | `PanelDefaults` | `PurchaseNotificationsTest` |
| P8 | `.htaccess`-এ gzip (`mod_deflate`) আর hash-ওয়ালা build ফাইলে এক বছরের `immutable` cache (`mod_headers`); module না থাকলে চুপচাপ বাদ | `public/.htaccess` | - (লাইভে header দেখে নিন: নিচে) |
| P9 | `Model::preventLazyLoading()` production ছাড়া সব জায়গায় চালু - টেস্টে বা লোকালে কোনো N+1 হলে সাথে সাথে exception | `AppServiceProvider::boot()` | পুরো টেস্ট স্যুট |

**লাইভে deploy-এর পর একবার দেখে নিন:** ব্রাউজারের DevTools → Network-এ যেকোনো `/build/assets/*.js` ফাইল খুলে response header-এ `Content-Encoding: gzip` (বা `br`) আর `Cache-Control: public, max-age=31536000, immutable` আছে কিনা। না থাকলে হোস্টিং `mod_deflate`/`mod_headers` দেয় না - cPanel-এর "Optimize Website" থেকে compression চালু করা যায়।

**`preventLazyLoading` চালুর পর:** কোনো পেজে "Attempted to lazy load [...]" exception এলে সেটা একটা N+1। ঠিক করার উপায় হলো যে query তালিকাটা আনে তাতে `with([...])` যোগ করা। একটা model একা আনা হলে (`find()`, `first()`) Laravel আটকায় না - শুধু একাধিক সারির তালিকায় আটকায়।

### ২০২৬-১১-২৬ (দ্বিতীয় ধাপ - পরে করার তালিকা থেকে)

| # | কী করা হয়েছে | কোথায় | কে পাহারা দেয় |
|---|---|---|---|
| P3 | প্রশ্ন ও উদ্দীপকের ফর্মের ডুপ্লিকেট যাচাই এখন পুরো অধ্যায় পড়ে না। পড়ে শুধু একই ধরনের সেই প্রশ্নগুলো যাদের fingerprint কাছাকাছি (একই guard, দৈর্ঘ্য সীমার ভেতরে), আর যাদের fingerprint এখনো নেই। এজন্য প্রশ্নের লেখা, অপশন, উদ্দীপক বা CQ-র অংশ বদলালে সাথে সাথে fingerprint মুছে যায় (`queue()`) - queue যাচাই না করা পর্যন্ত প্রশ্নটা সব খোঁজায় পড়া হয়। নতুন সংস্করণ fingerprint ছাড়াই জন্মায়। Approve আর JSON import আগের মতো পুরো অধ্যায় একবার পড়ে। | `Question::scopeFingerprintNear()` (queue-র যাচাইও এটা ব্যবহার করে), `DuplicateQuestionCheck::chapterQuestionsLike()`, `QuestionDuplicateScreening::queue()` / `queueNew()` | `QuestionDuplicateScreeningTest` (বদলালে fingerprint মোছে - লেখা/অপশন/উদ্দীপক/CQ অংশ; নতুন সংস্করণ; শুধু কাছাকাছিগুলো পড়া), `DuplicateQuestionsTest` (queue চলার আগেই বদলানো প্রশ্নের ডুপ্লিকেট ধরে - fix ছাড়া এই টেস্ট ফেল করে) |
| P4 | Version মেলানোর তিনটা query এমনভাবে লেখা যাতে database `id` বা `parent_id`-এর index দিয়ে খোঁজে (`v.id = X or v.parent_id = X`, `coalesce(v.parent_id, v.id) = X`-এর বদলে)। পরিকল্পনার `origin_id` generated column **করা যায় না**: MySQL generated column-এ auto-increment `id` ব্যবহার করতে দেয় না। বাকি দুটো জায়গা (`TeacherQuestionStats`, `StudentMistakeTracker`-এর `mistake.question_id = coalesce(...)`) অন্য টেবিলের column দিয়ে খোঁজে, তাই আগেই index-বান্ধব ছিল। | `Question::sameQuestionSql()`, `scopeReleasedToSchoolStudents()`, `StudentMistakeTracker::questionsSat()` ও ভুলের তালিকার প্রশ্ন | `SchoolQuestionsTest`, `StudentMistakePracticeTest`, `PastPaperMistakesTest`, performance-এর টেস্ট |
| P5 (বাকি অংশ) | একসাথে অনেক প্রশ্ন approve করলে লেখক, অধ্যায়ের বিষয়, rate আর Staff profile পুরো batch-এ একবারই পড়া হয়। Profile-এর দুটো গণনা এখন এক update-এ। টাকার নিয়ম আগের জায়গাতেই আছে (`Question::recordStaffEarningIfOwnerIsStaff()`)। | `App\Support\StaffEarningLookups`, `QuestionReviewActions::approveMany()`, `StaffProfile::incrementEarnings()` | `QuestionReviewTest` - দুই বিষয়ের দুই Staff: প্রত্যেকে নিজের rate পান, ১টা আর ৩টা করে প্রশ্নে query সমান; Staff payroll-এর সব টেস্ট |

---

## ৩. পরে করার তালিকা

এগুলো এখনই জরুরি না, অথবা এমন কিছুর ওপর নির্ভর করে যা এখন হাতে নেই (হোস্টিং, MySQL-এর বাস্তব ডেটা)।

### ৩.২ Redis (session, cache, queue) (P7-এর বাকি অংশ)

- **কী:** `SESSION_DRIVER=redis`, `CACHE_STORE=redis`, আর দরকার হলে `QUEUE_CONNECTION=redis`।
- **কেন পরে:** cPanel হোস্টিংয়ে Redis পাওয়া যায় কিনা জানা নেই। পাওয়া গেলে শুধু `.env` বদলালেই হবে, কোড বদলাতে হবে না।
- **Redis না পেলে:** অন্তত `CACHE_STORE=file` বিবেচনা করুন। তবে `ApprovedDuplicateSweep` cache-এ batch-এর ID রাখে, তাই একাধিক সার্ভার হলে `file` চলবে না।

### ৩.৩ MySQL-এ query plan যাচাই

- লাইভে MySQL-এর slow query log চালু রাখুন (`long_query_time=1`)।
- Staging-এ বাস্তব আকারের ডেটা (১-২ লাখ প্রশ্ন, হাজারখানেক পরীক্ষা) দিয়ে এই query-গুলোতে `EXPLAIN` চালান: "প্রশ্ন বাছাই"-এর তালিকা, Auto-Generate-এর ID তোলা, `SubscriptionLimitService`-এর দিন/মাসের গণনা, `StudentPerformance`, `TeacherClassPerformance`।
- লোকাল ও টেস্ট SQLite-এ চলে, তাই MySQL-এর index বাছাই কখনো যাচাই হয় না।

### ৩.৪ `BillingSetting` রিকোয়েস্টের বাইরেও cache

- এখন প্রতি রিকোয়েস্টে ১টা query হয় (`ApplyLoginDuration` প্রতিটা প্যানেল-রিকোয়েস্টে ডাকে), আর row-টায় বড় text column আছে (প্রিন্টের নির্দেশনা ইত্যাদি)।
- `Cache::rememberForever()` + `booted()`-এ সেভের সময় cache মুছে দিলে query-টা বাঁচে।
- **কেন এখনো না (২০২৬-১১-২৬ আবার দেখা):** cache এখন `database`-এ (`CACHE_STORE=database`), তাই এটা `billing_settings`-এর এক query-কে `cache` টেবিলের এক query দিয়ে বদলানো - লাভ শূন্য, উল্টো serialize/unserialize। Redis (৩.২) এলে করুন। Deploy-এর `optimize:clear` cache মোছে, তাই নতুন column এলে পুরনো cache থেকে যাওয়ার ভয় নেই।

### ৩.৫ Filament SPA mode

- **২০২৬-১১-২৬:** user-এর সিদ্ধান্ত - এখন না।

- প্যানেলে `->spa()` দিলে পেজ বদলাতে পুরো asset আবার লোড হয় না।
- **কেন পরে:** CKEditor, KaTeX, `exam-timer.js`, `print-*.js` আর OMR স্ক্যানার - প্রতিটার init আবার ব্রাউজারে যাচাই করতে হবে। P1 ঠিক হওয়ার পর লাভও কমে আসে।

### ৩.৬ খাতা জমার পরিসংখ্যান queue-তে

- **২০২৬-১১-২৬:** user-এর সিদ্ধান্ত - এখন না (ভুলের তালিকা দেরিতে আসা চলবে না)। শত শত student একসাথে জমা দিলে তখন আবার ভাবা যাবে।

- `ExamAttempt::recordStatistics()` (difficulty, ভুলের তালিকা, Teacher-এর পরিসংখ্যান) এখন জমার রিকোয়েস্টের ভেতরেই চলে।
- একসাথে কয়েকশো student জমা দিলে (পরীক্ষার শেষ মিনিট) চাপ পড়তে পারে। গ্রেডিং সাথে সাথে রেখে পরিসংখ্যান queue-তে পাঠানো যায়।
- **কেন পরে:** queue worker cron দিয়ে মিনিটে একবার চালু হয় (`docs/documentation/developer/00-architecture.md` ০.৬), তাই ভুলের তালিকা কয়েক মিনিট দেরিতে আসবে। এটা ব্যবহারকারীর চোখে পড়ার মতো আচরণ-বদল, তাই আগে সিদ্ধান্ত লাগবে।

### ৩.৭ Picker-এর প্রতিটা পেজে মোট গণনা

- **২০২৬-১১-২৬:** user-এর সিদ্ধান্ত - এখন না (মোট পেজ-সংখ্যা দেখানো থাকুক)।

- `paginate()` প্রতিটা পেজে একটা `count(*)` চালায়। খুব বড় অধ্যায়ে `simplePaginate()` বা cache করা গণনা বিবেচনা করা যায়।
- **কেন পরে:** এখন অধ্যায়ভিত্তিক filter আর index থাকায় দ্রুত; ৩.৩-এর `EXPLAIN` দেখে সিদ্ধান্ত নিন।

### ৩.৮ P3-এর দুটো ছোট সীমা (জানা, ঠিক করার দরকার নেই)

- যাচাইয়ের job প্রশ্ন পড়ার পর কিন্তু fingerprint লেখার আগে কেউ প্রশ্নটা আবার বদলালে, ওই job পুরনো fingerprint লিখে ফেলতে পারে। তবে বদলানোয় নতুন job যায়, আর সেটা চললেই ঠিক হয়ে যায় - মাঝের অল্প সময় ফর্ম ওই প্রশ্নটা না-ও পড়তে পারে। queue-র যাচাইয়ে (নিয়ম ৩.৭.১) এটা পরে আবার ধরা পড়ে।
- একই সংখ্যা একটায় সাধারণ লেখায় আর অন্যটায় সূত্র (`$5$`) হিসেবে লেখা হলে দুটোর guard আলাদা হয়, তাই index দিয়ে মেলে না। queue-র যাচাইয়ের নিয়মও ঠিক এটাই, তাই দুই যাচাই এখন একই রকম আচরণ করে।
