<?php
/**
 * PHP Form Handler สำหรับรับข้อมูลคำขอจองห้องประชุม
 * ใช้ Vanilla PHP (ไม่ใช้ Framework และยังไม่เชื่อมต่อฐานข้อมูล MySQL)
 */

declare(strict_types=1);

/**
 * ฟังก์ชันช่วยป้องกัน XSS (Cross-Site Scripting)
 * แปลงอักขระพิเศษใน HTML เช่น < > " ' & ก่อนแสดงผลบนหน้าเว็บ
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// 1. ตรวจสอบว่าผู้ใช้ส่งข้อมูลมาด้วยวิธี POST หรือไม่
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.html');
    exit;
}

// 2. รับค่าจากฟอร์ม ($_POST) และตัดช่องว่างหัว-ท้ายด้วย trim()
$roomId = trim((string) ($_POST['room_id'] ?? ''));
$bookingTitle = trim((string) ($_POST['booking_title'] ?? ''));
$bookingAttendeesRaw = trim((string) ($_POST['booking_attendees'] ?? ''));
$bookingNote = trim((string) ($_POST['booking_note'] ?? ''));

// 3. ตรวจสอบความถูกต้องของข้อมูลฝั่ง Server (Server-side Validation)
$errors = [];

// ตรวจสอบรหัสห้องประชุม (ถ้ามี)
if ($roomId !== '' && !preg_match('/^[a-zA-Z0-9_-]{1,50}$/', $roomId)) {
    $errors[] = 'รูปแบบรหัสห้องประชุมไม่ถูกต้อง';
}

// ตรวจสอบหัวข้อการประชุม (บังคับกรอก และจำกัดความยาว)
if ($bookingTitle === '') {
    $errors[] = 'กรุณากรอกหัวข้อการประชุม';
} elseif (mb_strlen($bookingTitle, 'UTF-8') > 200) {
    $errors[] = 'หัวข้อการประชุมต้องมีความยาวไม่เกิน 200 ตัวอักษร';
}

// ตรวจสอบจำนวนผู้เข้าร่วม (ต้องเป็นจำนวนเต็มระหว่าง 1 ถึง 100)
$bookingAttendees = filter_var($bookingAttendeesRaw, FILTER_VALIDATE_INT);
if ($bookingAttendeesRaw === '' || $bookingAttendees === false) {
    $errors[] = 'กรุณาระบุจำนวนผู้เข้าร่วมเป็นตัวเลขจำนวนเต็ม';
} elseif ($bookingAttendees < 1 || $bookingAttendees > 100) {
    $errors[] = 'จำนวนผู้เข้าร่วมต้องอยู่ระหว่าง 1 ถึง 100 คน';
}

// ตรวจสอบหมายเหตุ (ไม่บังคับกรอก แต่จำกัดความยาวไม่เกิน 500 ตัวอักษร)
if (mb_strlen($bookingNote, 'UTF-8') > 500) {
    $errors[] = 'หมายเหตุต้องมีความยาวไม่เกิน 500 ตัวอักษร';
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ผลการส่งคำขอจองห้องประชุม | Meeting Room Booking</title>
  <style>
    body {
      font-family: 'Prompt', Tahoma, sans-serif;
      background-color: #f4f6f9;
      color: #1f2937;
      margin: 0;
      padding: 24px 16px;
    }
    .container {
      max-width: 520px;
      margin: 0 auto;
      background: #ffffff;
      border-radius: 12px;
      padding: 24px;
      box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
    }
    h1 {
      font-size: 1.25rem;
      margin-top: 0;
      margin-bottom: 16px;
    }
    .alert {
      padding: 12px 16px;
      border-radius: 8px;
      margin-bottom: 16px;
      font-size: 0.92rem;
    }
    .alert-error {
      background-color: #fef2f2;
      border: 1px solid #fecaca;
      color: #991b1b;
    }
    .alert-success {
      background-color: #ecfdf5;
      border: 1px solid #a7f3d0;
      color: #065f46;
    }
    .alert-info {
      background-color: #eff6ff;
      border: 1px solid #bfdbfe;
      color: #1e40af;
      font-size: 0.85rem;
    }
    ul {
      margin: 8px 0 0;
      padding-left: 20px;
    }
    .result-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 20px;
    }
    .result-table th,
    .result-table td {
      text-align: left;
      padding: 10px 8px;
      border-bottom: 1px solid #e5e7eb;
      vertical-align: top;
      font-size: 0.95rem;
    }
    .result-table th {
      width: 38%;
      color: #4b5563;
      font-weight: 600;
    }
    .btn-back {
      display: inline-block;
      background-color: #2563eb;
      color: #ffffff;
      text-decoration: none;
      padding: 10px 18px;
      border-radius: 8px;
      font-size: 0.95rem;
    }
    .btn-back:hover {
      background-color: #1d4ed8;
    }
  </style>
</head>
<body>
  <div class="container">
    <?php if (!empty($errors)): ?>
      <h1>⚠️ พบข้อผิดพลาดในการกรอกข้อมูล</h1>
      <div class="alert alert-error">
        กรุณาตรวจสอบข้อมูลต่อไปนี้:
        <ul>
          <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <a href="index.html" class="btn-back">❮ กลับไปแก้ไขฟอร์ม</a>
    <?php else: ?>
      <h1>✅ รับข้อมูลคำขอจองเรียบร้อยแล้ว</h1>
      <div class="alert alert-success">
        ตรวจสอบข้อมูลฝั่ง Server ผ่านเรียบร้อย ข้อมูลที่คุณส่งมามีรายละเอียดดังนี้
      </div>

      <table class="result-table">
        <tr>
          <th>รหัสห้องประชุม</th>
          <td><?= $roomId !== '' ? e($roomId) : '-' ?></td>
        </tr>
        <tr>
          <th>หัวข้อการประชุม</th>
          <td><?= e($bookingTitle) ?></td>
        </tr>
        <tr>
          <th>จำนวนผู้เข้าร่วม</th>
          <td><?= e((string) $bookingAttendees) ?> คน</td>
        </tr>
        <tr>
          <th>หมายเหตุถึงเจ้าหน้าที่</th>
          <td><?= $bookingNote !== '' ? nl2br(e($bookingNote)) : '-' ?></td>
        </tr>
      </table>

      <div class="alert alert-info">
        ℹ️ หมายเหตุ: ระบบนี้ยังไม่ได้เชื่อมต่อฐานข้อมูล (MySQL) ข้อมูลจึงถูกประมวลผลและแสดงผลบนหน้าจอเท่านั้น ยังไม่ได้ถูกบันทึกถาวร
      </div>

      <a href="index.html" class="btn-back">❮ กลับหน้าหลัก</a>
    <?php endif; ?>
  </div>
</body>
</html>
