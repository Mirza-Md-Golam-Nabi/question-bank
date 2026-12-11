# ৯. Staff-এর আয় ও Payout - Developer Reference

ব্যবহারকারী নির্দেশিকা: [../../user-guide/features/09-staff-earnings.md](../../user-guide/features/09-staff-earnings.md)

নিয়মের উৎস: CLAUDE.md নিয়ম ৬।

## সূচিপত্র

- [৯.১ কোড ও টেস্ট](#৯১-কোড-ও-টেস্ট)
- [৯.২ Database টেবিল](#৯২-database-টেবিল)
- [৯.৩ Earning, Payout ও ব্যাংক তথ্য](#৯৩-earning-payout-ও-ব্যাংক-তথ্য)

---

## ৯.১ কোড ও টেস্ট

| কী | কোথায় |
|---|---|
| Model | `App\Models\StaffEarning`, `StaffPayout` (`createFor()`), `StaffProfile`, `QuestionRate` |
| Earning তৈরি | `Question::approve()`; পেপারের earning পেপার approve-এ (`paper_rates`, [13-admin-settings.md](13-admin-settings.md)) |
| Admin-এর পেজ | `Filament\Resources\StaffPayouts\StaffPayoutResource` (`Pages\ManageStaffPayouts` - "Create payout"), `Filament\Resources\QuestionRates\QuestionRateResource` |
| Staff-এর পেজ | `Staff\Pages\MyEarnings` (ব্যাংক তথ্যের ফর্মসহ), `MonthlyEarnings`, `PayoutHistory`, `ApprovedQuestionsBreakdown`, `PendingQuestionsBreakdown` |
| Staff-এর dashboard | `Staff\Widgets\StaffStatsOverviewWidget`, `StaffEarningsTrendChartWidget`, `StaffQuestionRatesWidget`, `StaffQuickActionsWidget`, `StaffRecentQuestionsWidget` - [panels.md](../panels.md#১৫৫-staff-panel) |
| Staff-এর referral reward | `ReferralService` - [08-referral-and-wallet.md](08-referral-and-wallet.md) |

টেস্ট: `StaffPayrollTest`, `StaffPayoutTest`, `StaffPayrollResourcesTest`, `StaffDashboardWidgetsTest`, `StaffReferralTest`।

## ৯.২ Database টেবিল

### Staff-এর আয়

| টেবিল | কলাম |
|---|---|
| `staff_profiles` | `user_id` (unique), `payment_method`, `bank_name`, `branch_name`, `account_holder_name`, `bank_account_number` (encrypted), `mobile_banking_provider`, `mobile_banking_number` (encrypted), `total_questions_approved`, `total_earned`, `total_paid` |
| `question_rates` | `subject_id` (null = ডিফল্ট), `rate_amount`, `effective_from` |
| `staff_earnings` | `staff_id`, `question_id` বা `board_question_paper_id` (একটা; পেপারপ্রতি একবারই - unique), `amount` (approve-এর মুহূর্তের rate), `status`, `payout_id` |
| `staff_payouts` | `staff_id`, `total_amount`, `status`, `paid_at`, `reference_note`, `paid_by` |

## ৯.৩ Earning, Payout ও ব্যাংক তথ্য

### Earning

Staff-এর প্রশ্ন approve হওয়ার মুহূর্তে (`Question::approve()`):

- `question_rates` থেকে rate নেওয়া হয়: ওই বিষয়ের rate থাকলে সেটা, নইলে ডিফল্ট (`subject_id` ফাঁকা)।
- `staff_earnings`-এ একটা সারি তৈরি হয়, `amount` = **সেই মুহূর্তের rate**। পরে rate বদলালে এই সারি বদলায় না।
- Rejected প্রশ্নে কিছু তৈরি হয় না। Teacher-এর প্রশ্নে কখনো earning হয় না।
- `staff_profiles`-এর মোট সংখ্যাগুলো হালনাগাদ হয়।

Staff-এর JSON ইমপোর্ট নেই, যাতে প্রশ্নপ্রতি আয় AI দিয়ে শত শত প্রশ্ন ঢেলে না বাড়ানো যায়।

### Payout

`StaffPayout::createFor()` - একজন Staff-এর এখন পর্যন্ত বকেয়া সব একসাথে একটা batch-এ:

- বকেয়া earning (`pending_payout`) + পাকা হওয়া referral reward।
- একটা transaction-এ সারিগুলো lock করে; প্রতিটা earning `paid` হয় ও batch-এর সাথে যুক্ত হয়। তাই দ্বিতীয়বার চালালে একই টাকা আবার যায় না।
- আলাদা earning সরাসরি "paid" করা হয় না; সবসময় batch-এর মাধ্যমে।

Admin-এর পেজ: `StaffPayoutResource`, `QuestionRateResource`। Staff নিজের প্যানেলে দেখে: My Earnings, Monthly Earnings, Payout History, আর approved/pending প্রশ্নের breakdown।

### ব্যাংক তথ্য

`staff_profiles.bank_account_number` ও `mobile_banking_number` Laravel-এর `encrypted` cast দিয়ে সংরক্ষিত। এগুলো log, dump বা error message-এ কখনো সাধারণ লেখায় যাবে না।
