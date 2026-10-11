ওয়াকথ্রু: ERP লাইভ ডাটাবেজ থেকে ক্লায়েন্ট লগইন ও SavedProperties মাইগ্রেশন
স্ট্যাটিক user.json ফাইলের ওপর নির্ভরতা দূর করে সরাসরি ERP লাইভ ডাটাবেজ (tphl_db: onboard_clients, leads, lead_bookings, projects, flats, lead_payments) থেকে ক্লায়েন্ট লগইন, লাইভ পেমেন্ট লেজার এবং ডায়নামিক savedProperties জেনারেশন সফলভাবে সম্পন্ন করা হয়েছে।

১. যেসব পরিবর্তন করা হয়েছে
ক. ডায়নামিক ERP সার্ভিস তৈরি (ErpClientService.php)
ফাইল: 
app/Services/ErpClientService.php
কাজ:
resolveClient($identifier): ক্লায়েন্টকে যেকোনো শনাক্তকারী দিয়ে খুঁজে বের করে—যেমন ERP lead_id (34287), পুরনো user_id (319), ইমেইল, অথবা ফোন নম্বর।
buildDynamicSavedProperties($leadId, $phone, $email): ERP বুকিং, ফ্ল্যাট ও লাইভ পেমেন্ট ক্যালকুলেশন করে savedProperties-এর মোট ২৮টি ফিল্ড ডায়নামিক্যালি তৈরি করে।
লিংক সুরক্ষা: videoLink, videoLink2, moneyReceiptLink, purchaseDetailsLink প্রথমে onboard_clients থেকে নেয়। সেখানে না থাকলে user.json থেকে স্বয়ংক্রিয়ভাবে ব্যাকআপ হিসেবে যুক্ত করে।
খ. ক্লায়েন্ট অথেনটিকেশন আপডেট (UserController.php)
ফাইল: 
app/Http/Controllers/UserController.php
কাজ:
authenticateUser():
ERP-এর onboard_clients টেবিলে login_email বা email এবং পাসওয়ার্ড (bcrypt বা plain-text) দিয়ে যাচাই করে।
লগইন সফল হলে leads ও lead_bookings থেকে লাইভ savedProperties তৈরি করে।
বেস৬৪ সিকিউর বিয়ারার টোকেন ইস্যু করে।
কোনো ইউজার এখনো onboard_clients-এ না থাকলে ব্যাকআপ হিসেবে user.json থেকে লগইন করতে দেয়।
getUserById(), getUserByEmail(), getUserFlats() মেথডগুলোকেও একইভাবে লাইভ ERP ডাটা দিয়ে আপডেট করা হয়েছে।
গ. পেমেন্ট ও প্রজেক্ট এক্সপেন্স এপিআই আপডেট (UserPaymentController.php)
ফাইল: 
app/Http/Controllers/UserPaymentController.php
কাজ:
getClientPaymentInfo():
পুরনো আইডি user_id=319 এবং নতুন ERP আইডি user_id=34287 উভয়টিকেই সাপোর্ট করে।
ক্লায়েন্টের ফোন/প্রজেক্ট/ফ্ল্যাট দিয়ে ERP-এর /api/client-payment-info কল করে।
রেসপন্সের client_info.savedProperties-এ সব লাইভ প্রপার্টি ও লিংক ইনজেক্ট করে হুবহু কাঙ্ক্ষিত ফরম্যাটে রিটার্ন করে।
getProjectExpenses():
ইউজারের লাইভ প্রজেক্ট বুকিং থেকে স্বয়ংক্রিয়ভাবে প্রজেক্টের লাইভ এক্সপেন্স ও স্কয়ারফিট হিসাব করে।
ঘ. ERP বাল্ক আপলোডে অটো-লিংক সেভিং (OnboardClientController.php)
ফাইল: c:\xampp\htdocs\TPHL-ERP\app\controllers\OnboardClientController.php
কাজ:
bulkStore() আপডেট করা হয়েছে। যখন matched_clients_upload.csv আপলোড করা হবে, সিস্টেম স্বয়ংক্রিয়ভাবে ক্লায়েন্টের videoLink, videoLink2, moneyReceiptLink, ও purchaseDetailsLink বের করে সরাসরি onboard_clients টেবিলে সংরক্ষণ করবে।
ঙ. অন-ডিমান্ড লিংক সিঙ্ক আর্টিসান কমান্ড
ফাইল: 
app/Console/Commands/SyncOnboardClientLinks.php
কমান্ড: php artisan erp:sync-onboard-links
যেকোনো সময় চালালে onboard_clients টেবিলে থাকা ফাঁকা লিংকগুলো স্বয়ংক্রিয়ভাবে user.json থেকে সিঙ্ক হয়ে যাবে।
২. টেস্ট ও ভেরিফিকেশন ফলাফল
নিচের ৩টি মূল টেস্ট সফলভাবে সম্পন্ন হয়েছে:

টেস্ট ১: ক্লায়েন্ট লগইন (POST /api/login)
ক্রেডেনশিয়াল: email: tpsr6b@dpremiumhomes.com, password: user5730
ফলাফল:
json

{
  "success": true,
  "message": "Authentication successful.",
  "token": "eyJpZCI6MzQyODcsImVtYWlsIjoidHBzcjZiQGRwcmVtaXVtaG9tZXMuY29tIiwibmFtZSI6Ik1EIFR1aGluIFNhcmthciIsImV4cCI6MTc5MDQxNjgxN30=",
  "user": {
    "id": 34287,
    "email": "tpsr6b@dpremiumhomes.com",
    "name": "MD Tuhin Sarkar",
    "phone": "01773516284",
    "savedProperties": [
      {
        "id": 34,
        "name": "The Premium Southern Residence",
        "flatNo": "6-B",
        "flatSize": "1010 sqft",
        "price": "3,125,500",
        "partial_payment": "1,266,000",
        "due_payment": "1,859,500",
        "total_emi_paid": "596,000",
        "videoLink": "https://tphlcamera.xyz/hls/c9763454-e8fb-4203-82d4-94ca2a4e4ee9/index.m3u8",
        "videoLink2": "https://tphlcamera.xyz/hls/8d86148d-6070-4c8b-84da-eb0b39eb73bd/index.m3u8",
        "moneyReceiptLink": "https://drive.google.com/drive/folders/1kQSA54bPAHp5tAy7EJ2pDn9ZiumxVBUk?usp=drive_link",
        "purchaseDetailsLink": "https://docs.google.com/spreadsheets/d/1-jA9JK7Sv_L_UIT5GIw9hC8NRwh6LKXhPbTO4UaC0JU/edit",
        "estimatedDate": "2028"
      }
    ]
  }
}
টেস্ট ২: পেমেন্ট ইনফো কল (GET /api/user-payment-info?user_id=319)
ফলাফল:
Status: 200 OK
Client Lead ID: 34287
Booking ID: 2877 (Project: The Premium Southern Residence, Flat: 6-B)
Total Price: 3,125,500
Total Paid: 1,266,000
Total Due: 1,859,500
savedProperties এর সব লিংক ও লাইভ পেমেন্ট ডাটা অক্ষুণ্ণ রয়েছে।
টেস্ট ৩: পেমেন্ট ইনফো কল নতুন আইডি দিয়ে (GET /api/user-payment-info?user_id=34287)
ফলাফল:
Status: 200 OK
সরাসরি ERP Lead ID 34287 দিয়েও সম্পূর্ণ ডাটা পাওয়া গেছে।