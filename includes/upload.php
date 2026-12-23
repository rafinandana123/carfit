<?php
/** Penanganan upload foto mobil yang aman. */
const CF_UPLOAD_MIMES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

function upload_dir()
{
    return CF_ROOT . '/uploads/cars';
}

/**
 * Simpan foto mobil. Mengembalikan nama file baru, atau melempar InvalidArgumentException
 * dengan pesan yang aman ditampilkan ke pengguna.
 */
function save_car_image(array $file)
{
    $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
        throw new InvalidArgumentException('Ukuran foto terlalu besar (maksimal 2 MB).');
    }
    if ($err !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('Foto gagal diunggah. Coba lagi.');
    }
    $tmp = $file['tmp_name'] ?? '';
    if (!is_uploaded_file($tmp)) {
        throw new InvalidArgumentException('Berkas upload tidak valid.');
    }
    if (($file['size'] ?? 0) > (int) config('upload.max_bytes', 2 * 1024 * 1024)) {
        throw new InvalidArgumentException('Ukuran foto terlalu besar (maksimal 2 MB).');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);
    if (!isset(CF_UPLOAD_MIMES[$mime])) {
        throw new InvalidArgumentException('Format foto harus JPG, PNG, atau WebP.');
    }
    $info = @getimagesize($tmp);
    if ($info === false || $info[0] < 1 || $info[1] < 1 || $info[0] > 8000 || $info[1] > 8000) {
        throw new InvalidArgumentException('File bukan gambar yang valid.');
    }

    $dir = upload_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        throw new RuntimeException('Folder uploads tidak dapat dibuat.');
    }
    if (!is_writable($dir)) {
        throw new RuntimeException('Folder uploads/cars tidak dapat ditulis oleh server web.');
    }

    $ext = CF_UPLOAD_MIMES[$mime];
    if ($ext === 'webp' && function_exists('imagecreatefromstring') && !function_exists('imagewebp')) {
        $ext = 'jpg'; // GD tanpa dukungan WebP: simpan sebagai JPEG
    }
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    $dest = $dir . '/' . $name;

    // Simpan ulang lewat GD bila tersedia: membuang metadata/muatan tersembunyi.
    $saved = false;
    if (function_exists('imagecreatefromstring')) {
        $im = @imagecreatefromstring((string) file_get_contents($tmp));
        if ($im === false) {
            throw new InvalidArgumentException('File bukan gambar yang valid.');
        }
        if ($ext === 'png') {
            imagealphablending($im, false);
            imagesavealpha($im, true);
            $saved = imagepng($im, $dest, 6);
        } elseif ($ext === 'webp' && function_exists('imagewebp')) {
            $saved = imagewebp($im, $dest, 85);
        } else {
            $saved = imagejpeg($im, $dest, 85);
        }
        imagedestroy($im);
    }
    if (!$saved) {
        $saved = move_uploaded_file($tmp, $dest);
    }
    if (!$saved || !is_file($dest)) {
        throw new RuntimeException('Foto gagal disimpan di server.');
    }
    @chmod($dest, 0644);
    return $name;
}

function delete_car_image($file)
{
    if (is_string($file) && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $file)) {
        $path = upload_dir() . '/' . $file;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
