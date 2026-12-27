<?php

declare(strict_types=1);

namespace Drupal\drupal12_theme_showcase\StackMiddleware;

use Drupal\drupal12_theme_showcase\StyleRequest;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * Remembers ?style= in a cookie, outside the page cache.
 */
final class StyleCookie implements HttpKernelInterface {

  public function __construct(private readonly HttpKernelInterface $httpKernel) {}

  /**
   * {@inheritdoc}
   */
  public function handle(Request $request, int $type = self::MAIN_REQUEST, bool $catch = TRUE): Response {
    $response = $this->httpKernel->handle($request, $type, $catch);
    $style = $request->query->all()['style'] ?? NULL;
    if ($type !== self::MAIN_REQUEST || !is_string($style)) {
      return $response;
    }
    if (in_array($style, StyleRequest::STYLES, TRUE)) {
      $response->headers->setCookie(Cookie::create(StyleRequest::COOKIE, $style, time() + 90 * 86400, '/', NULL, $request->isSecure(), TRUE, FALSE, Cookie::SAMESITE_LAX));
      $response->setPrivate();
    }
    elseif ($style === 'default') {
      $response->headers->clearCookie(StyleRequest::COOKIE, '/', NULL, $request->isSecure(), TRUE, Cookie::SAMESITE_LAX);
      $response->setPrivate();
    }
    return $response;
  }

}
