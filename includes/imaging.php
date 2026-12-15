<?php
/**
 * Image storage shared by the admin panel and the Square sync.
 */
if (!defined('WF_APP')) { http_response_code(403); exit; }

/**
 * Store an image file under uploads/<subdir>/ as a resized JPEG.
 * With GD: metadata (incl. GPS) stripped, phone rotation fixed, resized to $maxW.
 * $uploaded = true when $src is a PHP upload temp file (uses move_uploaded_file in the fallback).
 * Returns the site-root-relative path, or null with $error set.
 */
function store_image_file(string $src, string $subdir, int $maxW, bool $uploaded, ?string &$error = null): ?string
{
    $error = null;
    $info  = @getimagesize($src);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif'];
    if (defined('IMAGETYPE_WEBP')) { $types[IMAGETYPE_WEBP] = 'webp'; }
    if (!$info || !isset($types[$info[2]])) {
        $error = 'Please upload a JPG, PNG or WebP photo. (On iPhone, set Camera → Formats → "Most Compatible" or share the photo as JPEG.)';
        return null;
    }

    $dir = UPLOAD_DIR . '/' . $subdir;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        $error = 'Could not create the uploads folder on the server.';
        return null;
    }
    $name = date('Ymd') . '-' . bin2hex(random_bytes(6));

    if (function_exists('imagecreatetruecolor')) {
        @ini_set('memory_limit', '512M');
        $img = null;
        switch ($info[2]) {
            case IMAGETYPE_JPEG: $img = @imagecreatefromjpeg($src); break;
            case IMAGETYPE_PNG:  $img = @imagecreatefrompng($src); break;
            case IMAGETYPE_GIF:  $img = @imagecreatefromgif($src); break;
            default:             $img = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($src) : null;
        }
        if ($img) {
            if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
                $exif = @exif_read_data($src);
                $o = (int) ($exif['Orientation'] ?? 1);
                if ($o === 3) { $img = imagerotate($img, 180, 0); }
                elseif ($o === 6) { $img = imagerotate($img, -90, 0); }
                elseif ($o === 8) { $img = imagerotate($img, 90, 0); }
            }
            $w  = imagesx($img);
            $h  = imagesy($img);
            $nw = min($w, $maxW);
            $nh = (int) round($h * $nw / $w);
            $dst = imagecreatetruecolor($nw, $nh);
            imagefill($dst, 0, 0, imagecolorallocate($dst, 22, 19, 16));   // dark backdrop for transparent PNGs
            imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imageinterlace($dst, true);
            $rel = 'uploads/' . $subdir . '/' . $name . '.jpg';
            $ok  = imagejpeg($dst, SITE_ROOT . '/' . $rel, 84);
            imagedestroy($img);
            imagedestroy($dst);
            if ($ok) {
                return $rel;
            }
        }
    }

    // Fallback without GD: keep the original file.
    $rel  = 'uploads/' . $subdir . '/' . $name . '.' . $types[$info[2]];
    $dest = SITE_ROOT . '/' . $rel;
    $ok   = $uploaded ? move_uploaded_file($src, $dest) : copy($src, $dest);
    if (!$ok) {
        $error = 'Could not save the photo on the server.';
        return null;
    }
    return $rel;
}

/** Delete a previously uploaded file (never touches built-in assets). */
function delete_upload(?string $rel): void
{
    if (!$rel || strpos($rel, 'uploads/') !== 0) {
        return;
    }
    $path = realpath(SITE_ROOT . '/' . $rel);
    $root = realpath(UPLOAD_DIR);
    if ($path && $root && strpos($path, $root . DIRECTORY_SEPARATOR) === 0 && is_file($path)) {
        @unlink($path);
    }
}

/** True when a product/image path is the built-in "Photo coming soon" placeholder (or empty). */
function is_placeholder_image(?string $path): bool
{
    return !$path || basename($path) === 'placeholder.jpg';
}
