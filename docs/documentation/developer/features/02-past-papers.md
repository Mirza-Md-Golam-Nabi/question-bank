# ২. বিগত সালের প্রশ্নপত্র - Developer Reference

ব্যবহারকারী নির্দেশিকা: [../../user-guide/features/02-past-papers.md](../../user-guide/features/02-past-papers.md)

নিয়মের উৎস: CLAUDE.md নিয়ম ৫। প্রশ্নভাণ্ডারের সাথে এই প্রশ্ন কখনো মেশে না।

## সূচিপত্র

- [২.১ কোড ও টেস্ট](#২১-কোড-ও-টেস্ট)
- [২.২ Database টেবিল](#২২-database-টেবিল)
- [২.৩ প্রশ্নপত্রের নিয়ম](#২৩-প্রশ্নপত্রের-নিয়ম)
- [২.৪ বিগত সালের প্রশ্নপত্র পরীক্ষা হিসেবে (Teacher)](#২৪-বিগত-সালের-প্রশ্নপত্র-পরীক্ষা-হিসেবে-teacher)
- [২.৫ বিগত সালের প্রশ্নপত্র (Student)](#২৫-বিগত-সালের-প্রশ্নপত্র-student)

---

## ২.১ কোড ও টেস্ট

| কী | কোথায় |
|---|---|
| Model | `App\Models\BoardQuestionPaper`, `BoardMcqQuestion`, `BoardCqQuestion`, `Board` (প্রশ্নের উৎস); ধরন `App\Enums\PaperSourceType` |
| Admin-এর resource | `Filament\Resources\BoardQuestionPapers\BoardQuestionPaperResource` (তালিকা `Tables\BoardQuestionPapersTable`), উৎস `Filament\Resources\Boards\BoardResource` ("Paper Sources") |
| Staff-এর resource | `Filament\Staff\Resources\BoardQuestionPapers\BoardQuestionPaperResource` |
| দুই resource-এর অভিন্ন অংশ | `Support\Resources\BoardQuestionPaperResourceBase`, `Support\BoardQuestionPaperFormSchema`, `Support\Concerns\HandlesBoardQuestionPaperForm`, `Support\Concerns\CreatesPapersForSources` (একাধিক উৎস = আলাদা পেপার), `Support\RelationManagers\PaperQuestionsRelationManager` (MCQ/CQ তালিকা) |
| JSON ইমপোর্ট | `App\Services\PastPaperJsonImporter`, বাটন `Support\QuestionJsonImportAction` |
| Teacher/Student-এর পেজ | `Support\Pages\PastPapersPage` (base), `Teacher\Pages\PastPapers`, `Student\Pages\PastPapers`; ফিল্টার `Support\PastPaperFilters` |
| পেপার থেকে পরীক্ষা | `App\Services\PastPaperExamService` |
| plan-এর শর্ত | `App\Services\PastPaperAccess`, `SubscriptionLimitService::authorizePastPaper()` - [07-subscription.md](07-subscription.md) |

টেস্ট: `BoardQuestionPaperModelTest`, `BoardQuestionPaperResourceTest`, `PaperSourceTest`, `PastPaperExamTest`, `PastPaperJsonImportTest`, `PastPaperAnswersAsPrintedTest`, `PastPaperMistakesTest`।

## ২.২ Database টেবিল

### বোর্ড প্রশ্নপত্র (আলাদা সাবসিস্টেম)

| টেবিল | কলাম |
|---|---|
| `boards` | `name`, `name_bn`, `short_name`, `short_name_bn` (ইংরেজি ও বাংলা, পূর্ণ ও সংক্ষিপ্ত), `type` (`board`/`medical`/`university`/`job`/`school_test` - প্রশ্নপত্রের উৎসের ধরন) |
| `board_question_papers` | `board_id`, `class_subject_id` (nullable - ভর্তি/চাকরির পেপারে নেই), `year`, `unit` ('' = নেই), `duration_minutes`, `negative_marks` (nullable), `status`, `created_by`, `approved_by`, `approved_at` (কবে approve - ড্যাশবোর্ডের গণনা), `rejection_reason`, `remote_id` (nullable - টেস্ট সার্ভারে লাইভ থেকে আনা পেপারের লাইভের ID); index(year), index(status, year); unique(board, class_subject, year, unit) - class_subject ফাঁকা পেপারের ডুপ্লিকেট `BoardQuestionPaper::isTaken()` ধরে |
| `question_stimuli` | `chapter_id`, `text`, `editor_mode`, `image`, `created_by`, `remote_id` (nullable - লাইভ থেকে আনা হলে লাইভের ID) - একাধিক MCQ-র অভিন্ন উদ্দীপক; নিজের status নেই, প্রশ্নের সাথেই দেখা যায় |
| `board_mcq_stimuli` | `board_question_paper_id`, `text`, `editor_mode`, `image` - প্রশ্নপত্রের উদ্দীপক; মুছলে তার প্রশ্নও মোছে |
| `board_mcq_questions` | `board_question_paper_id`, `stimulus_id` (nullable), `stimulus_order`, `question_text`, `editor_mode`, `question_image`, `options`, `has_correct_answer` (অপশন থেকে নিজে ঠিক হয় - SQL-এ পড়ার জন্য; ফর্ম/JSON-এ লেখা হয় না), `explanation` (nullable), `explanation_editor_mode`, `marks`, `order_index` |
| `board_cq_questions` | `board_question_paper_id`, `question_text`, `editor_mode`, `question_image`, `marks`, `order_index` |
| `board_cq_question_parts` | `board_cq_question_id`, `part_type`, `part_order`, `part_text`, `part_image`, `answer` (nullable), `marks` |

এগুলোর সাথে `questions` টেবিলের কোনো সম্পর্ক নেই, ইচ্ছা করেই।

## ২.৩ প্রশ্নপত্রের নিয়ম

সম্পূর্ণ আলাদা সাবসিস্টেম; প্রশ্নগুলো কখনো সাধারণ প্রশ্নের ভাণ্ডার, "প্রশ্ন বাছাই" বা self-practice-এ মেশে না। ব্যবহার হয় শুধু **পুরো প্রশ্নপত্র একটা পরীক্ষা** হিসেবে।

- **উৎস** (`boards`, Admin-এ "Paper Sources"): ধরন (`type`, `PaperSourceType`) - শিক্ষা বোর্ড, মেডিকেল ভর্তি, বিশ্ববিদ্যালয় ভর্তি, চাকরির পরীক্ষা, স্কুল/কলেজের টেস্ট। প্রতিটার চারটা নাম: বাংলা ও ইংরেজি, পূর্ণ ও সংক্ষিপ্ত (`name_bn`, `name`, `short_name_bn`, `short_name`)। প্রশ্নের পাশে ভাষা অনুযায়ী সংক্ষিপ্ত নাম ও সাল দেখায় ("ঢাবি 2023 · ক ইউনিট" - `BoardQuestionPaper::label()`, `<x-question-source>`)।
- **প্রশ্নপত্র** = উৎস + সাল + ঐচ্ছিক ইউনিট/সেট। শিক্ষা বোর্ড ও স্কুল টেস্টের পেপারে শ্রেণি + বিষয়ও থাকে (`PaperSourceType::hasClassSubject()`); ভর্তি/চাকরির পেপারে নেই - সব বিষয় একসাথে। একই উৎস + সাল + ইউনিট (+ শ্রেণি-বিষয়) দুইবার হয় না (`BoardQuestionPaper::isTaken()`; বোর্ডের পেপার ডেটাবেজের unique key-তেও ধরা পড়ে)। পেপারে সময় ও প্রতি ভুলে কাটা নম্বর রাখা যায়। ফর্মে উৎস বাছার আগে ধরন বেছে তালিকা ছোট করা যায় (`BoardQuestionPaperFormSchema`); ধরন আলাদা করে সেভ হয় না, উৎস থেকেই আসে। তৈরির ফর্মে একই ধরনের একাধিক উৎস বাছা যায় - প্রতিটার জন্য একই তথ্য দিয়ে আলাদা পেপার (`BoardQuestionPaper::createForSources()`, পেজে `CreatesPapersForSources`), যাদের প্রশ্ন, approve ও Staff-এর টাকা আলাদা; একটা উৎসে পেপার থাকলে নামসহ বার্তা দেখায়, একটাও তৈরি হয় না। একটা হলে পেপারের পেজ খোলে, একাধিক হলে তালিকায় ফেরে। এডিট ফর্মে একটাই উৎস।
- **JSON থেকে যোগ:** প্রতিটা তালিকার "New MCQ/CQ question"-এর পাশে "Add from JSON" - প্রশ্নভাণ্ডারের মতোই পপআপ (format কপি, পেস্ট বা `.json` ফাইল, প্রিভিউ, যোগ), একই নিয়ম ও একই সীমা (`question_import_max`)। MCQ তালিকা শুধু MCQ নেয়, CQ তালিকা শুধু CQ (`"type"` লাগে না; অন্য ধরন দিলে বলে দেয়)। MCQ-তে ঐচ্ছিক `"explanation"` (প্রশ্নভাণ্ডারের মতোই), CQ-র অংশে ঐচ্ছিক `"answer"` (শুধু প্রশ্নপত্রে); difficulty নেই। পেপারে আগে থেকে থাকা প্রশ্ন বাদ যায়, নতুনগুলো তালিকার শেষে বসে; ছবি JSON-এর সাথেই (প্রশ্নভাণ্ডারের মতো ZIP বা ফাইল)। Admin সবসময় পারেন; Staff শুধু Admin সেটিংসে চালু করলে (সব Staff একসাথে)। যে পেপার বদলানো যায় না (approved Staff-এর, বা কেউ পরীক্ষা দিয়েছে) সেখানে বাটন নেই। JSON পড়ার নিয়ম একটাই জায়গায় - `QuestionJsonReader`, প্রশ্নভাণ্ডারের ইমপোর্টও সেটাই ব্যবহার করে।
- **প্রশ্ন তোলা:** পেপারের পেজে MCQ ও CQ দুটো তালিকা; প্রতিটা প্রশ্ন আলাদা ফর্মে, প্রশ্নভাণ্ডারের মতোই এডিটর (Rich Text / CKEditor + গণিত, ছবি, preview) - `PaperQuestionForms`, যা `QuestionFormSchema`-র অংশগুলো দিয়েই তৈরি। MCQ-তে ঐচ্ছিক ব্যাখ্যা, CQ-র প্রতিটা অংশে ঐচ্ছিক উত্তর। CQ-র নম্বর অংশের যোগফল।
- **তালিকার দুই রূপ:** MCQ ও CQ দুই তালিকাই শুরুতে কার্ডে - ক্রমিক নম্বর, নম্বর, পুরো প্রশ্ন, উত্তর ও ব্যাখ্যাসহ; "টেবিল আকারে" বাটনে সংক্ষিপ্ত টেবিল (`?view=table`, `SwitchesCardAndTableView`)। কার্ডে শুধু Edit বাটনে ফর্ম খোলে, যাতে লেখা select করা যায়; টেবিলে সারিতে ক্লিক করলেও খোলে। Reorder দুই রূপেই চলে। MCQ কার্ডে উদ্দীপক গ্রুপের প্রথম প্রশ্নের ওপরে একবারই, নম্বরসহ শিরোনাম (`QuestionBlocks`); তালিকার ক্রম পরীক্ষার ক্রমই (`SharesStimulus::scopeStimulusTogether()`), তাই Reorder-এ গ্রুপের একটা প্রশ্ন আলাদা করে সরালেও Reorder শেষে সে গ্রুপের সাথেই থাকে। গ্রুপ দুই পাতায় পড়লে পরের পাতায় উদ্দীপক আবার দেখায়, শিরোনামে শুধু সেই পাতার নম্বর।
- **কে তোলে:** Admin ও Staff। Staff শুধু নিজের পেপার দেখে ও approve হওয়ার আগ পর্যন্ত বদলাতে পারে; rejected পেপার বদলালে আবার pending হয়। পুরো পেপার একসাথে approve/reject হয় (প্রশ্ন না থাকলে approve হয় না - `canBeApproved()`)। Admin তালিকা থেকে টিক দিয়ে একসাথে অনেক পেপারও approve করতে পারেন ("Approve selected", `BoardQuestionPaper::approveMany()`): প্রতিটা পেপার আলাদাভাবে `approve()` হয়, আগে থেকে approved পেপার যেমন আছে তেমনই থাকে, প্রশ্নহীন পেপার বাদ যায় আর সংখ্যাটা বার্তায় দেখায়। Staff-এর পেপার approve হলে পেপারপ্রতি টাকা - ধরন অনুযায়ী Admin-এর রেট (`BillingSetting.paper_rates`), approve-এর মুহূর্তের রেট সেভ থাকে, একবারই।
- **তালিকায় ফিল্টার ও খোঁজা:** Admin/Staff-এর তালিকা ও Teacher/Student-এর "বিগত সালের প্রশ্ন" পেজে একই ফিল্টার (`PastPaperFilters`) - ধরন, উৎস, শ্রেণি, বিষয়, সাল (Admin/Staff-এ status-ও)। ধরন বাছলে উৎসের তালিকা, শ্রেণি বাছলে বিষয়ের তালিকা ছোট হয়, আর ওপরেরটা বদলালে নিচের বাছাই মুছে যায়; শুধু বিষয় বাছলে সব শ্রেণির সেই বিষয়ের পেপার আসে। সালের তালিকায় শুধু সেই সালগুলো, যে সালের পেপার দর্শক এই তালিকায় পান। দুই তালিকাতেই খোঁজার ঘরও আছে - উৎসের চার নাম, সাল (বাংলা অঙ্কেও), ইউনিট, শ্রেণি, বিষয়, Admin-এ লেখকের নাম (খোঁজার query-ও `PastPaperFilters`-এ); একাধিক শব্দ হলে সব শব্দ মিলতে হয় ("Dhaka 2023")। সারি যত বেশিই হোক query বাড়ে না (`BoardQuestionPaper::scopeWithExamUsage()`, `QueryCountTest`)।
- **উত্তর ছাপা অবস্থাতেই:** প্রশ্নভাণ্ডারের MCQ-তে ঠিক একটা সঠিক উত্তর লাগে; প্রশ্নপত্রের MCQ-তে উৎস যা বলে তাই।
  - **একাধিক সঠিক:** ফর্মে সবগুলোতে টিক, JSON-এ `"answer": [2, 3]`। Student যেকোনোটা বাছলে পুরো নম্বর; ফলাফলে সবগুলো সঠিক দেখায়।
  - **সঠিক উত্তর নেই:** ফর্মে "এই প্রশ্নের সঠিক উত্তর নেই" টিক (অপশনের টিক মুছে যায়; কোনোটাই না দিলে সেভ আটকায়), JSON-এ `"answer": null`। ব্যাখ্যা ঐচ্ছিক, উৎসে থাকলে সেখানে লেখা হয়। পরীক্ষার সময় প্রশ্নটা অন্যগুলোর মতোই; ফলাফল ও "উত্তরসহ" প্রিন্টে "এই প্রশ্নের সঠিক উত্তর নেই"।
  - **নম্বর:** পেপারে এমন প্রশ্ন থাকলে Teacher "পরীক্ষা হিসেবে নিন"-এর জানালায় বাছেন - পূর্ণমান থেকে বাদ (ডিফল্ট), অথবা সবাইকে পূর্ণ নম্বর, ফাঁকা রাখলেও (`exams.no_answer_marking`; "আবার পরীক্ষা নিন"-এ একই থাকে)। Student-এর নিজের অনুশীলনে সবসময় বাদ। নেগেটিভ কাটে না; `attempt_answers.is_correct` ফাঁকাই থাকে। প্রশ্ন-বিশ্লেষণে সংখ্যার বার দেখায় না, Student-এর বিষয়ের হারে আসে না (`board_mcq_questions.has_correct_answer`, যা অপশন থেকে নিজে ঠিক হয়)।
  - **JSON ও AI:** format-এ বলা থাকে - বই/ছবি/PDF-এ যা আছে শুধু সেটাই লিখতে; নিজে উত্তর বের না করতে; `null` শুধু উৎস নিজে বললে; `explanation` শুধু উৎসে থাকলে, হুবহু। কোনো প্রশ্নের উত্তর উৎসে একেবারেই না থাকলে `answer` বাদ পড়ে, আর ইমপোর্ট সেই প্রশ্নটা দেখিয়ে আটকে দেয় - `answer` না থাকাকে কখনো "উত্তর নেই" ধরা হয় না।
- **কেউ পরীক্ষা দেওয়ার পর** পেপার আর বদলানো যায় না (`hasBeenSat()`); কোনো পরীক্ষা বানানো হয়ে গেলে মোছাও যায় না।
- **ব্যবহার** ("বিগত সালের প্রশ্ন" পেজ - `Support\Pages\PastPapersPage`): Student পুরো পেপারে সময়সহ পরীক্ষা দেয়, জমার পর সাথে সাথে উত্তর ও ব্যাখ্যা; প্রতিবার নতুন পরীক্ষা, প্রতিবার গোনা হয়। পরীক্ষার আগে শুধু CQ (উত্তরসহ) পড়া যায়। Teacher পুরো পেপার পরীক্ষা হিসেবে নেয় - অনলাইন (MCQ), প্রিন্ট (MCQ + CQ) বা দুটোই - তারপর অন্য পরীক্ষার মতোই প্রকাশ/প্রিন্ট। লজিক `App\Services\PastPaperExamService`-এ; অনুমতি ও গণনা plan-এর "Past papers" শর্তে (দেখুন [07-subscription.md](07-subscription.md))।
- পরীক্ষায় এই প্রশ্নের difficulty বা Teacher-এর প্রশ্ন-পরিসংখ্যান হিসাব হয় না - ওগুলো শুধু প্রশ্নভাণ্ডারের প্রশ্নের। ভুল উত্তর কিন্তু student-এর ভুলের তালিকায় ওঠে, আর "আমার ভুলগুলো অনুশীলন"-এর পরীক্ষায় প্রশ্নভাণ্ডারের প্রশ্নের পাশে বসে - প্রশ্নপত্র ও pool মেশার একমাত্র জায়গা ([05-student-practice.md](05-student-practice.md#৫৪-ভুলের-তালিকা))।

## ২.৪ বিগত সালের প্রশ্নপত্র পরীক্ষা হিসেবে (Teacher)

"বিগত সালের প্রশ্ন" পেজ থেকে Teacher একটা approved প্রশ্নপত্র পুরোটা পরীক্ষা হিসেবে নেন: ধরন (অনলাইন = MCQ, প্রিন্ট = MCQ + CQ, অথবা দুটোই), সময়, নেগেটিভ মার্ক। তৈরি হয় draft (`exams.board_question_paper_id`), তারপর এই তালিকা থেকে অন্য পরীক্ষার মতোই প্রকাশ, শেয়ার-লিংক, Guest, উত্তর প্রকাশ, ফলাফল, প্রিন্ট। প্রশ্ন বদলানো যায় না ("প্রশ্ন বাছাই"-এ খোলে না) - প্রশ্ন প্রশ্নপত্রের নিজের। Plan-এর "বিগত সালের প্রশ্ন" সীমায় গোনা হয়, সাধারণ পরীক্ষার সীমায় না। প্রশ্নের পাশে কোথা থেকে এসেছে ("ঢাবি 2023") দেখায়; শিরোনামে বিষয় না থাকলে উৎসের নাম (`Exam::heading()`)। লজিক `PastPaperExamService::createTeacherExam()`; বিস্তারিত [01-question-bank.md](01-question-bank.md)।

## ২.৫ বিগত সালের প্রশ্নপত্র (Student)

"অনুশীলন → বিগত সালের প্রশ্ন" পেজে approved প্রশ্নপত্র - বোর্ড, মেডিকেল, বিশ্ববিদ্যালয়… - ধরন, উৎস ও শ্রেণি দিয়ে ছাঁকা যায়; প্রতিটা সারিতে দেখায় plan-এ আছে কি না।

- **পরীক্ষা দিন:** পুরো প্রশ্নপত্রের MCQ, প্রশ্নপত্রের সময় ও নেগেটিভ মার্কসহ; জমার পর সাথে সাথে উত্তর ও ব্যাখ্যা। প্রতিবার নতুন পরীক্ষা, প্রতিবার plan-এর "বিগত সালের প্রশ্ন" সীমায় গোনা (self-practice-এর সীমা থেকে আলাদা)।
- **সৃজনশীল দেখুন:** পরীক্ষার আগে শুধু CQ, উত্তর থাকলে উত্তরসহ। MCQ শুধু পরীক্ষায় দেখা যায়।
- প্রতিটা প্রশ্নের পাশে কোথা থেকে এসেছে ("মেডিকেল 2019")। এই প্রশ্নের ভুলও "আমার ভুলগুলো"-তে যায় (নিচে)।
- লজিক `PastPaperExamService::startPractice()`; পেজ `Student\Pages\PastPapers` (`Support\Pages\PastPapersPage`)।
