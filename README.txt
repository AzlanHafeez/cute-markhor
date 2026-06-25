================================================================
  CUTE MARKHOR STORE — SETUP GUIDE
  (Sirf 3 Steps — 5 minute mein ready!)
================================================================

FILES:
  ├── index.html        ← Website (front-end)
  ├── send_order.php    ← Email sender (back-end)
  ├── composer.json     ← PHPMailer installer
  └── README.txt        ← Yeh file

================================================================
  STEP 1 — Gmail App Password banao
================================================================

1. Gmail kholo: https://myaccount.google.com/security
2. "2-Step Verification" ON karo (agar OFF hai)
3. Search box mein likho: "App passwords"
4. "App passwords" par click karo
5. Name mein likho: "Cute Markhor Store"
6. "Create" dabao
7. 16-character password milega — COPY KARO (jaise: abcd efgh ijkl mnop)

================================================================
  STEP 2 — send_order.php mein App Password daalo
================================================================

send_order.php file kholo aur line 20 dhundo:

  define('GMAIL_APP_PASSWORD', 'ENTER_YOUR_APP_PASSWORD_HERE');

Yahan apna 16-character App Password daalo:

  define('GMAIL_APP_PASSWORD', 'abcd efgh ijkl mnop');

File save karo.

================================================================
  STEP 3 — Hosting par upload karo
================================================================

OPTION A — cPanel Hosting (Recommended):
  1. cPanel → File Manager → public_html
  2. Saari files upload karo (index.html, send_order.php, composer.json)
  3. cPanel → Terminal (ya SSH) mein yeh command chalaao:
       composer install
  4. Done! Website ready hai.

OPTION B — Hosting bina Composer ke:
  1. Download PHPMailer manually:
     https://github.com/PHPMailer/PHPMailer/archive/refs/heads/master.zip
  2. ZIP extract karo
  3. "src" folder ko rename karo "PHPMailer"
  4. Apni website folder mein upload karo
  5. send_order.php already is folder ko detect karega

OPTION C — Hostinger / Namecheap Hosting:
  1. File Manager → public_html mein saari files daalo
  2. cPanel → MySQL ya PHP section mein "Composer" option dhundo
  3. Ya Terminal se: composer install

================================================================
  TESTING
================================================================

Website open karo → Form bharo → Screenshot upload karo →
"Order Now" dabao → Check karo azlanhafeez329@gmail.com

Agar email nahi aya:
  - Gmail App Password check karo
  - Spam folder check karo
  - Hosting ka PHP mail() enabled hai?

================================================================
  SUPPORT
================================================================

WhatsApp: +92 300 123 4567
Email:    azlanhafeez329@gmail.com

================================================================
