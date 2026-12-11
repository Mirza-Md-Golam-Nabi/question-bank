# ৮. Referral, কমিশন ও Wallet - Developer Reference

ব্যবহারকারী নির্দেশিকা: [../../user-guide/features/08-referral-and-wallet.md](../../user-guide/features/08-referral-and-wallet.md)

নিয়মের উৎস: CLAUDE.md নিয়ম ৭ (Referral ও কমিশন)। টেবিল (`referral_rewards`, `student_referrals`, `wallet_transactions`, `withdrawals`) ও কোডের তালিকা: [Subscription ও পেমেন্ট](07-subscription.md)।

## সূচিপত্র

- [৮.১ Referral](#৮১-referral)
- [৮.২ কমিশন তোলা (Teacher ও Student)](#৮২-কমিশন-তোলা-teacher-ও-student)
- [৮.৩ Wallet](#৮৩-wallet)
- [৮.৪ ফোন নম্বর](#৮৪-ফোন-নম্বর)

---

## ৮.১ Referral

নিয়মগুলো `App\Services\ReferralService`-এ (কে refer করতে পারে, ছাড়, reward); একজন student কতদিন কার অধীনে থাকে তা `App\Services\StudentReferralService`-এ।

- **কে refer করতে পারে:** যেকোনো Teacher বা Student; আর সক্রিয় Staff।
- **কোড:** প্রত্যেকের নিজের ৮ অক্ষরের কোড (গুলিয়ে ফেলার মতো অক্ষর ছাড়া), প্রথমবার চাওয়ার সময় তৈরি। শেয়ার করার লিংক `/r/{code}`।
- **এক স্তর:** A যদি B-কে আনে আর B আনে C-কে, A শুধু B-র জন্য reward পায়।

### Student - একবারে একজন referrer, নির্দিষ্ট দিনের জন্য

একজন student একসাথে একজনেরই referral-এ থাকে (`student_referrals`), Admin-এর ঠিক করা দিন পর্যন্ত (`referral_lock_days`, ডিফল্ট ৯০), যেদিন সেট হয়েছে সেদিন থেকে। এরপর নিজে থেকেই শেষ হয় - কোনো scheduled job নেই, কিছু মোছা হয় না; পরের কোড বা পরীক্ষার লিংক নতুন একটা শুরু করে।

| কীভাবে সেট হয় | নিয়ম |
|---|---|
| **পরীক্ষার লিংক** | লগইন করা student Teacher-এর শেয়ার-লিংকের পরীক্ষা খুললে (`ExamAttempt::startFor()` → `attributeFromExam()`) ওই Teacher-এর অধীনে আসে, **সাথে সাথে লক**। Guest বা self-practice-এ কিছু হয় না। |
| **নিজে লেখা কোড** (প্রোফাইল) | Admin-এর দিন পর্যন্ত (`referral_change_days`, ডিফল্ট ১) বদলানো যায়, প্রথম লেখার সময় থেকে গোনা; বদলালেও শেষের তারিখ সরে না। তারপর লক। |
| **Referral লিংক দিয়ে signup** | নিজে লেখা কোডের মতোই (বদলানোর সময় আছে)। |

- লক থাকা referral-এর ওপর অন্য কোনো পরীক্ষার লিংক বা কোড বসে না। বদলানোর সময়ের মধ্যে Teacher-এর পরীক্ষার লিংক খুললে সেটাই বসে আর তখন থেকে লক।
- প্রোফাইলে থাকে শুধু নিজের কোড শেয়ার করা আর "আমার আয় দেখুন" লিংক; আয়ের হিসাব এক জায়গাতেই - Teacher/Student-এর "রেফারেল ও কমিশন" পেজ (কমিশন, wallet-এর হিসাব, উত্তোলন), Staff-এর "My Earnings"।
- Student প্রোফাইলে দেখে কার অধীনে আছে, কীভাবে, কত দিন বাকি, আর কতক্ষণ বদলানো যাবে। Teacher "রেফারেল ও কমিশন" পেজে তার ছাত্রদের দেখে (নাম ও ঢাকা email - `ab***@gmail.com`, পুরো email/ফোন কখনো না) ও কত দিন বাকি।

### Teacher - একবারই, signup-এর কোড দিয়ে

একজন Teacher-কে যে refer করে (`users.referred_by_id`), সেটা স্থায়ী; কোড দেওয়া যায় প্রথম কেনার আগ পর্যন্ত, আর ছাড় ও reward শুধু তার **প্রথম** কেনায়।

### ছাড় ও reward

- **কে referrer, কেনার মুহূর্তে ঠিক হয়** আর payment-এ লেখা থাকে (`payments.referrer_id`, `student_referral_id`) - পরে student-এর referrer বদলালেও কোন কেনা কার, তা বদলায় না।
- **ছাড়** (`referee_discount_percent`, ০ = বন্ধ): referral চলাকালীন student-এর **প্রতিটা** কেনায়; Teacher-এর প্রথম কেনায়।
- **Reward** (`rewardFor()`), পেমেন্ট approve হওয়ার সময়:
  - Student-এর কেনায়: referral চলাকালীন প্রতিটা কেনায় - অথবা Admin "শুধু প্রথম কেনায়" চালু রাখলে ওই referral-এর প্রথম কেনায় (`commission_first_purchase_only`)। Teacher-এর কেনায়: শুধু প্রথমটায়।
  - শুধু **নগদে দেওয়া** অংশের ওপর; wallet credit দিয়ে দেওয়া অংশে না (credit থেকে যেন আরও credit না জন্মায়)।
  - শতাংশ referrer-এর ধরন অনুযায়ী আলাদা: Teacher-এর কমিশন, Student-এর, Staff-এর। সেই মুহূর্তের শতাংশ reward-এ লেখা থাকে (`referral_rewards.percent`); পরে সেটিং বদলালে পুরনো reward বদলায় না।
  - **Teacher ও Student কমিশন পায় শুধু নিজের পেইড subscription চালু থাকলে** - ফ্রি ট্রায়ালে, ফ্রি plan-এ বা Super Admin-এর দেওয়া উপহারে না (`earnsCommission()`, `Subscription::isPaid()`; Staff-এর এই শর্ত নেই)। না থাকলে কোনো reward তৈরি হয় না (log হয়), আর তার পেজে "কমিশন বন্ধ আছে" দেখায়।

**Reward-এর অবস্থা** (`referral_rewards`; তারিখ থেকে পড়া, সংরক্ষিত না):

| অবস্থা | মানে |
|---|---|
| maturing | পেমেন্টের refund-এর সময়সীমা এখনো চলছে |
| available | সময়সীমা শেষ; এখন এটা referrer-এর |
| paid | (Staff) payout-এ দেওয়া হয়েছে |
| cancelled | সময়সীমার ভেতরে refund হয়েছে; reward কখনো কারও হয়নি |

Refund শুধু সময়সীমার ভেতরে হয় বলে, পাকা হয়ে যাওয়া reward কখনো ফেরত নিতে হয় না।

**Reward কোথায় যায়:**
- Teacher ও Student → wallet-এ নগদ কমিশন, **মেয়াদ নেই**; নিচের নিয়মে তোলা যায়।
- Staff → নগদ, পরের payout-এ earning-এর সাথে।

**জালিয়াতির সংকেত:** পেমেন্ট যে নম্বর থেকে এসেছে সেটা ওই পেমেন্টের referrer-ও ব্যবহার করলে Admin-এর পেমেন্ট তালিকায় চিহ্নিত হয়।

Admin-এর রিপোর্ট: `ReferralReport` পেজ - প্রতি referrer কতজনকে এনেছে (refer করা Teacher + তার অধীনে আসা student, প্রত্যেকে একবার), কতজন কিনেছে, কত নগদ এসেছে (যে পেমেন্টের referrer সে), reward-এ কত খরচ।

Admin-এর "Users" পেজ (People → Users, `Pages\UserReport`; হিসাব শুধু `App\Services\UserSubscriptionReport`-এ): Google-এ লগইন করা user - বাঁয়ে ট্যাব (সব / Student / Teacher / School / Staff, পাশে সংখ্যা), ডানে কার্ড: মোট, কখনো subscribe করেছেন (যেকোনো `subscriptions` row - কেনা, ট্রায়াল, উপহার, Super Admin-এর দেওয়া; মেয়াদ শেষ হলেও), কখনো করেননি, কিনেছেন (`Subscription::isPaid()`, SQL রূপ `Subscription::PAID_SQL`), ট্রায়াল এখন চলছে, উপহার পেয়েছেন। নিচে টেবিল: প্রতিটা user কতবার subscribe করেছেন (কেনা/ট্রায়াল/উপহার আলাদা) ও শেষ কবে - সবচেয়ে বেশি আগে। টেবিলের ফিল্টার: status; subscription অবস্থা (কার্ডের মতোই - করেছেন/করেননি/কিনেছেন/উপহার/ট্রায়াল নিয়েছেন/ট্রায়াল চলছে, নিয়ম `UserSubscriptionReport::whereSubscriptionState()`); যোগদানের ও শেষ subscription-এর তারিখ (থেকে–পর্যন্ত)। ফিল্টার শুধু টেবিল বদলায়, ট্যাবের সংখ্যা ও কার্ড না। ফোনে ট্যাব ও কার্ড ছোট (`qb-compact-tabs`, `qb-compact-stats`)। `subscriptions`-কে একবার user অনুযায়ী group করে join করা হয় (প্রতি সারিতে query নেই), সর্টিং ও পেজ ভাগ ডেটাবেজে; সব ট্যাবের কার্ডের সংখ্যা একটা query-তে।

## ৮.২ কমিশন তোলা (Teacher ও Student)

`App\Services\WithdrawalService` - একমাত্র জায়গা। পেজ দুই প্যানেলেই "রেফারেল ও কমিশন" (`Support\Pages\ReferralsAndCommissionPage`); Admin `WithdrawalResource` (Payroll → Withdrawals, Teacher/Student ফিল্টারসহ)। Staff তোলে না - তার reward payout-এর সাথে নগদে।

- wallet-এ role অনুযায়ী Admin-এর ঠিক করা একটা অঙ্ক **সবসময় থাকে** (`teacher_reserve_amount` / `student_reserve_amount`) - সেটা শুধু নিজের পরের subscription কিনতে খরচ হয়, কখনো তোলা যায় না। এর বেশি যা আছে, তা থেকে request করে তোলা যায়, সর্বনিম্ন `teacher_min_withdrawal` / `student_min_withdrawal`।
- **request**: অঙ্ক, bKash/Nagad/Rocket, নম্বর। টাকা সাথে সাথে wallet থেকে কাটা হয় (`wallet_transactions` → `withdrawal`), যাতে একই টাকা খরচ বা দুবার request না হয়। একসাথে একটাই অপেক্ষমাণ request।
- **জালিয়াতির সংকেত:** যে নম্বরে টাকা চাওয়া হচ্ছে, সেই নম্বর থেকে তার রেফার করা কোনো ক্রেতা পেমেন্ট করে থাকলে request-এ চিহ্ন থাকে (`number_used_by_referred_buyer`, request-এর মুহূর্তে) - Admin-এর তালিকায় লাল চিহ্ন। আটকায় না, শুধু দেখায়।
- **markPaid** (Admin): টাকা পাঠিয়ে transaction id দিয়ে চিহ্নিত। **reject**: কারণসহ; টাকা wallet-এ ফেরত (`withdrawal_return`)।
- প্রতিটা ধাপ এক transaction-এ, row lock করে আবার অবস্থা দেখে - দুবার ক্লিকে দ্বিতীয়বার কিছু হয় না। সব log হয়, নম্বর ছাড়া। নম্বর `encrypted` cast-এ সংরক্ষিত।

## ৮.৩ Wallet

`App\Services\WalletService` - যোগ, খরচ ও গণনার একমাত্র জায়গা।

- Wallet শুধু Teacher ও Student-এর। এতে তার রেফারেল কমিশন জমে - subscription কিনতে খরচ করা যায়, আর reserve-এর বেশিটুকু নগদে তোলা যায়। **কোনো মেয়াদ নেই** (আগে মেয়াদসহ দেওয়া সারির মেয়াদ এখনো মানা হয়)।
- **Balance সংরক্ষিত না।** প্রতিবার হিসাব হয়: পাকা হওয়া reward − খরচ − তোলা + ফেরত। ফলে কোনো সংখ্যা তাল হারায় না, আর reward পাকানোর জন্য কোনো scheduled job লাগে না।
- `wallet_transactions`-এ শুধু সারি যোগ হয় (`purchase`, `purchase_return`, `withdrawal`, `withdrawal_return`); ভুল সংশোধনও নতুন সারি দিয়ে।

Admin-এর পেজ: `WalletTransactionResource`।

## ৮.৪ ফোন নম্বর

প্রোফাইল পেজে user ফোন নম্বর দিতে পারে। এর জন্য মাসে বাড়তি ফ্রি পরীক্ষা পাওয়া যায় (Admin-এর সেটিং), আর wallet credit খরচে OTP চালু থাকলে নম্বরটা সত্যি হওয়া দরকার।
