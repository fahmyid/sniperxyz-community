<?php

final class ProfileAvatar {

  public static function url(array $account): string {
    $avatar = trim((string) ($account['avatar'] ?? ''));
    if ($avatar === '') {
      return self::fallbackUrl($account);
    }

    $path = parse_url($avatar, PHP_URL_PATH);
    if (is_string($path) && preg_match('~^/assets/images/avatars/[0-9]+/avatar\.(?:jpe?g|png|webp|gif)$~iD', $path)) {
      return is_file(dirname(__DIR__) . '/public' . $path)
        ? burl . $path
        : self::fallbackUrl($account);
    }

    return $avatar;
  }

  public static function fallbackUrl(array $account): string {

    return images . '/app_sources/avatar.png';
  }
}
