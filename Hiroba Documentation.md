**1\. Project Title**

Hiroba: A Student Services and Micro-Freelancing Platform

**1.1 Origin of Name**

The name comes from the Japanese word "Hiroba" (広場). It means an open public plaza where community members meet, set up stalls, share skills, and help each other.

**2\. Project Introduction**

**2.1 Background and Context**

College and university students have many useful skills. These skills include graphic design, digital art, 3D modeling, slide layout, video editing, and peer tutoring. At the same time, other students and school organizations need fast and affordable help for assignments, club events, and research projects.

Today, students arrange most of these services in group chats on Facebook, Discord, and messaging apps.

**2.2 Problems with Current Practice**

1. Unchecked Sellers and Fake Accounts: Anyone can join a group chat and offer fake services or post spam.  
2. Academic Cheating Risks: Informal group chats often allow dishonest requests, such as paying someone to write a thesis or take an exam.  
3. Unclear Deadlines: Students have strict school deadlines. In group chats, delivery dates are often unclear, which causes late or rushed work.  
4. Lost Project Details and Files: Important instructions and links to finished work get buried in long chat messages.  
5. Endless Unpaid Changes: Without a clear agreement, buyers sometimes ask for unlimited changes. This forces the student seller to do extra work without pay.  
6. Price Confusion: Prices agreed on in chats are easy to forget, which causes arguments during payment.

**2.3 Proposed Solution**

Hiroba is a web-based student marketplace modeled after a campus plaza. It gives students a safe and organized place to offer and order skills:

* Verified Student Sellers: Students must submit their school ID before they can post services. This keeps scammers and spammers out of the platform.  
* Fixed Prices: Every service has one clear price. When a buyer places an order, the system locks the price and title so the price cannot change during the order.  
* Clear Delivery Times: Every service shows how many days it takes to finish (1 to 30 days). Buyers can plan around their school deadlines.  
* Organized Work Delivery: Sellers submit their project link (such as Google Drive, OneDrive, Figma, or GitHub) directly on the order page.  
* Fair Revision Tracking: Buyers must write clear feedback when they ask for changes. The system counts each revision so student sellers stay protected from endless changes.  
* Community Reporting: Students can report bad services or cheating offers directly to the administrator.

**3\. Target Audience**

Hiroba serves the college community. Each student uses one account. Every user starts as a buyer and can apply to become a verified seller.

**3.1 User Groups**

| User Group | Who They Are | Main Needs | Problems Solved |
| :---- | :---- | :---- | :---- |
| Student Buyer | College students, thesis groups, or student club officers. | Needs fast, affordable help with design, art, slide decks, or video editing before deadlines. | Removes scam risks, locks in fixed prices, and shows clear order progress. |
| Student Seller | Enrolled students with creative, technical, or tutoring skills who want to earn extra income. | Needs a clean place to show skills, manage orders, and read clear instructions. | Stops endless revisions, prevents price arguments, and keeps work separate from personal chats. |
| Administrator | Project evaluators, faculty advisers, or student moderators. | Needs to check seller ID applications, hide bad listings, and keep the site safe. | Gives one central desk to check student IDs, unlock accounts, and review reports. |

**3.2 User Roles and Permissions**

| Platform Action | Visitor (Not Logged In) | Registered Buyer | Seller Applicant | Verified Seller | Administrator |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Search and view services | Yes | Yes | Yes | Yes | Yes |
| View service details | Yes | Yes | Yes | Yes | Yes |
| Report a bad service | No | Yes | Yes | Yes | Reviews reports |
| Order a service | No | Yes | Yes | Yes (Not own service) | No |
| Track ordered services | No | Yes | Yes | Yes | No |
| Apply to become a seller | No | Yes | Under review | Already approved | No |
| Create, edit, and hide services | No | No | No | Yes | Can hide |
| Accept, reject, and submit orders | No | No | No | Yes | No |
| Submit finished work links | No | No | No | Yes | No |
| Approve, reject, or suspend sellers | No | No | No | No | Yes |
| Unlock accounts and reset passwords | No | No | No | No | Yes |

**4\. Core Features**

**4.1 Account and Security Features**

* Sign Up and Sign In: Students register with their name, email address, and a password of at least 8 characters. The system scrambles all passwords before saving them so no one can read them.

* Login Lockout Protection: If someone enters the wrong password 5 times in a row, the system locks the account for 15 minutes.  
* Login Activity Record: The system records every sign-in attempt (success, failure, or lockout) with the time and device details to detect suspicious login activity.  
* Admin Action Record: The system saves a permanent record whenever an administrator approves a seller, unlocks an account, hides a service, or resolves a report.  
* Automatic Sign Out: If a student leaves the website inactive for 1 hour, the system signs them out automatically. While the student is actively typing or clicking in a form, a lightweight keep-alive ping keeps the session alive. This protects accounts on shared campus computers without interrupting slow typing.  
* Double-Click & Bot Protection: Every form uses a CSRF security check, submit loading states to prevent accidental double-clicks, off-screen honeypot fields + timing traps against spam bots, sliding-window rate limiting on registration and recovery forms, and HTTP security headers (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, and `HSTS`).  
* Saved Browser Preferences: The website uses small browser cookies only for basic convenience:  
  * Remember the student's Light Mode or Dark Mode choice.  
  * Remember the student's email address on the sign-in page if they check "Remember Email."  
  * Keeps the student signed in safely during their visit.  
* In-App Admin Account Recovery: If a student forgets their password or gets locked out, they can click "Request Account Recovery" directly on the Sign In page (`public/login.php`), select their account type (Buyer or Seller), and submit their details. The request appears directly in the Admin Desk (`Account Recovery & Unlock` tab), where the administrator verifies the matched User ID, resets the password, or unlocks the account.  
* Philippine Time Synchronization: Both PHP (`Asia/Manila`) and the MySQL database session (`+08:00`) are aligned to Philippine Standard Time so all registrations, logins, orders, and audit timestamps record accurate AM/PM times.

**4.2 Seller Approval Process**

Only verified students can sell services on Hiroba.

| Step | Action | What Happens |
| :---- | :---- | :---- |
| 1 | Student Submits Application | The student opens Account Settings, enters their Student ID number, writes a short bio, and uploads a photo of their Student ID card and profile picture. |
| 2 | Admin Checks Details | The administrator reviews the Student ID photo and student details in the Admin Desk. |
| 3 | Approval or Rejection | If approved, the student gets a Verified Student Seller badge and can post services. If rejected, the administrator writes what needs to be fixed so the student can update their details and apply again. |

**4.3 Academic Honesty Rules**

Hiroba sets clear rules on allowed and banned services to protect school integrity.

| Category | Allowed Services | Banned Services |
| :---- | :---- | :---- |
| Graphic & Digital Design | Club logos, event posters, slide decks, brand kits | Copying copyrighted brands, fake event tickets |
| Digital Art & Commissions | Character drawings, avatars, fan art, 3D models | Stolen artwork, uncredited AI-generated work |
| Academic Tutoring | Explaining coding lessons, math review, design coaching | Writing graded essays or theses, taking quizzes or exams for another student |
| Video & Audio Editing | Video cuts, reels, sound cleanup, podcast mixing | Selling pirated software or leaked exam papers |
| Physical Items | Hand-drawn traditional art commissions | Selling banned items, store goods, or unauthorized merchandise |

**4.4 Browsing the Plaza and Finding Services**

* Public Plaza: Shows active services from verified sellers. Each page shows up to 24 services, with the newest listings at the top.  
* Service Cards: Each card displays the cover photo, service title, category, fixed price, delivery days, and the verified seller's profile avatar and name.  
* Live AJAX Search and Filter: Students can filter services by horizontally scrollable category buttons or search by typing keywords in the search box — results and pagination update dynamically via native `fetch()` AJAX without full page reloads.  
* Delivery Time Display: Every listing clearly states how many days the seller needs to finish the work (for example: "3d Delivery").

**4.5 Creating Services and Safe Image Uploads**

* Service Form: Verified sellers enter a service title (up to 80 characters), category (or create a new category inline), fixed price (₱1.00 to ₱50,000.00), delivery time (1 to 30 days), description, buyer instructions, and a cover image (up to 2 MB) with instant client-side image preview before uploading.  
* Privacy-Safe & Persistent Image Uploads: When a student uploads a Student ID, profile avatar, or service image, the system rebuilds the image file in memory using PHP GD to permanently strip hidden camera details and GPS location data. Every processed image is also mirrored as binary data (`MEDIUMBLOB`) in the `uploaded_files` database table and automatically restored to local disk via `public/upload-serve.php` if the host filesystem resets on redeploy.  
* Hiding Services: Sellers can hide a service instead of deleting it. Hiding removes the service from the Plaza while keeping past order records intact.

**4.6 Seven-Step Order Process**

Every order follows seven clear steps from start to finish:

| Step | Current Status | Who Acts | Action Taken | Next Status | Written Note Needed? |
| :---- | :---- | :---- | :---- | :---- | :---- |
| 1 | Pending Approval | Seller | Accepts the order | In Progress | No |
| 2 | Pending Approval | Seller | Rejects the order | Cancelled | Yes (Must explain why) |
| 3 | Pending Approval | Buyer | Cancels the order | Cancelled | Yes (Must explain why) |
| 4 | In Progress | Seller | Submits work link | Submitted for Review | Yes (Must provide link) |
| 5 | In Progress | Buyer | Cancels the order | Cancelled | Yes (Must explain why) |
| 6 | Submitted for Review | Buyer | Accepts finished work | Completed | No |
| 7 | Submitted for Review | Buyer | Asks for changes | In Progress | Yes (Must describe changes) |

* Locked Price and Title: When a buyer places an order, the system saves the exact title, price, and delivery days into that order. Future price edits by the seller do not affect active orders.  
* Private Contact Details: Email addresses and contact handles stay hidden on public pages. They appear on the order page only after the seller accepts the order.  
* Versioned Work Links: Each time the seller submits a finished link (validated to `http://` or `https://`), the system saves it as a new version (v1, v2, and so on) so older links are never lost.  
* Automatic Revision Counter & Visible Revision Notes: Each change request increases the order's revision count by 1 via database trigger and displays the buyer's revision instructions directly inside the Project Brief section for the seller.  
* Real-Time Order Status Sync: Active order pages automatically poll for status updates every 10 seconds via AJAX (`order.php?id=...&ajax=status`), refreshing the view (or prompting to reload if the user is typing) so buyers and sellers stay in sync without manually pressing refresh.

**4.7 Community Reporting**

* Any signed-in student can click "Report this service listing" on a service page.  
* The student selects a reason (Academic Dishonesty, Prohibited Item, Scam/Spam, Inappropriate Content, or Other) and writes an explanation.  
* Administrators review reports in the Admin Desk and can hide rule-breaking listings with one click.

**5\. System Setup and Database Design**

**5.1 System Layers**

Hiroba uses three straightforward parts that run smoothly on standard school computers:

| System Part | Tools Used | What It Does | Why It Was Chosen |
| :---- | :---- | :---- | :---- |
| Screen & Design (Front End) | HTML5, Bootstrap 5.3, Custom CSS, Vanilla JavaScript (`fetch` AJAX), Chart.js, SVG Icons | Displays pages, Light/Dark themes, live search/filtering, image previews, analytics charts, and auto-syncing order timelines on phones and laptops. | Works immediately in any web browser without build tools or heavy frameworks. |
| Server Logic (Back End) | PHP 8.2 on Apache (Docker on Render / local XAMPP) with `pdo_mysql` and `gd` | Controls page access, checks sign-ins, strips EXIF from uploaded photos, mirrors uploads to DB, and manages the 7 order steps. | Fast, reliable, and portable across local XAMPP and cloud Docker hosting. |
| Database Storage | MySQL 8 (Aiven Cloud MySQL / local MySQL) | Saves accounts, seller IDs, services, orders, work links, persistent image BLOBs, recovery requests, and activity logs safely. | Keeps related records organized, enforces referential integrity, and runs views, triggers, and stored procedures. |

**5.2 Database Tables**

The database uses 14 organized tables so each type of information stays clean and separate:

| \# | Table Name | What It Stores | Why It Is Separate |
| :---- | :---- | :---- | :---- |
| 1 | users | Name, email, scrambled password, admin flag, active status, and failed login count. | Keeps basic login details simple for all users. |
| 2 | seller\_profiles | Student ID number, ID photo path, bio, avatar, portfolio link, contact handle, and approval status. | Keeps seller-only details separate from buyer-only accounts. |
| 3 | categories | Service skill categories (Logo Design, Art Commissions, 3D Modeling, Video Editing, Tutoring, etc.). | Lets the platform add or rename categories without changing code. |
| 4 | services | Service title, description, price, delivery days, buyer instructions, and active/hidden status. | Stores all service listings created by verified sellers. |
| 5 | service\_images | Cover and sample image paths for each service. | Lets one service have multiple sample photos cleanly. |
| 6 | orders | Order number, buyer, seller, service, locked title/price/days, current status, and revision count. | Records the agreement between buyer and seller. |
| 7 | order\_messages | Initial project instructions from the buyer and revision notes. | Keeps order instructions and change requests organized in order. |
| 8 | order\_deliverables | Links to finished work, notes, and version numbers (v1, v2). | Keeps a record of every submitted work link across revisions. |
| 9 | order\_status\_history | Record of every status change, who made it, when it happened, and why. | Creates a complete timeline of the order. |
| 10 | reports | Student reports against listings, reason, details, and admin resolution. | Helps administrators review and act on rule violations. |
| 11 | login\_logs | Record of every sign-in attempt, device details, and lockout status. | Tracks login security separately from main user accounts. |
| 12 | audit\_logs | Record of administrator actions (approvals, rejections, account unlocks, hidden listings, recovery resolutions). | Keeps a clear history of all admin decisions. |
| 13 | uploaded\_files | Relative path, MIME type, binary image data (`MEDIUMBLOB`), and file size of uploaded avatars, IDs, and covers. | Mirrors uploaded images in MySQL so files auto-restore after ephemeral cloud redeploys (Render Free Tier). |
| 14 | recovery\_requests | Requester name, email, optional Student ID, issue notes, matched `user_id`, and pending/resolved/dismissed status. | Lets locked-out students submit recovery requests directly from the Sign In page into the Admin Desk. |

**5.3 Data Protection and Reliability**

| Protection Feature | How It Works | Why It Matters |
| :---- | :---- | :---- |
| Linked Record Rules | Child records (such as orders and messages) link directly to valid users and services. | Prevents broken links and stops accidental deletion of accounts with active orders. |
| No Duplicate Rules | The database blocks duplicate emails, duplicate Student IDs, duplicate order numbers, and duplicate deliverable versions. | Keeps every account, order, and file version unique. |
| All-or-Nothing Updates | When placing an order or submitting work, multiple steps run together as one unit. If one step fails, all steps cancel automatically. | Prevents half-saved orders or missing records. |
| Safe Error Messages | Technical errors are saved privately on the server while users see clear, polite messages. | Keeps system details safe from visitors. |
| Organized SQL Files | Table rules are in schema.sql, starter data is in seed.sql, and saved queries are in Query.sql. | Makes database setup, resets, and checking fast and clean. |

**5.4 Saved Database Views**

Hiroba uses four saved views to combine related tables for faster page loading:

| View Name | Tables Combined | Where It Is Used | Benefit |
| :---- | :---- | :---- | :---- |
| plaza\_services | services, categories, users, seller\_profiles, service\_images | Public Plaza (public/index.php) | Shows only active services from approved sellers in active categories. |
| order\_details | orders, users (buyer), users (seller), seller\_profiles | Order Workspace (public/order.php) | Loads full order details, participant names, and contact info in one step. |
| admin\_pending\_sellers | seller\_profiles, users | Admin Desk — Seller Vetting (public/admin.php) | Lists all pending seller applications ready for admin review. |
| admin\_users\_list | users, seller\_profiles | Admin Desk — Users Directory (public/admin.php) | Lists all registered users with their role, seller accreditation status, Student ID, and account status for search and filtering. |

**5.5 Automatic Database Actions (Triggers)**

Hiroba uses two automatic database actions that run whenever data changes:

| Trigger Name | When It Runs | What It Does | Benefit |
| :---- | :---- | :---- | :---- |
| audit\_order\_status\_change | After an order status changes | Automatically writes a new entry in order\_status\_history with the old status, new status, user, and reason. | Guarantees that no status change goes unrecorded. |
| increment\_revision\_count | After a revision note is added | Automatically adds 1 to revision\_count on that order. | Keeps the revision counter accurate at all times. |

**5.6 Saved Multi-Step Procedures**

Hiroba uses three saved procedures to run important actions safely:

| Procedure Name | What It Does | Built-In Safety |
| :---- | :---- | :---- |
| place\_order | Checks that the service is active, makes sure the buyer is not the seller, creates a unique HRB-YYYY-XXXX order number, saves the order, and saves the buyer's initial instructions. | Cancels all steps automatically if any error happens during checkout. |
| submit\_order\_deliverable | Checks that the user is the assigned seller and the order is In Progress, assigns the next version number (v1, v2), saves the work link, and updates the order status to Submitted. | Ensures the work link and status change happen together without partial saves. |
| record\_login\_attempt | Logs the sign-in attempt, counts failed passwords, locks the account for 15 minutes at 5 failures, or resets the counter on a valid sign-in. | Keeps login counters and security logs accurate even when many users sign in at once. |

**5.7 Speed and Search Optimization**

1. Fast Lookup Keys: Primary keys, emails, Student IDs, order numbers, and linked user/service columns are indexed so searches and dashboards load quickly.  
2. Page Limits: The Plaza loads 24 services per page instead of loading everything at once, keeping pages fast as more services are added.  
3. Safe Parameter Queries: All database queries use prepared statements to block SQL injection attacks and speed up repeated requests.

**5.8 Backup, Maintenance, and Configuration**

* Backups: Exporting the hiroba database to an .sql file creates a full backup that can be restored in minutes via phpMyAdmin or MySQL.  
* Record Retention: Orders, deliverables, and hidden services are never permanently deleted so past receipts stay intact. Old login logs older than 90 days can be cleaned up safely.  
* Environment Settings: Database passwords and app settings are stored in .env.local or .env (loaded by src/config.php) and excluded from Git via .gitignore.

**6\. Frequently Asked Questions (FAQs)**

**Section A: Seller Verification and Safety**

Q1: Why must students get verified before selling on Hiroba?  
Answer: Trust and safety come first on a campus platform. Checking a Student ID confirms that every seller is a real, enrolled student, which keeps scammers and fake accounts out.

Q2: What do students submit to become a seller?  
Answer: Students enter their Student ID number, upload a clear photo of their Student ID card, upload a profile photo, and write a short summary of their skills in Account Settings.

Q3: What happens if a seller application is rejected?  
Answer: The student sees the administrator's note in Account Settings explaining what to fix (such as a blurry ID photo). Once they update their details and upload a clear photo, their application goes back to the administrator for review.

Q4: Why are thesis writing and exam-taking banned?  
Answer: Hiroba helps students share real creative, technical, and tutoring skills. Doing graded schoolwork or taking exams for someone else breaks school rules.

**Section B: Orders, Work Delivery, and Revisions**

Q5: How do sellers send finished work on the order page?  
Answer: When the work is ready, the seller clicks "Submit Work Deliverable" and pastes a cloud link (such as Google Drive, OneDrive, Figma, or GitHub) with short notes. Each submission is saved as a version (v1, v2, and so on).

Q6: How does Hiroba protect sellers from endless revisions?  
Answer: Whenever a buyer asks for changes, they must write clear instructions. The system automatically increases the order's revision count by 1 so both sides have a clear record of every change requested.

Q7: What does Turnaround Time mean?  
Answer: It tells the buyer how many days (1 to 30 days) the seller needs to finish the service, helping buyers order in time for their deadlines.

Q8: How does Hiroba protect students' contact information?  
Answer: Email addresses and contact handles stay hidden on public pages. They are shown inside the order page only after the seller accepts the order.

Q9: What if a seller raises their price while I have an ongoing order?  
Answer: Your price stays the same. Hiroba locks the title, price, and delivery days into your order at the moment you place it.

Q10: What if a seller does not respond to a pending order?  
Answer: While an order is still waiting for approval (Pending), the buyer can cancel it at any time by writing a short reason.

**Section C: Moderation and System Design**

Q11: How does Community Reporting work?  
Answer: Signed-in students can click "Report this service listing" on any service page, pick a reason, and write details. Administrators review pending reports in the Admin Desk and can hide rule-breaking services immediately.

Q12: Why does the database have 14 tables?  
Answer: Separating data into 14 tables keeps everything organized: buyer accounts stay clean without empty seller fields, services can hold multiple photos, work submissions keep version history, login and admin actions have dedicated security logs, uploaded images have a persistent BLOB mirror (`uploaded_files`) for cloud hosting, and account recovery requests have their own admin queue (`recovery_requests`).

Q13: Why is Hiroba built with standard PHP, MySQL, and Bootstrap?  
Answer: Using plain PHP, MySQL, and Bootstrap makes the website lightweight, fast, and easy to run on XAMPP or standard web hosts without needing extra software packages.

Q14: How does Hiroba protect student privacy when uploading photos?  
Answer: The server rebuilds every uploaded image in memory before saving it, which removes hidden GPS location tags and camera details.

Q15: What is the difference between a rejected seller and a suspended seller?  
Answer:

* rejected: The student's initial application had an issue (such as an unclear ID photo). They can fix their details and apply again.  
* suspended: An approved seller broke platform rules. Their services are hidden immediately and they can no longer sell, though they can still use their account as a buyer to finish existing orders.