<?php
declare(strict_types=1);
require __DIR__.'/../app/bootstrap.php';
require_admin();
require __DIR__.'/../app/admin-view.php';
$error = null;
$path = config()['storage_path'] . '/booklets/31-day-promises-en.pdf';
if ($_SERVER['REQUEST_METHOD'] === 'POST') try {
    check_csrf();
    $file = $_FILES['booklet'] ?? [];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) {
        throw new DomainException('Choose a PDF booklet to upload.');
    }
    $size = filesize($file['tmp_name']);
    if ($size < 100 || $size > 15 * 1024 * 1024) throw new DomainException('The PDF must be under 15 MB.');
    if ((new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) !== 'application/pdf'
        || file_get_contents($file['tmp_name'], false, null, 0, 5) !== '%PDF-') {
        throw new DomainException('The uploaded file is not a valid PDF.');
    }
    $dir = dirname($path);
    if (!is_dir($dir) && !mkdir($dir, 0700, true)) throw new RuntimeException('Cannot create booklet storage.');
    $temp = $dir . '/upload-' . bin2hex(random_bytes(12)) . '.tmp';
    if (!move_uploaded_file($file['tmp_name'], $temp)) throw new RuntimeException('Cannot store booklet.');
    chmod($temp, 0600);
    if (!rename($temp, $path)) { unlink($temp); throw new RuntimeException('Cannot publish booklet.'); }
    flash('English promises booklet uploaded. The download is now available on the website.');
    redirect('admin/booklet.php');
} catch (Throwable $ex) { $error = $ex; }
admin_header('English promise booklet');
if ($error) admin_error($error);
?>
<p>Upload or replace the English 31-day promises booklet. The file is stored privately and visitors can download it from the Promises page.</p>
<form method="post" enctype="multipart/form-data" class="panel narrow"><?=csrf_field()?>
  <label>PDF booklet<input type="file" name="booklet" accept="application/pdf,.pdf" required></label>
  <p class="note">PDF only · Maximum 15 MB. Uploading a new file replaces the current booklet.</p>
  <button class="button">Upload booklet</button>
</form>
<p><?=is_file($path) ? 'A booklet is available to visitors.' : 'No booklet has been uploaded yet.'?></p>
<?php admin_footer(); ?>
