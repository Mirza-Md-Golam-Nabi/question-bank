# ৩. পরীক্ষা - Developer Reference

ব্যবহারকারী নির্দেশিকা: [../../user-guide/features/03-exams.md](../../user-guide/features/03-exams.md)

নিয়মের উৎস: CLAUDE.md নিয়ম ৭, ৮, ১০। Student-এর নিজের অনুশীলনের পরীক্ষা: [05-student-practice.md](05-student-practice.md)।

## সূচিপত্র

- [৩.১ কোড ও টেস্ট](#৩১-কোড-ও-টেস্ট)
- [৩.২ Database টেবিল](#৩২-database-টেবিল)
- [৩.৩ পরীক্ষার ধরন](#৩৩-পরীক্ষার-ধরন)
- [৩.৪ প্রশ্ন বাছাই পেজ (Teacher)](#৩৪-প্রশ্ন-বাছাই-পেজ-teacher)
- [৩.৫ প্রশ্নসেট (Teacher)](#৩৫-প্রশ্নসেট-teacher)
- [৩.৬ এডিট ও বাতিল](#৩৬-এডিট-ও-বাতিল)
- [৩.৭ Subscription লিমিট](#৩৭-subscription-লিমিট)
- [৩.৮ পরীক্ষার তালিকায় Teacher-এর কাজ](#৩৮-পরীক্ষার-তালিকায়-teacher-এর-কাজ)
- [৩.৯ শেয়ার-লিংক: Login অথবা Guest](#৩৯-শেয়ার-লিংক-login-অথবা-guest)
- [৩.১০ পরীক্ষায় ঢোকা ও সময়](#৩১০-পরীক্ষায়-ঢোকা-ও-সময়)
- [৩.১১ খাতা জমা ও গ্রেডিং](#৩১১-খাতা-জমা-ও-গ্রেডিং)
- [৩.১২ উত্তর প্রকাশ](#৩১২-উত্তর-প্রকাশ)
- [৩.১৩ ফলাফল (Teacher)](#৩১৩-ফলাফল-teacher)
- [৩.১৪ প্রিন্ট ও PDF](#৩১৪-প্রিন্ট-ও-pdf)
- [৩.১৫ জানা ফাঁক](#৩১৫-জানা-ফাঁক)

---

## ৩.১ কোড ও টেস্ট

| কী | কোথায় |
|---|---|
| তৈরি/এডিটের যাচাই | `app/Services/TeacherExamBuilder.php` |
| আবার পরীক্ষা নেওয়া (কপি) | `app/Services/ExamRepeater.php`, বাটন `ExamsTable::takeAgainAction()` |
| প্রশ্নসেট | `app/Services/QuestionSetService.php`, `app/Models/QuestionSet.php`, `app/Policies/QuestionSetPolicy.php`, `app/Filament/Teacher/Resources/QuestionSets/`, জানালার ঘর `app/Filament/Support/SaveToQuestionSetFields.php`, বাটন `ExamsTable::saveToQuestionSetAction()` |
| পেজ | `app/Filament/Teacher/Pages/SelectQuestions.php` (base `app/Filament/Support/Pages/QuestionPickerPage.php`), `resources/views/filament/support/pages/question-picker.blade.php`, সেভের পরের অংশ `resources/views/filament/teacher/pages/partials/exam-saved.blade.php` |
| তালিকা ও কাজ | `app/Filament/Teacher/Resources/Exams/` |
| Model | `app/Models/Exam.php`, `ExamAttempt.php`, `AttemptAnswer.php` |
| অনুমতি | `app/Policies/ExamPolicy.php` |
| Guest | `app/Http/Controllers/GuestExamController.php`, `StudentSharedExamController.php` |
| Student-এর পেজ | `app/Filament/Student/Pages/TakeExamPage.php`, `ExamResultPage.php`, `MyResults.php`, `JoinExam.php` |
| ফলাফল | `app/Services/ExamResultSheet.php` |
| OMR | শীট `app/Support/OmrSheet.php`, পেজ `app/Http/Controllers/OmrScanController.php` + `resources/views/teacher/omr-scan.blade.php`, সেভ `app/Services/OmrResultRecorder.php`; OMR চেক `app/Services/OmrCheckService.php`, `app/Models/AnswerKeyQuestion.php`, `app/Filament/Teacher/Resources/OmrChecks/`; সাধারণ OMR শীট `app/Filament/Teacher/Resources/OmrSheets/` |
| প্রিন্ট | `app/Http/Controllers/TeacherExamPrintController.php`, `TeacherExamResultsPrintController.php`, `TeacherExamResultsCsvController.php`; সেটিংস `app/Support/PrintSettings.php`, `PrintSettingsController.php`, `resources/views/teacher/partials/print-settings-panel.blade.php`, `resources/js/print-settings.js` |
| প্রতিষ্ঠানের নাম | `app/Services/InstitutionNameService.php`, `app/Models/InstitutionName.php`, পেজ `app/Filament/Support/Pages/InstitutionNamesPage.php` |

টেস্ট: `TeacherSelectQuestionsTest`, `QuestionSetTest`, `TeacherExamResourceTest`, `TeacherOwnPendingQuestionsOnExamTest`, `TeacherQuestionStatsTest`, `ExamModelTest`, `ExamAttemptGradingTest`, `ExamAnswerReleaseTest`, `GuestExamFlowTest`, `StudentExamFlowTest`, `TeacherExamResultsTest`, `TeacherExamPrintTest`, `OmrScanTest`, `OmrCheckTest`, `InstitutionNameTest`, `ExamRepeatTest`, `QueryCountTest`, `SubscriptionPlanConditionsTest`।

## ৩.২ Database টেবিল

### পরীক্ষা

#### `exams`

| কলাম | টীকা |
|---|---|
| `title`, `created_by` | Teacher-এর পরীক্ষায় Teacher, self-practice-এ student |
| `subscription_id` → `subscriptions` (nullable) | কোন subscription-এর সীমায় গোনা হয়েছে; ফাঁকা = ফ্রি plan |
| `negative_marks` (nullable) | প্রতি ভুল MCQ উত্তরে কাটা নম্বর; ফাঁকা = নেগেটিভ মার্কিং নেই (শুধু অনলাইনে নেওয়া পরীক্ষায়) |
| `no_answer_marking` | প্রশ্নপত্রের সঠিক উত্তরহীন MCQ-র নম্বর (`NoAnswerMarking`): `excluded` (পূর্ণমান থেকে বাদ, ডিফল্ট) / `full_marks` (সবাইকে পূর্ণ নম্বর) |
| `max_participants` (nullable) | সর্বোচ্চ কতজন পরীক্ষাটা শুরু করতে পারে - সেভের সময় Teacher-এর plan থেকে; ফাঁকা = সীমা নেই |
| `exam_type` | `teacher_exam` / `self_practice` / `omr_check` (OMR চেক) / `blank_omr_sheet` (সাধারণ OMR শীট) - শেষের দুটো প্রশ্নহীন (`ExamType::questionless()`) |
| `generation_mode` | `manual` / `auto` / `mistakes` / `past_paper` |
| `delivery_mode` | `online` / `offline` / `both` |
| `subject_id`, `class_subject_id` (nullable) | পুরনো পরীক্ষায় `class_subject_id` ফাঁকা থাকতে পারে; নতুন self-practice-এও এখন থাকে। ভর্তি পরীক্ষার পেপারের পরীক্ষায় দুটোই ফাঁকা |
| `board_question_paper_id` (nullable) → `board_question_papers` | পুরো একটা বিগত সালের প্রশ্নপত্র - তখন প্রশ্ন `exam_questions`-এ না, পেপারের নিজের; পেপার মোছা যায় না (restrict) |
| `duration_minutes` | |
| `start_time` (nullable) | শিডিউল করে প্রকাশ করা পরীক্ষার শুরুর সময় - এর আগে লিংক কাউকে ঢুকতে দেয় না; ফাঁকা = প্রকাশের সাথে সাথে চালু (`Exam::publish()`, `isScheduled()` - নিচে "শিডিউল করে প্রকাশ") |
| `end_time` | ব্যবহার হয় না (শেষের সময় `link_expires_at`) |
| `total_marks` | অনলাইনে নেওয়া পরীক্ষায় শুধু অনলাইনের প্রশ্নগুলোর; `recalculateTotalMarks()` বসায় |
| `mcq_marks` (nullable) | শুধু-প্রিন্ট পরীক্ষার MCQ-র নম্বর - স্ক্যান করা OMR খাতা যার মধ্যে নম্বর পায় (`total_marks`-এ CQ-ও থাকে); অন্য পরীক্ষায় ফাঁকা = `total_marks`। পড়া `Exam::scoredMarks()` / `SCORED_MARKS_SQL` |
| `answer_key` (json, nullable) | শুধু OMR চেকের (`exam_type = omr_check`) উত্তরমালা: `{options, marks, answers: [০ = প্রথম অপশন, …]}`; সাধারণ OMR শীটের (`blank_omr_sheet`) শুধু `{options, questions}` - `Exam::answerKey()`, তা থেকে প্রশ্ন `answerKeyQuestions()` ([04-omr.md](04-omr.md#৪৩-omr-চেক-প্রশ্ন-ছাড়া-শুধু-উত্তরমালা)) |
| `omr_identity` | স্ক্যান করা OMR শীটে ছাত্র কোন নম্বরে চেনা: `roll` (ডিফল্ট) / `registration` (`App\Enums\OmrIdentity`) |
| `omr_questions` (nullable) | OMR শীটে কয়টা প্রশ্নের ঘর (Teacher-এর বাছা; ১ থেকে যেকোনো সংখ্যা - MCQ-র কম হলে শেষের প্রশ্নগুলো শীটে থাকে না, বাড়তি ঘর ফাঁকা ও পড়া হয় না); ফাঁকা = প্রশ্নপত্রের MCQ যত। `App\Support\OmrSheet::questionCount()` / `saveQuestionCount()` |
| `status` | `draft` / `published` / … |
| `share_token` (unique) | publish-এর সময় তৈরি, ৩২ অক্ষর |
| `link_expires_at`, `is_link_active` | শেয়ার-লিংক কখন বন্ধ |
| `answers_released_at`, `answers_release_at` | উত্তর প্রকাশ হয়েছে / কখন নিজে থেকে হবে |

#### `exam_questions`

`exam_id`, `question_id`, `marks_override`, `order_index`; unique(exam, question)।

#### `question_sets` / `question_set_items`

Teacher-এর প্রশ্নসেট (`QuestionSetService`, CLAUDE.md নিয়ম ১০.১৩)। সেট: `user_id`, `class_subject_id`, `name`; index(user, class_subject)। প্রশ্ন: `question_set_id`, `question_id` = প্রশ্নের **প্রথম সংস্করণ** (`parent_id ?? id`) - ব্যবহারের সময় সর্বশেষ ব্যবহারযোগ্য সংস্করণ বের করা হয়; unique(set, question)। সেট, user, শ্রেণি-বিষয় বা প্রশ্ন মুছলে সারিগুলোও মোছে।

#### `exam_attempts`

| কলাম | টীকা |
|---|---|
| `exam_id` | |
| `student_id` (nullable), `is_guest`, `guest_name`, `guest_contact` | Guest-এ `student_id` ফাঁকা; `guest_contact` normalize করে রাখা |
| `is_omr` | Teacher/School-এর স্ক্যান করা OMR শীট ([04-omr.md](04-omr.md#৪২-omr-স্ক্যান-করে-ফলাফল)) - রোল `school_roll`-এ (পরীক্ষা রেজিস্ট্রেশনে চিনলে রেজিস্ট্রেশন `registration_no`-এ, index `exam_id` + `registration_no`), ঐচ্ছিক নাম `guest_name`-এ, `is_guest` সত্য; School-এর হলে শ্রেণি-সেকশনও |
| `started_at`, `submitted_at`, `status`, `total_score` | |
| `difficulty_counted_at` | difficulty-র গণনায় তোলা হয়েছে (শুধু Teacher-এর পরীক্ষা) |
| `statistics_recorded_at` | ভুলের তালিকা ও Teacher-এর পরিসংখ্যানে তোলা হয়েছে |

শেষ দুটো কলাম নিশ্চিত করে একই খাতা দুইবার গোনা না হয়।

School-এর পরীক্ষার খাতায় আরও: `school_class_id`, `school_class_name`, `school_section_id`, `school_section_name` (স্কুলের software-এর id, নাম কপি হিসেবে), `school_roll` (এক রূপে); index (`exam_id`, `school_class_id`, `school_roll`) - নাম `guest_name`-এ, `is_guest` সত্য, `student_id` ফাঁকা ([10-school-link.md](10-school-link.md))। Index (`student_id`, `submitted_at`): student-এর পারফরম্যান্স বিশ্লেষণ নতুন থেকে পুরনো খাতা পড়ে ([06-performance-analytics.md](06-performance-analytics.md))।

#### `attempt_answers`

`attempt_id`, `question_id` (nullable), `board_mcq_question_id` (nullable), `student_answer`, `is_correct`, `obtained_marks`; unique(attempt, question), unique(attempt, board_mcq_question)। প্রশ্নপত্রের MCQ-র উত্তর `board_mcq_question_id`-এ, প্রশ্নভাণ্ডারের `question_id`-এ (`AttemptAnswer::columnFor()`) - ভুলের অনুশীলনের পরীক্ষায় দুটোই থাকে। শুধু উত্তর দেওয়া প্রশ্নের সারি থাকে; ফাঁকা রাখা প্রশ্নের কোনো সারি নেই।

## ৩.৩ পরীক্ষার ধরন

`exams.exam_type`:
- `teacher_exam` - Teacher বানায়, student ও Guest দেয়।
- `self_practice` - student নিজের জন্য বানায়।

`exams.delivery_mode` (Teacher-এর পরীক্ষায়):

| মোড | কোন প্রশ্ন | কীভাবে নেওয়া হয় |
|---|---|---|
| `online` | শুধু MCQ | শেয়ার-লিংক |
| `offline` | MCQ + CQ | প্রিন্ট / PDF |
| `both` | MCQ + CQ | প্রিন্টে সব প্রশ্ন; অনলাইনে শুধু MCQ |

CQ কখনো অনলাইনে নেওয়া হয় না, কারণ সিস্টেমে CQ-র উত্তর নেই। অনলাইনে কোন প্রশ্ন দেখাবে: `Exam::onlineQuestions()`।

## ৩.৪ প্রশ্ন বাছাই পেজ (Teacher)

`App\Filament\Teacher\Pages\SelectQuestions` - পরীক্ষা তৈরি ও এডিট দুটোই এখান থেকে। পেজটা শেয়ার করা picker `Support\Pages\QuestionPickerPage`-এর ওপর; Student-এর "নিজের প্র্যাকটিস পরীক্ষা বানান" একই picker ব্যবহার করে ([05-student-practice.md](05-student-practice.md))। Teacher-এর পেজে থাকে শুধু তার নিজের অংশ: কোন প্রশ্ন (approved pool + নিজের pending, ছাত্রদের ভুলের সংখ্যাসহ), plan-এর শ্রেণি/বিষয়, পরীক্ষার ধরন ও প্রশ্নের ধরন, এডিট (`?exam=`) আর "পরীক্ষা হিসেবে সেভ"।

1. পরীক্ষার ধরন (delivery mode) বাছা।
2. Class → Subject → Chapter → Topic ফিল্টার। **এক পরীক্ষা = এক class + subject**; chapter যত খুশি মেশানো যায়। Class বা subject বদলাতে গেলে আগের বাছাই মুছে ফেলার অনুমতি চায়।
3. MCQ ও CQ-র জন্য আলাদা লক্ষ্য সংখ্যা Teacher নিজে দেয়; লক্ষ্য পূরণ হলে আর বাছা যায় না। সিস্টেমের নিজস্ব কোনো ব্যবসায়িক সীমা নেই, শুধু একটা কারিগরি সুরক্ষা-সীমা (`TeacherExamBuilder::MAX_QUESTIONS`)।
4. প্রশ্নের তালিকা (প্রতি পাতায় ২০টা; ID অনুযায়ী, "Oldest" (ডিফল্ট) / "Latest" বোতামে - `OrdersOldestOrLatest`, উদ্দীপকের প্রশ্ন তবুও পাশাপাশি; Student-এর picker-এও একই) থেকে টিক। "এই পাতার সব বাছুন" বাটন পাতার প্রশ্নগুলো লক্ষ্য পর্যন্ত বাছে। **"এলোমেলোভাবে বাছুন"** ফিল্টারের সব পাতা মিলিয়ে (শুধু চোখের সামনের পাতা না) এলোমেলো প্রশ্ন বাছে - প্রতিটা ধরনের যতগুলো লক্ষ্য পূরণে বাকি, আগে বাছা প্রশ্ন বাদে; একটাই সার্ভার অনুরোধ (`QuestionPickerPage::randomQuestions()`, তালিকার একই query `filteredQuestions()` থেকে), ফল ব্রাউজারের বাছাইয়ে যোগ হয়, সেভের সময় আবার যাচাই। অন্য পাতায় গেলে পেজ তালিকার শুরুতে চলে যায়।
5. "Final view": বাছাই chapter ধরে একসাথে দেখা।
6. শিরোনাম ও সময় দিয়ে "Save as exam"।

**তালিকায় কী আসে:** approved pool, সাথে Teacher-এর নিজের pending প্রশ্ন ("আপনার - অনুমোদনের অপেক্ষায়" ব্যাজসহ)। অন্যের pending বা কারও rejected প্রশ্ন আসে না (`Question::scopeUsableInExamBy()`)। Topic ফিল্টার শুধু MCQ-তে খাটে।

**"শুধু যে প্রশ্নগুলো আমার ছাত্ররা ভুল করে" সুইচ:** তালিকাকে ওই Teacher-এর ছাত্ররা যেগুলো ভুল করেছে সেগুলোতে নামিয়ে আনে, সবচেয়ে বেশি ভুল হওয়াগুলো আগে। প্রতিটা প্রশ্নে ব্যাজ থাকে: "৪০ জনে ২৮ জন ভুল" (ইংরেজিতে "28 of 40 wrong"; ব্যাজের লোক-আইকন বোঝায় এটা Teacher-এর নিজের ছাত্রদের হিসাব)। হিসাবটা Teacher-এর সব পরীক্ষার সব অংশগ্রহণকারী (Guest-সহ) মিলিয়ে; আলাদা ব্যাচের হিসাব নেই। কোড: `App\Services\TeacherQuestionStats`।

**টিক দেওয়া পুরোপুরি ব্রাউজারে:** বাছাই `localStorage`-এ থাকে (শুধু প্রশ্নের id), গণনা ও সারাংশ Alpine-এ। সার্ভারে অনুরোধ যায় শুধু ফিল্টার বা পাতা বদলালে আর সেভের সময়। কারণ: অনেক Teacher একসাথে এই পেজ ব্যবহার করবে।

**ব্রাউজারকে বিশ্বাস করা হয় না:** সেভের সময় `TeacherExamBuilder` প্রতিটা id আবার যাচাই করে - Teacher-এর ব্যবহারযোগ্য, একই class-subject-এর, আর `online` হলে সব MCQ। একটাও না মিললে সেভ হয় না।

## ৩.৫ প্রশ্নসেট (Teacher)

CLAUDE.md নিয়ম ১০.১৩। যে প্রশ্নগুলো Teacher বারবার ব্যবহার করেন সেগুলো একটা নামে রেখে দেওয়া, যাতে প্রতিবার অধ্যায় ধরে আবার বাছতে না হয়। শুধু Teacher-এর, School-এর না - "প্রশ্ন বাছাই" পেজ School-ও ব্যবহার করে, কিন্তু সেখানে প্রশ্নসেটের কিছু দেখায় না (`UserRole::keepsQuestionSets()`)।

- **কী রাখা হয়:** প্রশ্নের **রেফারেন্স**, কপি না - প্রতিটা প্রশ্ন তার প্রথম সংস্করণের id দিয়ে (`question_set_items.question_id`)। একটা সেট = এক শ্রেণি + বিষয় (পরীক্ষার মতোই); অধ্যায় ও টপিক প্রশ্ন থেকেই আসে, আলাদা ফোল্ডার নেই। একটা প্রশ্ন একাধিক সেটে থাকতে পারে। কারিগরি সীমা `QuestionSetService::MAX_QUESTIONS` (= পরীক্ষার সীমা)।
- **ব্যবহারের সময় কোন সংস্করণ:** প্রতিটা প্রশ্নের সর্বশেষ সংস্করণ, যদি Teacher সেটা পরীক্ষায় দিতে পারেন (`TeacherExamBuilder::selectableQuestions()`)। এডিটের পর আবার approve না হওয়া, reject বা ডুপ্লিকেট যাচাইয়ে আটকানো প্রশ্ন ততক্ষণ দেখায় না (সেট পেজে "কয়টা এখন ব্যবহার করা যাবে না" লেখা থাকে), আবার ব্যবহারযোগ্য হলে নিজে থেকেই ফেরে। অন্যের pending সংস্করণ কখনো দেখায় না। "কোন পরীক্ষায় কবে দিয়েছি" - এমন কোনো ইতিহাস রাখা হয় না।
- **সেট বানানো/যোগ করা:** (১) "প্রশ্ন বাছাই"-এর ফাইনাল ভিউতে **"প্রশ্নসেট হিসেবে সেভ করুন"** - নতুন সেট (নাম দিয়ে) অথবা একই শ্রেণি-বিষয়ের আগের কোনো সেটে যোগ; বাছাই মোছে না, তাই পরীক্ষা হিসেবেও সেভ করা যায়। (২) পরীক্ষার তালিকার মেনুতে একই বাটন - পরীক্ষার প্রশ্নগুলো ("আবার পরীক্ষা নিন"-এর মতোই সর্বশেষ ব্যবহারযোগ্য সংস্করণ), বিগত সালের প্রশ্নপত্রের পরীক্ষা বাদে (নিয়ম ৫.৪)। একই প্রশ্ন দুইবার যোগ হয় না। প্রতিটা সেভ log হয়।
- **সেট থেকে পরীক্ষা:** "প্রশ্নসেট" পেজের "পরীক্ষা বানান" → "প্রশ্ন বাছাই" (`?set=`) সেটের সব ব্যবহারযোগ্য প্রশ্ন বাছাই করা অবস্থায় ফাইনাল ভিউতে খোলে (সেটে CQ থাকলে ধরন "দুটোই", নইলে অনলাইন) - অপ্রয়োজনীয়গুলো বাদ দিয়ে, বা আরও যোগ করে, আগের মতোই পরীক্ষা হিসেবে সেভ। আলাদা `localStorage` key, তাই চলতে থাকা অন্য বাছাই নষ্ট হয় না। প্রশ্ন বাছাইয়ের ফিল্টারে **"শুধু আমার প্রশ্নসেট থেকে"** তালিকাকে একটা সেটের প্রশ্নে নামিয়ে আনে - অধ্যায়/টপিক ধরে কয়েকটা, বা "এলোমেলোভাবে বাছুন" দিয়ে সেট থেকে এলোমেলো। পরীক্ষা সেভের যাচাই ও plan-এর সীমা আগের মতোই; সেট রাখা নিজে কোনো সীমায় গোনা হয় না।
- **"প্রশ্নসেট" পেজ** (Teacher প্যানেল, প্রশ্নভাণ্ডার গ্রুপ): তালিকা (নাম, শ্রেণি · বিষয়, প্রশ্নের সংখ্যা), নাম বদলানো, মোছা; একটা সেট খুললে বাঁয়ে অধ্যায় (MCQ/CQ সংখ্যাসহ), ডানে সেই অধ্যায়ের প্রশ্ন টপিক ধরে, উত্তরসহ, প্রতিটা "সেট থেকে বাদ দিন"।
- নিয়ম শুধু `App\Services\QuestionSetService`-এ; জানালার ঘর `Support\SaveToQuestionSetFields`; সংস্করণ মেলানো `Question::firstVersionId()` / `currentVersionIdsOf()` (`ExamRepeater`-ও এটাই ব্যবহার করে)।

## ৩.৬ এডিট ও বাতিল

- **এডিট:** একই পেজ (`?exam=`), একই যাচাই (plan-এর শ্রেণি/বিষয়/সুবিধা/difficulty সহ)। সীমায় আবার গোনা হয় না।
- **নেগেটিভ মার্কিং:** সেভের modal-এ (শিরোনাম ও সময়ের সাথে) টগল; চালু করলে প্রতি ভুল উত্তরে কাটা নম্বর, শুরুতে Admin-এর মান (`BillingSetting.default_negative_marks`, ডিফল্ট ০.২৫), Teacher বদলাতে পারেন। শুধু অনলাইনে নেওয়া পরীক্ষায় (প্রিন্টের খাতা হাতে দেখা হয়)। খাতার শিরোনামে student-কে জানানো হয় (`<x-exam-heading>`)। পরে পরীক্ষার তালিকার "নেগেটিভ মার্কিং: …" বাটন থেকে চালু/বন্ধ বা পরিমাণ বদলানো যায় - প্রশ্ন বাছাইয়ে না ঢুকেই, বিগত সালের পেপারের পরীক্ষাতেও (ফিল্ড `Support\NegativeMarkingFields`)। কোনো student শুরু করার পর আর বদলানো যায় না, নইলে আগে দেখা খাতার নম্বর পরেরগুলোর সাথে মিলবে না - নিয়ম `Exam::canChangeNegativeMarking()` / `changeNegativeMarking()`।
- পরীক্ষা তৈরি ও এডিটের **একমাত্র** পথ এই পেজ: Teacher-এর `ExamResource`-এ কোনো create/edit ফর্ম-পেজ নেই (ড্যাশবোর্ডের "পরীক্ষা তৈরি করুন" আর "সাম্প্রতিক পরীক্ষা"-র সারিও এখানে আনে)।
- **কোনো student পরীক্ষা শুরু করার পর প্রশ্ন বদলানো যায় না** (`TeacherExamBuilder::canBeEdited()`), নইলে তার নম্বর আর প্রশ্নপত্র মিলবে না।
- **আবার পরীক্ষা নিন** (`ExamRepeater`, তালিকার "আরও অপশন" মেনুতে, Teacher ও School দুই প্যানেলে): একই প্রশ্ন দিয়ে অন্য ছাত্রদের জন্য নতুন পরীক্ষা।
  - **কী তৈরি হয়:** নিজের লিংক, ফলাফল ও উত্তর-প্রকাশসহ ড্রাফট পরীক্ষা। পুরনো পরীক্ষা, তার লিংক, ফলাফল ও প্রকাশিত উত্তর অক্ষত থাকে।
  - **কী কপি হয়:** পরীক্ষার ধরন, শ্রেণি-বিষয়, নেগেটিভ মার্কিং। জানালায় নাম (ডিফল্ট "আগের নাম (২)"), সময় ও শেষ সময় বদলানো যায়।
  - **কোন প্রশ্ন:** প্রতিটা প্রশ্নের **সর্বশেষ সংস্করণ**, যদি Teacher এখনো ব্যবহার করতে পারেন (`usableInExamBy()`)। reject হওয়া বা আবার approve-এর অপেক্ষায় থাকা প্রশ্ন বাদ যায়, জানালায় লেখা থাকে কয়টা। কোনোটাই না থাকলে তৈরি হয় না।
  - **যাচাই ও গোনা:** তৈরি হয় নতুন পরীক্ষার পথেই (`TeacherExamBuilder::build()`), তাই plan-এর শ্রেণি/বিষয়/সুবিধা/difficulty যাচাই হয় আর **সীমায় আবার গোনা হয়**।
  - **বিগত সালের প্রশ্নপত্র:** পুরো পেপারটাই আবার পরীক্ষা হিসেবে যায় (`PastPaperExamService::createTeacherExam()`)।
  - শুধু নিজের Teacher-এর পরীক্ষা; প্রতিটা কপি log হয়।
- **পরীক্ষা বাতিল** (`Exam::cancel()`): তখন একমাত্র পথ। সব attempt ও উত্তর স্থায়ীভাবে মুছে পরীক্ষাকে draft-এ ফেরায়; লিংক বন্ধ থাকে; পরে একই লিংকে আবার publish করা যায়। ফেরানো যায় না, তাই confirmation চায় ও log রাখে। ওই খাতাগুলো difficulty-র গণনা থেকেও বাদ যায়।

## ৩.৭ Subscription লিমিট

পরীক্ষা **সেভ করার মুহূর্তে একবার** plan-এর সীমায় গোনা হয় (যে subscription অনুমতি দিল তার ঘরে - `exams.subscription_id`), অনলাইনে প্রকাশ হোক বা শুধু প্রিন্ট। সেভের সময় plan-এ পরীক্ষার শ্রেণি+বিষয়, ধরন অনুযায়ী সুবিধা (অনলাইন → শেয়ার-লিংক, অফলাইন → প্রিন্ট) আর প্রতিটা প্রশ্নের difficulty থাকতে হয়। পরে publish বা প্রিন্টের সময় শুধু দেখা হয় plan-এ এখনো সেই শ্রেণি+বিষয় ও সুবিধা আছে কি না (`ExamPolicy::publish()`/`print()` → `SubscriptionLimitService::allows()`), আবার গোনা হয় না। "প্রশ্ন বাছাই" পেজের শ্রেণি/বিষয়/প্রশ্নের তালিকাও plan অনুযায়ী ছাঁকা। বিস্তারিত: [07-subscription.md](07-subscription.md)।

## ৩.৮ পরীক্ষার তালিকায় Teacher-এর কাজ

`App\Filament\Teacher\Resources\Exams\Tables\ExamsTable`। সারিতে সরাসরি শুধু দুটো আইকন - **Results** ও **Copy share link**; বাকি সব কাজ (Publish থেকে Delete পর্যন্ত) এক "আরও অপশন" (⋮) মেনুতে, যাতে সারি উপচে না পড়ে। Teacher ও School দুই প্যানেলেই একই।

| কাজ | কী করে |
|---|---|
| Publish | status `published` করে; প্রথমবার ৩২ অক্ষরের `share_token` তৈরি হয়। জানালায় ঐচ্ছিক **শুরুর সময়** (নিচে "শিডিউল করে প্রকাশ") |
| Change start time | নির্ধারিত (scheduled) পরীক্ষায় একই বাটন: সময় বদলায়, ফাঁকা রাখলে এখনই চালু |
| Copy share link | লিংক কপি |
| Set end time | `link_expires_at` - এর পর লিংক নতুন attempt নেয় না; নির্ধারিত শুরুর আগে হতে পারে না |
| View questions | পরীক্ষার সব প্রশ্ন একটা জানালায় - ছবি, উদ্দীপক, সঠিক উত্তর ও ব্যাখ্যাসহ; যেকোনো ধরনের পরীক্ষায় (অনলাইন পরীক্ষার প্রিন্ট নেই বলে এটাই দেখার পথ); Dashboard-এর "সাম্প্রতিক পরীক্ষা"-তেও। লেখা `filament.support.questions.question-list` (বিগত সালের প্রশ্নপত্র পড়ার জানালাও এটাই) |
| Results | ফলাফল-তালিকা |
| Release answers / Schedule answers / Hide answers | উত্তর প্রকাশ (নিচে) |
| Print | প্রিন্টের পেজ |
| Edit questions | প্রশ্ন বাছাই পেজে |
| Save as a question set | পরীক্ষার প্রশ্ন প্রশ্নসেটে (ওপরে; শুধু Teacher) |
| Cancel exam | ওপরে |

### শিডিউল করে প্রকাশ

Publish-এর জানালায় শুরুর সময় দিলে পরীক্ষা সাথে সাথে `published` হয় ও লিংক তৈরি হয় (আগে থেকে শেয়ার করা যায়), কিন্তু সেই সময়ের আগে কেউ শুরু করতে পারে না - লিংক খুললে "এই পরীক্ষা শুরু হবে …" দেখায়। সময়টা `exams.start_time`-এ; ফাঁকা বা পার হয়ে যাওয়া সময় মানে এখনই চালু। তালিকায় status "নির্ধারিত" (ঘড়ির আইকন, tooltip-এ সময়)। শুরুর সময় শেষের সময়ের (`link_expires_at`) আগে হতে হয় - দুই দিক থেকেই আটকায়।

উত্তর প্রকাশের মতোই কোনো cron/job নেই: লিংক খোলার মুহূর্তে সময় মিলিয়ে দেখা হয়। পরীক্ষায় ঢোকার সব পথ (Guest, লগইন করা Student, School-এর ফর্ম, Student প্যানেলের "পরীক্ষায় যোগ দিন") `Exam::isAcceptingAttempts()` দিয়ে যায়, তাই নিয়মটা শুধু সেখানে আর `Exam::isScheduled()`/`publish()`-এ; বার্তা `Exam::scheduledStartMessage()`। টেস্ট: `tests/Feature/ExamScheduledPublishTest.php`।

## ৩.৯ শেয়ার-লিংক: Login অথবা Guest

> School-এর পরীক্ষার লিংকে এর বদলে স্কুলের ফর্ম (ক্লাস → সেকশন → রোল → নাম) - [10-school-link.md](10-school-link.md)।

লিংক: `/exam/{share_token}`। এখানে student সবসময় দুটো পথ পায়; এটা বন্ধ করার কোনো সেটিং নেই।

- **Login করে:** `/exam/{token}/join` → দরকার হলে Google login → Student প্যানেলের পরীক্ষার পেজ।
- **Guest হিসেবে:** নাম + ফোন/ইমেইল দিয়ে। Guest-এর পেজগুলো Filament-এর বাইরে, সাধারণ রুট (`GuestExamController`)।

লিংক কাজ করে যতক্ষণ `Exam::isAcceptingAttempts()` সত্য: পরীক্ষা published, লিংক বন্ধ করা হয়নি, মেয়াদ পার হয়নি।

**ভাষা ও হোম পেজ:** পরীক্ষার পাতাগুলো (`/exam/...`) খোলে সাইটের নিজের ভাষায় (বাংলা), একই ব্রাউজারে প্যানেলে English বাছা থাকলেও। পরীক্ষার পাতায় ভাষা বদলালে সেটা শুধু পরীক্ষার পাতায় খাটে (`SetLocale`-এর `exam` স্কোপ - [00-architecture.md](../00-architecture.md#০২-architecture))। ওপরে বাঁয়ে "হোম পেজ" বাটন (`layouts.guest-exam`); পরীক্ষা চলার পাতায় থাকে না, যাতে কেউ ভুল করে বেরিয়ে না যায় (`hide-home-link`)।

**ভাষা বদলালে কিছু হারায় না:**
- **ফর্ম:** ভাষা বদলানো পুরো পাতা আবার লোড করে। তাই সাধারণ পাতার ফর্মে লেখা তথ্য (গেস্টের নাম/ফোন, স্কুলের ক্লাস/রোল) ভাষার বাটন চাপার মুহূর্তে এই ট্যাবে রেখে দেওয়া হয়, নতুন ভাষায় পাতা খুললে আবার বসে (`<x-language-switcher>`-এর script; প্যানেলের পাতায় না)।
- **পরীক্ষার খাতা:** টিক দেওয়া উত্তর জমা দেওয়া পর্যন্ত এই ট্যাবে থাকে, আর রিফ্রেশ বা ভাষা বদলের পর আবার টিক পড়ে। গেস্ট ও লগইন করা ছাত্র দুই খাতাতেই একই কোড (`window.keepExamAnswers()`, `resources/js/exam-timer.js`; উত্তরের ঘরে `data-qb-answer`)। লগইন করা ছাত্রের খাতায় Livewire-এর অবস্থাতেও ফিরে আসে, তাই জমা দিলে উত্তরগুলো যায়।

**Guest-এর পরিচয়** = নাম + ফোন/ইমেইল। `guest_contact` normalize করে রাখা হয় (ফাঁকা, হাইফেন, বন্ধনী বাদ; ছোট হাতের), নাম তুলনায় বড়-ছোট হাত ও বাড়তি ফাঁকা উপেক্ষা হয়। এই জোড়া দিয়েই Guest পরে ফিরে এসে নিজের ফলাফল খোঁজে, লিংক বন্ধ হয়ে গেলেও।

**Rate limit** (প্রতি মিনিটে): শুরু ৫, জমা ৫, ফলাফল খোঁজা ১০, পরীক্ষার পেজ ও উত্তর সেভ ৬০।

## ৩.১০ পরীক্ষায় ঢোকা ও সময়

`ExamAttempt::enter()` - লগইন করা student ও Guest দুজনের জন্য একই নিয়ম:

- আগেই জমা দিয়ে থাকলে → সেই attempt, ফলাফল দেখানোর জন্য।
- চলমান attempt থাকলে → সেটাই, একই ঘড়ি ও সেভ করা উত্তরসহ; সময় শেষ হয়ে গিয়ে থাকলে যা সেভ ছিল তা-ই দিয়ে জমা হয়ে যায়।
- নইলে → নতুন attempt - তবে পরীক্ষাটা **পূর্ণ** হলে না (`Exam::isFull()`: `max_participants` জন আগেই শুরু করেছে)। তখন Guest শেয়ার-পেজে, লগইন করা student লিংক বা "পরীক্ষায় যোগ দিন" পেজে বার্তা দেখে। আগে যারা শুরু করেছে তারা ফিরতে পারে। সংখ্যাটা Teacher-এর plan-এর শর্ত থেকে ([07-subscription.md](07-subscription.md)); "পরীক্ষা বাতিল" attempt মুছে জায়গা খালি করে।

অর্থাৎ একজন একটা পরীক্ষা একবারই দেয়, একটাই ঘড়িতে; অন্য ডিভাইস থেকে ঢুকলেও নতুন করে শুরু হয় না। দুটো "শুরু" একসাথে এলে পরীক্ষার সারি lock করে পালা করানো হয়।

- প্রতিটা attempt প্রশ্নগুলো আলাদা ক্রমে দেখে (`shuffledQuestions()`, attempt-এর id থেকে নির্ধারিত, তাই reload-এ একই থাকে)। অপশনের ক্রম বদলায় না।
- সময় শেষ হলে পেজ নিজে উত্তর সেভ করে; এর পর ৩০ সেকেন্ডের ছাড় (`ANSWER_GRACE_SECONDS`) পর্যন্ত দেরিতে আসা উত্তর নেওয়া হয়।
- কোনো প্রশ্ন ফাঁকা রেখে জমা দিতে গেলে পেজ আগে জিজ্ঞেস করে।

Guest ও লগইন করা student হুবহু একই খাতা দেখে: `<x-exam-paper>` ও তার অংশগুলো দুই জায়গায় ব্যবহৃত।

## ৩.১১ খাতা জমা ও গ্রেডিং

`ExamAttempt::submitAndAutoGrade()`:

1. প্রতিটা MCQ উত্তর সঠিক অপশনের সাথে মিলিয়ে `is_correct` ও `obtained_marks` বসে। উত্তর হিসেবে জমা থাকে অপশনের লেখা; শুধু-ছবির অপশনে (লেখা নেই) তার ছবির পথ - এই নিয়ম এক জায়গায় (`Concerns\HasMcqOptions::answerValueOf()`, `isCorrectAnswer()`), খাতা, গ্রেডিং ও ফলাফল সবাই সেটাই পড়ে। প্রশ্নপত্রের MCQ-তে একাধিক সঠিক অপশনের যেকোনোটা সঠিক; সঠিক উত্তরহীন প্রশ্ন ঠিক/ভুল কিছুই হয় না, Teacher-এর বাছাই অনুযায়ী পূর্ণমান থেকে বাদ বা সবাইকে পূর্ণ নম্বর (দেখুন [01-question-bank.md](01-question-bank.md))। **নেগেটিভ মার্কিং** থাকলে (`exams.negative_marks`) ভুল উত্তরে ততটা কাটা যায় (`obtained_marks` ঋণাত্মক); ফাঁকা উত্তরে কিছু কাটে না।
2. `total_score` = প্রাপ্ত নম্বরের যোগফল, কখনো ০-এর নিচে না; status `submitted`।
3. `QuestionDifficultyTracker` - প্রশ্নের difficulty-র গণনা (শুধু Teacher-এর পরীক্ষা)।
4. `recordStatistics()` - student-এর ভুলের তালিকা (প্রশ্নপত্রের পরীক্ষাও) আর Teacher-এর পরিসংখ্যান (শুধু প্রশ্নভাণ্ডারের)।

পরীক্ষার পাতায় প্রতিটা উত্তরের key প্রশ্নের id, আর প্রশ্নপত্রের MCQ-তে `p` + id (দুই টেবিলের id একই সংখ্যা হতে পারে, আর ভুলের অনুশীলনে দুটো এক পরীক্ষায় থাকে) - `AttemptAnswer::keyFor()`, কোন কলামে জমা `columnFor()`; খাতা, গ্রেডিং ও ফলাফল সবাই এটাই পড়ে।

প্রশ্ন যত বেশিই হোক, জমার query-সংখ্যা একই থাকে; একই খাতা দুইবার জমা পড়লেও হিসাবে একবারই ওঠে।

## ৩.১২ উত্তর প্রকাশ

Teacher-এর পরীক্ষায় জমা দেওয়ার পর student **শুধু স্কোর** দেখে; প্রশ্ন, অপশন বা সঠিক উত্তর কিছুই না। কারণ: নইলে খালি খাতা জমা দিয়ে উত্তর জেনে আবার পরীক্ষা দেওয়া যায় (Guest-এর শুধু আরেকটা নাম লাগে)।

উত্তর দেখা যায় যখন (`Exam::showsAnswersToStudents()`):
- Teacher "Release answers" চাপে (`answers_released_at`), অথবা
- Teacher-এর ঠিক করা সময় আসে (`answers_release_at`) - কোনো scheduled job ছাড়া, ফলাফল দেখানোর মুহূর্তে সময় মিলিয়ে।

Self-practice-এ উত্তর সাথে সাথে দেখায়। Student নিজের পুরনো ফলাফলে ফেরে "My results" পেজ থেকে।

## ৩.১৩ ফলাফল (Teacher)

- **Results:** সবার তালিকা, নম্বর অনুযায়ী পজিশন। নিয়ম `App\Services\ExamResultSheet`-এ: একজন একবারই গোনা হয় (প্রথম জমা দেওয়া attempt); সমান নম্বরে একই পজিশন (১, ২, ২, ৪); একই পজিশনে যে আগে শেষ করেছে সে আগে।
- **Question analysis:** প্রশ্ন ধরে কতজন ভুল করেছে বা ফাঁকা রেখেছে, কারা।
- ফলাফল-তালিকা প্রিন্ট করা যায়, আর **CSV** হিসেবে নামানো যায় (`…/results/csv`, `TeacherExamResultsCsvController`, সারি `ExamResultSheet::csvRows()`; Excel-এ বাংলা ঠিক দেখাতে UTF-8 BOM) - Teacher-এর নিজের খাতায় বা অন্য software-এ রাখার জন্য।

## ৩.১৪ প্রিন্ট ও PDF

`/teacher/exams/{exam}/print` (School-এ `/school/...`) - প্রিন্ট-উপযোগী পেজ, চার রূপে, ওপরের বাটনে বদলানো যায়:

| রূপ | ঠিকানা | কী থাকে |
|---|---|---|
| শুধু প্রশ্ন | `print` | ছাত্রদের দেওয়ার প্রশ্নপত্র |
| উত্তরসহ | `print?answers=1` | প্রশ্নপত্রের ওপর সঠিক অপশনে টিক, ব্যাখ্যা, বিগত সালের পেপারের CQ-র উত্তর |
| শুধু উত্তরমালা | `print?answers=key` | টেবিল: বাঁয়ে প্রশ্ন নম্বর, ডানে সঠিক অপশনের অক্ষর (১ - ক, ২ - খ …), কয়েক কলামে পাশাপাশি যাতে লম্বা পরীক্ষাও এক পাতায় ধরে। নম্বর প্রশ্নপত্রের সাথে হুবহু (`QuestionBlocks`)। শুধু MCQ - CQ-র উত্তর সিস্টেমে নেই, তাই শুধু-CQ পরীক্ষায় এই বাটন নেই। পরীক্ষার তালিকার Action মেনু থেকেও সরাসরি খোলা যায় - "শুধু উত্তর প্রিন্ট" (`printAnswerKey`; শুধু প্রিন্ট/দুটোই মোডে, MCQ থাকলে)। বিগত সালের পেপারে একাধিক সঠিক অপশন হলে "ক, গ", সঠিক উত্তর না থাকলে " - " ও নিচে নোট। লেখা `teacher.partials.exam-answer-key`, অপশনের অবস্থান `HasMcqOptions::correctOptionIndexes()` |
| OMR শীট | `print?answers=omr` | ছাত্রের হাতে পূরণ করার উত্তরপত্র, ফোনের ক্যামেরায় পড়ার মতো ([04-omr.md](04-omr.md#৪২-omr-স্ক্যান-করে-ফলাফল))। চেনা বোর্ড-ধাঁচের উত্তরপত্র, A4 পাতা জুড়ে ১৯০ × ২৭২ মিমির স্থির ফ্রেম (কাগজ বাছাই শুধু A4/A5 - সেটিং `omr_paper_size`; A5-এ একই ফ্রেম ০.৭২ গুণ ছোট, তবে লেখা ততটা না - `--qb-omr-text`, প্রশ্নপত্রের পেপার সাইজ/মার্জিন/পাতার লেখা এখানে খাটে না): চার কোণে কালো বর্গ, ওপরের দুই বর্গের মাঝে ৩২ ঘরের কোড (কোন পরীক্ষা ও কোন শীট); শিরোনামে প্রতিষ্ঠানের নাম, তার নিচে হেডিং (পরীক্ষার নাম); প্রতিষ্ঠানের নাম শীটের সবচেয়ে বড় লেখা ("নামের আকার" সেটিং মেনে, সর্বোচ্চ ৭.৫ মিমি), হেডিং তার চেয়ে ছোট কিন্তু বাকি সব লেখার চেয়ে বড়, দুটোই সবসময় মাঝখানে আর লোগো তাদের বাঁয়ে (লোগোর "অবস্থান" সেটিং OMR শীটে নেই), তারপর শ্রেণি·বিষয়, "নৈর্ব্যক্তিক অভীক্ষার উত্তরপত্র", কালো পটিতে সতর্কবার্তা আর "অবশ্যই বল-পয়েন্ট কলম…"; বাঁয়ে "প্রশ্ন নং | উত্তরমালা" কলামে প্রতিটা MCQ (প্রশ্নপত্রের নম্বরে), তারপর ফাঁকা সারি - শীটে কয়টা প্রশ্নের ঘর তা Teacher/School প্রিন্ট সেটিংয়ের "OMR শীট" অংশে সংখ্যা দিয়ে ঠিক করেন (পরীক্ষায় সেভ থাকে, `exams.omr_questions`, `POST …/omr-questions`; ১ থেকে সর্বোচ্চ `OmrSheet::MAX_QUESTIONS` - MCQ-র কম দিলে শেষের প্রশ্নগুলো শীটে থাকে না, স্ক্যানে পড়া হয় না (উত্তরহীন); শীটের হেডিং প্রিন্ট সেটিংয়ের "লেখা" অংশের ফন্টের আকার (হেডিংয়ে যতটা ধরে) মানে, অ্যালাইনমেন্ট শুধু নাম-হেডিংয়ের নিচের লাইনগুলোতে, শীটের বাকি সব স্থির; বাড়তি সারি ও শুধু-ফাঁকা শীট স্ক্যানে পড়া হয় না; সংখ্যা বদলালে শীটের কোড বদলায়, আগে ছাপা শীট আর পড়ে না); উত্তরমালা **সবসময় দুই কলামে** - শীটের প্রথম অর্ধেক বাঁয়ে, বাকিটা ডানে (২০টায় ১০ + ১০, ২১টায় ১১ + ১০; `OmrSheet::COLUMNS`), প্রতি কলামে সর্বোচ্চ ৩০টা, তাই এক শীটে ৬০টা - বেশি হলে পরের শীটে; উত্তরমালা সবসময় পুরো জায়গা জুড়ে - সারিগুলো প্রশ্নের ঘরের পুরো উচ্চতায় সমান ভাগে (প্রশ্ন কম হলে দুই নম্বরের মাঝের ফাঁক বড়, বৃত্ত সর্বোচ্চ `MAX_BUBBLE`, গোলাপি ডোরা বৃত্তের চেয়ে সর্বোচ্চ `MAX_STRIPE_PADDING` বেশি), কলাম দুটো পুরো প্রস্থে (মাঝে `COLUMN_GAP`) - বৃত্তের ফাঁক সর্বোচ্চ `MAX_OPTION_PITCH`, বাকি জায়গা সারির বৃত্তগুলোর দুই পাশে সমান); ডানে রোল নম্বর (কয় অঙ্ক - প্রিন্ট সেটিংয়ের "OMR শীট" অংশে `omr_roll_digits`, ০–৬, ডিফল্ট ৪, ০ = গ্রিড নেই, তখন স্ক্যানের সময় রোল টাইপ; স্ক্যানার সবসময় ৬ কলাম পড়ে, না-ছাপা কলাম ফাঁকা), সেট কোড, বিষয় কোড, রেজিস্ট্রেশন নম্বরের গ্রিড (প্রতিটা অঙ্কের ঘরে বৃত্তের ওপরে-নিচে `GRID_PADDING`, সারির ফাঁক `GRID_ROW_PITCH`, রেজিস্ট্রেশনের সারি আরও উঁচু - নিচের ঘর পর্যন্ত; সেট কোডের ক–ঘ বৃত্ত বড়, `SET_BUBBLE`) (রোল আর রেজিস্ট্রেশনের মধ্যে যেটা দিয়ে পরীক্ষা ছাত্র চেনে শুধু সেটাই পড়া হয় - নিচে; সেট ও বিষয় কোড দেখানোর জন্য), কক্ষ পরিদর্শকের স্বাক্ষর ও তারিখের ঘর (শিক্ষার্থীর নামের ঘর নেই); নিচে "প্রাপ্ত নম্বর"। বৃত্ত, তার অক্ষর ও ডোরা লাল/গোলাপি (রঙ ছাপতে `print-color-adjust: exact`)। ফ্রেমের ভেতরের সব কিছুর জায়গা ও মাপ মিমিতে স্থির - কোনো প্রিন্ট সেটিং সরাতে পারে না। শুধু MCQ থাকলে (বা OMR চেকে); পরীক্ষার OMR পেজ থেকে প্রিন্ট হয় (তালিকার মেনুতে "OMR শীট", `ExamsTable::omrAction()`)। জায়গাগুলো `App\Support\OmrSheet`, লেখা `teacher.partials.exam-omr-sheet` |

 PDF বানানো হয় ব্রাউজারের Print → "Save as PDF" দিয়ে; সার্ভারে PDF বানানো হয় না (বাংলা যুক্তাক্ষর ও সূত্র ভাঙে, সার্ভারে চাপ পড়ে)। শুধু পরীক্ষার মালিক দেখতে পারে।

### প্রিন্টের সেটিংস

পেজের পাশে "সেটিংস" প্যানেল (বড় স্ক্রিনে বাঁ পাশে সবসময়, ফোনে ⚙ বাটনে ড্রয়ার)। যা বদলানো হয় তা সাথে সাথে পাতায় দেখা যায় আর একটু পরে user-এর একাউন্টে সেভ হয় (`users.print_settings`, `POST …/exams/print-settings`), তাই পরের প্রতিটা পরীক্ষা ও যেকোনো ডিভাইসে একই রূপ। পাতা নিজের আসল মাপেই থাকে; ছোট স্ক্রিনে ছোট করে (zoom) দেখায়, যাতে কলাম কাগজের মতোই দেখা যায়।

| ভাগ | সেটিং |
|---|---|
| প্রশ্নের হেডার | প্রতিষ্ঠানের নাম (user-এর ব্যবহারযোগ্য নামগুলো থেকে, বা "প্রিন্ট করবেন না"; আগে না বাছলে প্রথম নামটা) ও তার আকার; নামের লোগো থাকলে লোগো অন/অফ, অবস্থান (বাঁয়ে/নামের ওপরে/ডানে) ও আকার (মিমি); পরীক্ষা/শ্রেণি/বিষয়/অধ্যায়ের নাম, নির্দেশনা ও "নাম ও রোল লেখার ঘর" (প্রশ্নপত্রেই নাম/রোল/সেকশনের দাগ; উত্তরসহ/উত্তরমালা/OMR-এ না) অন/অফ; MCQ ও CQ অংশের নির্দেশনা - Admin-এর লেখা (`BillingSetting.print_mcq_instructions`/`print_cq_instructions`), user বদলাতে বা "ডিফল্ট লেখায়" ফেরাতে পারেন |
| পৃষ্ঠা | পেপার সাইজ (A4/Letter/Legal/A5), চার দিকের মার্জিন (মিমি), প্রতিটা পাতার ওপরের ও নিচের ছোট লেখা (হেডার মাঝে, ফুটার বাঁয়ে; সর্বোচ্চ `PrintSettings::RUNNING_TEXT_MAX` অক্ষর; স্ক্রিনে পাতার ওপরে-নিচে দাগের পাশে preview), পৃষ্ঠা নম্বর (মাঝে/ডানে, বাংলা পাতায় বাংলা অঙ্কে) - সব `@page`-এর margin box দিয়ে |
| OMR শীট | (শুধু OMR রূপে) শীটে কয়টা প্রশ্নের ঘর (পরীক্ষায় সেভ, প্রিন্ট সেটিং না - "প্রয়োগ করুন" চাপলে পাতা নতুন করে আসে); কাগজ A4 বা A5 (`omr_paper_size`; A5-এ একই শীট ছোট), রোল নম্বরের অঙ্ক ০–৬ (০ = স্ক্যানের সময় রোল টাইপ), শীটের ভাষা - প্রতিটা অংশের আলাদা বাংলা/English: উত্তরমালা ও বাকি লেখা (`omr_language`), রোল নম্বর, সেট কোড, বিষয় কোড, রেজিস্ট্রেশন নম্বর (`omr_roll_language`, `omr_set_language`, `omr_subject_language`, `omr_registration_language`; তালিকা `PrintSettings::OMR_LANGUAGES`), সবগুলোর ডিফল্ট বাংলা - লেখা, অক্ষর ক খ গ ঘ / A B C D ও নম্বর; প্যানেলের ভাষা যা-ই হোক; বদলালে সেভ হয়ে পাতা নতুন করে আসে; প্রশ্নপত্রের "পাতা", কলাম ও অপশনের ধরনের সেটিং এখানে দেখায় না |
| লেখা | ফন্ট (Hind Siliguri, Noto Sans/Serif Bengali, Tiro Bangla), ফন্ট সাইজ, সারিবদ্ধতা, অপশনের চিহ্ন ((ক) / ⓚ / ক. / ক)), এক সারিতে ১/২/৪টা অপশন |
| কলাম | MCQ অংশ ১/২/৩ কলামে (ওপর থেকে নিচে পড়ে পরের কলামে), কলামের মাঝে দাগ, প্রশ্নের নিচের ও কলামের মাঝের ফাঁকা জায়গা। একটা প্রশ্ন দুই কলামে ভাগ হয় না। **CQ সবসময় এক কলামে।** |

**এডিটিং মোড** (প্যানেলের প্রথম ভাগ): চালু করলে পাতার লেখা - শিরোনাম, শ্রেণি/বিষয়/অধ্যায়ের লাইন, সময় ও পূর্ণমান, প্রশ্ন, উদ্দীপক, অপশন, CQ-র অংশ - সরাসরি ক্লিক করে বদলানো যায় (সূত্র পুরোটা মোছা যায়, ভেতরে ভাঙা যায় না)। বদল **শুধু এই প্রশ্নপত্রের প্রিন্টে** - প্রশ্নভাণ্ডারের প্রশ্ন কখনো বদলায় না, সার্ভারে কিছু যায় না; পরীক্ষাপ্রতি এই ব্রাউজারে মনে থাকে (`localStorage`, `qb-print-edits:{exam}`), তাই reload ও "উত্তরসহ" কপিতেও থাকে; "সব পরিবর্তন মুছুন" আগের অবস্থায় ফেরায়। প্রতিষ্ঠানের নাম এডিট হয় না (নইলে পেইড নামের নিয়ম পাশ কাটানো যেত), নির্দেশনা বদলায় সেটিংসের ঘরে। কোড `resources/js/print-editing.js`; কোন লেখা এডিটযোগ্য - পাতায় `data-editable` / `data-edit-scope`।

সেটিংগুলোর তালিকা, শুরুর মান আর সীমা শুধু `App\Support\PrintSettings`-এ (সীমার বাইরের পুরনো মান ডিফল্টে ফেরে); পাতায় লাগায় `resources/js/print-settings.js`। প্রশ্ন নম্বর, সময় ও পূর্ণমান পাতার ভাষার অঙ্কে।

### প্রতিষ্ঠানের নাম (`InstitutionNameService`)

Teacher ও School প্যানেলের "প্রতিষ্ঠানের নাম" পেজ (`Support\Pages\InstitutionNamesPage`):

- **প্রথম নামটা ফ্রি**, সবসময় প্রিন্ট করা যায়। School-এর প্রথম নাম নিজে থেকেই প্রোফাইলের স্কুলের নাম; School চাইলে বদলাতে পারে।
- **প্রতিটা নাম বদলানো যায় Admin-এর দিনে একবার** (`BillingSetting.institution_name_change_days`, ডিফল্ট ৩০) - নইলে ফ্রি নামটা বারবার বদলে অনেক প্রতিষ্ঠানের নাম চালানো যেত।
- **অতিরিক্ত নাম টাকা দিয়ে, নির্দিষ্ট মেয়াদের জন্য:** দাম ও দিন Admin-এর (`institution_name_price`, `institution_name_days`; দাম ০ = বিক্রি বন্ধ), সবার জন্য একই। Subscription কেনার মতোই bKash/Nagad-এর transaction ID দিয়ে, Admin "পেমেন্ট" তালিকা থেকে approve করেন (Teacher wallet-এর টাকাও দিতে পারেন; wallet-এ পুরোটা হলে সাথে সাথে চালু)। পেমেন্ট `payments.type = institution_name`, কোন নাম `institution_name_id`, কত দিন `period_days` (চাওয়ার মুহূর্তের সংখ্যা)। refund, referral ছাড় বা কমিশন নেই; subscription-এর "প্রথম কেনা"/"পেইড গ্রাহক"-এ গোনা হয় না (`Payment::scopeForSubscriptions()`)।
- মেয়াদ থাকতেই আবার টাকা দিলে নতুন দিন আগের মেয়াদের শেষে যোগ হয়। **মেয়াদ শেষ হলে নামটা প্রিন্টের তালিকা থেকে চলে যায়**, আবার টাকা না দেওয়া পর্যন্ত শুধু প্রথমটা - কোনো job ছাড়া, দেখানোর মুহূর্তে হিসাব (`InstitutionName::isUsable()`)। যে অতিরিক্ত নামের এখন মেয়াদ নেই ও কোনো পেমেন্ট অপেক্ষায় নেই, সেটা মোছা যায়।
- একসাথে একটাই পেমেন্ট অপেক্ষায় থাকতে পারে (subscription-এর সাথে মিলিয়ে)।
- **লোগো:** প্রতিটা নামের সাথে ঐচ্ছিক একটা লোগো (ছবি, সর্বোচ্চ `InstitutionNameService::LOGO_MAX_KB` KB, public disk-এর `institution-logos/`; `institution_names.logo_path`)। প্রিন্টে লোগো আসে **শুধু তার নামের সাথে** - নাম ছাপা গেলে (ফ্রি বা মেয়াদ থাকা অবস্থায়), না হলে না। লোগোর ছবিতেও লেখা থাকতে পারে, তাই **লোগো যোগ করা বা বদলানো নাম বদলানোর মতোই গোনা হয়** (Admin-এর দিনে একবার, নাম ও লোগো মিলিয়ে); লোগো সরানো যেকোনো সময়। নিয়ম `InstitutionNameService::changeLogo()` / `removeLogo()`; আটকে গেলে আপলোড করা ফাইল মুছে যায়।

## ৩.১৫ জানা ফাঁক

- CLAUDE.md নিয়ম ২.৪ বলে পরীক্ষায় প্রশ্ন যুক্ত করার সময় model-level Observer-এও যাচাই থাকবে। কোডে সেই Observer নেই; যাচাই আছে `TeacherExamBuilder`, `SelfPracticeExamService` আর ফর্মের relationship-এ। সরাসরি Eloquent দিয়ে `$exam->questions()->attach()` করলে কিছু আটকায় না।
