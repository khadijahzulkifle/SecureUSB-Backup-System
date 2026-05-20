<?php

namespace App\Services;

use Illuminate\Support\Facades\Session;

/**
 * Simple alphanumeric image CAPTCHA (OWASP A07 – brute-force prevention).
 */
class CaptchaService
{
    private const SESSION_KEY = '_captcha_code';
    private const LENGTH      = 5;
    private const CHARS       = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no 0/O/1/I to avoid confusion

    /**
     * Generate a new CAPTCHA code, store in session, return the code.
     */
    public function generate(): string
    {
        $code = '';
        $max  = strlen(self::CHARS) - 1;

        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::CHARS[random_int(0, $max)];
        }

        Session::put(self::SESSION_KEY, $code);

        return $code;
    }

    /**
     * Validate user input against the stored CAPTCHA code.
     * Case-insensitive. Invalidates the code after one attempt.
     */
    public function validate(string $input): bool
    {
        $stored = Session::pull(self::SESSION_KEY); // pull = get + remove

        if (!$stored) {
            return false;
        }

        return strtoupper(trim($input)) === strtoupper($stored);
    }

    /**
     * Render a CAPTCHA image as a PNG and return the base64 data URI.
     */
    public function imageDataUri(string $code): string
    {
        $width  = 130;
        $height = 40;

        $image = imagecreatetruecolor($width, $height);

        // Background
        $bg = imagecolorallocate($image, 245, 245, 245);
        imagefill($image, 0, 0, $bg);

        // Add noise lines
        for ($i = 0; $i < 5; $i++) {
            $lineColor = imagecolorallocate($image, random_int(150, 200), random_int(150, 200), random_int(150, 200));
            imageline($image, random_int(0, $width), random_int(0, $height), random_int(0, $width), random_int(0, $height), $lineColor);
        }

        // Draw each character
        $x = 10;
        foreach (str_split($code) as $char) {
            $r     = random_int(30, 100);
            $g     = random_int(30, 100);
            $b     = random_int(30, 100);
            $color = imagecolorallocate($image, $r, $g, $b);
            $angle = random_int(-15, 15);
            imagettftext($image, 18, $angle, $x, 30, $color, $this->fontPath(), $char);
            $x += 22;
        }

        ob_start();
        imagepng($image);
        $bytes = ob_get_clean();
        imagedestroy($image);

        return 'data:image/png;base64,' . base64_encode($bytes);
    }

    private function fontPath(): string
    {
        // Use bundled PHP font fallback if no TTF is available
        $path = public_path('fonts/captcha.ttf');
        if (!file_exists($path)) {
            // Fallback: use imagestring (bitmap) – rewrite imageDataUri accordingly
            return '';
        }
        return $path;
    }

    /**
     * Render CAPTCHA image using GD built-in bitmap font (no TTF required).
     */
    public function imageDataUriBitmap(string $code): string
    {
        $width  = 130;
        $height = 40;
        $image  = imagecreatetruecolor($width, $height);

        $bg = imagecolorallocate($image, 245, 245, 245);
        imagefill($image, 0, 0, $bg);

        // Noise dots
        for ($i = 0; $i < 200; $i++) {
            $dot = imagecolorallocate($image, random_int(180, 220), random_int(180, 220), random_int(180, 220));
            imagesetpixel($image, random_int(0, $width), random_int(0, $height), $dot);
        }

        // Noise lines
        for ($i = 0; $i < 4; $i++) {
            $lineColor = imagecolorallocate($image, random_int(160, 200), random_int(160, 200), random_int(160, 200));
            imageline($image, random_int(0, $width), random_int(0, $height), random_int(0, $width), random_int(0, $height), $lineColor);
        }

        // Draw characters
        $x = 8;
        foreach (str_split($code) as $char) {
            $r     = random_int(20, 80);
            $g     = random_int(20, 80);
            $b     = random_int(20, 100);
            $color = imagecolorallocate($image, $r, $g, $b);
            imagestring($image, 5, $x, random_int(10, 18), $char, $color);
            $x += 22;
        }

        ob_start();
        imagepng($image);
        $bytes = ob_get_clean();
        imagedestroy($image);

        return 'data:image/png;base64,' . base64_encode($bytes);
    }
}
