# প্রশ্নব্যাংক (Question Bank) - Developer Reference

This folder is the technical companion to [`../user-guide/`](../user-guide/README.md). The user guide is written for end users and is meant to be exported as PDF. This part is for developers: architecture, code locations, database tables, business rules and gotchas. It is **not** meant to be shared with users.

Written in Bengali, with code identifiers in English. The rules themselves come from the project's `CLAUDE.md`; where the code and `CLAUDE.md` differ, see [00-architecture.md](00-architecture.md#claudemd-এর-সাথে-কোডের-অমিল).

---

## সূচিপত্র

| ক্রম | বিষয় | ফাইল |
|---|---|---|
| ০ | এক নজরে, আর্কিটেকচার, অথেন্টিকেশন, Database-এর সম্পর্ক ও টেবিলের তালিকা, টেস্ট ও Deploy | [00-architecture.md](00-architecture.md) |
| ১ | প্রশ্নভাণ্ডার (শ্রেণি থেকে টপিক, প্রশ্ন, JSON, review, ডুপ্লিকেট, কঠিনতা, সার্ভারের মধ্যে প্রশ্ন আনা) | [features/01-question-bank.md](features/01-question-bank.md) |
| ২ | বিগত সালের প্রশ্নপত্র | [features/02-past-papers.md](features/02-past-papers.md) |
| ৩ | পরীক্ষা (প্রশ্ন বাছাই, প্রশ্নসেট, শেয়ার-লিংক, গ্রেডিং, উত্তর প্রকাশ, প্রিন্ট) | [features/03-exams.md](features/03-exams.md) |
| ৪ | OMR শীট ও OMR চেক | [features/04-omr.md](features/04-omr.md) |
| ৫ | Student-এর অনুশীলন ও ভুলের তালিকা | [features/05-student-practice.md](features/05-student-practice.md) |
| ৬ | পারফরম্যান্স বিশ্লেষণ | [features/06-performance-analytics.md](features/06-performance-analytics.md) |
| ৭ | Subscription ও পেমেন্ট | [features/07-subscription.md](features/07-subscription.md) |
| ৮ | Referral, কমিশন ও Wallet | [features/08-referral-and-wallet.md](features/08-referral-and-wallet.md) |
| ৯ | Staff-এর আয় ও Payout | [features/09-staff-earnings.md](features/09-staff-earnings.md) |
| ১০ | School একাউন্ট ও স্কুলের সফটওয়্যার সংযোগ | [features/10-school-link.md](features/10-school-link.md) |
| ১১ | App, অফার ও নোটিফিকেশন | [features/11-app-and-offers.md](features/11-app-and-offers.md) |
| ১২ | গাইড ও সাহায্য | [features/12-guides.md](features/12-guides.md) |
| ১৩ | Admin সেটিংস (`billing_settings`) | [features/13-admin-settings.md](features/13-admin-settings.md) |
| ১৪ | ব্যবহারকারী ব্যবস্থাপনা | [features/14-user-management.md](features/14-user-management.md) |
| ১৫ | পাঁচ প্যানেলের কাঠামো (Provider, Navigation, Dashboard, Widget) | [panels.md](panels.md) |
| - | Performance: হাজার হাজার user-এর জন্য যা মানতে হয় | [performance.md](performance.md) |
| - | পরিবর্তনের ইতিহাস | [CHANGELOG.md](CHANGELOG.md) |

## প্রতিটা ফিচার ফাইলের কাঠামো

1. কোড ও টেস্ট (Resource, Page, Service, Model, Controller, Test)
2. Database টেবিল ও কলাম
3. Business rule ও হিসাবের নিয়ম
4. কে কী পারে (role, plan, policy)
5. জানা ফাঁক ও সতর্কতা

## ডকুমেন্টেশন হালনাগাদ রাখা

কোডে আচরণ বদলালে একই কাজে (আর commit করলে একই commit-এ) সংশ্লিষ্ট `developer/` ও `user-guide/` ফাইল আপডেট করতে হয়, `user-guide/` বদলালে PDF আবার বানাতে হয় - নিয়মের বিস্তারিত `CLAUDE.md`-এর "ডকুমেন্টেশন হালনাগাদ রাখা" অংশে। নতুন টেবিল বা কলাম হলে তার ফিচারের ফাইল আর [00-architecture.md](00-architecture.md#০৫-কোন-টেবিল-কোন-ফাইলে)-এর তালিকা দুটোই।

স্থানীয় ডেভেলপমেন্টে লগইন ছাড়া প্যানেল দেখার উপায়: প্রজেক্টের মূলের `DEV-LOGIN-BYPASS.md`।
