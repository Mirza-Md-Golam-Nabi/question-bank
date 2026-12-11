# ১১. App, অফার ও নোটিফিকেশন - Developer Reference

ব্যবহারকারী নির্দেশিকা: [../../user-guide/features/11-app-and-offers.md](../../user-guide/features/11-app-and-offers.md)

ফোনে "Install" করা যায় এমন **একটাই app**, নাম **Next Fusion**। এটা সবার জন্য: Student, Teacher, Staff, School আর Admin। খোলে `/app`-এ, যেখান থেকে লগইন করা মানুষ নিজের ড্যাশবোর্ডে যায়। Admin অফার বা খবর লেখেন; সেটা হোম পেজে আর যাদের জন্য তাদের ড্যাশবোর্ডে দেখায়, চাইলে বেলে আর ফোনের নোটিফিকেশনেও যায়। নিয়মের উৎস CLAUDE.md-এর নিয়ম ১৩।

## সূচিপত্র

- [১১.১ কোড](#১১১-কোড)
- [১১.২ টেস্ট](#১১২-টেস্ট)
- [১১.৩ Database টেবিল](#১১৩-database-টেবিল)
- [১১.৪ App](#১১৪-app)
- [১১.৫ অফার](#১১৫-অফার)
- [১১.৬ বেলে ও ফোনে পাঠানো](#১১৬-বেলে-ও-ফোনে-পাঠানো)
- [১১.৭ Push নোটিফিকেশন চালু করা](#১১৭-push-নোটিফিকেশন-চালু-করা)
- [১১.৮ বেলের নোটিফিকেশন (কোন ঘটনায় কে পান)](#১১৮-বেলের-নোটিফিকেশন-কোন-ঘটনায়-কে-পান)

---

## ১১.১ কোড

| কী | কোথায় |
|---|---|
| App-এর তথ্য ও icon | `config/pwa.php` |
| Manifest, `/app` | `PwaController` (`pwa.manifest`, `pwa.start`) |
| `<head>`-এর অংশ | `<x-pwa-head>` (প্যানেলে `PanelDefaults`-এর render hook) |
| প্যানেল বাছাইয়ের কার্ড | `<x-panel-choices>` (হোম পেজ ও `/app`) |
| Service worker | `public/sw.js` |
| অফারের নিয়ম (চালু কি না, কার ব্যানারে, কাদের কাছে পাঠানো) | `Models\Offer` (`scopeLive()`, `scopeInBannerOf()`, `audience()`, `canBeSent()`), `OfferDismissal` |
| Admin-এর অফার পেজ | `Filament\Resources\Offers\OfferResource`, `Pages\ManageOffers` |
| পাঠানো | `App\Services\OfferNotifier`, `App\Notifications\OfferPushNotification` |
| Push চালু করা | `<x-push-prompt>`, `PushSubscriptionController` |
| ব্যানার ও কার্ড | `filament.support.offer-banner`, `<x-offer-card>`; বন্ধ করা `OfferDismissalController` |

## ১১.২ টেস্ট

`OffersAndAppTest`:
- **App:** manifest (Next Fusion, `/app`, icon), `/app`-এ নিজের ড্যাশবোর্ড বা প্যানেল বাছাই, হোম পেজে manifest।
- **অফার দেখানো:**
  - হোম পেজে শুধু চালু অফার (শেষ হওয়া/আসন্ন/বন্ধ না)।
  - কার ব্যানারে (role ও শ্রেণি), শ্রেণির id সংখ্যা হিসেবে রাখা।
  - ব্যানার "×" চাপলে চলে যায়।
- **Admin ও পাঠানো:**
  - Admin-এর অফার লেখা।
  - বেলে একবারই পাঠানো।
  - Push শুধু চালু ডিভাইসে।
  - বন্ধ অফার বা কিছু না বাছলে পাঠায় না।
  - তালিকা থেকে পাঠানো ও তারপর বাটন লুকানো।
- **Push subscription:** রাখা ও সরানো (লগইন ছাড়া না)।

## ১১.৩ Database টেবিল

### নোটিফিকেশন

#### `notifications`

Laravel-এর নিজস্ব টেবিল - প্রতিটা প্যানেলের বেলে যা দেখায় (Filament database notifications): `id` (uuid), `type`, `notifiable_type`/`notifiable_id` (user), `data` (JSON: title, body, icon, বোতাম), `read_at`। লেখা হয় শুধু `BellNotifier` দিয়ে। → [11-app-and-offers.md](#১১৮-বেলের-নোটিফিকেশন-কোন-ঘটনায়-কে-পান)

#### `push_subscriptions`

`laravel-notification-channels/webpush`-এর টেবিল: একজন user-এর যে ডিভাইসে push চালু, তার প্রতিটার একটা সারি - `subscribable_type`/`subscribable_id` (user), `endpoint` (unique), `public_key`, `auth_token`, `content_encoding`। → [11-app-and-offers.md](#১১-app-অফার-ও-নোটিফিকেশন---developer-reference)

#### `offers`

Admin-এর লেখা অফার ও খবর - [11-app-and-offers.md](#১১-app-অফার-ও-নোটিফিকেশন---developer-reference)।

| কলাম | টীকা |
|---|---|
| `title`, `body`, `image` | শিরোনাম, লেখা, ঐচ্ছিক ছবি (public disk, `offers/`) |
| `button_label`, `button_url` | ঐচ্ছিক বাটন; নোটিফিকেশন চাপলেও এখানে যায় |
| `target_roles` (JSON) | `student` / `teacher` / `school` / `staff`-এর তালিকা |
| `academic_class_ids` (JSON, nullable) | Student-এর জন্য শুধু এই শ্রেণিগুলো (সংখ্যা হিসেবে); ফাঁকা = সব শ্রেণি |
| `starts_at`, `ends_at`, `is_active` | কখন চালু (`Offer::scopeLive()`) |
| `notified_at`, `notified_by` | বেলে/push-এ পাঠানো হলো কখন, কে পাঠালেন - একবারই |
| `created_by` | যে Admin লিখলেন |

Index: `(is_active, starts_at, ends_at)`।

#### `offer_dismissals`

`offer_id`, `user_id`; unique(offer, user) - user ড্যাশবোর্ডের ব্যানারে অফারটা বন্ধ করেছেন, আর দেখানো হয় না।

## ১১.৪ App

- **Manifest:** `GET /manifest.webmanifest` (`PwaController::manifest()`), সব তথ্য `config/pwa.php` থেকে: নাম, ছোট নাম, বর্ণনা ("প্রশ্নব্যাংক, পরীক্ষা ও অনুশীলন"), রঙ, icon। `start_url` = `/app`, `scope` = `/`, `display` = `standalone`।
- **Icon:** `config/pwa.php`-এর `icons`-এ তিনটা লিংক বসাতে হবে: ১৯২×১৯২, ৫১২×৫১২, আর ৫১২×৫১২ "maskable" (লোগোর চারপাশে ফাঁকা জায়গাসহ, যাতে ফোন গোল/চারকোনা কাটতে পারে)। ফাইলগুলো `public/images/pwa/`-এ (Next Fusion-এর লোগো; maskable-টা একই লোগো ছোট করে লোগোর কালো `#060606`-এর ওপর, splash-এর `background_color`-ও সেই রঙ) - লোগো বদলালে একই নাম ও মাপে ফাইল তিনটা বদলে দিলেই হবে। **Manifest কোনো ফাইল না, route - তাই `public/`-এ `manifest.json` খুঁজে না পাওয়া স্বাভাবিক।** Icon না থাকলে বা ভাঙা লিংক হলে Chrome "Install" প্রস্তাব দেখায় না; install শুধু HTTPS-এ।
- **কোথায় যুক্ত:** `<x-pwa-head>` (manifest-এর লিংক, রঙ, iPhone-এর icon, service worker চালু করা) সব প্যানেলের `<head>`-এ (`PanelDefaults`), হোম পেজে আর `/app`-এ।
- **`/app`** (`PwaController::start()`): লগইন করা থাকলে নিজের প্যানেলের ড্যাশবোর্ডে (`UserRole::panelId()`)। না থাকলে "কোন প্যানেলে লগইন করবেন" (চার কার্ড, `<x-panel-choices>`, হোম পেজের সাথে অভিন্ন) আর এখনকার অফার।
- **Service worker:** `public/sw.js`, শুধু push নোটিফিকেশন দেখায় আর চাপলে তার লিংক খোলে (খোলা জানালা থাকলে সেখানেই)। কিছু cache করে না; পরীক্ষা ও প্রশ্ন সবসময় অনলাইন।

## ১১.৫ অফার

- **লেখা:** Admin প্যানেল → Billing → "অফার" (`OfferResource`)।
  - **লেখা ও লিংক:** শিরোনাম, লেখা, ঐচ্ছিক ছবি, ঐচ্ছিক বাটন (লেখা + লিংক; লিংক `/`-দিয়ে শুরু বা পুরো ঠিকানা)।
  - **কাদের জন্য:** Student / Teacher / School / Staff, এক বা একাধিক। Student বাছলে চাইলে নির্দিষ্ট শ্রেণি; ফাঁকা মানে সব শ্রেণি।
  - **কখন:** শুরু ও শেষের সময় (ফাঁকা = এখনই / বন্ধ না করা পর্যন্ত), আর চালু/বন্ধ।
- **চালু কি না:** চালু আর সময়ের ভেতরে (`Offer::scopeLive()`, `isLive()`)। কোনো job নেই, দেখানোর মুহূর্তে সময় মেলানো হয়।
- **হোম পেজ ও `/app`:** সব চালু অফার, কাদের জন্য তা ছোট ট্যাগে (`audienceLabels()`)।
- **ড্যাশবোর্ডের ব্যানার:** Student/Teacher/Staff/School-এর ড্যাশবোর্ডের ওপরে (`PanelDefaults`, view `filament.support.offer-banner`)।
  - দেখায় তার role-এর চালু অফার; Student হলে শুধু তার শ্রেণির (অথবা সব-শ্রেণির) অফার (`Offer::scopeInBannerOf()`)।
  - "×" চাপলে সেই মানুষের কাছে আর আসে না (`offer_dismissals`, `POST /offers/{offer}/dismiss`)।
  - Admin-এর ড্যাশবোর্ডে আসে না।
- **কার্ড:** তিন জায়গায় একই `<x-offer-card>`।

## ১১.৬ বেলে ও ফোনে পাঠানো

- অফারের সারিতে "পাঠান" বাটন, শুধু অফার চালু থাকলে আর এখনো পাঠানো না হলে দেখায়।
  - জানালায় লেখা থাকে কতজনের জন্য আর তাদের কতজনের push চালু (`OfferNotifier::reach()`)।
  - Admin বাছেন: বেলে, push নোটিফিকেশনে, বা দুটোই।
- **একবারই:** `offers.notified_at` এক statement-এ দাবি করা হয়, তাই দুজন Admin একসাথে চাপলেও দুবার যায় না। পাঠানোর log থাকে।
- **কাদের কাছে:** `Offer::audience()` অনুযায়ী, অর্থাৎ সেই role-এর active user, Student হলে বাছাই করা শ্রেণির।
  - **বেল:** `BellNotifier` দিয়ে।
  - **Push:** শুধু যাদের কোনো ডিভাইসে push চালু (`OfferPushNotification`, `WebPushChannel`)।
- **কীভাবে চলে:** পাঠানো চলে Admin-এর পেজ উত্তর দেওয়ার পরে (`defer()`), ৫০০ জন করে। তাই অনেক user হলেও Admin অপেক্ষা করেন না, আর queue worker লাগে না।

## ১১.৭ Push নোটিফিকেশন চালু করা

- Student/Teacher/Staff/School-এর ড্যাশবোর্ডে "অফার ও নতুন খবর ফোনে পেতে নোটিফিকেশন চালু করুন" (`<x-push-prompt>`)।
  - ব্রাউজার অনুমতি চায় শুধু "চালু করুন" চাপলে (iPhone এটাই চায়)।
  - "পরে" চাপলে এক সপ্তাহ দেখায় না।
  - অনুমতি দেওয়া থাকলে বা বন্ধ করা থাকলে, অথবা ব্রাউজার push না পারলে দেখায় না।
- অনুমতি পেলে ডিভাইসটা user-এর নামে রাখা হয় (`POST /push-subscriptions`, `push_subscriptions` টেবিল; `DELETE` দিয়ে সরানো)। চালু থাকলে প্রতিবার ড্যাশবোর্ড খোলার সময় নিঃশব্দে আবার নথিভুক্ত হয়।
- **iPhone:** push পায় শুধু হোম স্ক্রিনে app যোগ করার পরে (iOS 16.4+), Safari-র ট্যাবে না।
- **VAPID key:** `.env`-এ `VAPID_PUBLIC_KEY`/`VAPID_PRIVATE_KEY` (`php artisan webpush:vapid` একবারই চালাতে হবে; বদলালে আগের সব ডিভাইসের push বন্ধ হয়)। key না থাকলে "চালু করুন" দেখায় না।

## ১১.৮ বেলের নোটিফিকেশন (কোন ঘটনায় কে পান)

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
