Implementation Plan: Project-Wise Multiple CCTV Cameras (One-to-Many)
Overview
Currently, camera links (videoLink, videoLink2) are bound directly to client login records or static user JSON. If a client owns units across multiple projects, both units receive the same camera streams, and projects with more than 2 cameras cannot display them.

This plan details how to transition to Project-Wise Dynamic CCTV Cameras using the ERP cameras table (1 Project : Many Cameras), how the APIs will output this data, and how backward compatibility is 100% preserved.

1. কোন কোন API-তে ডেটা পরিবর্তন হবে (Affected APIs & Output Structure)
API ১: POST /api/login (এবং /get-user.php?action=authenticate-user)
রেসপন্সের savedProperties এর প্রতিটি ফ্ল্যাট/প্রপার্টি আইটেমে ডেটা আপডেট হবে:

json

{
    "id": 15,
    "slug": "the-premium-studio-suite-30",
    "name": "The Premium Studio Suite 3.0",
    "flatNo": "5-A",
    "price": "14,17,665",
    "partial_payment": "371,925",
    
    // ১. ব্যাকওয়ার্ড কম্প্যাটিবিলিটি (বিদ্যমান অ্যাপ ঠিকমতো চলার জন্য)
    "videoLink": "https://tphlcamera.xyz/hls/d4ee4a6f-6bb1-4370-a89c-af30c523633f/index.m3u8",
    "videoLink2": "https://tphlcamera.xyz/hls/84085110-9270-462b-b104-5ed9fca99c65/index.m3u8",
    
    // ২. নতুন ডাইনামিক ফিচার: প্রজেক্টের সবকটি ক্যামেরা লিস্ট (১, ২, ৩, ৪, ৫, ৬...)
    "cameras": [
        {
            "id": 1,
            "name": "Main Entrance",
            "url": "https://tphlcamera.xyz/hls/d4ee4a6f-6bb1-4370-a89c-af30c523633f/index.m3u8",
            "status": "active"
        },
        {
            "id": 2,
            "name": "Tower Crane View",
            "url": "https://tphlcamera.xyz/hls/84085110-9270-462b-b104-5ed9fca99c65/index.m3u8",
            "status": "active"
        },
        {
            "id": 3,
            "name": "5th Floor Slab Casting",
            "url": "https://tphlcamera.xyz/hls/another-uuid/index.m3u8",
            "status": "active"
        }
    ],
    // ৩. ক্লায়েন্টের ব্যক্তিগত ড্রাইভ ও শিট লিংক
    "moneyReceiptLink": "https://drive.google.com/drive/folders/...",
    "purchaseDetailsLink": "https://docs.google.com/spreadsheets/d/..."
}
API ২: GET /api/user-payment-info?user_id=...
রেসপন্সের ২টি জায়গায় পরিবর্তন হবে:

client_info.savedProperties: প্রতিটি ফ্ল্যাট নিজ নিজ প্রজেক্টের ক্যামেরা লিস্ট এবং videoLink / videoLink2 পাবে।
bookings[].project_info.cameras: বুকিং প্রজেক্ট ইনফোর ভেতরেও ওই প্রজেক্টের অ্যাক্টিভ ক্যামেরাগুলোর তালিকা থাকবে।
API ৩: GET /api/projects/{slug} এবং GET /api/projects
প্রজেক্টের পাবলিক ভিউতেও প্রজেক্টের সিসিটিভি ক্যামেরা তালিকা (cameras: [...]) এক্সপোজ করা যাবে, যাতে প্রজেক্ট পেজ থেকেও লাইভ সাইট ভিউ দেখা যায়।

2. ডেটাবেস আর্কিটেকচার (cameras টেবিল)
আপনার ডাটাবেসে বিদ্যমান cameras টেবিলটি ব্যবহার করা হবে:

sql

TABLE: cameras
- id            (INT AUTO_INCREMENT PRIMARY KEY)
- project_id    (INT) -> Foreign Key to projects.id
- camera_name   (VARCHAR 255) -> e.g. "Main Gate", "Tower Crane", "Rooftop"
- camera_slug   (VARCHAR 255) -> e.g. "cam_1", "cam_2"
- rtsp_url      (TEXT) -> Local IP RTSP stream
- hls_path      (VARCHAR 255) -> Web live stream (https://tphlcamera.xyz/.../index.m3u8)
- status        (ENUM: 'active', 'inactive')
- created_at    (TIMESTAMP)
3. পরিবর্তনসমূহ (Proposed Code Changes)
Component A: ERP Backend (TPHL-ERP)
[MODIFY] 
ApiController.php
buildClientData() মেথডে:
প্রতিটি ফ্ল্যাট লুপ করার সময় $projectId = (int)$b['project_id'] ধরে cameras টেবিল থেকে কুয়েরি করা হবে:
sql

SELECT id, camera_name, hls_path 
FROM cameras 
WHERE project_id = ? AND status = 'active' 
ORDER BY id ASC
ক্যামেরাগুলো ফরম্যাট করে cameras অ্যারে তৈরি করা হবে।
১ম ক্যামেরাটিকে videoLink এবং ২য় ক্যামেরাটিকে videoLink2 তে বসানো হবে (যদি থাকে)।
যদি cameras টেবিলে কোনো এন্ট্রি না পাওয়া যায়, তবে সেফটি ফলব্যাক হিসেবে onboard_clients বা প্রজেক্ট ডিফল্ট ব্যবহার করবে।
clientPaymentInfo() মেথডে:
project_info-এর সাথে ওই প্রজেক্টের cameras লিস্ট ইনজেক্ট করা হবে।
Component B: API Backend (premiumbackend)
[MODIFY] 
ErpClientService.php
buildDynamicSavedProperties() মেথডে:
প্রতিটি ফ্ল্যাট বিল্ড করার সময় DB::connection('erp_db')->table('cameras')->where('project_id', $projId)->where('status', 'active')->orderBy('id', 'asc')->get() কল করা হবে।
cameras অ্যারেটি প্রপার্টি অবজেক্টে যোগ করা হবে।
videoLink এবং videoLink2 প্রজেক্টের ১ম ও ২য় ক্যামেরা দিয়ে সেট হবে।
ফলব্যাক ক্যাশ মেকানিজম থাকবে যাতে ডাটাবেস না পেলে user.json এর বিদ্যমান ক্যামেরা নষ্ট না হয়।
[MODIFY] 
UserController.php
ERP REST API থেকে পাওয়া রেসপন্সে cameras অ্যারেটি ক্লায়েন্ট অবজেক্টে পাস-থ্রু নিশ্চিত করা।
4. এডমিন ওয়ার্কফ্লো (How Admin Manages Cameras in ERP)
ক্যামেরা যোগ করা:
ERP-এর Cameras মেনুতে গিয়ে প্রজেক্ট সিলেক্ট করবেন (যেমন: The Premium Studio Suite 3.0)
ক্যামেরার নাম দিবেন (যেমন: Gate 1) এবং HLS লিংক পেস্ট করবেন।
২য়, ৩য়, ৪র্থ ক্যামেরা একইভাবে যুক্ত করবেন।
নতুন ক্লায়েন্ট অনবোর্ড করার সময়:
এডমিনকে ক্যামেরা নিয়ে আর কোনো কাজ করতে হবে না!
ক্লায়েন্ট শুধু ফ্ল্যাট বুক করলেই স্বয়ংক্রিয়ভাবে সেই প্রজেক্টের সব ক্যামেরা পেয়ে যাবে।
5. ভেরিফিকেশন প্ল্যান (Verification Plan)
লোকাল ও অটোমেটেড টেস্টিং
cameras টেবিলে পরীক্ষামূলকভাবে প্রজেক্ট ১৫ (Studio Suite 3.0)-এর জন্য ৩টি টেস্ট ক্যামেরা ইনসার্ট করে টেস্ট করা।
php test_full_login.php রান করে যাচাই করা:
videoLink এবং videoLink2 যথারীতি আসছে কিনা।
নতুন "cameras": [...] ফিল্ডে ৩টি ক্যামেরাই নাম ও ইউআরএলসহ আসছে কিনা।
ভিন্ন ভিন্ন ২টি প্রজেক্টে ফ্ল্যাট থাকা ইউজার (যেমন: Abdus Sami Al Firozi) দিয়ে টেস্ট করে দেখা যে Flat 1 ও Flat 2 তাদের নিজ নিজ প্রজেক্টের সঠিক ক্যামেরা পাচ্ছে কিনা।




না, কোনো টেবিল স্ট্রাকচার পরিবর্তন বা নতুন কোনো কলাম তৈরি (ALTER TABLE) করার প্রয়োজন নেই!

আপনার ERP ডাটাবেসের cameras টেবিলে অলরেডি প্রয়োজনীয় সব কলাম তৈরি করাই আছে:

id
project_id (কোন প্রজেক্টের ক্যামেরা)
camera_name (ক্যামেরার নাম, যেমন: Gate Cam, Tower View)
hls_path (ভিডিও স্ট্রিমিং লিংক: https://tphlcamera.xyz/...)
status (active / inactive)
শুধু যা লাগবে: ক্যামেরার ডেটা এন্ট্রি (Data Insert)
টেবিল তৈরি করতে হবে না, শুধু আপনার বিভিন্ন প্রজেক্টের ক্যামেরাগুলো এই টেবিলে ইনসার্ট থাকতে হবে। এটি আপনি ২টি উপায়ে করতে পারেন:

উপায় ১: ERP ফর্ম ব্যবহার করে (সবচেয়ে সহজ)
ERP সাইটের মেনু থেকে Create Camera (/create-camera)-এ গিয়ে:

প্রজেক্ট সিলেক্ট করবেন (যেমন: The Premium Studio Suite 3.0)
ক্যামেরার নাম দিবেন (যেমন: Gate Cam 1)
লিংক পেস্ট করে সেভ করবেন।
উপায় ২: SQL দিয়ে এক ক্লিকে সব ইনসার্ট করা (সবচেয়ে দ্রুত)
আপনার বিভিন্ন প্রজেক্টে যে ক্যামেরাগুলো বর্তমানে চলছে, সেগুলোর জন্য একটি রেডিমেড SQL স্ক্রিপ্ট বানিয়ে দেওয়া হলো। আপনি phpMyAdmin-এ শুধু SQL ট্যাবে গিয়ে রান করলেই সব প্রজেক্টের ক্যামেরা এন্ট্রি হয়ে যাবে:

sql
-- The Premium Studio Suite 3.0 (project_id: 15)
INSERT INTO `cameras` (`project_id`, `camera_name`, `camera_slug`, `hls_path`, `status`, `created_at`) VALUES
(15, 'Cam 1 - Main View', 'cam_1', 'https://tphlcamera.xyz/hls/d4ee4a6f-6bb1-4370-a89c-af30c523633f/index.m3u8', 'active', NOW()),
(15, 'Cam 2 - Site View', 'cam_2', 'https://tphlcamera.xyz/hls/84085110-9270-462b-b104-5ed9fca99c65/index.m3u8', 'active', NOW());
-- The Premium Studio Suite 1.0 (project_id: 40)
INSERT INTO `cameras` (`project_id`, `camera_name`, `camera_slug`, `hls_path`, `status`, `created_at`) VALUES
(40, 'Cam 1 - Main View', 'cam_1', 'https://tphlcamera.xyz/hls/fa69bd6e-4d13-4ccc-864b-4f9904a7c935/index.m3u8', 'active', NOW()),
(40, 'Cam 2 - Site View', 'cam_2', 'https://tphlcamera.xyz/hls/fccdae64-97eb-49d4-aace-6ed5ba9dd192/index.m3u8', 'active', NOW());
-- The Premium Green Valley
INSERT INTO `cameras` (`project_id`, `camera_name`, `camera_slug`, `hls_path`, `status`, `created_at`) VALUES
((SELECT id FROM projects WHERE name LIKE '%Green Valley%' LIMIT 1), 'Cam 1', 'cam_1', 'https://tphlcamera.xyz/hls/3c256847-5cb1-4914-af3c-8392e31c4b3f/index.m3u8', 'active', NOW()),
((SELECT id FROM projects WHERE name LIKE '%Green Valley%' LIMIT 1), 'Cam 2', 'cam_2', 'https://tphlcamera.xyz/hls/77207464-9e30-4964-972a-fa763beb8032/index.m3u8', 'active', NOW());
সংক্ষেপে: ডাটাবেসে নতুন কোনো টেবিল বা ফিল্ড বানাতে হবে না, শুধু আপনার ক্যামেরাগুলো cameras টেবিলে যোগ করলেই সিস্টেম স্বয়ংক্রিয়ভাবে কাজ করা শুরু করবে।

12:13 PM
